<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['uid', 'tourism_destination_id', 'disk', 'path', 'mime_type', 'size_bytes', 'caption', 'sort_order', 'created_by'])]
class TourismDestinationMedium extends Model
{
    use HasUid, SoftDeletes;

    protected $table = 'tourism_destination_media';

    public function destination(): BelongsTo
    {
        return $this->belongsTo(TourismDestination::class, 'tourism_destination_id')->withTrashed();
    }
}
