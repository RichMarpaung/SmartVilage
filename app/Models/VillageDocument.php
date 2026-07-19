<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'digital_archive_id', 'document_type', 'document_number', 'title', 'document_date', 'status', 'created_by'])]
class VillageDocument extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['document_date' => 'date'];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }
}
