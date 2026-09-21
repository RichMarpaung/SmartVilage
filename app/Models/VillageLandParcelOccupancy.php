<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'occupant_type', 'resident_id', 'family_card_id', 'institution_id', 'occupant_name_snapshot', 'external_reason', 'tenure_type', 'source_archive_link_id', 'current_key', 'valid_from', 'valid_until', 'created_by', 'ended_by', 'end_reason'])]
class VillageLandParcelOccupancy extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
