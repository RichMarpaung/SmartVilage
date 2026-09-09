<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'uid', 'village_id', 'archive_folder_id', 'source_type', 'source_id', 'archive_number', 'title',
    'category', 'classification_code', 'description', 'document_date',
    'retention_until', 'access_level', 'status', 'ocr_status', 'search_text', 'base_search_text',
    'created_by', 'confirmed_by', 'confirmed_at',
])]
class DigitalArchive extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'document_date' => 'date', 'retention_until' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(ArchiveFolder::class, 'archive_folder_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DigitalArchiveLink::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DigitalArchiveVersion::class);
    }

    public function ocrJobs(): HasManyThrough
    {
        return $this->hasManyThrough(OcrJob::class, DigitalArchiveVersion::class);
    }

    public function retentionDecisions(): HasMany
    {
        return $this->hasMany(ArchiveRetentionDecision::class);
    }
}
