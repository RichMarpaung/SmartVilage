<?php

namespace App\Http\Controllers;

use App\Models\FamilyCard;
use App\Models\User;
use App\Support\PopulationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PrintFamilyProfileController extends Controller
{
    public function __invoke(string $uid, PopulationScope $scope): Response
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view'), 403);

        $query = FamilyCard::query()->where('uid', $uid);
        $card = $scope->applyFamilyCards($user, $query)
            ->with([
                'village.district.regency.province',
                'hamlet',
                'neighborhoodUnit',
                'head',
                'members' => fn ($q) => $q->orderByRaw("
                    CASE family_relationship
                        WHEN 'HEAD' THEN 1
                        WHEN 'HUSBAND' THEN 2
                        WHEN 'WIFE' THEN 3
                        WHEN 'CHILD' THEN 4
                        WHEN 'PARENT' THEN 5
                        WHEN 'IN_LAW' THEN 6
                        WHEN 'GRANDCHILD' THEN 7
                        WHEN 'PARENT_IN_LAW' THEN 8
                        WHEN 'OTHER_FAMILY' THEN 9
                        WHEN 'MAID' THEN 10
                        ELSE 11
                    END, birth_date ASC
                "),
                'locations' => fn ($q) => $q->where('is_current', true)->limit(1),
                'latestSocioeconomicProfile',
                'latestPlanningRecord',
                'latestResilienceRecord',
                'decileRecords' => fn ($q) => $q->latest('recorded_at')->limit(1),
            ])
            ->firstOrFail();

        $relationshipOptions = [
            'HEAD' => 'Kepala Keluarga', 'HUSBAND' => 'Suami', 'WIFE' => 'Istri',
            'CHILD' => 'Anak Kandung', 'ADOPTED_CHILD' => 'Anak Angkat', 'DOMESTIC_HELPER' => 'Pembantu', 'CHILD_IN_LAW' => 'Menantu', 'GRANDCHILD' => 'Cucu',
            'PARENT' => 'Orang Tua', 'PARENT_IN_LAW' => 'Mertua', 'RELATIVE' => 'Famili Lain',
            'OTHER' => 'Lainnya',
        ];

        $pdf = Pdf::loadView('family-cards.print-profile', compact('card', 'relationshipOptions'))
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', true);

        return $pdf->stream("virtual-kk-{$card->number}.pdf");
    }
}
