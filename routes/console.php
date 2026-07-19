<?php

use App\Jobs\ProcessAnnouncementSchedule;
use App\Jobs\ProcessDueAgendaReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ProcessDueAgendaReminders)->everyMinute()->withoutOverlapping();
Schedule::job(new ProcessAnnouncementSchedule)->everyMinute()->withoutOverlapping();
