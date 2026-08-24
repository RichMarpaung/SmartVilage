<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'uid', 'subject_type', 'subject_id', 'status', 'external_provider',
    'external_reference', 'evidence_disk', 'evidence_path', 'proposed_payload',
    'before_payload', 'after_payload', 'prepared_by', 'prepared_at',
    'reconciled_by', 'reconciled_at',
])]
class PopulationReconciliation extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'proposed_payload' => 'array',
            'before_payload' => 'array',
            'after_payload' => 'array',
            'prepared_at' => 'datetime',
            'reconciled_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
