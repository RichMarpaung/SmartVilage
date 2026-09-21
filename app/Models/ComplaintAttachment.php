<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'complaint_id', 'follow_up_id', 'kind', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'visibility', 'uploaded_by', 'inactive_at'])]
class ComplaintAttachment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['inactive_at' => 'datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
