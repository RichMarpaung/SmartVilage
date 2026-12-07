<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'uid', 'registration_number', 'letter_number', 'number_year', 'number_sequence', 'movement_type', 'resident_id', 'nik',
    'family_card_number', 'full_name', 'nickname', 'gender', 'citizenship', 'family_relationship', 'birth_place', 'birth_date',
    'origin_village_id', 'destination_village_id', 'local_hamlet_id', 'local_neighborhood_unit_id', 'origin_address',
    'destination_address', 'movement_date', 'movement_reason',
    'movement_classification', 'family_members_count', 'reporter_name',
    'reporter_nik', 'reporter_resident_id', 'reporter_source', 'reporter_manual_reason', 'reporter_relationship', 'status', 'submitted_by',
    'approval_required', 'approval_reason', 'verified_by', 'verified_at',
    'approved_by', 'approved_at', 'reviewed_by', 'review_note', 'reviewed_at',
])]
class MovementRegistration extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'movement_date' => 'date',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'approval_required' => 'boolean',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function reporterResident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'reporter_resident_id')->withTrashed();
    }

    public function originVillage(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'origin_village_id');
    }

    public function destinationVillage(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'destination_village_id');
    }

    public function localHamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class, 'local_hamlet_id');
    }

    public function localNeighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class, 'local_neighborhood_unit_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reconciliation(): MorphOne
    {
        return $this->morphOne(PopulationReconciliation::class, 'subject');
    }
}
