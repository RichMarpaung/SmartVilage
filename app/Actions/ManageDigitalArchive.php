<?php

namespace App\Actions;

use App\Jobs\ProcessArchiveOcr;
use App\Models\ArchiveFolder;
use App\Models\ArchiveRetentionDecision;
use App\Models\DigitalArchive;
use App\Models\DigitalArchiveLink;
use App\Models\DigitalArchiveVersion;
use App\Models\IncomingLetter;
use App\Models\LetterNumberSequence;
use App\Models\OcrJob;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\VillageDocument;
use App\Support\AdministrationScope;
use App\Support\ArchiveAccess;
use App\Support\VillageLetterPresentation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageDigitalArchive
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageArchiveFolders $folders,
        private readonly ArchiveAccess $access,
    ) {}

    public function createStandalone(User $actor, array $payload, array $file): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.upload'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->ensureAllowedAccessLevel($actor, $payload['access_level'] ?? 'INTERNAL');

        return DB::transaction(function () use ($actor, $payload, $file, $villageId): DigitalArchive {
            $document = VillageDocument::query()->create([
                'village_id' => $villageId, 'document_type' => $payload['category'],
                'document_number' => $payload['document_number'] ?? null, 'title' => $payload['title'],
                'document_date' => $payload['document_date'] ?? null, 'status' => 'ACTIVE', 'created_by' => $actor->id,
            ]);
            $archive = $this->createArchive($actor, $document, $villageId, $payload);
            $document->update(['digital_archive_id' => $archive->id]);
            $this->addVersionRecord($actor, $archive, $file);
            $this->linkSource($archive, $document, 'MAIN_DOCUMENT');
            $this->activity->handle($actor, 'DIGITAL_ARCHIVE_CREATED', 'Arsip digital dibuat.', $archive);

            return $archive->fresh('versions');
        });
    }

    /**
     * Store an existing module file in the central archive without making the
     * archive depend on the source module's storage path.
     */
    public function archiveSourceFile(
        User $actor,
        Model $source,
        int $villageId,
        array $payload,
        array $file,
        string $fileRole = 'MAIN_DOCUMENT',
    ): DigitalArchive {
        abort_unless($actor->hasPermission('arsip_digital.upload'), 403);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->ensureAllowedAccessLevel($actor, $payload['access_level'] ?? 'INTERNAL');

        return DB::transaction(function () use ($actor, $source, $villageId, $payload, $file, $fileRole): DigitalArchive {
            $archive = $this->createArchive($actor, $source, $villageId, $payload);
            $version = $this->addVersionRecord($actor, $archive, $file);
            $this->linkSource($archive, $source, $fileRole, $file['original_name'] ?? null);

            if ($version->wasRecentlyCreated) {
                $this->activity->handle(
                    $actor,
                    'MODULE_FILE_ARCHIVED',
                    'File dari modul aplikasi disimpan ke arsip digital.',
                    $archive,
                    after: ['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(), 'version_uid' => $version->uid],
                );
            }

            return $archive->fresh(['folder', 'versions', 'links']);
        });
    }

    public function archiveIncomingLetter(User $actor, IncomingLetter $letter, ?int $folderId = null): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);
        abort_unless($this->scope->allowsVillage($actor, $letter->village_id), 403);
        $this->ensureAllowedAccessLevel($actor, $this->letterAccessLevel($letter->security_level));

        return DB::transaction(function () use ($actor, $letter, $folderId): DigitalArchive {
            $archive = $this->createArchive($actor, $letter, $letter->village_id, [
                'title' => $letter->subject, 'category' => 'INCOMING_LETTER',
                'classification_code' => $letter->classification_code, 'description' => $letter->summary,
                'document_date' => $letter->letter_date, 'search_text' => implode(' ', array_filter([$letter->agenda_number, $letter->letter_number, $letter->sender_name, $letter->subject, $letter->summary])),
                'archive_folder_id' => $folderId,
                'access_level' => $this->letterAccessLevel($letter->security_level),
            ]);
            $this->linkSource($archive, $letter, 'MAIN_DOCUMENT');
            foreach ($letter->attachments->values() as $index => $attachment) {
                if ($index === 0) {
                    $this->addVersionRecord($actor, $archive, $attachment->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));

                    continue;
                }
                $attachmentArchive = $this->createArchive($actor, $attachment, $letter->village_id, [
                    'title' => $letter->subject.' — '.$attachment->original_name,
                    'category' => 'INCOMING_LETTER',
                    'classification_code' => $letter->classification_code,
                    'description' => 'Lampiran surat masuk '.$letter->letter_number,
                    'document_date' => $letter->letter_date,
                    'archive_folder_id' => $archive->archive_folder_id,
                ]);
                $this->linkSource($attachmentArchive, $letter, 'ATTACHMENT', $attachment->original_name);
                $this->linkSource($attachmentArchive, $attachment, 'SOURCE_FILE');
                $this->addVersionRecord($actor, $attachmentArchive, $attachment->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));
            }

            return $archive;
        });
    }

    public function archiveOutgoingLetter(User $actor, OutgoingLetter $letter, ?int $folderId = null): DigitalArchive
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);
        abort_unless($this->scope->allowsVillage($actor, $letter->village_id), 403);
        $this->ensureAllowedAccessLevel($actor, $this->letterAccessLevel($letter->security_level));

        return DB::transaction(function () use ($actor, $letter, $folderId): DigitalArchive {
            $letter->loadMissing(['village.district.regency', 'signer', 'versions']);
            $archive = $this->createArchive($actor, $letter, $letter->village_id, [
                'title' => $letter->subject, 'category' => 'OUTGOING_LETTER',
                'classification_code' => $letter->classification_code, 'description' => 'Surat kepada '.$letter->recipient_name,
                'document_date' => $letter->letter_date, 'search_text' => implode(' ', array_filter([$letter->letter_number, $letter->recipient_name, $letter->recipient_institution, $letter->subject, $letter->body])),
                'archive_folder_id' => $folderId,
                'access_level' => $this->letterAccessLevel($letter->security_level),
            ]);
            foreach ($letter->versions as $version) {
                $this->addVersionRecord($actor, $archive, $version->only(['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum']));
            }
            $this->addGeneratedVersionRecord(
                $actor,
                $archive,
                Pdf::loadView('outgoing-letters.print', ['letter' => $letter, 'presentation' => app(VillageLetterPresentation::class)->for($letter)])->setPaper('a4')->output(),
                'surat-keluar-'.$letter->uid.'.pdf',
                'FINAL_DOCUMENT',
            );
            $this->linkSource($archive, $letter, 'FINAL_DOCUMENT');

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
            if ($version->wasRecentlyCreated) {
                $this->activity->handle($actor, 'DIGITAL_ARCHIVE_VERSION_ADDED', 'Versi baru arsip digital ditambahkan.', $archive, after: ['version_uid' => $version->uid]);
            }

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
            $confirmedTexts = OcrJob::query()
                ->whereHas('version', fn ($query) => $query->where('digital_archive_id', $archive->id))
                ->where('status', 'CONFIRMED')->whereKeyNot($job->id)->pluck('corrected_text')
                ->push(trim($correctedText));
            $archive->update([
                'ocr_status' => 'CONFIRMED',
                'search_text' => trim($confirmedTexts->prepend($archive->base_search_text)->filter()->implode("\n")),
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
            if (! empty($payload['archive_folder_id']) && $existing->archive_folder_id !== (int) $payload['archive_folder_id']) {
                $folder = $this->resolveFolder($villageId, $payload);
                $existing->update(['archive_folder_id' => $folder->id]);
            }

            return $existing;
        }
        $folder = $this->resolveFolder($villageId, $payload);
        $year = (int) (! empty($payload['document_date']) ? Carbon::parse($payload['document_date'])->format('Y') : now()->format('Y'));
        DB::table('letter_number_sequences')->insertOrIgnore([
            'village_id' => $villageId, 'type' => 'DIGITAL_ARCHIVE', 'year' => $year,
            'current_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sequence = LetterNumberSequence::query()->where('village_id', $villageId)->where('type', 'DIGITAL_ARCHIVE')->where('year', $year)->lockForUpdate()->firstOrFail();
        $next = $sequence->current_number + 1;
        $sequence->update(['current_number' => $next]);

        $baseSearchText = $payload['search_text'] ?? implode(' ', array_filter([$payload['title'], $payload['description'] ?? null]));

        return DigitalArchive::query()->create([
            'village_id' => $villageId, 'archive_folder_id' => $folder->id,
            'source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(),
            'archive_number' => sprintf('ARS/%d/%06d', $year, $next), 'title' => $payload['title'],
            'category' => $payload['category'], 'classification_code' => $payload['classification_code'] ?? null,
            'description' => $payload['description'] ?? null, 'document_date' => $payload['document_date'] ?? null,
            'retention_until' => $payload['retention_until'] ?? now()->addYears(config('administration.default_retention_years'))->toDateString(),
            'access_level' => $payload['access_level'] ?? 'INTERNAL', 'status' => 'ACTIVE',
            'search_text' => $baseSearchText, 'base_search_text' => $baseSearchText,
            'created_by' => $actor->id,
        ]);
    }

    private function addVersionRecord(User $actor, DigitalArchive $archive, array $file): DigitalArchiveVersion
    {
        if ($archive->versions()->where('checksum', $file['checksum'])->exists()) {
            return $archive->versions()->where('checksum', $file['checksum'])->firstOrFail();
        }
        abort_unless(Storage::disk($file['disk'])->exists($file['path']), 422, 'File sumber arsip tidak ditemukan.');
        $extension = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
        $extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) ? '.'.$extension : '';
        $target = "administration/{$archive->village_id}/archives/{$archive->uid}/".Str::ulid().$extension;
        $stream = Storage::disk($file['disk'])->readStream($file['path']);
        abort_unless(is_resource($stream), 422, 'File sumber arsip tidak dapat dibaca.');

        try {
            Storage::disk('local')->put($target, $stream);
        } finally {
            fclose($stream);
        }

        try {
            $archive->versions()->update(['is_current' => false]);

            return DigitalArchiveVersion::query()->create([
                'digital_archive_id' => $archive->id,
                'version_number' => ($archive->versions()->max('version_number') ?? 0) + 1,
                'variant_type' => 'ORIGINAL', 'disk' => 'local', 'path' => $target,
                'original_name' => $file['original_name'], 'mime_type' => $file['mime_type'],
                'size_bytes' => Storage::disk('local')->size($target),
                'checksum' => $file['checksum'], 'is_current' => true, 'uploaded_by' => $actor->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($target);
            throw $exception;
        }
    }

    private function addGeneratedVersionRecord(User $actor, DigitalArchive $archive, string $contents, string $name, string $variant): DigitalArchiveVersion
    {
        $checksum = hash('sha256', $contents);
        $existing = $archive->versions()->where('checksum', $checksum)->first();
        if ($existing) {
            return $existing;
        }
        $target = "administration/{$archive->village_id}/archives/{$archive->uid}/".Str::ulid().'.pdf';
        Storage::disk('local')->put($target, $contents);

        try {
            $archive->versions()->update(['is_current' => false]);

            return DigitalArchiveVersion::query()->create([
                'digital_archive_id' => $archive->id,
                'version_number' => ($archive->versions()->max('version_number') ?? 0) + 1,
                'variant_type' => $variant, 'disk' => 'local', 'path' => $target,
                'original_name' => $name, 'mime_type' => 'application/pdf',
                'size_bytes' => strlen($contents), 'checksum' => $checksum,
                'is_current' => true, 'uploaded_by' => $actor->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($target);
            throw $exception;
        }
    }

    private function resolveFolder(int $villageId, array $payload): ArchiveFolder
    {
        if (! empty($payload['archive_folder_id'])) {
            return ArchiveFolder::query()->where('village_id', $villageId)->findOrFail((int) $payload['archive_folder_id']);
        }

        return $this->folders->defaultFolder($villageId, $payload['category']);
    }

    private function linkSource(DigitalArchive $archive, Model $source, string $role, ?string $label = null): DigitalArchiveLink
    {
        return DigitalArchiveLink::query()->firstOrCreate([
            'digital_archive_id' => $archive->id,
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
            'file_role' => $role,
        ], ['label' => $label]);
    }

    private function ensureAccess(User $actor, DigitalArchive $archive): void
    {
        abort_unless($this->scope->allowsVillage($actor, $archive->village_id), 403);
        abort_unless($this->access->allows($actor, $archive), 403);
    }

    private function ensureAllowedAccessLevel(User $actor, string $level): void
    {
        abort_unless(in_array($level, $this->access->allowedLevels($actor), true), 403);
    }

    private function letterAccessLevel(string $securityLevel): string
    {
        return match ($securityLevel) {
            'RESTRICTED' => 'RESTRICTED',
            'CONFIDENTIAL' => 'CONFIDENTIAL',
            default => 'INTERNAL',
        };
    }
}
