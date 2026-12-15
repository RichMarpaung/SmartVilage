<?php

namespace App\Actions;

use App\Models\Hamlet;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        $payload = $this->validatedPayload($payload);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->ensureHamletBelongsToVillage($payload['hamlet_id'] ?? null, $villageId);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageCashLand {
            $villageName = Village::query()->whereKey($villageId)->value('name');
            $selectedParcelId = $payload['village_land_parcel_id'] ?? null;
            unset($payload['village_land_parcel_id']);

            if ($selectedParcelId) {
                $parcel = VillageLandParcel::query()
                    ->where('village_id', $villageId)
                    ->whereDoesntHave('cashLand')
                    ->lockForUpdate()
                    ->findOrFail($selectedParcelId);

                $parcel->update([
                    'owner_type' => 'VILLAGE_GOVERNMENT',
                    'owner_name' => 'Pemerintah Desa '.$villageName,
                    'hamlet_id' => $payload['hamlet_id'] ?? $parcel->hamlet_id,
                    'location_text' => $payload['location_detail'] ?? $parcel->location_text,
                    'total_area_sqm' => $payload['area_sqm'],
                    'version' => $parcel->version + 1,
                    'mutation_notes' => $payload['mutation_notes'] ?? $parcel->mutation_notes,
                    'notes' => $payload['notes'] ?? $parcel->notes,
                    'updated_by' => $actor->id,
                ]);
                $this->syncAllocations($actor, $parcel, $payload, 'Ditautkan ke Buku Tanah Kas Desa.');
                $eventName = 'CASH_LAND_LINKED';
            } else {
                $parcel = VillageLandParcel::query()->create([
                    'village_id' => $villageId, 'parcel_number' => 'TKD/'.now()->year.'/'.str()->ulid(), 'owner_type' => 'VILLAGE_GOVERNMENT',
                    'owner_name' => 'Pemerintah Desa '.$villageName, 'hamlet_id' => $payload['hamlet_id'] ?? null,
                    'location_text' => $payload['location_detail'] ?? null, 'total_area_sqm' => $payload['area_sqm'],
                    'status' => 'DRAFT', 'version' => 1,
                    'mutation_notes' => $payload['mutation_notes'] ?? null, 'notes' => $payload['notes'] ?? null,
                    'created_by' => $actor->id, 'updated_by' => $actor->id,
                ]);
                $parcel->identifierHistory()->create([
                    'village_id' => $villageId, 'type' => 'PARCEL_NUMBER', 'value' => $parcel->parcel_number,
                    'normalized_hash' => hash('sha256', mb_strtolower($parcel->parcel_number)), 'source' => 'INTERNAL',
                    'current_key' => 'CURRENT', 'valid_from' => now(), 'created_by' => $actor->id,
                ]);
                $parcel->ownershipHistory()->create([
                    'village_id' => $villageId, 'owner_type' => 'VILLAGE_GOVERNMENT', 'owner_name_snapshot' => 'Pemerintah Desa '.$villageName,
                    'role' => 'OWNER', 'share_basis_points' => 10000, 'current_key' => 'CURRENT', 'valid_from' => today(), 'created_by' => $actor->id,
                ]);
                $this->syncAllocations($actor, $parcel, $payload, 'Pencatatan awal Tanah Kas Desa.');
                $eventName = 'CASH_LAND_CREATED';
            }

            $land = VillageCashLand::query()->create([
                ...$payload, 'village_id' => $villageId, 'village_land_parcel_id' => $parcel->id,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->recordParcelEvent($actor, $parcel->fresh(['rights', 'uses']), $eventName, null);
            $this->activity->handle($actor, 'VILLAGE_CASH_LAND_CREATED', 'Register Tanah Kas Desa ditambahkan.', $land, null, $land->only(self::AUDIT_FIELDS), $villageId);

            return $land;
        });
    }

    public function update(User $actor, VillageCashLand $land, array $payload): VillageCashLand
    {
        abort_unless($actor->hasPermission('tanah_kas_desa.manage') && $this->scope->allowsVillage($actor, (int) $land->village_id), 403);
        $payload = $this->validatedPayload($payload, $land);
        abort_unless((int) ($payload['village_id'] ?? $land->village_id) === (int) $land->village_id, 403);
        unset($payload['village_id']);
        $this->ensureHamletBelongsToVillage($payload['hamlet_id'] ?? null, (int) $land->village_id);

        return DB::transaction(function () use ($actor, $land, $payload): VillageCashLand {
            $lockedLand = VillageCashLand::query()->lockForUpdate()->findOrFail($land->id);
            $before = $lockedLand->only(self::AUDIT_FIELDS);
            $expectedVersion = (int) $payload['expected_parcel_version'];
            unset($payload['expected_parcel_version']);
            $parcel = VillageLandParcel::query()->lockForUpdate()->find($lockedLand->village_land_parcel_id);
            if ($parcel) {
                if ((int) $parcel->version !== $expectedVersion) {
                    throw ValidationException::withMessages(['version' => 'Data persil telah berubah. Muat ulang data sebelum menyimpan Tanah Kas Desa.']);
                }
                $parcel->update(['total_area_sqm' => $payload['area_sqm'], 'version' => $parcel->version + 1, 'mutation_notes' => $payload['mutation_notes'] ?? null, 'notes' => $payload['notes'] ?? null, 'updated_by' => $actor->id]);
                $this->syncAllocations($actor, $parcel, $payload, 'Digantikan oleh revisi Tanah Kas Desa.');
                $this->recordParcelEvent($actor, $parcel->fresh(['rights', 'uses']), 'CASH_LAND_UPDATED', $before);
            }
            $lockedLand->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $lockedLand->fresh();
            $this->activity->handle($actor, 'VILLAGE_CASH_LAND_UPDATED', 'Register Tanah Kas Desa diperbarui.', $fresh, $before, $fresh->only(self::AUDIT_FIELDS), (int) $fresh->village_id);

            return $fresh;
        });
    }

    private function syncAllocations(User $actor, VillageLandParcel $parcel, array $payload, string $reason): void
    {
        $ended = ['current_key' => null, 'ended_at' => now(), 'ended_by' => $actor->id, 'end_reason' => $reason];
        $parcel->rights()->update($ended);
        $parcel->uses()->update($ended);
        $meta = ['current_key' => 'CURRENT', 'source' => 'CASH_LAND', 'valid_from' => now(), 'created_by' => $actor->id];
        $parcel->rightHistory()->create(['right_type' => $payload['land_right_type'], 'area_sqm' => $payload['area_sqm'], ...$meta]);
        $mapped = [];
        foreach ([
            ['RICE_FIELD', $payload['rice_field_sqm']], ['DRY_FIELD', $payload['dry_field_sqm']],
            ['PLANTATION', $payload['garden_sqm']], ['LIVESTOCK_FISHERY', $payload['pond_sqm']],
            [$this->dryLandUseType($payload['land_use']), $payload['dry_land_sqm']],
        ] as [$type, $area]) {
            $mapped[$type] = ($mapped[$type] ?? 0) + (float) $area;
        }
        foreach (array_filter($mapped, fn (float $area) => $area > 0) as $type => $area) {
            $parcel->useHistory()->create(['use_type' => $type, 'area_sqm' => $area, ...$meta]);
        }
    }

    private function validatedPayload(array $payload, ?VillageCashLand $land = null): array
    {
        $villageId = (int) ($payload['village_id'] ?? $land?->village_id ?? 0);
        $unique = Rule::unique('village_cash_lands', 'document_number')
            ->where(fn ($query) => $query->where('village_id', $villageId)->where('document_type', $payload['document_type'] ?? ''));
        if ($land) {
            $unique->ignore($land->id);
        }
        $rules = [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'village_land_parcel_id' => ['nullable', 'integer', 'exists:village_land_parcels,id'],
            'origin_type' => ['required', Rule::in(array_keys(VillageCashLand::ORIGIN_TYPES))],
            'origin_detail' => ['nullable', 'required_if:origin_type,OTHER', 'string', 'max:255'],
            'document_type' => ['required', Rule::in(array_keys(VillageCashLand::DOCUMENT_TYPES))],
            'document_number' => ['required', 'string', 'max:120', $unique],
            'area_sqm' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'land_class' => ['nullable', 'string', 'max:40'],
            'land_right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES))],
            'acquired_at' => ['required', 'date'],
            'hamlet_id' => ['nullable', 'integer', 'exists:hamlets,id'],
            'location_detail' => ['nullable', 'required_without:hamlet_id', 'string', 'max:255'],
            'land_use' => ['required', Rule::in(array_keys(VillageCashLand::LAND_USES))],
            'land_use_other' => ['nullable', 'required_if:land_use,OTHER', 'string', 'max:255'],
            'mutation_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'expected_parcel_version' => [$land ? 'required' : 'nullable', 'integer', 'min:1'],
        ];
        foreach (VillageCashLand::AREA_FIELDS as $field) {
            $rules[$field] = ['required', 'numeric', 'min:0', 'max:9999999999999.99'];
        }
        $data = validator($payload, $rules)->validate();
        $total = (float) $data['area_sqm'];
        foreach ([
            'Perolehan tanah' => ['village_purchase_sqm', 'government_aid_sqm', 'province_aid_sqm', 'regency_aid_sqm', 'other_acquisition_sqm'],
            'Jenis tanah' => ['rice_field_sqm', 'dry_field_sqm', 'garden_sqm', 'pond_sqm', 'dry_land_sqm'],
            'Patok tanda batas' => ['boundary_marked_sqm', 'boundary_unmarked_sqm'],
            'Papan nama' => ['name_board_present_sqm', 'name_board_absent_sqm'],
        ] as $label => $fields) {
            if (abs(collect($fields)->sum(fn (string $field) => (float) $data[$field]) - $total) > .009) {
                throw ValidationException::withMessages(['area_sqm' => "Total pembagian {$label} harus sama dengan luas tanah keseluruhan."]);
            }
        }

        return $data;
    }

    private function recordParcelEvent(User $actor, VillageLandParcel $parcel, string $event, ?array $before): void
    {
        $parcel->events()->create([
            'village_id' => $parcel->village_id, 'actor_id' => $actor->id, 'event' => $event, 'version' => $parcel->version,
            'before_payload' => $before ? collect($before)->only(['area_sqm', 'land_right_type', 'land_use'])->all() : null,
            'after_payload' => ['total_area_sqm' => $parcel->total_area_sqm, 'rights' => $parcel->rights->map->only(['right_type', 'area_sqm'])->all(), 'uses' => $parcel->uses->map->only(['use_type', 'area_sqm'])->all()],
            'occurred_at' => now(),
        ]);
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
