<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'complaint_id', 'parent_id', 'from_user_id', 'to_user_id', 'village_official_assignment_id', 'instruction', 'priority', 'due_at', 'status', 'read_at', 'started_at', 'completed_at', 'completion_note'])]
class ComplaintAssignment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['instruction' => 'encrypted', 'completion_note' => 'encrypted', 'due_at' => 'datetime', 'read_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
