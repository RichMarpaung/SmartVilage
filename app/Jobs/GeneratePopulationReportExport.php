<?php

namespace App\Jobs;

use App\Actions\RecordUserActivity;
use App\Models\ReportExport;
use App\Support\LocalTime;
use App\Support\PopulationExportAccess;
use App\Support\PopulationReportData;
use App\Support\SafeCsv;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class GeneratePopulationReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 900;

    /** @var list<int> */
    public array $backoff = [60, 180, 600];

    public function __construct(public readonly int $exportId) {}

    public function handle(RecordUserActivity $activity): void
    {
        $export = ReportExport::query()->with('user.roles.permissions')->findOrFail($this->exportId);
        if ($export->status === 'COMPLETED') {
            return;
        }
        if (filled($export->active_role_code)) {
            $export->user->useActiveRole($export->active_role_code);
        }
        if (! PopulationExportAccess::allows($export->user, $export)) {
            $export->update(['status' => 'FAILED', 'error_message' => 'Hak akses ekspor sudah tidak aktif.']);

            return;
        }

        $export->update(['status' => 'PROCESSING', 'started_at' => now(), 'error_message' => null]);
        $filters = $export->filters;
        $name = 'laporan-kependudukan-'.strtolower($filters['type']).'-'.$filters['end'].'-'.$export->uid.'.'.$export->format;
        $path = "exports/population/{$export->user_id}/{$name}";
        Storage::disk('local')->makeDirectory(dirname($path));

        try {
            $rowCount = $export->format === 'xlsx'
                ? $this->writeXlsx($export, $path)
                : $this->writeCsv($export, $path);
            $absolutePath = Storage::disk('local')->path($path);
            $export->update([
                'status' => 'COMPLETED',
                'disk' => 'local',
                'path' => $path,
                'original_name' => $name,
                'size_bytes' => Storage::disk('local')->size($path),
                'checksum' => hash_file('sha256', $absolutePath),
                'row_count' => $rowCount,
                'completed_at' => now(),
            ]);
            $activity->handle($export->user, 'POPULATION_REPORT_EXPORT_COMPLETED', 'Ekspor laporan kependudukan selesai dibuat.', $export, after: ['format' => $export->format, 'row_count' => $rowCount]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            $export->update(['status' => 'FAILED', 'error_message' => mb_substr($exception->getMessage(), 0, 4000)]);
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        ReportExport::query()->whereKey($this->exportId)->where('status', '!=', 'COMPLETED')->update([
            'status' => 'FAILED',
            'error_message' => mb_substr($exception?->getMessage() ?? 'Ekspor gagal diproses.', 0, 4000),
        ]);
    }

    private function writeCsv(ReportExport $export, string $path): int
    {
        $stream = fopen(Storage::disk('local')->path($path), 'wb');
        fwrite($stream, "\xEF\xBB\xBF");
        SafeCsv::write($stream, PopulationReportData::headers($export->filters['type']));
        $count = 0;
        foreach ($this->records($export) as $record) {
            SafeCsv::write($stream, PopulationReportData::row($export->filters['type'], $record, $export->filters['end']));
            $count++;
        }
        fclose($stream);

        return $count;
    }

    private function writeXlsx(ReportExport $export, string $path): int
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');
        $metadata = [
            ['Laporan', PopulationReportData::TYPES[$export->filters['type']]],
            ['Periode', $export->filters['start'].' s.d. '.$export->filters['end']],
            ['Sumber', 'Smart Village · data sesuai cakupan akun · mode lokal'],
            ['Dibuat', LocalTime::format(now(), 'd F Y, H:i')],
        ];
        foreach ($metadata as $rowIndex => $row) {
            $sheet->setCellValueExplicit('A'.($rowIndex + 1), $row[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B'.($rowIndex + 1), $row[1], DataType::TYPE_STRING);
        }
        $headers = PopulationReportData::headers($export->filters['type']);
        foreach ($headers as $column => $value) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column + 1).'6', $value, DataType::TYPE_STRING);
        }
        $sheet->getStyle('A6:'.Coordinate::stringFromColumnIndex(count($headers)).'6')->getFont()->setBold(true);
        $sheet->freezePane('A7');
        $count = 0;
        foreach ($this->records($export) as $record) {
            $row = PopulationReportData::row($export->filters['type'], $record, $export->filters['end']);
            foreach ($row as $column => $value) {
                $safe = SafeCsv::sanitize($value === null ? '' : (string) $value);
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column + 1).($count + 7), $safe, DataType::TYPE_STRING);
            }
            $count++;
        }
        $sheet->setAutoFilter('A6:'.Coordinate::stringFromColumnIndex(count($headers)).max(6, $count + 6));
        (new Xlsx($spreadsheet))->save(Storage::disk('local')->path($path));
        $spreadsheet->disconnectWorksheets();

        return $count;
    }

    private function records(ReportExport $export): iterable
    {
        $filters = $export->filters;

        return PopulationReportData::applySearch(
            PopulationReportData::query($export->user, $filters['type'], $filters['start'], $filters['end']),
            $filters['type'],
            $filters['search'] ?? '',
        )->cursor();
    }
}
