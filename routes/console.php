<?php

use App\Jobs\CleanupExpiredReportExports;
use App\Jobs\ProcessAnnouncementSchedule;
use App\Jobs\ProcessDueAgendaReminders;
use App\Jobs\SendStuntingReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => Cache::put('operations:scheduler-heartbeat', now()->toIso8601String(), now()->addMinutes(10)))
    ->name('operations:scheduler-heartbeat')->everyMinute()->withoutOverlapping();
Schedule::job(new ProcessDueAgendaReminders)->name('agenda:due-reminders')->everyMinute()->withoutOverlapping();
Schedule::job(new SendStuntingReminders)->name('stunting:due-reminders')->everyMinute()->withoutOverlapping();
Schedule::job(new ProcessAnnouncementSchedule)->name('announcements:publish')->everyMinute()->withoutOverlapping();
Schedule::job(new CleanupExpiredReportExports)->name('exports:cleanup')->hourly()->withoutOverlapping();
Schedule::command('smart-village:monitor')->name('operations:monitor')->everyFiveMinutes()->withoutOverlapping();
