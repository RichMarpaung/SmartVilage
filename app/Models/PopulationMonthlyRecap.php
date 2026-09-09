<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'year', 'month', 'status', 'is_initial_baseline', 'notes', 'prepared_by', 'prepared_at', 'finalized_by', 'finalized_at'])]
class PopulationMonthlyRecap extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_initial_baseline' => 'boolean', 'prepared_at' => 'datetime', 'finalized_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(PopulationMonthlyRecapRow::class);
    }
}
