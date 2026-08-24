<?php

namespace App\Livewire;

use App\Actions\RequestPopulationReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\PopulationReportData;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PopulationReports extends Component
{
    public string $type = 'RESIDENTS';

    public string $search = '';

    public string $periodStart = '';

    public string $periodEnd = '';

    public int $page = 1;

    public ?string $exportNotice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('population.view') && $this->user()->hasPermission('laporan.view'), 403);
        $this->periodStart = today()->startOfYear()->format('Y-m-d');
        $this->periodEnd = today()->format('Y-m-d');
    }

    public function updatedType(): void
    {
        abort_unless(array_key_exists($this->type, PopulationReportData::TYPES), 404);
        $this->search = '';
        $this->page = 1;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->type = 'RESIDENTS';
        $this->search = '';
        $this->periodStart = today()->startOfYear()->format('Y-m-d');
        $this->periodEnd = today()->format('Y-m-d');
        $this->page = 1;
        $this->resetValidation();
    }

    public function nextPage(): void
    {
        if ($this->page < $this->table()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function queueExport(string $format, RequestPopulationReportExport $requestExport): void
    {
        $this->validate($this->rules());
        $requestExport->handle($this->user(), $this->queryParameters(), $format);
        $this->exportNotice = 'Ekspor '.strtoupper($format).' dimasukkan ke antrean. Muat ulang daftar jika worker berjalan terpisah.';
    }

    public function render(): View
    {
        $this->validate($this->rules());

        return view('livewire.population-reports', [
            'types' => PopulationReportData::TYPES,
            'headers' => PopulationReportData::headers($this->type),
            'table' => $this->table(),
            'canExport' => $this->user()->hasPermission('laporan.export'),
            'printUrl' => route('population-reports.print', $this->queryParameters()),
            'downloadUrl' => route('population-reports.download', $this->queryParameters()),
            'exports' => ReportExport::query()->where('user_id', $this->user()->id)->where('report_type', 'POPULATION')->latest()->limit(8)->get(),
            'pdfRowLimit' => 1000,
        ]);
    }

    private function table(): array
    {
        $query = PopulationReportData::applySearch(
            PopulationReportData::query($this->user(), $this->type, $this->periodStart, $this->periodEnd),
            $this->type,
            $this->search,
        );
        $perPage = 15;
        $total = $this->type === 'REGIONS' ? (clone $query)->get()->count() : (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);
        $records = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return [
            'rows' => $records->map(fn ($record) => PopulationReportData::row($this->type, $record, $this->periodEnd))->all(),
            'total' => $total,
            'page' => $this->page,
            'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
        ];
    }

    private function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', array_keys(PopulationReportData::TYPES))],
            'periodStart' => ['required', 'date', 'before_or_equal:periodEnd'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart', 'before_or_equal:today'],
        ];
    }

    private function queryParameters(): array
    {
        return ['type' => $this->type, 'start' => $this->periodStart, 'end' => $this->periodEnd, 'search' => $this->search];
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
