<?php

namespace App\Support;

use App\Models\FisheryActor;
use App\Models\FisheryAssistanceApplication;
use App\Models\FisheryCaptureRecord;
use App\Models\FisheryCaptureTrip;
use App\Models\FisheryCultureCycle;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryFacility;
use App\Models\FisheryGroup;
use App\Models\FisheryVessel;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class FisheryScope
{
    public function apply(User $user, Builder $query): Builder
    {
        $model = $query->getModel()::class;
        $ids = $this->villages($user)->select('villages.id');
        $query = match ($model) {
            FisheryCaptureRecord::class => $query->whereHas('trip', fn (Builder $q) => $q->whereIn('village_id', $ids)),
            FisheryCultureHarvest::class => $query->whereHas('cycle', fn (Builder $q) => $q->whereIn('village_id', $ids)),
            FisheryAssistanceApplication::class => $query->whereHas('program', fn (Builder $q) => $q->whereIn('village_id', $ids)),
            default => $user->activeRoleCode() === 'super_admin' ? $query : $query->whereIn('village_id', $ids),
        };

        if (in_array($user->activeRoleCode(), ['nelayan', 'pembudidaya_ikan'], true) && $user->resident_id) {
            return match ($model) {
                FisheryActor::class => $query->where('resident_id', $user->resident_id),
                FisheryCaptureTrip::class, FisheryCultureCycle::class => $query->whereHas('actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                FisheryCaptureRecord::class => $query->whereHas('trip.actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                FisheryCultureHarvest::class => $query->whereHas('cycle.actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                FisheryVessel::class => $query->whereHas('assignments.actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                FisheryFacility::class => $query->whereHas('assignments.actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                FisheryAssistanceApplication::class => $query->whereHas('actor', fn (Builder $q) => $q->where('resident_id', $user->resident_id)),
                default => $query,
            };
        }

        if (in_array($user->activeRoleCode(), ['ketua_kelompok_nelayan', 'ketua_pokdakan'], true) && $user->resident_id) {
            $groupScope = fn (Builder $q) => $q->whereHas('memberships', fn (Builder $m) => $m->where('role', 'CHAIR')->where('is_active', true)->whereHas('actor', fn (Builder $a) => $a->where('resident_id', $user->resident_id)));

            return match ($model) {
                FisheryGroup::class => $query->where($groupScope),
                FisheryActor::class => $query->whereHas('memberships.group', $groupScope),
                FisheryCaptureTrip::class, FisheryCultureCycle::class => $query->whereHas('group', $groupScope),
                FisheryCaptureRecord::class => $query->whereHas('trip.group', $groupScope),
                FisheryCultureHarvest::class => $query->whereHas('cycle.group', $groupScope),
                FisheryVessel::class => $query->whereHas('assignments.group', $groupScope),
                FisheryFacility::class => $query->whereHas('assignments.group', $groupScope),
                FisheryAssistanceApplication::class => $query->whereHas('group', $groupScope),
                default => $query,
            };
        }

        return $query;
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
