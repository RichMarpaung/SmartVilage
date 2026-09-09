<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'category', 'resident_id', 'family_card_id', 'family_socioeconomic_profile_id', 'classification', 'severity',
    'source', 'reference_number', 'assessed_at', 'valid_from', 'valid_until',
    'lives_alone', 'needs_companion', 'companion_name', 'assistive_device',
    'accessibility_needs', 'mobility_condition', 'needs_home_visit',
    'emergency_contact', 'notes', 'status', 'submitted_by', 'verified_by',
    'verified_at', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at',
    'review_note',
])]
class SpecialPopulationRecord extends Model
{
    use HasUid;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'assessed_at' => 'date',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'lives_alone' => 'boolean',
            'needs_companion' => 'boolean',
            'needs_home_visit' => 'boolean',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function scopeActiveDisability(Builder $query): Builder
    {
        return $query->where('category', 'DISABILITY')
            ->where('status', 'APPROVED')
            ->where(fn (Builder $dates) => $dates->whereNull('valid_from')->orWhereDate('valid_from', '<=', today()))
            ->where(fn (Builder $dates) => $dates->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class)->withTrashed();
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function socioeconomicProfile(): BelongsTo
    {
        return $this->belongsTo(FamilySocioeconomicProfile::class, 'family_socioeconomic_profile_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
