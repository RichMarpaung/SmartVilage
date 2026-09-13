<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable(['uid', 'village_id', 'village_land_parcel_id', 'agriculture_group_id', 'code', 'name', 'area_sqm', 'soil_type', 'irrigation_type', 'latitude', 'longitude', 'notes'])]
class AgricultureLand extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['area_sqm' => 'decimal:2', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function actors(): HasMany
    {
        return $this->hasMany(AgricultureLandActor::class);
    }

    public function ownerActor(): HasOne
    {
        return $this->hasOne(AgricultureLandActor::class)->where('role', 'OWNER')->where('is_active', true);
    }

    public function operatorActor(): HasOne
    {
        return $this->hasOne(AgricultureLandActor::class)->where('role', 'OPERATOR')->where('is_active', true);
    }

    public function owner(): HasOneThrough
    {
        return $this->hasOneThrough(AgricultureFarmer::class, AgricultureLandActor::class, 'agriculture_land_id', 'id', 'id', 'agriculture_farmer_id')->where('agriculture_land_actors.role', 'OWNER')->where('agriculture_land_actors.is_active', true);
    }

    public function operator(): HasOneThrough
    {
        return $this->hasOneThrough(AgricultureFarmer::class, AgricultureLandActor::class, 'agriculture_land_id', 'id', 'id', 'agriculture_farmer_id')->where('agriculture_land_actors.role', 'OPERATOR')->where('agriculture_land_actors.is_active', true);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AgricultureGroup::class, 'agriculture_group_id');
    }

    public function villageLandParcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class);
    }
}
