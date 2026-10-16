<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Support\FinanceScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PrintVillageAssetRegisterController extends Controller
{
    public function __invoke(Request $request, FinanceScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('aset_desa.export'), 403);
        $filters = $request->validate([
            'village_id' => ['nullable', 'integer', 'exists:villages,id'], 'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'integer', 'exists:asset_categories,id'],
            'condition' => ['nullable', Rule::in(array_keys(VillageAsset::CONDITIONS))],
            'status' => ['nullable', Rule::in(array_keys(VillageAsset::STATUSES))],
        ]);
        $villageId = $user->scope_type === 'village' ? (int) $user->scope_id : (int) ($filters['village_id'] ?? 0);
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);
        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $assets = $scope->apply($user, VillageAsset::query(), 'village_assets.village_id')->with(['category', 'location', 'responsibleOfficial', 'responsibleUser'])
            ->where('village_id', $villageId)
            ->when($filters['search'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $n) => $n->where('inventory_number', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")->orWhere('serial_number', 'like', "%{$term}%")))
            ->when($filters['category'] ?? null, fn (Builder $q, $value) => $q->where('asset_category_id', $value))
            ->when($filters['condition'] ?? null, fn (Builder $q, $value) => $q->where('condition', $value))
            ->when($filters['status'] ?? null, fn (Builder $q, $value) => $q->where('status', $value))
            ->orderBy('inventory_number')->get();
        $activity->handle($user, 'VILLAGE_ASSET_REGISTER_PRINTED', 'Register aset desa dicetak.', null, null, ['village_id' => $villageId, 'row_count' => $assets->count(), 'filters' => $filters], $villageId);

        return Pdf::loadView('village-assets.print', compact('village', 'assets'))->setPaper('a4', 'landscape')->stream('register-aset-desa-'.str($village->name)->slug().'.pdf');
    }
}
