<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid',
    'resident_id',
    'type',
    'category',
    'status',
    'before_payload',
    'proposed_payload',
    'source_type',
    'source_reference',
    'source_updated_at',
    'source_metadata',
    'submitted_by',
    'reviewed_by',
    'review_note',
    'reviewed_at',
])]
class PopulationChangeRequest extends Model
{
    use HasFactory;
    use HasUid;

    protected function casts(): array
    {
        return [
            'before_payload' => 'array',
            'proposed_payload' => 'array',
            'source_metadata' => 'array',
            'source_updated_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
