<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'uid', 'registration_number', 'letter_number', 'number_year', 'number_sequence', 'family_card_id', 'child_resident_id',
    'mother_resident_id', 'father_resident_id', 'mother_name', 'mother_nik',
    'father_name', 'father_nik', 'child_nik', 'child_name', 'gender', 'citizenship',
    'birth_place', 'birth_date', 'birth_time', 'birth_order', 'birth_type',
    'weight_grams', 'length_cm', 'birth_attendant', 'birth_facility', 'religion',
    'reporter_name', 'reporter_nik', 'reporter_resident_id', 'reporter_source', 'reporter_manual_reason', 'reporter_relationship', 'birth_certificate_number',
    'birth_certificate_date', 'status', 'approval_required', 'approval_reason',
    'submitted_by', 'verified_by', 'verified_at', 'approved_by', 'approved_at',
    'reviewed_by', 'review_note', 'reviewed_at',
])]
class BirthRegistration extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'birth_certificate_date' => 'date',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'approval_required' => 'boolean',
            'length_cm' => 'decimal:2',
        ];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'child_resident_id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'mother_resident_id');
    }

    public function father(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'father_resident_id');
    }

    public function reporterResident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'reporter_resident_id')->withTrashed();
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
