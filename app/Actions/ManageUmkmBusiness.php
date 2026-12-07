<?php

namespace App\Actions;

use App\Models\BusinessCategory;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Support\FinanceScope;
use App\Support\UmkmScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageUmkmBusiness
{
    private const TRANSITIONS = [
        'DRAFT' => ['SUBMITTED'],
        'REVISION_REQUIRED' => ['SUBMITTED'],
        'REJECTED' => ['SUBMITTED'],
        'SUBMITTED' => ['VERIFIED', 'REVISION_REQUIRED'],
        'VERIFIED' => ['APPROVED', 'REJECTED', 'REVISION_REQUIRED'],
    ];

    public function __construct(
        private readonly UmkmScope $scope,
        private readonly FinanceScope $villages,
        private readonly RecordUserActivity $activity,
    ) {}

    public function save(User $actor, ?UmkmBusiness $business, array $data): UmkmBusiness
    {
        abort_unless($actor->hasPermission('umkm.manage'), 403);
        $villageId = (int) ($data['village_id'] ?? 0);
        abort_unless($this->villages->allowsVillage($actor, $villageId), 403);
        if ($business) {
            abort_unless($this->scope->allowsBusiness($actor, $business), 403);
            if (in_array($business->verification_status, ['SUBMITTED', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['business' => 'Usaha yang sedang diperiksa tidak dapat diubah.']);
            }
        }

        $owner = Resident::query()->whereKey($data['owner_resident_id'] ?? null)
            ->where('village_id', $villageId)->where('life_status', 'ALIVE')->first();
        if (! $owner || ($actor->activeRoleCode() === 'pelaku_umkm' && (int) $owner->id !== (int) $actor->resident_id)) {
            throw ValidationException::withMessages(['form.owner_resident_id' => 'Pemilik harus berasal dari Data Penduduk desa yang dipilih.']);
        }
        if (! BusinessCategory::query()->whereKey($data['business_category_id'] ?? null)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['form.business_category_id' => 'Kategori usaha tidak valid.']);
        }
        $this->ensureLocation($villageId, $data['hamlet_id'] ?? null, $data['neighborhood_unit_id'] ?? null);

        $before = $business?->toArray();

        return DB::transaction(function () use ($actor, $business, $data, $villageId, $before): UmkmBusiness {
            $oldScale = $business?->scale;
            $values = [
                'village_id' => $villageId,
                'owner_resident_id' => (int) $data['owner_resident_id'],
                'business_category_id' => (int) $data['business_category_id'],
                'hamlet_id' => $data['hamlet_id'] ?: null,
                'neighborhood_unit_id' => $data['neighborhood_unit_id'] ?: null,
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'tagline' => trim((string) ($data['tagline'] ?? '')) ?: null,
                'business_type' => $data['business_type'],
                'established_year' => $data['established_year'] ?: null,
                'scale' => $data['scale'],
                'address' => trim((string) $data['address']),
                'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? number_format((float) $data['latitude'], 7, '.', '') : null,
                'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? number_format((float) $data['longitude'], 7, '.', '') : null,
                'operating_hours' => trim((string) ($data['operating_hours'] ?? '')) ?: null,
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'whatsapp_number' => trim((string) ($data['whatsapp_number'] ?? '')) ?: null,
                'instagram_handle' => ltrim(trim((string) ($data['instagram_handle'] ?? '')), '@') ?: null,
                'marketplace_url' => trim((string) ($data['marketplace_url'] ?? '')) ?: null,
                'email' => trim((string) ($data['email'] ?? '')) ?: null,
                'operational_status' => $data['operational_status'],
                'is_published_in_storefront' => array_key_exists('is_published_in_storefront', $data) ? (bool) $data['is_published_in_storefront'] : true,
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            ];
            if ($business && in_array($business->verification_status, ['APPROVED', 'REJECTED'], true)) {
                $values += [
                    'verification_status' => 'DRAFT', 'submitted_by' => null, 'submitted_at' => null,
                    'verified_by' => null, 'verified_at' => null, 'approved_by' => null, 'approved_at' => null,
                ];
            }

            if ($business) {
                $business->update($values);
            } else {
                $business = UmkmBusiness::query()->create([...$values, 'created_by' => $actor->id]);
                $business->events()->create(['actor_id' => $actor->id, 'from_status' => null, 'to_status' => 'DRAFT', 'notes' => 'Data usaha dibuat.', 'occurred_at' => now()]);
            }

            if ($oldScale !== $business->scale) {
                $effectiveOn = $data['scale_effective_on'] ?? now()->toDateString();
                if ($business->scaleHistories()->whereDate('effective_on', $effectiveOn)->exists()) {
                    throw ValidationException::withMessages(['form.scale_effective_on' => 'Riwayat skala untuk tanggal ini sudah ada.']);
                }
                $business->scaleHistories()->create([
                    'scale' => $business->scale, 'effective_on' => $effectiveOn,
                    'basis' => trim((string) ($data['scale_basis'] ?? '')),
                    'recorded_by' => $actor->id,
                ]);
            }

            $business = $business->fresh(['owner', 'category', 'hamlet']);
            $this->activity->handle($actor, $before ? 'UMKM_BUSINESS_UPDATED' : 'UMKM_BUSINESS_CREATED', $before ? 'Profil usaha UMKM diperbarui.' : 'Profil usaha UMKM dibuat.', $business, $before, $business->toArray(), $villageId);

            return $business;
        });
    }

    public function transition(User $actor, UmkmBusiness $business, string $target, ?string $notes = null): UmkmBusiness
    {
        abort_unless($this->scope->allowsBusiness($actor, $business), 403);
        $permission = match ($target) {
            'SUBMITTED' => 'umkm.submit',
            'VERIFIED', 'REVISION_REQUIRED' => 'umkm.verify',
            'APPROVED', 'REJECTED' => 'umkm.approve',
            default => null,
        };
        abort_unless($permission && $actor->hasPermission($permission), 403);
        if (! in_array($target, self::TRANSITIONS[$business->verification_status] ?? [], true)) {
            throw ValidationException::withMessages(['workflow' => 'Perubahan status usaha tidak sesuai alur.']);
        }
        if (in_array($target, ['REVISION_REQUIRED', 'REJECTED'], true) && blank($notes)) {
            throw ValidationException::withMessages(['workflowNotes' => 'Alasan revisi atau penolakan wajib diisi.']);
        }
        if ($target !== 'SUBMITTED' && (int) $business->submitted_by === (int) $actor->id) {
            throw ValidationException::withMessages(['workflow' => 'Pengaju tidak boleh memeriksa atau menyetujui pengajuannya sendiri.']);
        }

        $before = $business->toArray();
        $updated = DB::transaction(function () use ($actor, $business, $target, $notes): UmkmBusiness {
            $record = UmkmBusiness::query()->lockForUpdate()->findOrFail($business->id);
            $from = $record->verification_status;
            $values = ['verification_status' => $target, 'review_notes' => $notes];
            if ($target === 'SUBMITTED') {
                $values += ['submitted_by' => $actor->id, 'submitted_at' => now(), 'verified_by' => null, 'verified_at' => null, 'approved_by' => null, 'approved_at' => null];
            } elseif ($target === 'VERIFIED') {
                $values += ['verified_by' => $actor->id, 'verified_at' => now()];
            } elseif ($target === 'APPROVED') {
                $values += ['approved_by' => $actor->id, 'approved_at' => now()];
            }
            $record->update($values);
            $record->events()->create(['actor_id' => $actor->id, 'from_status' => $from, 'to_status' => $target, 'notes' => $notes, 'occurred_at' => now()]);

            return $record->fresh();
        });
        $this->activity->handle($actor, 'UMKM_BUSINESS_'.$target, 'Status verifikasi usaha UMKM menjadi '.str($target)->replace('_', ' ')->title().'.', $updated, $before, $updated->toArray(), (int) $updated->village_id);

        return $updated;
    }

    private function ensureLocation(int $villageId, mixed $hamletId, mixed $unitId): void
    {
        if ($hamletId && ! Hamlet::query()->whereKey($hamletId)->where('village_id', $villageId)->exists()) {
            throw ValidationException::withMessages(['form.hamlet_id' => 'Dusun tidak berada pada desa yang dipilih.']);
        }
        if ($unitId && ! NeighborhoodUnit::query()->whereKey($unitId)->where('hamlet_id', $hamletId)->exists()) {
            throw ValidationException::withMessages(['form.neighborhood_unit_id' => 'RT/RW tidak berada pada dusun yang dipilih.']);
        }
    }
}
