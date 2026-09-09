<?php

namespace App\Actions;

use App\Models\User;
use App\Models\UserActivityLog;
use App\Support\SensitiveData;
use Illuminate\Database\Eloquent\Model;

class RecordUserActivity
{
    public function handle(User $actor, string $action, string $description, ?Model $subject = null, ?array $before = null, ?array $after = null, ?int $villageId = null): UserActivityLog
    {
        $resolvedVillageId = $villageId ?? $subject?->getAttribute('village_id');
        $resolvedDistrictId = $subject?->getAttribute('district_id');
        $resolvedRegencyId = $subject?->getAttribute('regency_id');

        if (! $resolvedVillageId && $subject instanceof User && $subject->scope_type === 'village') {
            $resolvedVillageId = $subject->scope_id;
        }

        return UserActivityLog::query()->create([
            'actor_id' => $actor->id,
            'subject_user_id' => $subject instanceof User ? $subject->id : null,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'village_id' => $resolvedVillageId,
            'district_id' => $resolvedDistrictId,
            'regency_id' => $resolvedRegencyId,
            'active_role_code' => $actor->activeRoleCode(),
            'correlation_id' => request()->attributes->get('correlation_id'),
            'action' => $action,
            'description' => $description,
            'before_payload' => SensitiveData::sanitizePayload($before),
            'after_payload' => SensitiveData::sanitizePayload($after),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
