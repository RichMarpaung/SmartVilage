<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['fishery_vessel_id', 'fishery_gear_type_id', 'quantity'])]
class FisheryVesselGear extends Model
{
    public function vessel(): BelongsTo
    {
        return $this->belongsTo(FisheryVessel::class);
    }

    public function gearType(): BelongsTo
    {
        return $this->belongsTo(FisheryGearType::class);
    }
}
