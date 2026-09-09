<?php

namespace App\Actions;

use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageCashLand
{
    private const AUDIT_FIELDS = [
        'village_id', 'origin_type', 'origin_detail', 'document_type', 'document_number',
        'area_sqm', 'land_class', 'land_right_type', 'village_purchase_sqm', 'government_aid_sqm',
        'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm', 'acquired_at',
        'rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm',
        'boundary_marked_sqm', 'boundary_unmarked_sqm', 'name_board_present_sqm',
        'name_board_absent_sqm', 'hamlet_id', 'location_detail', 'land_use',
        'land_use_other', 'mutation_notes', 'notes',
    ];

    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload): VillageCashLand
    {
        abort_unless($actor->hasPermission('tanah_kas_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->ensureHamletBelongsToVillage($payload['hamlet_id'] ?? null, $villageId);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageCashLand {
            $villageName = Village::query()->whereKey($villageId)->value('name');
            $parcel = VillageLandParcel::query()->create([
                'village_id' => $villageId, 'owner_type' => 'VILLAGE_GOVERNMENT',
                'owner_name' => 'Pemerintah Desa '.$villageName, 'total_area_sqm' => $payload['area_sqm'],
                'mutation_notes' => $payload['mutation_notes'] ?? null, 'notes' => $payload['notes'] ?? null,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->syncAllocations($parcel, $payload);
            $land = VillageCashLand::query()->create([
                ...$payload, 'village_id' => $villageId, 'village_land_parcel_id' => $parcel->id,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->activity->handle($actor, 'VILLAGE_CASH_LAND_CREATED', 'Register Tanah Kas Desa ditambahkan.', $land, null, $land->only(self::AUDIT_FIELDS), $villageId);

            return $land;
        });
    }

    public function update(User $actor, VillageCashLand $land, array $payload): VillageCashLand
    {
        abort_unless($actor->hasPermission('tanah_kas_desa.manage') && $this->scope->allowsVillage($actor, (int) $land->village_id), 403);
        abort_unless((int) ($payload['village_id'] ?? $land->village_id) === (int) $land->village_id, 403);
        unset($payload['village_id']);
        $this->ensureHamletBelongsToVillage($payload['hamlet_id'] ?? null, (int) $land->village_id);

        return DB::transaction(function () use ($actor, $land, $payload): VillageCashLand {
            $before = $land->only(self::AUDIT_FIELDS);
            $land->update([...$payload, 'updated_by' => $actor->id]);
            $parcel = $land->landParcel;
            if ($parcel) {
                $parcel->update(['total_area_sqm' => $payload['area_sqm'], 'mutation_notes' => $payload['mutation_notes'] ?? null, 'notes' => $payload['notes'] ?? null, 'updated_by' => $actor->id]);
                $this->syncAllocations($parcel, $payload);
            }
            $fresh = $land->fresh();
            $this->activity->handle($actor, 'VILLAGE_CASH_LAND_UPDATED', 'Register Tanah Kas Desa diperbarui.', $fresh, $before, $fresh->only(self::AUDIT_FIELDS), (int) $fresh->village_id);

            return $fresh;
        });
    }

    private function syncAllocations(VillageLandParcel $parcel, array $payload): void
    {
        $parcel->rights()->delete();
        $parcel->rights()->create(['right_type' => $payload['land_right_type'], 'area_sqm' => $payload['area_sqm']]);
        $parcel->uses()->delete();
        $mapped = [];
        foreach ([
            ['RICE_FIELD', $payload['rice_field_sqm']], ['DRY_FIELD', $payload['dry_field_sqm']],
            ['PLANTATION', $payload['garden_sqm']], ['LIVESTOCK_FISHERY', $payload['pond_sqm']],
            [$this->dryLandUseType($payload['land_use']), $payload['dry_land_sqm']],
        ] as [$type, $area]) {
            $mapped[$type] = ($mapped[$type] ?? 0) + (float) $area;
        }
        foreach (array_filter($mapped, fn (float $area) => $area > 0) as $type => $area) {
            $parcel->uses()->create(['use_type' => $type, 'area_sqm' => $area]);
        }
    }

    private function dryLandUseType(string $use): string
    {
        return match ($use) {
            'OFFICE' => 'OFFICE', 'MARKET' => 'TRADE_SERVICES', 'PUBLIC_FACILITY' => 'PUBLIC_FACILITY',
            'PLANTATION' => 'PLANTATION', 'FISHERY' => 'LIVESTOCK_FISHERY', default => 'OTHER',
        };
    }

    private function ensureHamletBelongsToVillage(mixed $hamletId, int $villageId): void
    {
        if ($hamletId) {
            abort_unless(Hamlet::query()->whereKey($hamletId)->where('village_id', $villageId)->exists(), 422);
        }
    }
}
