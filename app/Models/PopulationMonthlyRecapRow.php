<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'population_monthly_recap_id', 'hamlet_id', 'area_name_snapshot',
    'opening_wna_male', 'opening_wna_female', 'opening_wni_male', 'opening_wni_female', 'opening_family_heads', 'opening_family_members',
    'birth_wna_male', 'birth_wna_female', 'birth_wni_male', 'birth_wni_female',
    'arrival_wna_male', 'arrival_wna_female', 'arrival_wni_male', 'arrival_wni_female',
    'death_wna_male', 'death_wna_female', 'death_wni_male', 'death_wni_female',
    'departure_wna_male', 'departure_wna_female', 'departure_wni_male', 'departure_wni_female',
    'closing_wna_male', 'closing_wna_female', 'closing_wni_male', 'closing_wni_female', 'closing_family_heads', 'closing_family_members', 'notes',
])]
class PopulationMonthlyRecapRow extends Model
{
    public function recap(): BelongsTo
    {
        return $this->belongsTo(PopulationMonthlyRecap::class, 'population_monthly_recap_id');
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }
}
