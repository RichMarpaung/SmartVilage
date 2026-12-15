<?php

namespace App\Actions;

use App\Models\AssetCategory;
use App\Models\AssetHistory;
use App\Models\AssetLocation;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageOfficialAssignment;
use App\Support\FinanceScope;
use Illuminate\Support\Facades\DB;

class ManageVillageAsset
{
    private const AUDIT_FIELDS = [
        'asset_category_id', 'asset_location_id', 'responsible_official_assignment_id', 'responsible_user_id',
        'village_finance_transaction_id', 'inventory_number', 'name', 'brand', 'model', 'serial_number',
        'acquired_at', 'acquisition_source', 'acquisition_source_detail', 'acquisition_value', 'useful_life_years', 'residual_value',
        'ownership_status', 'condition', 'status', 'disposed_at', 'disposal_method', 'disposal_notes',
        'specification', 'notes',
    ];

    public function __construct(
        private readonly FinanceScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function create(User $actor, array $payload): VillageAsset
    {
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        $this->authorize($actor, $villageId);
        $this->validateReferences($payload, $villageId);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageAsset {
            $category = AssetCategory::query()->where('is_active', true)->findOrFail($payload['asset_category_id']);
            $year = (int) now()->year;
            DB::table('asset_number_sequences')->insertOrIgnore([
                'village_id' => $villageId, 'asset_category_id' => $category->id, 'year' => $year,
                'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $sequence = DB::table('asset_number_sequences')
                ->where('village_id', $villageId)->where('asset_category_id', $category->id)->where('year', $year)
                ->lockForUpdate()->firstOrFail();
            $next = ((int) $sequence->last_number) + 1;
            DB::table('asset_number_sequences')->where('id', $sequence->id)->update(['last_number' => $next, 'updated_at' => now()]);
            $villageCode = Village::query()->whereKey($villageId)->value('code') ?: (string) $villageId;
            $inventoryNumber = sprintf('AS-%s-%s-%d-%05d', $villageCode, $category->code, $year, $next);

            $asset = VillageAsset::query()->create([
                ...$payload, 'village_id' => $villageId, 'inventory_number' => $inventoryNumber,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $after = $this->snapshot($asset);
            $this->history($actor, $asset, 'CREATED', null, $after, 'Aset dicatat dalam register.');
            $this->activity->handle($actor, 'VILLAGE_ASSET_CREATED', 'Aset desa ditambahkan ke register.', $asset, null, $after, $villageId);

            return $asset->load(['category', 'location', 'responsibleOfficial.position', 'responsibleUser']);
        });
    }

    public function update(User $actor, VillageAsset $asset, array $payload): VillageAsset
    {
        $this->authorize($actor, (int) $asset->village_id);
        abort_unless((int) ($payload['village_id'] ?? $asset->village_id) === (int) $asset->village_id, 403);
        abort_unless((int) ($payload['asset_category_id'] ?? $asset->asset_category_id) === (int) $asset->asset_category_id, 422, 'Kategori aset tidak dapat diubah setelah nomor inventaris diterbitkan.');
        $this->validateReferences($payload, (int) $asset->village_id);
        unset($payload['village_id'], $payload['asset_category_id']);

        return DB::transaction(function () use ($actor, $asset, $payload): VillageAsset {
            $before = $this->snapshot($asset);
            $asset->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $asset->fresh();
            $after = $this->snapshot($fresh);
            $this->history($actor, $fresh, 'UPDATED', $before, $after, 'Data aset diperbarui.');
            $this->activity->handle($actor, 'VILLAGE_ASSET_UPDATED', 'Data aset desa diperbarui.', $fresh, $before, $after, (int) $fresh->village_id);

            return $fresh->load(['category', 'location', 'responsibleOfficial.position', 'responsibleUser']);
        });
    }

    public function dispose(User $actor, VillageAsset $asset, array $payload): VillageAsset
    {
        $this->authorize($actor, (int) $asset->village_id);
        abort_unless($asset->status === 'ACTIVE', 422, 'Hanya aset berstatus Aktif yang dapat dipindahtangankan atau dihapuskan.');

        return DB::transaction(function () use ($actor, $asset, $payload): VillageAsset {
            $before = $this->snapshot($asset);
            $newStatus = $payload['disposal_method'] === 'GRANT' ? 'TRANSFERRED' : 'WRITTEN_OFF';
            $asset->update([
                'status' => $newStatus,
                'disposed_at' => $payload['disposed_at'],
                'disposal_method' => $payload['disposal_method'],
                'disposal_notes' => $payload['disposal_notes'],
                'updated_by' => $actor->id,
            ]);
            $fresh = $asset->fresh();
            $after = $this->snapshot($fresh);
            $methodLabel = VillageAsset::DISPOSAL_METHODS[$payload['disposal_method']] ?? $payload['disposal_method'];
            $this->history($actor, $fresh, 'DISPOSED', $before, $after, "Aset {$methodLabel}: {$payload['disposal_notes']}");
            $this->activity->handle($actor, 'VILLAGE_ASSET_DISPOSED', "Aset {$fresh->inventory_number} diproses ({$methodLabel}).", $fresh, $before, $after, (int) $fresh->village_id);

            return $fresh->load(['category', 'location', 'responsibleOfficial.position', 'responsibleUser']);
        });
    }

    public function createLocation(User $actor, int $villageId, array $payload): AssetLocation
    {
        $this->authorize($actor, $villageId);

        return DB::transaction(function () use ($actor, $villageId, $payload): AssetLocation {
            $location = AssetLocation::query()->create([
                ...$payload, 'village_id' => $villageId, 'is_active' => true,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->activity->handle($actor, 'ASSET_LOCATION_CREATED', 'Lokasi aset ditambahkan.', $location, null, $location->only(['code', 'name', 'description']), $villageId);

            return $location;
        });
    }

    private function validateReferences(array $payload, int $villageId): void
    {
        AssetCategory::query()->where('is_active', true)->findOrFail($payload['asset_category_id']);
        AssetLocation::query()->where('village_id', $villageId)->where('is_active', true)->findOrFail($payload['asset_location_id']);
        if (! empty($payload['responsible_official_assignment_id'])) {
            VillageOfficialAssignment::query()->where('village_id', $villageId)->where('status', 'ACTIVE')->findOrFail($payload['responsible_official_assignment_id']);
        }
        if (! empty($payload['responsible_user_id'])) {
            User::query()->where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->where('code', '!=', 'masyarakat'))
                ->findOrFail($payload['responsible_user_id']);
        }
        if (! empty($payload['village_finance_transaction_id'])) {
            VillageFinanceTransaction::query()->where('village_id', $villageId)->where('transaction_type', 'EXPENSE')->where('status', 'POSTED')->findOrFail($payload['village_finance_transaction_id']);
        }
    }

    private function authorize(User $actor, int $villageId): void
    {
        abort_unless($actor->hasPermission('aset_desa.manage') && $this->scope->allowsVillage($actor, $villageId), 403);
    }

    private function snapshot(VillageAsset $asset): array
    {
        return $asset->only(self::AUDIT_FIELDS);
    }

    private function history(User $actor, VillageAsset $asset, string $event, ?array $before, ?array $after, string $notes): void
    {
        AssetHistory::query()->create([
            'village_asset_id' => $asset->id, 'village_id' => $asset->village_id, 'actor_id' => $actor->id,
            'event' => $event, 'before_payload' => $before, 'after_payload' => $after, 'notes' => $notes, 'occurred_at' => now(),
        ]);
    }
}
