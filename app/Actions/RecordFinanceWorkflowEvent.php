<?php

namespace App\Actions;

use App\Models\FinanceWorkflowEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordFinanceWorkflowEvent
{
    public function handle(User $actor, Model $subject, string $event, ?string $from, string $to, ?string $notes = null): FinanceWorkflowEvent
    {
        return FinanceWorkflowEvent::query()->create([
            'village_id' => $subject->getAttribute('village_id'),
            'fiscal_year_id' => $subject->getAttribute('fiscal_year_id'),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_id' => $actor->id,
            'active_role_code' => $actor->activeRoleCode(),
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'occurred_at' => now(),
        ]);
    }
}
