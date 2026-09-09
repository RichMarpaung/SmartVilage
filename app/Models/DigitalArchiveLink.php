<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['uid', 'digital_archive_id', 'source_type', 'source_id', 'file_role', 'label'])]
class DigitalArchiveLink extends Model
{
    use HasUid;

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
