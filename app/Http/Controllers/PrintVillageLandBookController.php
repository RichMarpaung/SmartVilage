<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageLandBookController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */ $user = $request->user();
        abort_unless($user?->hasPermission('tanah_di_desa.view'), 403);
        $filters = $request->validate(['village_id' => ['nullable', 'integer', 'exists:villages,id'], 'search' => ['nullable', 'string', 'max:255']]);
        $villageId = $user->scope_type === 'village' ? (int) $user->scope_id : (int) ($filters['village_id'] ?? 0);
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);
        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $lands = $scope->apply($user, VillageLandParcel::query(), 'village_land_parcels.village_id')->with(['rights', 'uses'])->where('village_id', $villageId)
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $n) => $n->where('owner_name', 'like', '%'.trim($search).'%')->orWhere('mutation_notes', 'like', '%'.trim($search).'%')))->orderBy('owner_name')->orderBy('id')->get();
        $officials = VillageOfficialAssignment::with('position')->where('village_id', $villageId)->where('status', 'ACTIVE')->get();
        $head = $officials->first(fn ($item) => $item->position?->code === 'kepala_desa');
        $secretary = $officials->first(fn ($item) => $item->position?->code === 'sekretaris_desa');
        $activity->handle($user, 'VILLAGE_LAND_BOOK_PRINTED', 'Buku Tanah di Desa dicetak.', null, null, ['village_id' => $villageId, 'row_count' => $lands->count()], $villageId);

        return Pdf::loadView('village-lands.print', compact('village', 'lands', 'head', 'secretary'))->setPaper('a4', 'landscape')->stream('buku-tanah-di-desa-'.str($village->name)->slug().'.pdf');
    }
}
