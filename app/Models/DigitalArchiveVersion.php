<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'digital_archive_id', 'version_number', 'variant_type', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'is_current', 'uploaded_by'])]
class DigitalArchiveVersion extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }

    public function ocrJobs(): HasMany
    {
        return $this->hasMany(OcrJob::class);
    }
}
