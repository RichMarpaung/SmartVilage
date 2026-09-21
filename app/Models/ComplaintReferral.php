<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'complaint_id', 'target_module', 'requested_by', 'requested_at', 'assigned_user_id', 'status', 'accepted_by', 'accepted_at', 'reason', 'result_summary'])]
class ComplaintReferral extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['reason' => 'encrypted', 'result_summary' => 'encrypted', 'requested_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
