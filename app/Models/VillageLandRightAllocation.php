<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['village_land_parcel_id', 'right_type', 'area_sqm', 'current_key', 'source', 'valid_from', 'ended_at', 'created_by', 'ended_by', 'end_reason'])]
class VillageLandRightAllocation extends Model
{
    protected function casts(): array
    {
        return ['area_sqm' => 'decimal:2', 'valid_from' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
