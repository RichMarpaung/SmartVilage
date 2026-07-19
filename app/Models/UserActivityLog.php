<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['uid', 'actor_id', 'subject_user_id', 'subject_type', 'subject_id', 'village_id', 'active_role_code', 'action', 'description', 'before_payload', 'after_payload', 'ip_address', 'user_agent', 'occurred_at'])]
class UserActivityLog extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['before_payload' => 'array', 'after_payload' => 'array', 'occurred_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subjectUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }
}
