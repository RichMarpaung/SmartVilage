<?php

namespace App\Support;

use App\Models\Bumdes;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BumdesScope
{
    public function __construct(private FinanceScope $villages) {}

    /** @return Builder<Bumdes> */
    public function apply(User $user, Builder $query): Builder
    {
        return $this->villages->apply($user, $query, 'village_id');
    }

    public function allows(User $user, Bumdes $bumdes): bool
    {
        return $this->villages->allowsVillage($user, (int) $bumdes->village_id);
    }
}
