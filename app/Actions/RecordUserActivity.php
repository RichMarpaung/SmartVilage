<?php

namespace App\Actions;

use App\Models\User;
use App\Models\UserActivityLog;

class RecordUserActivity
{
    public function handle(User $actor, string $action, string $description, ?User $subject = null, ?array $before = null, ?array $after = null): UserActivityLog
    {
        return UserActivityLog::query()->create([
            'actor_id' => $actor->id,
            'subject_user_id' => $subject?->id,
            'action' => $action,
            'description' => $description,
            'before_payload' => $before,
            'after_payload' => $after,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
