<?php

namespace App\Actions;

use App\Jobs\GeneratePopulationReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\PopulationExportAccess;
use App\Support\PopulationReportData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RequestPopulationReportExport
{
    public function __construct(private readonly RecordUserActivity $activity) {}

    public function handle(User $actor, array $filters, string $format): ReportExport
    {
        abort_unless($actor->hasPermission('population.view') && $actor->hasPermission('laporan.view') && $actor->hasPermission('laporan.export'), 403);
        $validator = validator([...$filters, 'format' => strtolower($format)], [
            'type' => ['required', Rule::in(array_keys(PopulationReportData::TYPES))],
            'start' => ['required', 'date', 'before_or_equal:end'],
            'end' => ['required', 'date', 'after_or_equal:start', 'before_or_equal:today'],
            'search' => ['nullable', 'string', 'max:255'],
            'format' => ['required', Rule::in(['csv', 'xlsx'])],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $export = DB::transaction(function () use ($actor, $filters, $format): ReportExport {
            $export = ReportExport::query()->create([
                'user_id' => $actor->id,
                'active_role_code' => $actor->activeRoleCode(),
                'access_scope' => PopulationExportAccess::snapshot($actor),
                'report_type' => 'POPULATION',
                'format' => strtolower($format),
                'filters' => $filters,
                'status' => 'QUEUED',
                'expires_at' => now()->addDays(7),
            ]);
            GeneratePopulationReportExport::dispatch($export->id)->afterCommit();

            return $export;
        });

        $this->activity->handle($actor, 'POPULATION_REPORT_EXPORT_QUEUED', 'Ekspor laporan kependudukan dimasukkan ke antrean.', $export, after: ['format' => $export->format, 'type' => $filters['type']]);

        return $export;
    }
}
