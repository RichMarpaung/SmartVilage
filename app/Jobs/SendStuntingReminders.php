<?php

namespace App\Jobs;

use App\Models\StuntingVisit;
use App\Notifications\StuntingVisitReminder;
use App\Support\StuntingScope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendStuntingReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        StuntingVisit::where('status', 'SCHEDULED')->whereNull('reminded_at')->where('remind_at', '<=', now())->chunkById(100, function ($visits) {
            foreach ($visits as $visit) {
                DB::transaction(function () use ($visit) {
                    $v = StuntingVisit::lockForUpdate()->findOrFail($visit->id);
                    if ($v->reminded_at || $v->status !== 'SCHEDULED') {
                        return;
                    }
                    $user = $v->responsibleUser->useActiveRole($v->role_code);
                    if ($user->hasRole($v->role_code) && $user->hasPermission('stunting.schedule')
                        && app(StuntingScope::class)->apply($user, StuntingVisit::query())->whereKey($v->id)->exists()) {
                        $user->notify(new StuntingVisitReminder);
                    }
                    // Mark even revoked deliveries: do not leak or retry after reassignment.
                    $v->update(['reminded_at' => now()]);
                });
            }
        });
    }
}
