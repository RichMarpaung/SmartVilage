<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageOfficialBookController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('aparatur_pemerintah_desa.view'), 403);

        $filters = $request->validate([
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:ACTIVE,ENDED'],
        ]);
        $villageId = $user->scope_type === 'village' ? (int) $user->scope_id : (int) ($filters['village_id'] ?? 0);
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);

        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $officials = $scope->apply($user, VillageOfficialAssignment::query(), 'village_official_assignments.village_id')
            ->where('village_id', $villageId)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.trim($search).'%';
                $query->where(fn (Builder $nested) => $nested
                    ->where('official_name', 'like', $term)
                    ->orWhere('position_name', 'like', $term)
                    ->orWhere('niap', 'like', $term)
                    ->orWhere('nip', 'like', $term));
            })
            ->orderBy('started_at')->orderBy('id')->get();
        $activeOfficials = VillageOfficialAssignment::query()->with('position')
            ->where('village_id', $villageId)->where('status', 'ACTIVE')->get();
        $head = $activeOfficials->first(fn ($item) => $item->position?->code === 'kepala_desa');
        $secretary = $activeOfficials->first(fn ($item) => $item->position?->code === 'sekretaris_desa');

        $activity->handle($user, 'VILLAGE_OFFICIAL_BOOK_PRINTED', 'Buku Aparat Pemerintah Desa dicetak.', null, null, [
            'village_id' => $villageId, 'row_count' => $officials->count(),
        ], $villageId);

        return Pdf::loadView('village-officials.print', compact('village', 'officials', 'head', 'secretary'))
            ->setPaper('a4', 'landscape')
            ->stream('buku-aparat-pemerintah-desa-'.str($village->name)->slug().'.pdf');
    }
}
