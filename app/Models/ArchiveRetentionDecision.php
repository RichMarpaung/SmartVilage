<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'digital_archive_id', 'decision', 'previous_retention_until', 'new_retention_until', 'reason', 'decided_by', 'decided_at'])]
class ArchiveRetentionDecision extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['previous_retention_until' => 'date', 'new_retention_until' => 'date', 'decided_at' => 'datetime'];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
