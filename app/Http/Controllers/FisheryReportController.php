<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\FisheryActor;
use App\Models\FisheryCaptureRecord;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryGroup;
use App\Models\User;
use App\Support\FisheryScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FisheryReportController extends Controller
{
    public function print(Request $request, FisheryScope $scope, RecordUserActivity $activity): Response
    {
        [$user,$village,$year,$capture,$culture,$summary] = $this->data($request, $scope);
        $activity->handle($user, 'FISHERY_REPORT_PRINTED', "Laporan perikanan tahun {$year} dicetak.", $village, null, ['year' => $year], $village->id);

        return Pdf::loadView('fishery.print', compact('village', 'year', 'capture', 'culture', 'summary'))->setPaper('a4', 'landscape')->stream("laporan-perikanan-{$year}-".str($village->name)->slug().'.pdf');
    }

    public function download(Request $request, FisheryScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user,$village,$year,$capture,$culture] = $this->data($request, $scope);
        $activity->handle($user, 'FISHERY_REPORT_EXPORTED', "Laporan perikanan tahun {$year} diekspor.", $village, null, ['year' => $year], $village->id);

        return response()->streamDownload(function () use ($capture, $culture) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Jenis Produksi', 'Tanggal', 'Jenis Ikan', 'Jumlah (kg)']);
            foreach ($capture as $row) {
                fputcsv($out, ['Tangkap', $row->trip->arrived_at->format('Y-m-d'), $row->species->name, $row->quantity_kg]);
            }foreach ($culture as $row) {
                fputcsv($out, ['Budidaya', $row->harvested_at->format('Y-m-d'), $row->cycle->species->name, $row->quantity_kg]);
            }fclose($out);
        }, "laporan-perikanan-{$year}-".str($village->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request, FisheryScope $scope): array
    {
        /** @var User $user */ $user = $request->user();
        abort_unless($user?->hasPermission('perikanan.export'), 403);
        $input = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'year' => ['required', 'integer', 'between:2000,2100']]);
        $village = $scope->villages($user)->findOrFail($input['village_id']);
        $year = (int) $input['year'];
        $capture = FisheryCaptureRecord::with(['trip', 'species'])->whereHas('trip', fn ($q) => $q->where('village_id', $village->id)->where('status', 'VERIFIED')->whereYear('arrived_at', $year))->get();
        $culture = FisheryCultureHarvest::with(['cycle.species'])->where('status', 'VERIFIED')->whereYear('harvested_at', $year)->whereHas('cycle', fn ($q) => $q->where('village_id', $village->id))->get();
        $summary = ['actors' => FisheryActor::where('village_id', $village->id)->where('is_active', true)->count(), 'groups' => FisheryGroup::where('village_id', $village->id)->count(), 'capture' => (float) $capture->sum('quantity_kg'), 'culture' => (float) $culture->sum('quantity_kg')];

        return [$user, $village, $year, $capture, $culture, $summary];
    }
}
