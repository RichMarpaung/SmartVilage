<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageCashLandBookController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('tanah_kas_desa.view'), 403);
        $filters = $request->validate(['village_id' => ['nullable', 'integer', 'exists:villages,id'], 'search' => ['nullable', 'string', 'max:255']]);
        $villageId = $user->scope_type === 'village' ? (int) $user->scope_id : (int) ($filters['village_id'] ?? 0);
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);

        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $lands = $scope->apply($user, VillageCashLand::query(), 'village_cash_lands.village_id')->with('hamlet')->where('village_id', $villageId)
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.trim($search).'%';
                $query->where(fn (Builder $nested) => $nested->where('document_number', 'like', $term)->orWhere('location_detail', 'like', $term)->orWhere('origin_detail', 'like', $term)->orWhere('mutation_notes', 'like', $term));
            })->orderBy('location_detail')->orderBy('id')->get();
        $officials = VillageOfficialAssignment::query()->with('position')->where('village_id', $villageId)->where('status', 'ACTIVE')->get();
        $head = $officials->first(fn ($item) => $item->position?->code === 'kepala_desa');
        $secretary = $officials->first(fn ($item) => $item->position?->code === 'sekretaris_desa');

        $activity->handle($user, 'VILLAGE_CASH_LAND_BOOK_PRINTED', 'Buku Tanah Kas Desa dicetak.', null, null, ['village_id' => $villageId, 'search' => $filters['search'] ?? null, 'row_count' => $lands->count()], $villageId);

        return Pdf::loadView('village-cash-lands.print', compact('village', 'lands', 'head', 'secretary'))->setPaper('a4', 'landscape')->stream('buku-tanah-kas-desa-'.str($village->name)->slug().'.pdf');
    }
}
