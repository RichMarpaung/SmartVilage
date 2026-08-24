<?php

namespace App\Providers;

use App\Contracts\DigitalSignatureGateway;
use App\Contracts\OcrEngine;
use App\Contracts\PopulationRegistryGateway;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\SpecialPopulationRecord;
use App\Observers\AuditPopulationModelObserver;
use App\Services\ManualDigitalSignatureGateway;
use App\Services\ManualPopulationRegistryGateway;
use App\Services\TesseractOcrEngine;
use App\Support\SensitiveData;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OcrEngine::class, TesseractOcrEngine::class);
        $this->app->bind(PopulationRegistryGateway::class, ManualPopulationRegistryGateway::class);
        $this->app->bind(DigitalSignatureGateway::class, ManualDigitalSignatureGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FamilyCard::observe(AuditPopulationModelObserver::class);
        FamilySocioeconomicProfile::observe(AuditPopulationModelObserver::class);
        SpecialPopulationRecord::observe(AuditPopulationModelObserver::class);

        Queue::failing(function (JobFailed $event): void {
            Log::critical('SMART_VILLAGE_QUEUE_JOB_FAILED', [
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'job' => $event->job->resolveName(),
                'job_uuid' => $event->job->uuid(),
                'exception' => SensitiveData::sanitizeText($event->exception->getMessage()),
            ]);
        });
    }
}
