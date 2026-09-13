<?php

namespace App\Support;

use App\Models\AgricultureAssistanceApplication;
use App\Models\AgricultureCultivation;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureGroup;
use App\Models\AgricultureLand;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class AgricultureScope
{
    public function apply(User $user, Builder $query, string $villageColumn = 'village_id'): Builder
    {
        $model = $query->getModel()::class;
        $villageIds = $this->villages($user)->select('villages.id');
        $scoped = match ($model) {
            AgricultureCultivation::class => $query->whereHas('land', fn (Builder $q) => $q->whereIn('village_id', $villageIds)),
            AgricultureAssistanceApplication::class => $query->whereHas('program', fn (Builder $q) => $q->whereIn('village_id', $villageIds)),
            default => $user->activeRoleCode() === 'super_admin' ? $query : $query->whereIn($villageColumn, $villageIds),
        };

        if ($user->activeRoleCode() !== 'ketua_kelompok_tani' || ! $user->resident_id) {
            return $scoped;
        }

        return match ($model) {
            AgricultureGroup::class => $scoped->whereHas('chair', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
            AgricultureFarmer::class => $scoped->whereHas('groups.chair', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
            AgricultureLand::class => $scoped->whereHas('group.chair', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
            AgricultureCultivation::class => $scoped->whereHas('land.group.chair', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
            AgricultureAssistanceApplication::class => $scoped->where(fn (Builder $q) => $q
                ->whereHas('group.chair', fn (Builder $chair) => $chair->where('resident_id', $user->resident_id))
                ->orWhereHas('farmer.groups.chair', fn (Builder $chair) => $chair->where('resident_id', $user->resident_id))),
            default => $scoped,
        };
    }

    public function allowsVillage(User $user, int $villageId): bool
    {
        return $this->villages($user)->whereKey($villageId)->exists();
    }

    public function villages(User $user): Builder
    {
        if ($user->activeRoleCode() === 'super_admin') {
            return Village::query();
        }

        return match ($user->scope_type) {
            'regency' => Village::query()->whereHas('district', fn (Builder $q) => $q->where('regency_id', $user->scope_id)),
            'district' => Village::query()->where('district_id', $user->scope_id),
            'village' => Village::query()->whereKey($user->scope_id),
            default => Village::query()->whereRaw('1 = 0'),
        };
    }
}
