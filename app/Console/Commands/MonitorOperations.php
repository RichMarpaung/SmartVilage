<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MonitorOperations extends Command
{
    protected $signature = 'smart-village:monitor';

    protected $description = 'Memeriksa ambang operasional dan mengirim alert ke channel log';

    public function handle(): int
    {
        $alerts = [];
        $heartbeat = Cache::get('operations:scheduler-heartbeat');
        if (! $heartbeat || CarbonImmutable::parse($heartbeat)->diffInSeconds(now()) > config('operations.scheduler_stale_seconds')) {
            $alerts[] = 'Scheduler heartbeat berhenti atau terlambat.';
        }
        $backlog = DB::table('jobs')->count();
        if ($backlog > config('operations.queue_backlog_warning')) {
            $alerts[] = "Queue backlog mencapai {$backlog} job.";
        }
        $failed = DB::table('failed_jobs')->count();
        if ($failed > 0) {
            $alerts[] = "Terdapat {$failed} failed job.";
        }
        $freeMb = (int) floor(disk_free_space(Storage::disk('local')->path('')) / 1024 / 1024);
        if ($freeMb < config('operations.disk_free_warning_mb')) {
            $alerts[] = "Ruang disk tersisa {$freeMb} MB.";
        }
        $latestBackup = collect(Storage::disk(config('operations.backup_disk'))->files('backups'))->sortDesc()->first();
        if (! $latestBackup || Storage::disk(config('operations.backup_disk'))->lastModified($latestBackup) < now()->subHours(config('operations.backup_max_age_hours'))->timestamp) {
            $alerts[] = 'Backup terbaru hilang atau melewati SLA.';
        }

        foreach ($alerts as $message) {
            Log::critical('SMART_VILLAGE_OPERATIONAL_ALERT', ['message' => $message, 'owner' => config('operations.incident_owner')]);
            $this->error($message);
        }

        return $alerts === [] ? self::SUCCESS : self::FAILURE;
    }
}
