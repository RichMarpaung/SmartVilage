<?php

namespace App\Actions;

use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageLandParcel
{
    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload, array $rights, array $uses): VillageLandParcel
    {
        abort_unless($actor->hasPermission('tanah_di_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $payload = $this->resolveOwner($payload, $villageId);

        return DB::transaction(function () use ($actor, $payload, $rights, $uses, $villageId): VillageLandParcel {
            $parcel = VillageLandParcel::query()->create([...$payload, 'village_id' => $villageId, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $this->replaceAllocations($parcel, $rights, $uses);
            $fresh = $parcel->fresh(['rights', 'uses']);
            $this->activity->handle($actor, 'VILLAGE_LAND_CREATED', 'Bidang pada Buku Tanah di Desa ditambahkan.', $fresh, null, $this->auditData($fresh), $villageId);

            return $fresh;
        });
    }

    public function update(User $actor, VillageLandParcel $parcel, array $payload, array $rights, array $uses): VillageLandParcel
    {
        abort_unless($actor->hasPermission('tanah_di_desa.manage') && $this->scope->allowsVillage($actor, (int) $parcel->village_id), 403);
        abort_if($parcel->cashLand()->exists(), 422, 'Tanah Kas Desa harus diubah melalui menu Tanah Kas Desa.');
        abort_unless((int) ($payload['village_id'] ?? $parcel->village_id) === (int) $parcel->village_id, 403);
        $payload = $this->resolveOwner($payload, (int) $parcel->village_id);
        unset($payload['village_id']);

        return DB::transaction(function () use ($actor, $parcel, $payload, $rights, $uses): VillageLandParcel {
            $before = $this->auditData($parcel->loadMissing(['rights', 'uses']));
            $parcel->update([...$payload, 'updated_by' => $actor->id]);
            $this->replaceAllocations($parcel, $rights, $uses);
            $fresh = $parcel->fresh(['rights', 'uses']);
            $this->activity->handle($actor, 'VILLAGE_LAND_UPDATED', 'Bidang pada Buku Tanah di Desa diperbarui.', $fresh, $before, $this->auditData($fresh), (int) $fresh->village_id);

            return $fresh;
        });
    }

    private function resolveOwner(array $payload, int $villageId): array
    {
        $type = $payload['owner_type'];
        $payload['resident_id'] = null;
        $payload['institution_id'] = null;
        $payload['external_owner_reason'] = null;
        if ($type === 'INDIVIDUAL') {
            $resident = Resident::withTrashed()->whereKey($payload['selected_resident_id'])->where('village_id', $villageId)->firstOrFail();
            $payload['resident_id'] = $resident->id;
            $payload['owner_name'] = $resident->full_name;
        } elseif ($type === 'LEGAL_ENTITY') {
            $institution = Institution::query()->whereKey($payload['selected_institution_id'])->where('is_active', true)->firstOrFail();
            $payload['institution_id'] = $institution->id;
            $payload['owner_name'] = $institution->name;
        } elseif ($type === 'VILLAGE_GOVERNMENT') {
            $payload['owner_name'] = 'Pemerintah Desa '.Village::query()->whereKey($villageId)->value('name');
        } elseif ($type === 'STATE') {
            $payload['owner_name'] = 'Negara/Instansi Pemerintah';
        }
        unset($payload['selected_resident_id'], $payload['selected_institution_id']);

        return $payload;
    }

    private function replaceAllocations(VillageLandParcel $parcel, array $rights, array $uses): void
    {
        $parcel->rights()->delete();
        $parcel->uses()->delete();
        $parcel->rights()->createMany($rights);
        $parcel->uses()->createMany($uses);
    }

    private function auditData(VillageLandParcel $parcel): array
    {
        return [...$parcel->only(['village_id', 'owner_type', 'resident_id', 'institution_id', 'owner_name', 'external_owner_reason', 'total_area_sqm', 'mutation_notes', 'notes']), 'rights' => $parcel->rights->toArray(), 'uses' => $parcel->uses->toArray()];
    }
}
