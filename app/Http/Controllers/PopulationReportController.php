<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Support\PopulationReportData;
use App\Support\SafeCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PopulationReportController extends Controller
{
    private const PDF_ROW_LIMIT = 1000;

    public function print(Request $request): Response
    {
        [$user, $filters] = $this->validated($request);
        abort_if($this->query($user, $filters)->count() > self::PDF_ROW_LIMIT, 422, 'PDF dibatasi 1.000 baris. Gunakan ekspor CSV/XLSX melalui antrean untuk data lengkap.');
        $rows = $this->rows($user, $filters);
        app(RecordUserActivity::class)->handle($user, 'POPULATION_REPORT_PRINTED', 'Laporan kependudukan dibuat sebagai PDF.', after: ['type' => $filters['type'], 'rows' => count($rows)]);

        return Pdf::loadView('population-reports.print', [
            'title' => PopulationReportData::TYPES[$filters['type']],
            'headers' => PopulationReportData::headers($filters['type']),
            'rows' => $rows,
            'start' => $filters['start'],
            'end' => $filters['end'],
        ])->setPaper('a4', 'landscape')->stream("laporan-kependudukan-{$filters['type']}-{$filters['end']}.pdf");
    }

    public function download(Request $request): StreamedResponse
    {
        [$user, $filters] = $this->validated($request);
        $headers = PopulationReportData::headers($filters['type']);
        app(RecordUserActivity::class)->handle($user, 'POPULATION_REPORT_CSV_DOWNLOADED', 'Laporan kependudukan diekspor sebagai CSV streaming.', after: ['type' => $filters['type']]);

        return response()->streamDownload(function () use ($user, $filters, $headers): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            SafeCsv::write($stream, $headers);
            foreach ($this->query($user, $filters)->cursor() as $record) {
                SafeCsv::write($stream, PopulationReportData::row($filters['type'], $record, $filters['end']));
            }
            fclose($stream);
        }, 'laporan-kependudukan-'.strtolower($filters['type']).'-'.$filters['end'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validated(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('population.view') && $user->hasPermission('laporan.view') && $user->hasPermission('laporan.export'), 403);
        $filters = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(PopulationReportData::TYPES))],
            'start' => ['required', 'date', 'before_or_equal:end'],
            'end' => ['required', 'date', 'after_or_equal:start', 'before_or_equal:today'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return [$user, $filters];
    }

    private function rows(User $user, array $filters): array
    {
        return $this->query($user, $filters)->get()
            ->map(fn ($record) => PopulationReportData::row($filters['type'], $record, $filters['end']))
            ->all();
    }

    private function query(User $user, array $filters): Builder
    {
        return PopulationReportData::applySearch(
            PopulationReportData::query($user, $filters['type'], $filters['start'], $filters['end']),
            $filters['type'],
            $filters['search'] ?? '',
        );
    }
}
