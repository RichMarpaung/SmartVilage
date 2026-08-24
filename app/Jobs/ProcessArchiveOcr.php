<?php

namespace App\Jobs;

use App\Contracts\OcrEngine;
use App\Models\DigitalArchiveVersion;
use App\Models\OcrJob;
use App\Support\OcrMetadataExtractor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessArchiveOcr implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 360;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(public readonly int $ocrJobId) {}

    public function tries(): int
    {
        return config('administration.ocr.max_attempts', 3);
    }

    public function handle(OcrEngine $engine, OcrMetadataExtractor $extractor): void
    {
        $job = OcrJob::query()->with('version.archive')->findOrFail($this->ocrJobId);
        $job->update([
            'status' => 'PROCESSING', 'attempts' => $job->attempts + 1,
            'started_at' => now(), 'error_message' => null,
        ]);
        $version = $job->version;

        try {
            $result = $engine->recognize(Storage::disk($version->disk)->path($version->path), $version->mime_type, $job->languages);
        } catch (Throwable $exception) {
            $this->markFailed($job, $exception);

            throw $exception;
        }

        DB::transaction(function () use ($job, $version, $result, $extractor): void {
            $job->update([
                'status' => 'REVIEW_REQUIRED',
                'raw_text' => $result['text'],
                'confidence' => $result['confidence'],
                'metadata_suggestions' => $extractor->extract($result['text']),
                'finished_at' => now(),
            ]);
            $job->version->archive()->update(['ocr_status' => 'REVIEW_REQUIRED']);

            if ($result['searchable_pdf_path']) {
                $this->storeSearchablePdf($version, $result['searchable_pdf_path']);
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $job = OcrJob::query()->find($this->ocrJobId);
        if ($job) {
            $this->markFailed($job, $exception);
        }
    }

    private function markFailed(OcrJob $job, ?Throwable $exception): void
    {
        $job->update([
            'status' => 'FAILED',
            'error_message' => mb_substr($exception?->getMessage() ?? 'Proses OCR gagal.', 0, 4000),
            'finished_at' => now(),
        ]);
        $job->version?->archive?->update(['ocr_status' => 'FAILED']);
    }

    private function storeSearchablePdf(DigitalArchiveVersion $source, string $temporaryPath): void
    {
        $archive = $source->archive;
        $next = ($archive->versions()->max('version_number') ?? 0) + 1;
        $target = "administration/{$archive->village_id}/archives/{$archive->uid}/searchable-v{$next}.pdf";
        $stream = fopen($temporaryPath, 'rb');
        Storage::disk('local')->put($target, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        $archive->versions()->update(['is_current' => false]);
        DigitalArchiveVersion::query()->create([
            'digital_archive_id' => $archive->id, 'version_number' => $next,
            'variant_type' => 'OCR_SEARCHABLE', 'disk' => 'local', 'path' => $target,
            'original_name' => pathinfo($source->original_name, PATHINFO_FILENAME).'-searchable.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => Storage::disk('local')->size($target),
            'checksum' => hash_file('sha256', Storage::disk('local')->path($target)),
            'is_current' => true, 'uploaded_by' => $source->uploaded_by,
        ]);

        @unlink($temporaryPath);
        @unlink(dirname($temporaryPath).'/result.txt');
        @rmdir(dirname($temporaryPath));
    }
}
