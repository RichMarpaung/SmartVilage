<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureGroup;
use App\Models\AgricultureHarvest;
use App\Models\AgricultureLand;
use App\Models\User;
use App\Support\AgricultureScope;
use App\Support\SafeCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgricultureReportController extends Controller
{
    public function print(Request $request, AgricultureScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $village, $year, $harvests, $summary] = $this->data($request, $scope);
        $activity->handle($user, 'AGRICULTURE_REPORT_PRINTED', "Laporan pertanian tahun {$year} dicetak.", $village, null, ['year' => $year], $village->id);

        return Pdf::loadView('agriculture.print', compact('village', 'year', 'harvests', 'summary'))
            ->setPaper('a4', 'landscape')
            ->stream("laporan-pertanian-{$year}-".str($village->name)->slug().'.pdf');
    }

    public function download(Request $request, AgricultureScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $village, $year, $harvests] = $this->data($request, $scope);
        $activity->handle($user, 'AGRICULTURE_REPORT_EXPORTED', "Laporan pertanian tahun {$year} diekspor.", $village, null, ['year' => $year], $village->id);

        return response()->streamDownload(function () use ($harvests) {
            $out = fopen('php://output', 'w');
            SafeCsv::write($out, ['Tanggal Panen', 'Lahan', 'Penggarap', 'Komoditas', 'Musim Tanam', 'Jumlah', 'Satuan', 'Mutu', 'Harga Produsen']);
            foreach ($harvests as $row) {
                SafeCsv::write($out, [
                    $row->harvested_at->format('Y-m-d'),
                    $row->cultivation?->land?->name ?? '-',
                    $row->cultivation?->land?->operator?->resident?->full_name ?? '-',
                    $row->cultivation?->commodity?->name ?? '-',
                    $row->cultivation?->season?->name ?? '-',
                    $row->quantity,
                    $row->unit,
                    $row->quality_grade ?: '-',
                    $row->farmgate_price ?? 0,
                ]);
            }
            fclose($out);
        }, "laporan-pertanian-{$year}-".str($village->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request, AgricultureScope $scope): array
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('pertanian.export'), 403);
        $input = $request->validate([
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $village = $scope->villages($user)->findOrFail($input['village_id']);
        $year = (int) $input['year'];

        $harvests = AgricultureHarvest::query()
            ->with([
                'cultivation.land.operator.resident',
                'cultivation.commodity',
                'cultivation.season',
            ])
            ->whereYear('harvested_at', $year)
            ->whereHas('cultivation.land', fn ($q) => $q->where('village_id', $village->id))
            ->orderByDesc('harvested_at')
            ->get();

        $summary = [
            'farmers' => AgricultureFarmer::query()->where('village_id', $village->id)->where('is_active', true)->count(),
            'groups' => AgricultureGroup::query()->where('village_id', $village->id)->count(),
            'land_ha' => round((float) AgricultureLand::query()->where('village_id', $village->id)->sum('area_sqm') / 10000, 2),
            'harvest_total' => (float) $harvests->sum('quantity'),
        ];

        return [$user, $village, $year, $harvests, $summary];
    }
}
