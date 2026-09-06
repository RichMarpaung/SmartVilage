<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegulation;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageRegulationBookController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('peraturan_desa.view'), 403);

        $filters = $request->validate([
            'village_id' => ['nullable', 'integer', 'exists:villages,id'],
            'type' => ['nullable', 'in:'.implode(',', array_keys(VillageRegulation::TYPES))],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $villageId = $user->scope_type === 'village'
            ? (int) $user->scope_id
            : (int) ($filters['village_id'] ?? 0);
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);

        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $regulations = $scope->apply($user, VillageRegulation::query(), 'village_regulations.village_id')
            ->where('village_id', $villageId)
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('regulation_type', $type))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.trim($search).'%';
                $query->where(fn (Builder $nested) => $nested
                    ->where('regulation_number', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('summary', 'like', $term));
            })
            ->orderBy('stipulated_at')
            ->orderBy('id')
            ->get();

        $officials = User::query()
            ->where('scope_type', 'village')
            ->where('scope_id', $villageId)
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('code', ['kepala_desa', 'sekretaris_desa']))
            ->with('roles:id,code')
            ->get();
        $head = $officials->first(fn (User $official) => $official->roles->contains('code', 'kepala_desa'));
        $secretary = $officials->first(fn (User $official) => $official->roles->contains('code', 'sekretaris_desa'));

        $activity->handle($user, 'VILLAGE_REGULATION_BOOK_PRINTED', 'Buku Peraturan di Desa dicetak.', null, null, [
            'village_id' => $villageId,
            'type' => $filters['type'] ?? null,
            'search' => $filters['search'] ?? null,
            'row_count' => $regulations->count(),
        ], $villageId);

        return Pdf::loadView('village-regulations.print', compact('village', 'regulations', 'head', 'secretary'))
            ->setPaper('a4', 'landscape')
            ->stream('buku-peraturan-di-desa-'.str($village->name)->slug().'.pdf');
    }
}
