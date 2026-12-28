<?php

namespace App\Actions;

use App\Models\BumdesUnit;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\VillageAsset;
use App\Models\VillageLandParcel;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectClassification;
use App\Models\VillageTaxObjectOwnership;
use App\Models\VillageTaxpayer;
use App\Support\SensitiveData;
use App\Support\VillageTaxScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageTaxRegistry
{
    public function __construct(
        private VillageTaxScope $scope,
        private RecordUserActivity $activity,
    ) {}

    /** @param array<string, mixed> $payload */
    public function createTaxpayer(User $actor, array $payload): VillageTaxpayer
    {
        $this->authorize($actor, 'pajak_retribusi.manage_taxpayer');
        $data = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'type' => ['required', 'in:RESIDENT,FAMILY,BUSINESS,BUMDES_UNIT,EXTERNAL'],
            'source_id' => ['nullable', 'integer'],
            'external_name' => ['nullable', 'string', 'max:255'],
            'tax_identifier' => ['nullable', 'string', 'max:64'],
            'contact_phone_override' => ['nullable', 'string', 'max:40'],
            'contact_email_override' => ['nullable', 'email', 'max:255'],
            'contact_override_reason' => ['nullable', 'string', 'max:1000'],
            'external_identity_reason' => ['nullable', 'string', 'max:1000'],
        ])->validate();
        $villageId = (int) $data['village_id'];
        $this->ensureVillage($actor, $villageId);
        $source = $this->resolveTaxpayerSource($actor, $data['type'], $data['source_id'] ?? null, $villageId);

        if ($data['type'] === 'EXTERNAL') {
            if (blank($data['external_name'] ?? null) || blank($data['external_identity_reason'] ?? null)) {
                throw ValidationException::withMessages(['external_name' => 'Nama dan alasan penggunaan identitas eksternal wajib diisi.']);
            }
        } elseif ($source === null) {
            throw ValidationException::withMessages(['source_id' => 'Sumber identitas wajib dipilih.']);
        }
        if ((filled($data['contact_phone_override'] ?? null) || filled($data['contact_email_override'] ?? null)) && blank($data['contact_override_reason'] ?? null)) {
            throw ValidationException::withMessages(['contact_override_reason' => 'Alasan kontak alternatif wajib diisi.']);
        }

        $identifier = $this->normalizeIdentifier($data['tax_identifier'] ?? null);
        $attributes = [
            'village_id' => $villageId, 'type' => $data['type'], 'external_name' => $data['type'] === 'EXTERNAL' ? trim($data['external_name']) : null,
            'tax_identifier' => $identifier, 'tax_identifier_hash' => $identifier ? hash_hmac('sha256', $identifier, (string) config('app.key')) : null,
            'contact_phone_override' => $data['contact_phone_override'] ?? null,
            'contact_email_override' => $data['contact_email_override'] ?? null,
            'contact_override_reason' => $data['contact_override_reason'] ?? null,
            'external_identity_reason' => $data['type'] === 'EXTERNAL' ? trim($data['external_identity_reason']) : null,
            'status' => 'DRAFT', 'created_by' => $actor->id, 'updated_by' => $actor->id,
        ];
        if ($source) {
            $attributes[match ($data['type']) {
                'RESIDENT' => 'resident_id', 'FAMILY' => 'family_card_id',
                'BUSINESS' => 'umkm_business_id', 'BUMDES_UNIT' => 'bumdes_unit_id',
            }] = $source->getKey();
        }

        try {
            $taxpayer = VillageTaxpayer::query()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['source_id' => 'Sumber identitas ini sudah mempunyai profil wajib pajak di desa tersebut.']);
        }
        $this->activity->handle($actor, 'VILLAGE_TAXPAYER_CREATED', 'Profil wajib pajak internal dibuat.', $taxpayer, null, ['type' => $taxpayer->type], $villageId);

        return $taxpayer;
    }

    public function verifyTaxpayer(User $actor, VillageTaxpayer $taxpayer): VillageTaxpayer
    {
        $this->authorize($actor, 'pajak_retribusi.verify');
        $this->ensureVillage($actor, (int) $taxpayer->village_id);
        if ($taxpayer->status !== 'DRAFT') {
            throw ValidationException::withMessages(['taxpayer' => 'Hanya profil draf yang dapat diverifikasi.']);
        }
        $taxpayer->update(['status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now(), 'updated_by' => $actor->id]);
        $this->activity->handle($actor, 'VILLAGE_TAXPAYER_VERIFIED', 'Profil wajib pajak diverifikasi.', $taxpayer, ['status' => 'DRAFT'], ['status' => 'VERIFIED'], $taxpayer->village_id);

        return $taxpayer->fresh();
    }

    public function setTaxpayerStatus(User $actor, VillageTaxpayer $taxpayer, string $status): VillageTaxpayer
    {
        $this->authorize($actor, 'pajak_retribusi.manage_taxpayer');
        $this->ensureVillage($actor, (int) $taxpayer->village_id);
        if (! in_array($status, ['VERIFIED', 'INACTIVE'], true)) {
            throw ValidationException::withMessages(['status' => 'Status wajib pajak tidak valid.']);
        }
        $before = $taxpayer->status;
        if ($before === $status) {
            return $taxpayer;
        }
        $taxpayer->update([
            'status' => $status,
            'verified_by' => $status === 'VERIFIED' ? ($taxpayer->verified_by ?? $actor->id) : $taxpayer->verified_by,
            'verified_at' => $status === 'VERIFIED' ? ($taxpayer->verified_at ?? now()) : $taxpayer->verified_at,
            'updated_by' => $actor->id,
        ]);
        $this->activity->handle($actor, 'VILLAGE_TAXPAYER_STATUS_UPDATED', 'Status wajib pajak diperbarui.', $taxpayer, ['status' => $before], ['status' => $status], $taxpayer->village_id);

        return $taxpayer->fresh();
    }

    /** @param array<string, mixed> $payload */
    public function createObject(User $actor, array $payload): VillageTaxObject
    {
        $this->authorize($actor, 'pajak_retribusi.manage_object');
        $data = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'classification_id' => ['required', 'integer', 'exists:village_tax_object_classifications,id'],
            'taxpayer_id' => ['required', 'integer', 'exists:village_taxpayers,id'],
            'ownership_role' => ['required', 'in:OWNER,OCCUPANT,OPERATOR,RESPONSIBLE_PARTY'],
            'object_number' => ['required', 'string', 'max:100'], 'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'], 'hamlet_id' => ['nullable', 'integer'],
            'neighborhood_unit_id' => ['nullable', 'integer'], 'address_text' => ['nullable', 'string', 'max:1000'],
            'land_area_sqm' => ['nullable', 'numeric', 'min:0'], 'building_area_sqm' => ['nullable', 'numeric', 'min:0'],
            'tax_value' => ['nullable', 'numeric', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ])->validate();
        $villageId = (int) $data['village_id'];
        $this->ensureVillage($actor, $villageId);
        $classification = VillageTaxObjectClassification::query()->whereKey($data['classification_id'])->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('village_id')->orWhere('village_id', $villageId))->firstOrFail();
        $taxpayer = VillageTaxpayer::query()->whereKey($data['taxpayer_id'])->where('village_id', $villageId)->where('status', 'VERIFIED')->first();
        if (! $taxpayer) {
            throw ValidationException::withMessages(['taxpayer_id' => 'Wajib pajak harus terverifikasi dan berasal dari desa yang sama.']);
        }
        $this->validateArea($villageId, $data['hamlet_id'] ?? null, $data['neighborhood_unit_id'] ?? null);

        return DB::transaction(function () use ($actor, $data, $villageId, $classification, $taxpayer): VillageTaxObject {
            $object = VillageTaxObject::query()->create([
                'village_id' => $villageId, 'object_number' => trim($data['object_number']), 'classification_id' => $classification->id,
                'name' => trim($data['name']), 'description' => $data['description'] ?? null,
                'hamlet_id' => $data['hamlet_id'] ?? null, 'neighborhood_unit_id' => $data['neighborhood_unit_id'] ?? null,
                'address_text' => $data['address_text'] ?? null, 'land_area_sqm' => $data['land_area_sqm'] ?? null,
                'building_area_sqm' => $data['building_area_sqm'] ?? null, 'tax_value' => $data['tax_value'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null, 'verification_status' => 'DRAFT',
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            VillageTaxObjectOwnership::query()->create([
                'tax_object_id' => $object->id, 'taxpayer_id' => $taxpayer->id,
                'ownership_role' => $data['ownership_role'], 'valid_from' => now()->toDateString(),
                'is_active' => true, 'created_by' => $actor->id,
            ]);
            $this->event($actor, $object, 'CREATED', null, 'DRAFT');
            $this->activity->handle($actor, 'VILLAGE_TAX_OBJECT_CREATED', 'Objek pajak internal dibuat.', $object, null, ['classification_id' => $classification->id], $villageId);

            return $object->load(['classification', 'ownerships.taxpayer']);
        });
    }

    public function submitObject(User $actor, VillageTaxObject $object): VillageTaxObject
    {
        $this->authorize($actor, 'pajak_retribusi.manage_object');
        $this->ensureVillage($actor, (int) $object->village_id);

        return $this->transitionObject($actor, $object, ['DRAFT', 'REVISION_REQUIRED'], 'SUBMITTED');
    }

    public function updateTaxValue(User $actor, VillageTaxObject $object, mixed $taxValue): VillageTaxObject
    {
        $this->authorize($actor, 'pajak_retribusi.manage_object');
        $this->ensureVillage($actor, (int) $object->village_id);
        $data = validator(['tax_value' => $taxValue === '' ? null : $taxValue], [
            'tax_value' => ['nullable', 'numeric', 'min:0'],
        ])->validate();
        $before = $object->tax_value;
        $object->update(['tax_value' => $data['tax_value'], 'updated_by' => $actor->id]);
        $this->activity->handle($actor, 'VILLAGE_TAX_OBJECT_VALUE_UPDATED', 'Nilai pajak objek diperbarui.', $object, ['tax_value' => $before], ['tax_value' => $object->tax_value], $object->village_id);

        return $object->fresh();
    }

    public function reviewObject(User $actor, VillageTaxObject $object, string $decision, ?string $notes = null): VillageTaxObject
    {
        $this->authorize($actor, 'pajak_retribusi.verify');
        $this->ensureVillage($actor, (int) $object->village_id);
        $target = match ($decision) {
            'VERIFY' => 'VERIFIED', 'REVISE' => 'REVISION_REQUIRED', 'REJECT' => 'REJECTED',
            default => throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi tidak valid.']),
        };
        if ($target !== 'VERIFIED' && blank($notes)) {
            throw ValidationException::withMessages(['notes' => 'Alasan revisi atau penolakan wajib diisi.']);
        }

        return $this->transitionObject($actor, $object, ['SUBMITTED'], $target, $notes);
    }

    public function linkSource(User $actor, VillageTaxObject $object, string $source, int $sourceId): void
    {
        $this->authorize($actor, 'pajak_retribusi.manage_object');
        $this->ensureVillage($actor, (int) $object->village_id);
        [$model, $permission, $table, $column] = match ($source) {
            'LAND' => [VillageLandParcel::class, 'tanah_di_desa.view', 'village_tax_object_land_links', 'village_land_parcel_id'],
            'ASSET' => [VillageAsset::class, 'aset_desa.view', 'village_tax_object_asset_links', 'village_asset_id'],
            'UMKM' => [UmkmBusiness::class, 'umkm.view', 'village_tax_object_umkm_links', 'umkm_business_id'],
            'BUMDES_UNIT' => [BumdesUnit::class, 'bumdes.view', 'village_tax_object_bumdes_unit_links', 'bumdes_unit_id'],
            default => throw ValidationException::withMessages(['source' => 'Jenis sumber relasi tidak valid.']),
        };
        $this->authorize($actor, $permission);
        $target = $model::query()->findOrFail($sourceId);
        $targetVillageId = $target instanceof BumdesUnit ? $target->bumdes()->value('village_id') : $target->getAttribute('village_id');
        if ((int) $targetVillageId !== (int) $object->village_id || ! $this->scope->allowsVillage($actor, (int) $targetVillageId)) {
            throw new AuthorizationException('Sumber relasi berada di luar cakupan desa.');
        }
        DB::table($table)->updateOrInsert(
            ['tax_object_id' => $object->id, $column => $target->getKey()],
            ['village_id' => $object->village_id, 'linked_by' => $actor->id, 'linked_at' => now(), 'ended_by' => null, 'ended_at' => null, 'end_reason' => null, 'created_at' => now(), 'updated_at' => now()],
        );
        $this->activity->handle($actor, 'VILLAGE_TAX_OBJECT_SOURCE_LINKED', 'Sumber modul lain ditautkan ke objek pajak.', $object, null, ['source' => $source, 'source_id' => $sourceId], $object->village_id);
    }

    private function transitionObject(User $actor, VillageTaxObject $object, array $from, string $target, ?string $notes = null): VillageTaxObject
    {
        return DB::transaction(function () use ($actor, $object, $from, $target, $notes): VillageTaxObject {
            $locked = VillageTaxObject::query()->lockForUpdate()->findOrFail($object->id);
            if (! in_array($locked->verification_status, $from, true)) {
                throw ValidationException::withMessages(['object' => 'Status objek telah berubah atau transisi tidak diizinkan.']);
            }
            if ($target === 'SUBMITTED' && ! $locked->ownerships()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['object' => 'Objek harus memiliki wajib pajak aktif sebelum diajukan.']);
            }
            $previous = $locked->verification_status;
            $locked->update([
                'verification_status' => $target, 'verification_notes' => $notes,
                'verified_by' => $target === 'VERIFIED' ? $actor->id : null,
                'verified_at' => $target === 'VERIFIED' ? now() : null,
                'version' => $locked->version + 1, 'updated_by' => $actor->id,
            ]);
            $this->event($actor, $locked, $target, $previous, $target, $notes);
            $this->activity->handle($actor, 'VILLAGE_TAX_OBJECT_'.$target, 'Status objek pajak diperbarui.', $locked, ['status' => $previous], ['status' => $target], $locked->village_id);

            return $locked->fresh();
        });
    }

    private function event(User $actor, VillageTaxObject $object, string $action, ?string $from, ?string $to, ?string $notes = null): void
    {
        $object->events()->create([
            'actor_id' => $actor->id, 'action' => $action, 'from_status' => $from,
            'to_status' => $to, 'notes' => $notes ? SensitiveData::sanitizeText($notes) : null,
            'metadata' => null, 'occurred_at' => now(),
        ]);
    }

    private function resolveTaxpayerSource(User $actor, string $type, mixed $sourceId, int $villageId): ?Model
    {
        if ($type === 'EXTERNAL') {
            return null;
        }
        if (! is_numeric($sourceId)) {
            return null;
        }
        $source = match ($type) {
            'RESIDENT' => Resident::query()->findOrFail((int) $sourceId),
            'FAMILY' => FamilyCard::query()->findOrFail((int) $sourceId),
            'BUSINESS' => $this->authorizedModuleSource($actor, UmkmBusiness::query()->findOrFail((int) $sourceId), 'umkm.view'),
            'BUMDES_UNIT' => $this->authorizedModuleSource($actor, BumdesUnit::query()->findOrFail((int) $sourceId), 'bumdes.view'),
        };
        $sourceVillageId = $source instanceof BumdesUnit ? $source->bumdes()->value('village_id') : $source->getAttribute('village_id');
        if ((int) $sourceVillageId !== $villageId) {
            throw new AuthorizationException('Sumber identitas berada di luar desa yang dipilih.');
        }

        return $source;
    }

    private function authorizedModuleSource(User $actor, Model $source, string $permission): Model
    {
        $this->authorize($actor, $permission);

        return $source;
    }

    private function validateArea(int $villageId, mixed $hamletId, mixed $unitId): void
    {
        $hamlet = $hamletId ? Hamlet::query()->where('village_id', $villageId)->find($hamletId) : null;
        if ($hamletId && ! $hamlet) {
            throw ValidationException::withMessages(['hamlet_id' => 'Dusun tidak berada pada desa yang dipilih.']);
        }
        if ($unitId && ! NeighborhoodUnit::query()->whereKey($unitId)->where('hamlet_id', $hamlet?->id)->exists()) {
            throw ValidationException::withMessages(['neighborhood_unit_id' => 'RT/RW tidak berada pada dusun yang dipilih.']);
        }
    }

    private function normalizeIdentifier(?string $value): ?string
    {
        $value = preg_replace('/\s+/', '', strtoupper(trim((string) $value)));

        return $value !== '' ? $value : null;
    }

    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->hasPermission($permission)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk tindakan ini.');
        }
    }

    private function ensureVillage(User $actor, int $villageId): void
    {
        if (! $this->scope->allowsVillage($actor, $villageId)) {
            throw new AuthorizationException('Data berada di luar cakupan wilayah Anda.');
        }
    }
}
