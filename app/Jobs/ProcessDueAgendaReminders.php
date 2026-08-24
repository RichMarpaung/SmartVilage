<?php

namespace App\Jobs;

use App\Models\AgendaReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessDueAgendaReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function handle(): void
    {
        AgendaReminder::query()->where('status', 'PENDING')->where('remind_at', '<=', now())->orderBy('id')
            ->chunkById(100, fn ($reminders) => $reminders->each(fn (AgendaReminder $reminder) => SendAgendaReminder::dispatch($reminder->id)));
    }
}
