<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'resident_document_id', 'version_number', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'is_current', 'uploaded_by', 'notes'])]
class ResidentDocumentVersion extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ResidentDocument::class, 'resident_document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
