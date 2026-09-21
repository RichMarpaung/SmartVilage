<?php

namespace App\Support;

use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class AdministrationScope
{
    private const VILLAGE_ROLES = [
        'kepala_desa',
        'sekretaris_desa',
        'kaur_tata_usaha',
        'kaur_keuangan',
        'operator_desa',
        'petugas_pendataan_pajak',
        'auditor_pajak',
        'petugas_survei_persil',
        'auditor_persil',
        'kasi_pemerintahan',
        'petugas_loket',
        'operator_pelayanan',
        'kepala_dusun',
        'ketua_rt',
        'ketua_rw',
    ];

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(User $user, Builder $query, string $villageColumn = 'village_id'): Builder
    {
        $roleCode = $user->activeRoleCode();

        if ($roleCode === 'super_admin') {
            return $query;
        }

        $villageIds = $this->villageQuery($user, $roleCode)->select('villages.id');

        return $query->whereIn($villageColumn, $villageIds);
    }

    public function allowsVillage(User $user, int $villageId): bool
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return $villageId > 0 && Village::query()->whereKey($villageId)->exists();
        }

        return $this->villageQuery($user, $user->activeRoleCode())
            ->whereKey($villageId)
            ->exists();
    }

    /** @return Builder<Village> */
    private function villageQuery(User $user, ?string $roleCode): Builder
    {
        $query = Village::query();

        if ($roleCode === 'admin_kabupaten' && $user->scope_type === 'regency' && $user->scope_id) {
            return $query->whereHas('district', fn (Builder $district) => $district->where('regency_id', $user->scope_id));
        }

        if ($roleCode === 'admin_kecamatan' && $user->scope_type === 'district' && $user->scope_id) {
            return $query->where('district_id', $user->scope_id);
        }

        if ($roleCode === 'ketua_rt' && $user->scope_type === 'neighborhood_unit' && $user->scope_id) {
            return $query->whereHas('hamlets.neighborhoodUnits', fn (Builder $units) => $units->whereKey($user->scope_id));
        }

        if ($roleCode === 'ketua_rw' && $user->scope_type === 'community_unit' && $user->scope_id) {
            return $query->whereHas('hamlets.communityUnits', fn (Builder $units) => $units->whereKey($user->scope_id));
        }

        if ($roleCode === 'kepala_dusun' && $user->scope_type === 'hamlet' && $user->scope_id) {
            return $query->whereHas('hamlets', fn (Builder $hamlets) => $hamlets->whereKey($user->scope_id));
        }

        if (in_array($roleCode, self::VILLAGE_ROLES, true) && $user->scope_type === 'village' && $user->scope_id) {
            return $query->whereKey($user->scope_id);
        }

        return $query->whereRaw('1 = 0');
    }
}
