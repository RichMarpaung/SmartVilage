<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\User;
use App\Support\PopulationData;
use App\Support\PopulationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PrintResidentProfileController extends Controller
{
    public function __invoke(string $uid, PopulationScope $scope): Response
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view'), 403);

        $resident = $scope->applyResidents($user, Resident::withTrashed())
            ->with([
                'village.district.regency.province',
                'hamlet',
                'neighborhoodUnit',
                'verifier',
                'familyCard.decileRecords' => fn ($q) => $q->orderByDesc('source_date')->orderByDesc('id'),
                'specialPopulationRecords' => fn ($q) => $q->activeDisability()->orderBy('classification'),
                'healthMeasurements' => function ($query) use ($user): void {
                    $query->latest('measured_at')->latest('id')->limit(5);
                    if (! $user->hasPermission('kesehatan_penduduk.view')) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereColumn('access_village_id', '=', DB::raw('(SELECT village_id FROM residents WHERE residents.id = resident_health_measurements.resident_id)'));
                    }
                },
            ])
            ->where('uid', $uid)
            ->firstOrFail();

        $familyMembers = $resident->family_card_number
            ? Resident::query()
                ->where('village_id', $resident->village_id)
                ->where('family_card_number', $resident->family_card_number)
                ->orderByRaw("
                    CASE family_relationship
                        WHEN 'HEAD' THEN 1
                        WHEN 'HUSBAND' THEN 2
                        WHEN 'WIFE' THEN 3
                        WHEN 'CHILD' THEN 4
                        WHEN 'ADOPTED_CHILD' THEN 5
                        WHEN 'PARENT' THEN 6
                        WHEN 'PARENT_IN_LAW' THEN 7
                        WHEN 'CHILD_IN_LAW' THEN 8
                        WHEN 'GRANDCHILD' THEN 9
                        WHEN 'RELATIVE' THEN 10
                        WHEN 'DOMESTIC_HELPER' THEN 11
                        ELSE 12
                    END, birth_date ASC
                ")
                ->get()
            : collect();

        [$profileCompletion] = PopulationData::profileCompleteness($resident);

        $pdf = Pdf::loadView('residents.print-profile', [
            'resident' => $resident,
            'familyMembers' => $familyMembers,
            'profileCompletion' => $profileCompletion,
            'printedBy' => $user,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true);

        return $pdf->stream("profil-penduduk-{$resident->nik}.pdf");
    }
}
