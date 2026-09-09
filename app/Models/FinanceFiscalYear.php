<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uid', 'village_id', 'year', 'starts_at', 'ends_at', 'status', 'created_by', 'closed_by', 'closed_at'])]
class FinanceFiscalYear extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'closed_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function budget(): HasOne
    {
        return $this->hasOne(VillageBudget::class, 'fiscal_year_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(VillageFinanceTransaction::class, 'fiscal_year_id');
    }
}
