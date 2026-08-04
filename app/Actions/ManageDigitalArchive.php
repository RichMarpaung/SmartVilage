<?php

namespace App\Actions;

use App\Jobs\ProcessArchiveOcr;
use App\Models\ArchiveRetentionDecision;
use App\Models\DigitalArchive;
use App\Models\DigitalArchiveVersion;
use App\Models\IncomingLetter;
use App\Models\LetterNumberSequence;
use App\Models\OcrJob;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\VillageDocument;
use App\Support\AdministrationScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageDigitalArchive
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function createStandalone(User $actor, array $payload, array $file): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.upload'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $payload, $file, $villageId): DigitalArchive {
            $document = VillageDocument::query()->create([
                'village_id' => $villageId, 'document_type' => $payload['category'],
                'document_number' => $payload['document_number'] ?? null, 'title' => $payload['title'],
                'document_date' => $payload['document_date'] ?? null, 'status' => 'ACTIVE', 'created_by' => $actor->id,
            ]);
            $archive = $this->createArchive($actor, $document, $villageId, $payload);
            $document->update(['digital_archive_id' => $archive->id]);
            $this->addVersionRecord($actor, $archive, $file);
            $this->activity->handle($actor, 'DIGITAL_ARCHIVE_CREATED', 'Arsip digital dibuat.', $archive);

            return $archive->fresh('versions');
        });
    }

    public function archiveIncomingLetter(User $actor, IncomingLetter $letter): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);

        return DB::transaction(function () use ($actor, $letter): DigitalArchive {
            $archive = $this->createArchive($actor, $letter, $letter->village_id, [
                'title' => $letter->subject, 'category' => 'INCOMING_LETTER',
                'classification_code' => $letter->classification_code, 'description' => $letter->summary,
                'document_date' => $letter->letter_date, 'search_text' => implode(' ', array_filter([$letter->agenda_number, $letter->letter_number, $letter->sender_name, $letter->subject, $letter->summary])),
            ]);
            foreach ($letter->attachments as $attachment) {
                $this->addVersionRecord($actor, $archive, $attachment->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));
            }

            return $archive;
        });
    }

    public function archiveOutgoingLetter(User $actor, OutgoingLetter $letter): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);

        return DB::transaction(function () use ($actor, $letter): DigitalArchive {
            $archive = $this->createArchive($actor, $letter, $letter->village_id, [
                'title' => $letter->subject, 'category' => 'OUTGOING_LETTER',
                'classification_code' => $letter->classification_code, 'description' => 'Surat kepada '.$letter->recipient_name,
                'document_date' => $letter->letter_date, 'search_text' => implode(' ', array_filter([$letter->letter_number, $letter->recipient_name, $letter->recipient_institution, $letter->subject, $letter->body])),
            ]);
            foreach ($letter->versions as $version) {
                $this->addVersionRecord($actor, $archive, $version->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));
            }

            return $archive;
        });
    }

    public function queueOcr(User $actor, DigitalArchiveVersion $version): OcrJob
    {
        abort_unless($actor->hasPermission('arsip_digital.upload') || $actor->hasPermission('arsip_digital.manage'), 403);
        $this->ensureAccess($actor, $version->archive);
        abort_unless(in_array($version->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true), 422);

        $job = DB::transaction(function () use ($actor, $version): OcrJob {
            $version = DigitalArchiveVersion::query()->lockForUpdate()->findOrFail($version->id);
            $hasActiveJob = OcrJob::query()
                ->where('digital_archive_version_id', $version->id)
                ->whereIn('status', ['PENDING', 'PROCESSING', 'REVIEW_REQUIRED', 'CONFIRMED'])
                ->exists();

            if ($hasActiveJob) {
                throw ValidationException::withMessages([
                    'ocr' => 'OCR untuk versi dokumen ini sudah dijalankan. Selesaikan pemeriksaan yang tersedia atau unggah versi baru.',
                ]);
            }

            $version->archive()->update(['ocr_status' => 'PENDING']);

            return OcrJob::query()->create([
                'digital_archive_version_id' => $version->id, 'engine' => 'TESSERACT',
                'languages' => config('administration.ocr.languages'), 'status' => 'PENDING', 'queued_by' => $actor->id,
            ]);
        });
        ProcessArchiveOcr::dispatch($job->id);

        return $job;
    }

    public function addVersion(User $actor, DigitalArchive $archive, array $file): DigitalArchiveVersion
    {
        abort_unless($actor->hasPermission('arsip_digital.upload'), 403);
        $this->ensureAccess($actor, $archive);

        return DB::transaction(function () use ($actor, $archive, $file): DigitalArchiveVersion {
            $version = $this->addVersionRecord($actor, DigitalArchive::query()->lockForUpdate()->findOrFail($archive->id), $file);
            $this->activity->handle($actor, 'DIGITAL_ARCHIVE_VERSION_ADDED', 'Versi baru arsip digital ditambahkan.', $archive, after: ['version_uid' => $version->uid]);

            return $version;
        });
    }

    public function confirmOcr(User $actor, OcrJob $job, string $correctedText): void
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);
        $archive = $job->version->archive;
        $this->ensureAccess($actor, $archive);
        if ($job->status !== 'REVIEW_REQUIRED') {
            throw ValidationException::withMessages(['ocr' => 'Hasil OCR ini belum siap dikonfirmasi.']);
        }

        DB::transaction(function () use ($actor, $job, $archive, $correctedText): void {
            $job->update(['status' => 'CONFIRMED', 'corrected_text' => trim($correctedText), 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
            $archive->update([
                'ocr_status' => 'CONFIRMED', 'search_text' => trim(implode("\n", array_filter([$archive->search_text, $correctedText]))),
                'confirmed_by' => $actor->id, 'confirmed_at' => now(),
            ]);
            $this->activity->handle($actor, 'ARCHIVE_OCR_CONFIRMED', 'Hasil OCR arsip dikoreksi dan dikonfirmasi.', $archive);
        });
    }

    public function decideRetention(User $actor, DigitalArchive $archive, string $decision, string $reason, ?string $newDate = null): void
    {
        abort_unless($actor->hasPermission('arsip_digital.retention_review'), 403);
        $this->ensureAccess($actor, $archive);
        abort_unless(in_array($decision, ['KEEP', 'EXTEND', 'ARCHIVE', 'PROPOSE_DESTRUCTION'], true), 422);
        if ($decision === 'EXTEND' && blank($newDate)) {
            throw ValidationException::withMessages(['retention' => 'Tanggal retensi baru wajib diisi.']);
        }

        DB::transaction(function () use ($actor, $archive, $decision, $reason, $newDate): void {
            ArchiveRetentionDecision::query()->create([
                'digital_archive_id' => $archive->id, 'decision' => $decision,
                'previous_retention_until' => $archive->retention_until, 'new_retention_until' => $newDate,
                'reason' => trim($reason), 'decided_by' => $actor->id, 'decided_at' => now(),
            ]);
            $archive->update([
                'retention_until' => $decision === 'EXTEND' ? $newDate : $archive->retention_until,
                'status' => match ($decision) {
                    'ARCHIVE' => 'ARCHIVED', 'PROPOSE_DESTRUCTION' => 'DESTRUCTION_PROPOSED', default => 'ACTIVE',
                },
            ]);
            $this->activity->handle($actor, 'ARCHIVE_RETENTION_DECIDED', 'Keputusan retensi arsip dicatat.', $archive, after: ['decision' => $decision, 'reason' => $reason, 'new_date' => $newDate]);
        });
    }

    private function createArchive(User $actor, Model $source, int $villageId, array $payload): DigitalArchive
    {
        $existing = DigitalArchive::query()->whereMorphedTo('source', $source)->first();
        if ($existing) {
            return $existing;
        }
        $year = (int) (! empty($payload['document_date']) ? Carbon::parse($payload['document_date'])->format('Y') : now()->format('Y'));
        DB::table('letter_number_sequences')->insertOrIgnore([
            'village_id' => $villageId, 'type' => 'DIGITAL_ARCHIVE', 'year' => $year,
            'current_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sequence = LetterNumberSequence::query()->where('village_id', $villageId)->where('type', 'DIGITAL_ARCHIVE')->where('year', $year)->lockForUpdate()->firstOrFail();
        $next = $sequence->current_number + 1;
        $sequence->update(['current_number' => $next]);

        return DigitalArchive::query()->create([
            'village_id' => $villageId, 'source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(),
            'archive_number' => sprintf('ARS/%d/%06d', $year, $next), 'title' => $payload['title'],
            'category' => $payload['category'], 'classification_code' => $payload['classification_code'] ?? null,
            'description' => $payload['description'] ?? null, 'document_date' => $payload['document_date'] ?? null,
            'retention_until' => $payload['retention_until'] ?? now()->addYears(config('administration.default_retention_years'))->toDateString(),
            'access_level' => $payload['access_level'] ?? 'INTERNAL', 'status' => 'ACTIVE',
            'search_text' => $payload['search_text'] ?? implode(' ', array_filter([$payload['title'], $payload['description'] ?? null])),
            'created_by' => $actor->id,
        ]);
    }

    private function addVersionRecord(User $actor, DigitalArchive $archive, array $file): DigitalArchiveVersion
    {
        if ($archive->versions()->where('checksum', $file['checksum'])->exists()) {
            return $archive->versions()->where('checksum', $file['checksum'])->firstOrFail();
        }
        $archive->versions()->update(['is_current' => false]);

        return DigitalArchiveVersion::query()->create([
            'digital_archive_id' => $archive->id, 'version_number' => ($archive->versions()->max('version_number') ?? 0) + 1,
            'variant_type' => 'ORIGINAL', ...$file, 'is_current' => true, 'uploaded_by' => $actor->id,
        ]);
    }

    private function ensureAccess(User $actor, DigitalArchive $archive): void
    {
        abort_unless($this->scope->allowsVillage($actor, $archive->village_id), 403);
    }
}
