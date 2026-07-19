<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'outgoing_letter_id', 'version_number', 'stage', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'created_by'])]
class OutgoingLetterVersion extends Model
{
    use HasUid;

    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class);
    }
}
