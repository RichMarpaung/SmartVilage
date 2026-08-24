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
        'operator_desa',
        'kasi_pemerintahan',
        'petugas_loket',
        'operator_pelayanan',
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

        if (in_array($roleCode, self::VILLAGE_ROLES, true) && $user->scope_type === 'village' && $user->scope_id) {
            return $query->whereKey($user->scope_id);
        }

        return $query->whereRaw('1 = 0');
    }
}
