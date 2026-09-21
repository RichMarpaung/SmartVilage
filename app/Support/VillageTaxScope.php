<?php

namespace App\Support;

use App\Models\User;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxpayer;
use Illuminate\Database\Eloquent\Builder;

class VillageTaxScope
{
    public function __construct(private AdministrationScope $administration) {}

    /** @param Builder<VillageTaxObject|VillageTaxpayer> $query */
    public function apply(User $actor, Builder $query, string $column = 'village_id'): Builder
    {
        return $this->administration->apply($actor, $query, $column);
    }

    public function allowsVillage(User $actor, int $villageId): bool
    {
        return $this->administration->allowsVillage($actor, $villageId);
    }
}
