<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'fishery_vessel_id', 'fishery_actor_id', 'fishery_group_id', 'village_asset_id', 'role', 'valid_from', 'valid_until', 'is_active'])]
class FisheryVesselAssignment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'is_active' => 'boolean'];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(FisheryVessel::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(FisheryActor::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FisheryGroup::class);
    }

    public function villageAsset(): BelongsTo
    {
        return $this->belongsTo(VillageAsset::class);
    }
}
