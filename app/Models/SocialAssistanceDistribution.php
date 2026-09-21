<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'social_assistance_application_id', 'sequence_number', 'scheduled_for',
    'distributed_at', 'value', 'method', 'location', 'received_by_resident_id',
    'receipt_number', 'evidence_disk', 'evidence_path', 'evidence_original_name',
    'evidence_mime', 'evidence_size', 'evidence_checksum', 'notes', 'distributed_by',
    'voided_at', 'voided_by', 'void_reason',
])]
class SocialAssistanceDistribution extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date', 'distributed_at' => 'date', 'value' => 'decimal:2',
            'evidence_size' => 'integer', 'voided_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SocialAssistanceApplication::class, 'social_assistance_application_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'received_by_resident_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
