<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'uid', 'subject_type', 'subject_id', 'verification_type', 'provider', 'status',
    'external_reference', 'evidence_disk', 'evidence_path', 'snapshot', 'notes',
    'verified_by', 'verified_at',
])]
class PopulationExternalVerification extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'verified_at' => 'datetime'];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
