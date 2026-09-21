<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_land_parcel_id', 'assignment_id', 'survey_number', 'surveyed_at', 'surveyed_by', 'latitude', 'longitude', 'measured_area_sqm', 'method', 'accuracy_meters', 'notes', 'status', 'submitted_at', 'verified_by', 'verified_at', 'revision_reason'])]
class VillageLandParcelSurvey extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['surveyed_at' => 'datetime', 'submitted_at' => 'datetime', 'verified_at' => 'datetime', 'measured_area_sqm' => 'decimal:2'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(VillageLandSurveyMedium::class);
    }
}
