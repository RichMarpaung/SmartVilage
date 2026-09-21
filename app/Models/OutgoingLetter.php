<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'letter_type', 'resident_id', 'sktm_details', 'uid', 'village_id', 'letter_number', 'number_year', 'number_sequence',
    'letter_date', 'recipient_name', 'recipient_institution', 'recipient_address',
    'subject', 'body', 'classification_code', 'security_level', 'priority',
    'status', 'signer_id', 'created_by', 'prechecked_by', 'prechecked_at',
    'reviewed_by', 'reviewed_at', 'approved_by', 'approved_at', 'signed_by',
    'signed_at', 'numbered_by', 'numbered_at', 'archived_by', 'archived_at',
    'revision_requested_by', 'revision_requested_at', 'revision_note',
])]
class OutgoingLetter extends Model
{
    use HasUid;

    protected $attributes = ['letter_type' => 'GENERAL'];

    protected function casts(): array
    {
        return [
            'sktm_details' => 'array', 'letter_date' => 'date', 'prechecked_at' => 'datetime',
            'reviewed_at' => 'datetime', 'approved_at' => 'datetime',
            'signed_at' => 'datetime', 'numbered_at' => 'datetime',
            'archived_at' => 'datetime', 'revision_requested_at' => 'datetime',
        ];
    }

    public function serviceStatus(): string
    {
        return match ($this->status) {
            'IN_PRECHECK', 'IN_REVIEW' => 'PENDING',
            'PENDING_APPROVAL', 'APPROVED' => 'VERIFIED',
            'NUMBERED', 'DISTRIBUTED', 'ARCHIVED' => 'APPROVED',
            'REVISION_REQUIRED' => 'REJECTED',
            default => $this->status,
        };
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(OutgoingLetterVersion::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(LetterDistribution::class);
    }

    public function generalAgendaEntry(): HasOne
    {
        return $this->hasOne(GeneralAgendaEntry::class);
    }
}
