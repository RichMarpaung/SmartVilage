<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'village_id', 'year', 'sequence', 'resident_id', 'full_name', 'gender',
    'identity_type', 'identity_number', 'birth_place', 'birth_date', 'age_years',
    'occupation', 'citizenship', 'origin_country', 'origin_address', 'visit_purpose',
    'visit_purpose_detail', 'destination_type', 'visited_resident_id', 'institution_id',
    'visited_name', 'visited_address', 'arrived_on', 'departed_on', 'notes', 'status',
    'cancellation_reason', 'created_by', 'updated_by', 'cancelled_by', 'cancelled_at',
])]
class TemporaryResidentVisit extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'arrived_on' => 'date', 'departed_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function visitedResident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'visited_resident_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
