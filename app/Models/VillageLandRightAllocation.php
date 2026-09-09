<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['village_land_parcel_id', 'right_type', 'area_sqm'])]
class VillageLandRightAllocation extends Model
{
    protected function casts(): array
    {
        return ['area_sqm' => 'decimal:2'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
