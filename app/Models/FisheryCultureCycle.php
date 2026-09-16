<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'village_id', 'fishery_facility_id', 'fish_species_id', 'fishery_actor_id', 'fishery_group_id', 'cycle_number', 'started_at', 'stocked_quantity', 'status', 'closed_at', 'notes', 'created_by'])]
class FisheryCultureCycle extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['started_at' => 'date', 'closed_at' => 'date', 'stocked_quantity' => 'decimal:3'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(FisheryFacility::class, 'fishery_facility_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(FishSpecies::class, 'fish_species_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(FisheryActor::class, 'fishery_actor_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FisheryGroup::class, 'fishery_group_id');
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(FisheryCultureHarvest::class);
    }
}
