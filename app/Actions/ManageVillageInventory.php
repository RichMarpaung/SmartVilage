<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageInventory;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageInventory
{
    private const REGISTER_FIELDS = [
        'item_type', 'self_funded_qty', 'government_aid_qty', 'province_aid_qty',
        'regency_aid_qty', 'donation_qty', 'beginning_good_qty',
        'beginning_damaged_qty', 'disposed_damaged_qty', 'disposed_sold_qty',
        'disposed_donated_qty', 'disposed_at', 'ending_good_qty',
        'ending_damaged_qty', 'notes',
    ];

    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function create(User $actor, array $payload): VillageInventory
    {
        abort_unless($actor->hasPermission('inventaris_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageInventory {
            $inventory = VillageInventory::query()->create([
                ...$payload, 'village_id' => $villageId,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->activity->handle(
                $actor, 'VILLAGE_INVENTORY_CREATED',
                'Register inventaris dan kekayaan desa ditambahkan.',
                $inventory, null, $inventory->only(self::REGISTER_FIELDS),
            );

            return $inventory;
        });
    }

    public function update(User $actor, VillageInventory $inventory, array $payload): VillageInventory
    {
        abort_unless(
            $actor->hasPermission('inventaris_desa.manage')
            && $this->scope->allowsVillage($actor, (int) $inventory->village_id),
            403,
        );
        abort_unless((int) ($payload['village_id'] ?? $inventory->village_id) === (int) $inventory->village_id, 403);
        unset($payload['village_id']);

        return DB::transaction(function () use ($actor, $inventory, $payload): VillageInventory {
            $before = $inventory->only(self::REGISTER_FIELDS);
            $inventory->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $inventory->fresh();
            $this->activity->handle(
                $actor, 'VILLAGE_INVENTORY_UPDATED',
                'Register inventaris dan kekayaan desa diperbarui.',
                $fresh, $before, $fresh->only(self::REGISTER_FIELDS),
            );

            return $fresh;
        });
    }
}
