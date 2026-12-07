<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Support\ExecutiveDashboardData;
use App\Support\LocalTime;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintExecutiveSummaryController extends Controller
{
    public function __invoke(Request $request, ExecutiveDashboardData $data, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && ! $user->isCitizen(), 403);

        $villageId = $request->query('village_id') ? (int) $request->query('village_id') : null;
        $districtId = $request->query('district_id') ? (int) $request->query('district_id') : null;

        $summary = $data->data($user, $villageId, $districtId);

        $selectionLabel = 'Seluruh Cakupan Wilayah';
        $village = null;
        if ($villageId) {
            $village = Village::query()->with('district.regency.province')->find($villageId);
            $selectionLabel = $village ? 'Desa '.$village->name : 'Desa ID '.$villageId;
        } elseif ($districtId) {
            $district = District::find($districtId);
            $selectionLabel = $district ? 'Kecamatan '.$district->name : 'Kecamatan ID '.$districtId;
        }

        $now = LocalTime::now();
        $activity->handle($user, 'EXECUTIVE_REPORT_PRINTED', "Laporan Ringkasan Eksekutif ({$selectionLabel}) dicetak.", null, null, [
            'village_id' => $villageId,
            'district_id' => $districtId,
        ], $villageId);

        return Pdf::loadView('reports.executive-summary-pdf', [
            ...$summary,
            'selectionLabel' => $selectionLabel,
            'village' => $village,
            'generatedAt' => $now->translatedFormat('d F Y, H:i').' WITA',
            'periodLabel' => $now->translatedFormat('F Y'),
            'user' => $user,
        ])->setPaper('a4', 'portrait')->stream('ringkasan-eksekutif-'.str($selectionLabel)->slug().'.pdf');
    }
}
