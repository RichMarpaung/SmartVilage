<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'agriculture_land_id', 'agriculture_commodity_id', 'agriculture_season_id', 'cycle_number', 'planting_date', 'planted_area_sqm', 'estimated_harvest_date', 'status', 'notes', 'created_by'])]
class AgricultureCultivation extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['cycle_number' => 'integer', 'planting_date' => 'date', 'estimated_harvest_date' => 'date', 'planted_area_sqm' => 'decimal:2'];
    }

    public function land(): BelongsTo
    {
        return $this->belongsTo(AgricultureLand::class, 'agriculture_land_id');
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(AgricultureCommodity::class, 'agriculture_commodity_id');
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(AgricultureSeason::class, 'agriculture_season_id');
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(AgricultureHarvest::class)->orderBy('harvested_at');
    }
}
