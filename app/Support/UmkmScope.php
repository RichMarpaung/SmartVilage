<?php

namespace App\Support;

use App\Models\UmkmBusiness;
use App\Models\UmkmBusinessEvent;
use App\Models\UmkmBusinessScaleHistory;
use App\Models\UmkmLegality;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmProduct;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UmkmScope
{
    public function __construct(private readonly FinanceScope $villages) {}

    public function apply(User $user, Builder $query): Builder
    {
        $villageIds = $this->villages->villages($user)->select('villages.id');
        $model = $query->getModel()::class;

        $query = match ($model) {
            UmkmLegality::class, UmkmProduct::class, UmkmMonthlyMetric::class,
            UmkmBusinessEvent::class, UmkmBusinessScaleHistory::class => $query->whereHas(
                'business', fn (Builder $business) => $business->whereIn('village_id', $villageIds),
            ),
            default => $user->activeRoleCode() === 'super_admin' ? $query : $query->whereIn('village_id', $villageIds),
        };

        if ($user->activeRoleCode() !== 'pelaku_umkm' || ! $user->resident_id) {
            return $query;
        }

        return $model === UmkmBusiness::class
            ? $query->where('owner_resident_id', $user->resident_id)
            : $query->whereHas('business', fn (Builder $business) => $business->where('owner_resident_id', $user->resident_id));
    }

    public function allowsBusiness(User $user, UmkmBusiness $business): bool
    {
        if (! $this->villages->allowsVillage($user, (int) $business->village_id)) {
            return false;
        }

        return $user->activeRoleCode() !== 'pelaku_umkm'
            || ($user->resident_id && (int) $business->owner_resident_id === (int) $user->resident_id);
    }
}
