<?php

namespace App\Actions;

use App\Models\DocumentApplication;
use App\Models\DocumentApplicationEvent;
use App\Models\Resident;
use App\Models\ResidentDocument;
use App\Models\ResidentDocumentVersion;
use App\Models\User;
use App\Support\PopulationScope;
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
            throw_unless(in_array($toStatus, self::TRANSITIONS[$fromStatus] ?? [], true), ValidationException::withMessages(['status' => "Transisi {$fromStatus} ke {$toStatus} tidak diperbolehkan."]));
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

        $document = ResidentDocument::query()->firstOrCreate(
            ['resident_id' => $resident->id, 'type' => $data['type'], 'status' => 'ACTIVE'],
            ['village_id' => $resident->village_id, 'created_by' => $actor->id, 'source_type' => 'DOCUMENT'],
        );
        $versionNumber = ((int) $document->versions()->max('version_number')) + 1;
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = "population/{$resident->village_id}/documents/{$document->uid}/".Str::ulid().".{$extension}";
        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

        try {
            DB::transaction(function () use ($actor, $document, $file, $data, $path, $versionNumber): void {
                $document->versions()->update(['is_current' => false]);
                $document->update([
                    'document_number' => $data['document_number'] ?? $document->document_number,
                    'issued_on' => $data['issued_on'] ?? $document->issued_on,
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
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        $this->activity->handle($actor, 'RESIDENT_DOCUMENT_VERSION_UPLOADED', 'Versi dokumen resmi penduduk ditambahkan.', $document, after: ['type' => $document->type, 'version' => $versionNumber, 'checksum' => hash('sha256', (string) $document->id.$versionNumber)]);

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
