<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'village_id', 'object_number', 'classification_id', 'name', 'description',
    'hamlet_id', 'neighborhood_unit_id', 'address_text', 'land_area_sqm',
    'building_area_sqm', 'tax_value', 'latitude', 'longitude', 'geojson', 'verification_status',
    'verified_by', 'verified_at', 'verification_notes', 'version', 'created_by', 'updated_by',
])]
class VillageTaxObject extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['land_area_sqm' => 'decimal:2', 'building_area_sqm' => 'decimal:2', 'tax_value' => 'decimal:2', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'geojson' => 'array', 'verified_at' => 'datetime', 'version' => 'integer'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(VillageTaxObjectClassification::class, 'classification_id');
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(VillageTaxObjectOwnership::class, 'tax_object_id');
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(VillageTaxSurvey::class, 'tax_object_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(VillageTaxObjectMedium::class, 'tax_object_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(VillageTaxObjectEvent::class, 'tax_object_id');
    }
}
