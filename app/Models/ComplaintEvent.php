<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'complaint_id', 'actor_id', 'from_status', 'to_status', 'action', 'notes', 'metadata', 'occurred_at'])]
class ComplaintEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['notes' => 'encrypted', 'metadata' => 'encrypted:array', 'occurred_at' => 'datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
