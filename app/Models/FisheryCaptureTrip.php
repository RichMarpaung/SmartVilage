<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'fishery_actor_id', 'fishery_group_id', 'fishery_vessel_id', 'landing_hamlet_id', 'departed_at', 'arrived_at', 'status', 'notes', 'created_by', 'verified_by', 'verified_at'])]
class FisheryCaptureTrip extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['departed_at' => 'datetime', 'arrived_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(FisheryActor::class, 'fishery_actor_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FisheryGroup::class, 'fishery_group_id');
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(FisheryVessel::class, 'fishery_vessel_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(FisheryCaptureRecord::class);
    }
}
