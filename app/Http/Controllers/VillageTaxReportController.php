<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxpayer;
use App\Support\SensitiveData;
use App\Support\VillageTaxScope;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageTaxReportController extends Controller
{
    public function __invoke(Request $request, string $report, VillageTaxScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('pajak_retribusi.export'), 403);
        abort_unless(in_array($report, ['taxpayers', 'objects'], true), 404);
        $identity = $actor->hasPermission('pajak_retribusi.view_identity');

        if ($report === 'taxpayers') {
            $rows = $scope->apply($actor, VillageTaxpayer::query())->with(['resident', 'familyCard.head', 'umkmBusiness', 'bumdesUnit'])->orderBy('village_id')->orderBy('id')->get();
            $headers = ['Nama', 'Jenis', 'NIK/KK', 'Status'];
            $map = fn (VillageTaxpayer $item) => [$item->displayName(), $item->type, $this->identifier($item, $identity), $item->status];
        } else {
            $rows = $scope->apply($actor, VillageTaxObject::query())->with('classification')->orderBy('village_id')->orderBy('object_number')->get();
            $headers = ['Nomor Objek', 'Nama', 'Klasifikasi', 'Status', 'Latitude', 'Longitude'];
            $map = fn (VillageTaxObject $item) => [$item->object_number, $item->name, $item->classification->name, $item->verification_status, $item->latitude, $item->longitude];
        }
        $activity->handle($actor, 'VILLAGE_TAX_REPORT_EXPORTED', 'Laporan Pajak Desa diekspor.', null, null, ['report' => $report, 'count' => $rows->count()]);

        return response()->streamDownload(function () use ($headers, $rows, $map): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, array_map($this->safeCsv(...), $map($row)));
            }
            fclose($handle);
        }, 'pajak-desa-'.$report.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function identifier(VillageTaxpayer $taxpayer, bool $visible): string
    {
        $value = $taxpayer->resident?->nik ?? $taxpayer->familyCard?->number;

        return $visible ? ($value ?? '-') : SensitiveData::maskIdentifier($value);
    }

    private function safeCsv(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@]/', ltrim($value)) ? "'".$value : $value;
    }
}
