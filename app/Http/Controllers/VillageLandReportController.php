<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageLandReportController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('tanah_di_desa.export'), 403);
        $rows = $scope->apply($actor, VillageLandParcel::query(), 'village_land_parcels.village_id')->with(['rights', 'uses', 'village'])->orderBy('village_id')->orderBy('parcel_number')->get();
        $activity->handle($actor, 'VILLAGE_LAND_REPORT_EXPORTED', 'Laporan Persil diekspor.', null, null, ['count' => $rows->count()]);

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['Desa', 'Nomor Persil', 'Nomor Bidang', 'Luas m2', 'Status', 'Sertifikasi Internal', 'Masalah', 'Penggunaan']);
            foreach ($rows as $p) {
                $values = [$p->village->name, $p->parcel_number, $p->field_number, $p->total_area_sqm, $p->status, $p->certification_status, $p->issue_status, $p->uses->pluck('use_type')->join(', ')];
                fputcsv($h, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', ltrim($v)) ? "'".$v : $v, $values));
            }fclose($h);
        }, 'persil-desa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
