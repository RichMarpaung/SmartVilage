<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['uid', 'village_id', 'fiscal_year_id', 'subject_type', 'subject_id', 'actor_id', 'active_role_code', 'event', 'from_status', 'to_status', 'notes', 'occurred_at'])]
class FinanceWorkflowEvent extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
