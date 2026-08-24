<?php

namespace App\Jobs;

use App\Models\VillageAnnouncement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAnnouncementSchedule implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function handle(): void
    {
        VillageAnnouncement::query()->where('status', 'SCHEDULED')->where('starts_at', '<=', now())
            ->update(['status' => 'PUBLISHED', 'published_at' => now()]);
        VillageAnnouncement::query()->where('status', 'PUBLISHED')->whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->update(['status' => 'EXPIRED']);
    }
}
