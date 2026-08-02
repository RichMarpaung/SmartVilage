<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PopulationReportData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PopulationReportController extends Controller
{
    public function print(Request $request): Response
    {
        [$user, $filters] = $this->validated($request);
        $rows = $this->rows($user, $filters);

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

        return response()->streamDownload(function () use ($user, $filters, $headers): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headers, ';');
            foreach ($this->rows($user, $filters) as $row) {
                fputcsv($stream, $row, ';');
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
        $query = PopulationReportData::applySearch(
            PopulationReportData::query($user, $filters['type'], $filters['start'], $filters['end']),
            $filters['type'],
            $filters['search'] ?? '',
        );

        return $query->limit(10000)->get()
            ->map(fn ($record) => PopulationReportData::row($filters['type'], $record, $filters['end']))
            ->all();
    }
}
