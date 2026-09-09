<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'uid', 'village_id', 'hamlet_id', 'neighborhood_unit_id', 'source_type', 'source_id',
    'resident_id', 'family_card_id', 'event_type', 'event_date', 'year', 'month',
    'mutation_sequence', 'nik', 'family_card_number', 'full_name', 'nickname', 'gender',
    'citizenship', 'family_relationship', 'birth_place', 'birth_date', 'origin_address',
    'destination_address', 'death_place', 'notes', 'is_backfilled', 'registered_by', 'registered_at',
])]
class PopulationRegisterEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['event_date' => 'date', 'birth_date' => 'date', 'is_backfilled' => 'boolean', 'registered_at' => 'datetime'];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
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
