<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid', 'social_assistance_program_id', 'family_card_id', 'recipient_type', 'resident_id',
    'recipient_key', 'active_recipient_key', 'family_socioeconomic_profile_id',
    'special_population_record_id', 'source', 'eligibility_notes', 'proposal_notes',
    'requested_value', 'approved_value', 'status', 'submitted_by', 'submitted_at',
    'verified_by', 'verified_at', 'verification_notes', 'decided_by', 'decided_at',
    'decision_notes', 'decision_method', 'decision_reference', 'decision_date',
    'decision_document_disk', 'decision_document_path', 'decision_document_original_name',
    'decision_document_mime', 'decision_document_size', 'decision_document_checksum',
    'identity_snapshot', 'created_by', 'updated_by',
])]
class SocialAssistanceApplication extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'requested_value' => 'decimal:2', 'approved_value' => 'decimal:2',
            'submitted_at' => 'datetime', 'verified_at' => 'datetime', 'decided_at' => 'datetime',
            'decision_date' => 'date', 'decision_document_size' => 'integer',
            'identity_snapshot' => 'encrypted:array',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(SocialAssistanceProgram::class, 'social_assistance_program_id');
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function socioeconomicProfile(): BelongsTo
    {
        return $this->belongsTo(FamilySocioeconomicProfile::class, 'family_socioeconomic_profile_id');
    }

    public function specialPopulationRecord(): BelongsTo
    {
        return $this->belongsTo(SpecialPopulationRecord::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function decisionMaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SocialAssistanceApplicationEvent::class)->orderBy('occurred_at');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(SocialAssistanceDistribution::class)->orderBy('sequence_number');
    }

    public function activeDistributions(): HasMany
    {
        return $this->hasMany(SocialAssistanceDistribution::class)->whereNull('voided_at');
    }

    public function distributedValue(): float
    {
        return (float) $this->activeDistributions()->sum('value');
    }
}
