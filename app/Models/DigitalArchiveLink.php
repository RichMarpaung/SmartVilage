<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['uid', 'digital_archive_id', 'source_type', 'source_id', 'file_role', 'label', 'linked_by', 'ended_by', 'ended_at', 'end_reason'])]
class DigitalArchiveLink extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['ended_at' => 'datetime'];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
