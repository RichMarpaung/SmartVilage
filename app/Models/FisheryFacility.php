<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'hamlet_id', 'village_land_parcel_id', 'code', 'name', 'type', 'area_sqm', 'capacity', 'latitude', 'longitude', 'status', 'notes'])]
class FisheryFacility extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['area_sqm' => 'decimal:2', 'capacity' => 'decimal:3', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function landParcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FisheryFacilityAssignment::class);
    }
}
