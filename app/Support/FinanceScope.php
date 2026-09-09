<?php

namespace App\Support;

use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class FinanceScope
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(User $user, Builder $query, string $villageColumn = 'village_id'): Builder
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return $query;
        }

        return $query->whereIn($villageColumn, $this->villageQuery($user)->select('villages.id'));
    }

    public function allowsVillage(User $user, int $villageId): bool
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return Village::query()->whereKey($villageId)->exists();
        }

        return $this->villageQuery($user)->whereKey($villageId)->exists();
    }

    /** @return Builder<Village> */
    public function villages(User $user): Builder
    {
        return $user->activeRoleCode() === 'super_admin' ? Village::query() : $this->villageQuery($user);
    }

    /** @return Builder<Village> */
    private function villageQuery(User $user): Builder
    {
        return match ($user->scope_type) {
            'regency' => Village::query()->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            'district' => Village::query()->where('district_id', $user->scope_id),
            'village' => Village::query()->whereKey($user->scope_id),
            default => Village::query()->whereRaw('1 = 0'),
        };
    }
}
