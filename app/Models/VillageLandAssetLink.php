<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['village_id', 'village_land_parcel_id', 'village_asset_id', 'linked_by', 'linked_at', 'current_key', 'ended_by', 'ended_at', 'end_reason'])]
class VillageLandAssetLink extends Model
{
    protected function casts(): array
    {
        return ['linked_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(VillageAsset::class, 'village_asset_id');
    }
}
