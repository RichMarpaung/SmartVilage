<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_survey_id', 'kind', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'uploaded_by', 'inactive_at'])]
class VillageLandSurveyMedium extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'inactive_at' => 'datetime'];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcelSurvey::class, 'village_land_parcel_survey_id');
    }
}
