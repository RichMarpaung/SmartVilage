<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'uid', 'registration_number', 'letter_number', 'number_year', 'number_sequence', 'resident_id', 'family_card_id', 'death_date',
    'death_time', 'death_place', 'cause_category', 'death_cause', 'certifier_name',
    'medical_certificate_number', 'reporter_name', 'reporter_nik', 'reporter_resident_id', 'reporter_source', 'reporter_manual_reason',
    'reporter_relationship', 'death_certificate_number', 'death_certificate_date',
    'status', 'approval_required', 'approval_reason', 'submitted_by',
    'verified_by', 'verified_at', 'approved_by', 'approved_at',
    'reviewed_by', 'review_note', 'reviewed_at',
])]
class DeathRegistration extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'death_date' => 'date',
            'death_certificate_date' => 'date',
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

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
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
