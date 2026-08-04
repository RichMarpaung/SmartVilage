<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $activeStatuses = ['PENDING', 'PROCESSING', 'REVIEW_REQUIRED', 'CONFIRMED'];
        $versionIds = DB::table('ocr_jobs')
            ->whereIn('status', $activeStatuses)
            ->select('digital_archive_version_id')
            ->groupBy('digital_archive_version_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('digital_archive_version_id');

        foreach ($versionIds as $versionId) {
            $keepId = DB::table('ocr_jobs')
                ->where('digital_archive_version_id', $versionId)
                ->whereIn('status', $activeStatuses)
                ->orderByDesc('id')
                ->value('id');

            DB::table('ocr_jobs')
                ->where('digital_archive_version_id', $versionId)
                ->whereIn('status', $activeStatuses)
                ->where('id', '!=', $keepId)
                ->update([
                    'status' => 'CANCELLED',
                    'error_message' => 'Dibatalkan otomatis karena pekerjaan OCR duplikat.',
                    'finished_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Status historis tidak dikembalikan agar pekerjaan OCR duplikat tidak aktif kembali.
    }
};
