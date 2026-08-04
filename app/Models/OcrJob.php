<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'digital_archive_version_id', 'engine', 'languages', 'status', 'raw_text', 'corrected_text', 'confidence', 'metadata_suggestions', 'attempts', 'error_message', 'started_at', 'finished_at', 'queued_by', 'reviewed_by', 'reviewed_at'])]
class OcrJob extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'metadata_suggestions' => 'array', 'confidence' => 'decimal:2',
            'started_at' => 'datetime', 'finished_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DigitalArchiveVersion::class, 'digital_archive_version_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
