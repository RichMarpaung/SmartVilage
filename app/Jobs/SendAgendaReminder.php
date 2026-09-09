<?php

namespace App\Jobs;

use App\Models\AgendaReminder;
use App\Notifications\AgendaReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendAgendaReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $reminderId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $reminder = AgendaReminder::query()->with(['agenda', 'recipient'])->lockForUpdate()->find($this->reminderId);
            if (! $reminder || $reminder->status !== 'PENDING' || $reminder->agenda->status !== 'SCHEDULED') {
                return;
            }
            if (! $reminder->recipient->is_active) {
                $reminder->update(['status' => 'CANCELLED', 'error_message' => 'Penerima tidak lagi aktif.']);

                return;
            }
            $reminder->recipient->notify(new AgendaReminderNotification($reminder->agenda));
            $reminder->update(['status' => 'SENT', 'sent_at' => now(), 'error_message' => null]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        AgendaReminder::query()->whereKey($this->reminderId)->where('status', 'PENDING')->update(['status' => 'FAILED', 'error_message' => mb_substr($exception?->getMessage() ?? 'Reminder gagal dikirim.', 0, 4000)]);
    }
}
