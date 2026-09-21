<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'owner_type', 'resident_id', 'family_card_id', 'village_organization_id', 'institution_id', 'owner_name_snapshot', 'external_reason', 'role', 'share_basis_points', 'source_archive_link_id', 'current_key', 'valid_from', 'valid_until', 'created_by', 'ended_by', 'end_reason'])]
class VillageLandParcelOwnership extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'share_basis_points' => 'integer'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }
}
