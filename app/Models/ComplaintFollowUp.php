<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'complaint_id', 'complaint_assignment_id', 'action_type', 'occurred_at', 'public_summary', 'internal_notes', 'result_status', 'recorded_by'])]
class ComplaintFollowUp extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'internal_notes' => 'encrypted'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
