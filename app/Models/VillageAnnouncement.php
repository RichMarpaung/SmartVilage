<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'title', 'content', 'audience', 'starts_at', 'ends_at', 'status', 'review_note', 'created_by', 'reviewed_by', 'reviewed_at', 'published_by', 'published_at', 'retracted_by', 'retracted_at', 'retraction_reason'])]
class VillageAnnouncement extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'reviewed_at' => 'datetime', 'published_at' => 'datetime', 'retracted_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
