<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_capture_trip_id', 'fish_species_id', 'fishery_unit_id', 'quantity', 'quantity_kg', 'farmgate_price', 'notes'])]
class FisheryCaptureRecord extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'quantity_kg' => 'decimal:3', 'farmgate_price' => 'decimal:2'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(FisheryCaptureTrip::class, 'fishery_capture_trip_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class, 'fish_species_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(FisheryUnit::class, 'fishery_unit_id');
    }
}
