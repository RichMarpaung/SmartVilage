<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdministrationReportData;
use App\Support\SafeCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdministrationReportController extends Controller
{
    public function print(Request $request): Response
    {
        [$user, $filters] = $this->validated($request);

        return Pdf::loadView('administration-reports.print', [
            'title' => AdministrationReportData::TYPES[$filters['type']], 'headers' => AdministrationReportData::headers($filters['type']),
            'rows' => $this->rows($user, $filters), 'start' => $filters['start'], 'end' => $filters['end'],
        ])->setPaper('a4', 'landscape')->stream("laporan-administrasi-{$filters['type']}-{$filters['end']}.pdf");
    }

    public function download(Request $request): StreamedResponse
    {
        [$user, $filters] = $this->validated($request);
        $headers = AdministrationReportData::headers($filters['type']);

        return response()->streamDownload(function () use ($user, $filters, $headers): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            SafeCsv::write($stream, $headers);
            foreach (AdministrationReportData::query($user, $filters)->cursor() as $record) {
                SafeCsv::write($stream, AdministrationReportData::row($filters['type'], $record));
            }
            fclose($stream);
        }, 'laporan-administrasi-'.strtolower($filters['type']).'-'.$filters['end'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validated(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('laporan_administrasi.view'), 403);
        if ($request->routeIs('administration-reports.download')) {
            abort_unless($user->hasPermission('laporan_administrasi.export'), 403);
        }
        $filters = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(AdministrationReportData::TYPES))],
            'start' => ['required', 'date', 'before_or_equal:end'], 'end' => ['required', 'date', 'after_or_equal:start'],
            'village_id' => ['nullable', 'integer', 'exists:villages,id'], 'status' => ['nullable', 'string', 'max:32'],
            'classification' => ['nullable', 'string', 'max:64'],
        ]);

        return [$user, $filters];
    }

    private function rows(User $user, array $filters): array
    {
        return AdministrationReportData::query($user, $filters)->get()->map(fn ($record) => AdministrationReportData::row($filters['type'], $record))->all();
    }
}
