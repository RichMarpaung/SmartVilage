<?php

namespace App\Support;

use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceApplicationEvent;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class SocialAssistanceScope
{
    public function apply(User $user, Builder $query): Builder
    {
        $villageIds = $this->villages($user)->select('villages.id');

        return match ($query->getModel()::class) {
            SocialAssistanceProgram::class => $query->whereIn('village_id', $villageIds),
            SocialAssistanceApplication::class => $query->whereHas('program', fn (Builder $program) => $program->whereIn('village_id', $villageIds)),
            SocialAssistanceDistribution::class => $query->whereHas('application.program', fn (Builder $program) => $program->whereIn('village_id', $villageIds)),
            SocialAssistanceApplicationEvent::class => $query->whereHas('application.program', fn (Builder $program) => $program->whereIn('village_id', $villageIds)),
            default => $query->whereRaw('1 = 0'),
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
            'regency' => Village::query()->whereHas('district', fn (Builder $district) => $district->where('regency_id', $user->scope_id)),
            'district' => Village::query()->where('district_id', $user->scope_id),
            'village' => Village::query()->whereKey($user->scope_id),
            default => Village::query()->whereRaw('1 = 0'),
        };
    }
}
