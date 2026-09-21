<?php

namespace App\Actions;

use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageVillageLandParcel
{
    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function create(User $actor, array $payload, array $rights, array $uses): VillageLandParcel
    {
        abort_unless($actor->hasPermission('tanah_di_desa.manage'), 403);
        [$payload, $rights, $uses] = $this->validateData($payload, $rights, $uses);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $this->validateLocation($payload, $villageId);
        $payload = $this->resolveOwner($payload, $villageId);

        return DB::transaction(function () use ($actor, $payload, $rights, $uses, $villageId): VillageLandParcel {
            if (blank($payload['parcel_number'] ?? null)) {
                $payload['parcel_number'] = 'PRS/'.now()->year.'/'.str()->ulid();
            }
            if (VillageLandParcel::query()->where('village_id', $villageId)->where('parcel_number', $payload['parcel_number'])->exists()) {
                throw ValidationException::withMessages(['parcel_number' => 'Nomor persil sudah digunakan di desa ini.']);
            }
            $parcel = VillageLandParcel::query()->create([...$payload, 'village_id' => $villageId, 'status' => 'DRAFT', 'version' => 1, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $this->syncIdentifiers($actor, $parcel);
            $parcel->ownershipHistory()->create([
                'village_id' => $villageId, 'owner_type' => $parcel->owner_type === 'INDIVIDUAL' ? 'RESIDENT' : ($parcel->owner_type === 'LEGAL_ENTITY' ? 'INSTITUTION' : $parcel->owner_type),
                'resident_id' => $parcel->resident_id, 'institution_id' => $parcel->institution_id, 'owner_name_snapshot' => $parcel->owner_name,
                'external_reason' => $parcel->external_owner_reason, 'role' => 'OWNER', 'share_basis_points' => 10000,
                'current_key' => 'CURRENT', 'valid_from' => today(), 'created_by' => $actor->id,
            ]);
            $this->replaceAllocations($actor, $parcel, $rights, $uses, 'LAND_REGISTER', 'Pencatatan awal bidang tanah.');
            $fresh = $parcel->fresh(['rights', 'uses']);
            $this->recordEvent($actor, $fresh, 'CREATED', null, $this->eventData($fresh));
            $this->activity->handle($actor, 'VILLAGE_LAND_CREATED', 'Bidang pada Buku Tanah di Desa ditambahkan.', $fresh, null, $this->auditData($fresh), $villageId);

            return $fresh;
        });
    }

    public function update(User $actor, VillageLandParcel $parcel, array $payload, array $rights, array $uses): VillageLandParcel
    {
        abort_unless($actor->hasPermission('tanah_di_desa.manage') && $this->scope->allowsVillage($actor, (int) $parcel->village_id), 403);
        [$payload, $rights, $uses] = $this->validateData($payload, $rights, $uses, true);
        abort_unless((int) ($payload['village_id'] ?? $parcel->village_id) === (int) $parcel->village_id, 403);

        return DB::transaction(function () use ($actor, $parcel, $payload, $rights, $uses): VillageLandParcel {
            $locked = VillageLandParcel::query()->with(['rights', 'uses', 'cashLand'])->lockForUpdate()->findOrFail($parcel->id);
            abort_if($locked->cashLand, 422, 'Tanah Kas Desa harus diubah melalui menu Tanah Kas Desa.');
            if ($locked->status === 'VERIFIED') {
                throw ValidationException::withMessages(['parcel' => 'Persil terverifikasi tidak dapat diubah langsung. Minta revisi terlebih dahulu.']);
            }
            if (isset($payload['expected_version']) && (int) $payload['expected_version'] !== (int) $locked->version) {
                throw ValidationException::withMessages(['version' => 'Data persil telah berubah. Muat ulang data sebelum menyimpan.']);
            }
            unset($payload['expected_version']);
            $payload = $this->resolveOwner($payload, (int) $locked->village_id);
            $ownerChanged = $locked->owner_type !== $payload['owner_type']
                || (int) $locked->resident_id !== (int) ($payload['resident_id'] ?? 0)
                || (int) $locked->institution_id !== (int) ($payload['institution_id'] ?? 0)
                || $locked->owner_name !== $payload['owner_name'];
            $this->validateLocation($payload, (int) $locked->village_id);
            if (filled($payload['parcel_number'] ?? null) && VillageLandParcel::query()->where('village_id', $locked->village_id)->where('parcel_number', $payload['parcel_number'])->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['parcel_number' => 'Nomor persil sudah digunakan di desa ini.']);
            }
            unset($payload['village_id']);
            $before = $this->auditData($locked);
            $locked->update([...$payload, 'version' => $locked->version + 1, 'updated_by' => $actor->id]);
            $this->syncIdentifiers($actor, $locked);
            if ($ownerChanged) {
                $locked->ownerships()->update(['current_key' => null, 'valid_until' => today(), 'ended_by' => $actor->id, 'end_reason' => 'Perubahan pemilik dari formulir Persil.']);
                $locked->ownershipHistory()->create([
                    'village_id' => $locked->village_id,
                    'owner_type' => $locked->owner_type === 'INDIVIDUAL' ? 'RESIDENT' : ($locked->owner_type === 'LEGAL_ENTITY' ? 'INSTITUTION' : $locked->owner_type),
                    'resident_id' => $locked->resident_id,
                    'institution_id' => $locked->institution_id,
                    'owner_name_snapshot' => $locked->owner_name,
                    'external_reason' => $locked->external_owner_reason,
                    'role' => 'OWNER',
                    'share_basis_points' => 10000,
                    'current_key' => 'CURRENT',
                    'valid_from' => today(),
                    'created_by' => $actor->id,
                ]);
            }
            $this->replaceAllocations($actor, $locked, $rights, $uses, 'LAND_REGISTER', 'Digantikan oleh revisi data persil.');
            $fresh = $locked->fresh(['rights', 'uses']);
            $this->recordEvent($actor, $fresh, 'UPDATED', $this->eventDataFromAudit($before), $this->eventData($fresh));
            $this->activity->handle($actor, 'VILLAGE_LAND_UPDATED', 'Bidang pada Buku Tanah di Desa diperbarui.', $fresh, $before, $this->auditData($fresh), (int) $fresh->village_id);

            return $fresh;
        });
    }

    private function resolveOwner(array $payload, int $villageId): array
    {
        $type = $payload['owner_type'];
        $externalReason = $payload['external_owner_reason'] ?? null;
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
        } elseif ($type === 'EXTERNAL') {
            $payload['external_owner_reason'] = $externalReason;
        }
        unset($payload['selected_resident_id'], $payload['selected_institution_id']);

        return $payload;
    }

    private function replaceAllocations(User $actor, VillageLandParcel $parcel, array $rights, array $uses, string $source, string $reason): void
    {
        $ended = ['current_key' => null, 'ended_at' => now(), 'ended_by' => $actor->id, 'end_reason' => $reason];
        $parcel->rights()->update($ended);
        $parcel->uses()->update($ended);
        $meta = ['current_key' => 'CURRENT', 'source' => $source, 'valid_from' => now(), 'created_by' => $actor->id];
        $parcel->rightHistory()->createMany(array_map(fn (array $row) => [...$row, ...$meta], $rights));
        $parcel->useHistory()->createMany(array_map(fn (array $row) => [...$row, ...$meta], $uses));
    }

    private function syncIdentifiers(User $actor, VillageLandParcel $parcel): void
    {
        foreach (['PARCEL_NUMBER' => $parcel->parcel_number, 'FIELD_NUMBER' => $parcel->field_number] as $type => $value) {
            $current = $parcel->identifiers()->where('type', $type)->first();
            if (blank($value)) {
                if ($current) {
                    $current->update(['current_key' => null, 'ended_at' => now(), 'ended_by' => $actor->id]);
                }

                continue;
            }
            $hash = hash('sha256', mb_strtolower(trim((string) $value)));
            if ($current?->normalized_hash === $hash) {
                continue;
            }
            $current?->update(['current_key' => null, 'ended_at' => now(), 'ended_by' => $actor->id]);
            $parcel->identifierHistory()->create([
                'village_id' => $parcel->village_id,
                'type' => $type,
                'value' => $value,
                'normalized_hash' => $hash,
                'source' => 'INTERNAL',
                'current_key' => 'CURRENT',
                'valid_from' => now(),
                'created_by' => $actor->id,
            ]);
        }
    }

    private function validateData(array $payload, array $rights, array $uses, bool $updating = false): array
    {
        $payload = validator($payload, [
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'parcel_number' => ['nullable', 'string', 'max:80'],
            'field_number' => ['nullable', 'string', 'max:80'],
            'hamlet_id' => ['nullable', 'integer'],
            'community_unit_id' => ['nullable', 'integer'],
            'neighborhood_unit_id' => ['nullable', 'integer'],
            'location_text' => ['nullable', 'string', 'max:1000'],
            'certification_status' => ['nullable', Rule::in(['CERTIFIED', 'UNREGISTERED', 'UNKNOWN'])],
            'owner_type' => ['required', Rule::in(array_keys(VillageLandParcel::OWNER_TYPES))],
            'selected_resident_id' => ['nullable', 'required_if:owner_type,INDIVIDUAL', 'integer'],
            'selected_institution_id' => ['nullable', 'required_if:owner_type,LEGAL_ENTITY', 'integer', 'exists:institutions,id'],
            'owner_name' => ['nullable', 'required_if:owner_type,EXTERNAL', 'string', 'max:255'],
            'external_owner_reason' => ['nullable', 'required_if:owner_type,EXTERNAL', 'string', 'max:255'],
            'total_area_sqm' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'mutation_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'expected_version' => [$updating ? 'required' : 'nullable', 'integer', 'min:1'],
        ])->validate();
        $rights = validator(['rows' => $rights], [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.right_type' => ['required', Rule::in(array_keys(VillageLandParcel::RIGHT_TYPES)), 'distinct'],
            'rows.*.area_sqm' => ['required', 'numeric', 'gt:0'],
        ])->validate()['rows'];
        $uses = validator(['rows' => $uses], [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.use_type' => ['required', Rule::in(array_keys(VillageLandParcel::USE_TYPES)), 'distinct'],
            'rows.*.area_sqm' => ['required', 'numeric', 'gt:0'],
        ])->validate()['rows'];
        $total = (float) $payload['total_area_sqm'];
        $errors = [];
        if (abs(collect($rights)->sum(fn (array $row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['rights'] = 'Total status hak harus sama dengan luas tanah.';
        }
        if (abs(collect($uses)->sum(fn (array $row) => (float) $row['area_sqm']) - $total) > .009) {
            $errors['uses'] = 'Total penggunaan tanah harus sama dengan luas tanah.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [$payload, $rights, $uses];
    }

    private function validateLocation(array $payload, int $villageId): void
    {
        if (($payload['hamlet_id'] ?? null) && ! DB::table('hamlets')->where('id', $payload['hamlet_id'])->where('village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['hamlet_id' => 'Dusun tidak berada pada desa persil.']);
        }
        if (($payload['community_unit_id'] ?? null) && ! DB::table('community_units')->join('hamlets', 'hamlets.id', '=', 'community_units.hamlet_id')->where('community_units.id', $payload['community_unit_id'])->where('hamlets.village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['community_unit_id' => 'RW tidak berada pada desa persil.']);
        }
        if (($payload['neighborhood_unit_id'] ?? null) && ! DB::table('neighborhood_units')->join('hamlets', 'hamlets.id', '=', 'neighborhood_units.hamlet_id')->where('neighborhood_units.id', $payload['neighborhood_unit_id'])->where('hamlets.village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['neighborhood_unit_id' => 'RT tidak berada pada desa persil.']);
        }
    }

    private function recordEvent(User $actor, VillageLandParcel $parcel, string $event, ?array $before, array $after): void
    {
        $parcel->events()->create([
            'village_id' => $parcel->village_id, 'actor_id' => $actor->id, 'event' => $event,
            'version' => $parcel->version, 'before_payload' => $before, 'after_payload' => $after, 'occurred_at' => now(),
        ]);
    }

    private function eventData(VillageLandParcel $parcel): array
    {
        return ['owner_type' => $parcel->owner_type, 'resident_id' => $parcel->resident_id, 'institution_id' => $parcel->institution_id, 'total_area_sqm' => $parcel->total_area_sqm, 'status' => $parcel->status, 'rights' => $parcel->rights->map->only(['right_type', 'area_sqm'])->all(), 'uses' => $parcel->uses->map->only(['use_type', 'area_sqm'])->all()];
    }

    private function eventDataFromAudit(array $data): array
    {
        return collect($data)->only(['owner_type', 'resident_id', 'institution_id', 'total_area_sqm', 'status', 'rights', 'uses'])->all();
    }

    private function auditData(VillageLandParcel $parcel): array
    {
        return [...$parcel->only(['village_id', 'parcel_number', 'field_number', 'hamlet_id', 'location_text', 'owner_type', 'resident_id', 'institution_id', 'owner_name', 'external_owner_reason', 'total_area_sqm', 'certification_status', 'status', 'version', 'mutation_notes', 'notes']), 'rights' => $parcel->rights->toArray(), 'uses' => $parcel->uses->toArray()];
    }
}
