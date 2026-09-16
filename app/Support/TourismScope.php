<?php

namespace App\Support;

use App\Models\TourismAttraction;
use App\Models\TourismDailyVisit;
use App\Models\TourismDestination;
use App\Models\TourismDestinationMedium;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TourismScope
{
    public function __construct(private readonly FinanceScope $villages) {}

    public function apply(User $user, Builder $query): Builder
    {
        $ids = $this->villages->villages($user)->select('villages.id');

        return match ($query->getModel()::class) {
            TourismAttraction::class, TourismDailyVisit::class, TourismDestinationMedium::class => $query->whereHas('destination', fn (Builder $q) => $q->withTrashed()->whereIn('village_id', $ids)),
            default => $user->activeRoleCode() === 'super_admin' ? $query : $query->whereIn('village_id', $ids),
        };
    }

    public function destinations(User $user, bool $withTrashed = false): Builder
    {
        $q = TourismDestination::query();
        if ($withTrashed) {
            $q->withTrashed();
        }

return $this->apply($user, $q);
    }

    public function allows(User $user, TourismDestination $destination): bool
    {
        return $this->villages->allowsVillage($user, (int) $destination->village_id);
    }
}
