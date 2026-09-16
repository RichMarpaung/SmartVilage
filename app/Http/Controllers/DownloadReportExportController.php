<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\ReportExport;
use App\Support\PopulationExportAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadReportExportController extends Controller
{
    public function __invoke(string $uid, Request $request, RecordUserActivity $activity): StreamedResponse
    {
        $export = ReportExport::query()->where('uid', $uid)->firstOrFail();
        $user = $request->user();
        abort_unless($export->user_id === $user->id && $user->hasPermission('laporan.export'), 403);
        abort_unless($export->status === 'COMPLETED' && $export->expires_at?->isFuture() && $export->disk && $export->path, 404);
        abort_unless(Storage::disk($export->disk)->exists($export->path), 404);
        abort_unless(PopulationExportAccess::allows($user, $export), 403);

        $activity->handle($user, 'REPORT_EXPORT_DOWNLOADED', 'Berkas ekspor laporan diunduh.', $export, after: ['format' => $export->format, 'row_count' => $export->row_count]);

        return Storage::disk($export->disk)->download($export->path, $export->original_name, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
