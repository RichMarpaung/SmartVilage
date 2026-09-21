<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'geojson', 'centroid_latitude', 'centroid_longitude', 'bounds', 'calculated_area_sqm', 'declared_area_sqm', 'method', 'accuracy_meters', 'boundary_status', 'overlap_status', 'exception_reason', 'version', 'is_current', 'created_by', 'verified_at'])]
class VillageLandParcelGeometry extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['geojson' => 'array', 'bounds' => 'array', 'is_current' => 'boolean', 'verified_at' => 'datetime', 'calculated_area_sqm' => 'decimal:2'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
