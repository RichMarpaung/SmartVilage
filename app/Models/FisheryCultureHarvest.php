<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_culture_cycle_id', 'fishery_unit_id', 'harvested_at', 'quantity', 'quantity_kg', 'farmgate_price', 'status', 'notes', 'recorded_by', 'verified_by', 'verified_at'])]
class FisheryCultureHarvest extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['harvested_at' => 'date', 'quantity' => 'decimal:3', 'quantity_kg' => 'decimal:3', 'farmgate_price' => 'decimal:2', 'verified_at' => 'datetime'];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(FisheryCultureCycle::class, 'fishery_culture_cycle_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(FisheryUnit::class, 'fishery_unit_id');
    }
}
