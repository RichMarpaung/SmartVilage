<?php

namespace App\Actions;

use App\Models\DocumentApplication;
use App\Models\DocumentApplicationEvent;
use App\Models\Resident;
use App\Models\ResidentDocument;
use App\Models\ResidentDocumentVersion;
use App\Models\User;
use App\Support\PopulationScope;
use App\Support\WorkflowStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageResidentDocuments
{
    private const TRANSITIONS = [
        'DRAFT' => ['DOCUMENTS_INCOMPLETE', 'DOCUMENTS_COMPLETE'],
        'DOCUMENTS_INCOMPLETE' => ['DOCUMENTS_COMPLETE'],
        'DOCUMENTS_COMPLETE' => ['DOCUMENTS_INCOMPLETE', 'SENT_TO_DUKCAPIL'],
        'SENT_TO_DUKCAPIL' => ['IN_PROCESS'],
        'IN_PROCESS' => ['COMPLETED'],
        'COMPLETED' => ['DOCUMENT_RECEIVED'],
        'DOCUMENT_RECEIVED' => [],
    ];

    public function __construct(
        private readonly PopulationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function createApplication(User $actor, Resident $resident, array $data): DocumentApplication
    {
        abort_unless($actor->hasPermission('dokumen_penduduk.create'), 403);
        abort_unless($this->scope->allowsResident($actor, $resident), 403);
        abort_if($actor->isCitizen() && $actor->resident_id !== $resident->id, 403);
        throw_unless(in_array($data['document_type'] ?? null, DocumentApplication::TYPES, true), ValidationException::withMessages(['document_type' => 'Jenis pengajuan dokumen tidak valid.']));

        $application = DB::transaction(function () use ($actor, $resident, $data): DocumentApplication {
            $application = DocumentApplication::query()->create([
                'village_id' => $resident->village_id,
                'resident_id' => $resident->id,
                'submitted_by' => $actor->id,
                'document_type' => $data['document_type'],
                'status' => 'DRAFT',
                'notes' => $data['notes'] ?? null,
                'submitted_at' => now(),
            ]);
            $this->recordEvent($application, $actor, null, 'DRAFT', 'Pengajuan dibuat dalam mode lokal/manual.');

            return $application;
        });

        $this->activity->handle($actor, 'DOCUMENT_APPLICATION_CREATED', 'Pengajuan dokumen penduduk dibuat.', $application, after: $application->only(['document_type', 'status']));

        return $application;
    }

    public function transition(User $actor, DocumentApplication $application, string $toStatus, ?string $notes = null, ?string $externalReference = null): DocumentApplication
    {
        abort_unless($actor->hasPermission('dokumen_penduduk.process'), 403);
        abort_unless($this->scope->allowsVillage($actor, $application->village_id), 403);
        throw_unless(in_array($toStatus, DocumentApplication::STATUSES, true), ValidationException::withMessages(['status' => 'Status tujuan tidak valid.']));

        $updated = DB::transaction(function () use ($actor, $application, $toStatus, $notes, $externalReference): DocumentApplication {
            $locked = DocumentApplication::query()->lockForUpdate()->findOrFail($application->id);
            $fromStatus = $locked->status;
            $fromLabel = WorkflowStatus::resolve($fromStatus, 'document_application')['label'];
            $toLabel = WorkflowStatus::resolve($toStatus, 'document_application')['label'];
            throw_unless(in_array($toStatus, self::TRANSITIONS[$fromStatus] ?? [], true), ValidationException::withMessages(['status' => "Status pengajuan belum dapat diubah dari {$fromLabel} menjadi {$toLabel}. Ikuti urutan pemrosesan dokumen."]));
            if ($toStatus === 'DOCUMENTS_INCOMPLETE' && blank($notes)) {
                throw ValidationException::withMessages(['notes' => 'Catatan kekurangan dokumen wajib diisi.']);
            }
            if ($toStatus === 'SENT_TO_DUKCAPIL' && blank($externalReference)) {
                throw ValidationException::withMessages(['external_reference' => 'Nomor bukti atau referensi penyerahan manual wajib diisi.']);
            }

            $timestamps = match ($toStatus) {
                'SENT_TO_DUKCAPIL' => ['sent_at' => now()],
                'COMPLETED' => ['completed_at' => now()],
                'DOCUMENT_RECEIVED' => ['received_at' => now()],
                default => [],
            };
            $locked->update([
                'status' => $toStatus,
                'handled_by' => $actor->id,
                'external_reference' => $externalReference ?: $locked->external_reference,
                'completeness_notes' => $toStatus === 'DOCUMENTS_INCOMPLETE' ? $notes : $locked->completeness_notes,
                ...$timestamps,
            ]);
            $this->recordEvent($locked, $actor, $fromStatus, $toStatus, $notes, ['external_reference' => $externalReference]);

            return $locked->fresh(['resident', 'events.actor']);
        });

        $this->activity->handle($actor, 'DOCUMENT_APPLICATION_STATUS_CHANGED', 'Status pengajuan dokumen diperbarui.', $updated, before: ['status' => $application->status], after: ['status' => $updated->status, 'external_reference' => $updated->external_reference]);

        return $updated;
    }

    public function storeDocument(User $actor, Resident $resident, UploadedFile $file, array $data): ResidentDocument
    {
        abort_unless($actor->hasPermission('dokumen_penduduk.upload'), 403);
        abort_unless($this->scope->allowsResident($actor, $resident), 403);
        throw_unless(in_array($data['type'] ?? null, ResidentDocument::TYPES, true), ValidationException::withMessages(['type' => 'Jenis dokumen penduduk tidak valid. Kartu Keluarga dikelola pada modul Kartu Keluarga.']));

        $path = null;
        $versionNumber = 0;

        try {
            $document = DB::transaction(function () use ($actor, $resident, $file, $data, &$path, &$versionNumber): ResidentDocument {
                // Penguncian penduduk juga menserialkan pembuatan dokumen pertama,
                // saat baris ResidentDocument yang bisa dikunci belum tersedia.
                $lockedResident = Resident::query()->lockForUpdate()->findOrFail($resident->id);
                abort_unless($this->scope->allowsResident($actor, $lockedResident), 403);

                $document = ResidentDocument::query()->firstOrCreate(
                    ['resident_id' => $lockedResident->id, 'type' => $data['type'], 'status' => 'ACTIVE'],
                    ['village_id' => $lockedResident->village_id, 'created_by' => $actor->id, 'source_type' => 'DOCUMENT'],
                );
                $document = ResidentDocument::query()->lockForUpdate()->findOrFail($document->id);
                $versionNumber = ((int) $document->versions()->max('version_number')) + 1;
                $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $path = "population/{$lockedResident->village_id}/documents/{$document->uid}/".Str::ulid().".{$extension}";
                Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

                $document->versions()->update(['is_current' => false]);
                $hasReferencePlace = ! empty($data['issued_regency_id']);
                $hasManualPlace = ! empty($data['issued_place_manual']);
                $document->update([
                    'document_number' => $data['document_number'] ?? $document->document_number,
                    'issued_on' => $data['issued_on'] ?? $document->issued_on,
                    'issued_regency_id' => $hasReferencePlace ? $data['issued_regency_id'] : ($hasManualPlace ? null : $document->issued_regency_id),
                    'issued_place_manual' => $hasReferencePlace ? null : ($hasManualPlace ? $data['issued_place_manual'] : $document->issued_place_manual),
                    'issued_place_manual_reason' => $hasReferencePlace ? null : ($hasManualPlace ? $data['issued_place_manual_reason'] : $document->issued_place_manual_reason),
                    'expires_on' => $data['expires_on'] ?? $document->expires_on,
                    'source_reference' => $data['source_reference'] ?? $document->source_reference,
                ]);
                ResidentDocumentVersion::query()->create([
                    'resident_document_id' => $document->id,
                    'version_number' => $versionNumber,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => Storage::disk('local')->size($path),
                    'checksum' => hash_file('sha256', Storage::disk('local')->path($path)),
                    'is_current' => true,
                    'uploaded_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        $currentVersion = $document->versions()->where('version_number', $versionNumber)->firstOrFail();
        $this->activity->handle($actor, 'RESIDENT_DOCUMENT_VERSION_UPLOADED', 'Versi dokumen resmi penduduk ditambahkan.', $document, after: ['type' => $document->type, 'version' => $versionNumber, 'checksum' => $currentVersion->checksum]);

        return $document->fresh('versions');
    }

    private function recordEvent(DocumentApplication $application, User $actor, ?string $from, string $to, ?string $notes, ?array $metadata = null): void
    {
        DocumentApplicationEvent::query()->create([
            'document_application_id' => $application->id,
            'actor_id' => $actor->id,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
