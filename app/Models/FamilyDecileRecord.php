<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'family_card_id', 'value_type', 'decile', 'source_type', 'source_name',
    'source_period', 'reference_number', 'source_date', 'evidence_path',
    'evidence_original_name', 'evidence_mime', 'evidence_size', 'evidence_checksum',
    'notes', 'status',
    'recorded_by', 'reviewed_by', 'reviewed_at', 'review_note',
    'voided_by', 'voided_at', 'void_reason',
])]
class FamilyDecileRecord extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['decile' => 'integer', 'source_date' => 'date', 'reviewed_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
