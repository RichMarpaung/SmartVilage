<?php

namespace App\Jobs;

use App\Models\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredReportExports implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(): void
    {
        ReportExport::query()->where('expires_at', '<=', now())->where('status', '!=', 'EXPIRED')->chunkById(100, function ($exports): void {
            foreach ($exports as $export) {
                if ($export->disk && $export->path) {
                    Storage::disk($export->disk)->delete($export->path);
                }
                $export->update(['status' => 'EXPIRED', 'path' => null, 'checksum' => null, 'size_bytes' => null]);
            }
        });
    }
}
