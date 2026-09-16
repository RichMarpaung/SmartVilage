<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['uid', 'tourism_destination_id', 'code', 'name', 'type', 'description', 'is_active', 'created_by'])]
class TourismAttraction extends Model
{
    use HasUid, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(TourismDestination::class, 'tourism_destination_id')->withTrashed();
    }
}
