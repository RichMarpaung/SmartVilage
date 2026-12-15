<?php

namespace App\Livewire;

use App\Models\District;
use App\Models\User;
use App\Support\ExecutiveDashboardData;
use App\Support\LocalTime;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ExecutiveSummary extends Component
{
    #[Locked]
    public ?int $villageId = null;

    public ?int $districtId = null;

    public string $villageSearch = '';

    public string $activeTab = 'overview';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'ews', 'sdgs', 'spatial'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function exportCsv(ExecutiveDashboardData $data)
    {
        $user = $this->user();
        $summary = $data->data($user, $this->villageId, $this->districtId);
        $kpis = $summary['overview']['kpis'] ?? [];
        $ews = $summary['overview']['ews']['alerts'] ?? [];
        $sdgs = $summary['overview']['sdgs']['goals'] ?? [];
        $bidang = $summary['overview']['finance']['bidang'] ?? [];

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ringkasan-eksekutif-'.LocalTime::now()->format('Y-m-d').'.csv"',
        ];

        return response()->stream(function () use ($kpis, $ews, $sdgs, $bidang) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
            fputcsv($handle, ['RINGKASAN EKSEKUTIF SMART VILLAGE']);
            fputcsv($handle, ['Tanggal Ekspor', LocalTime::now()->format('d/m/Y H:i:s')]);
            fputcsv($handle, []);

            fputcsv($handle, ['--- INDIKATOR UTAMA (KPI) ---']);
            fputcsv($handle, ['Indikator', 'Nilai', 'Satuan']);
            foreach ($kpis as $kpi) {
                fputcsv($handle, [$kpi['label'] ?? '', $kpi['value'] ?? 0, $kpi['unit'] ?? '']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['--- EARLY WARNING SYSTEM (EWS) ---']);
            fputcsv($handle, ['Tingkat', 'Peringatan', 'Keterangan']);
            foreach ($ews as $alert) {
                fputcsv($handle, [$alert['level'] ?? '', $alert['title'] ?? '', $alert['message'] ?? '']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['--- REALISASI APBDES 5 BIDANG ---']);
            fputcsv($handle, ['Kode', 'Bidang', 'Anggaran', 'Realisasi', 'Persentase']);
            foreach ($bidang as $b) {
                fputcsv($handle, [$b['code'] ?? '', $b['label'] ?? '', $b['budgetFull'] ?? $b['budget'] ?? 0, $b['amountFull'] ?? $b['amount'] ?? 0, ($b['pct'] ?? 0).'%']);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['--- CAPAIAN SDGS DESA ---']);
            fputcsv($handle, ['No', 'Tujuan SDGs', 'Target', 'Status', 'Skor', 'Metrik']);
            foreach ($sdgs as $s) {
                fputcsv($handle, [$s['number'] ?? '', $s['title'] ?? '', $s['target'] ?? '', $s['status_label'] ?? '', ($s['score'] ?? 0).'%', $s['metric'] ?? '']);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function updatedDistrictId(): void
    {
        abort_unless($this->canSelectDistrict(), 403);
        $this->villageId = null;
        $this->villageSearch = '';
    }

    public function selectVillage(int $id): void
    {
        abort_unless($this->canSelectVillage(), 403);
        $village = app(ExecutiveDashboardData::class)->villages($this->user())->find($id);
        abort_unless($village, 403);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
    }

    public function clearVillage(): void
    {
        $this->villageId = null;
        $this->districtId = null;
        $this->villageSearch = '';
    }

    public function render(ExecutiveDashboardData $data): View
    {
        $user = $this->user();
        $summary = $data->data($user, $this->villageId, $this->districtId);
        $options = [];
        if ($this->canSelectVillage() && mb_strlen(trim($this->villageSearch)) >= 2) {
            $options = $data->villages($user)
                ->when($this->districtId, fn ($q) => $q->where('villages.district_id', $this->districtId))
                ->where('name', 'like', '%'.mb_substr($this->villageSearch, 0, 100).'%')
                ->orderBy('name')->limit(15)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])->all();
        }

        $districts = $this->canSelectDistrict()
            ? District::query()
                ->whereIn('id', $data->villages($user)->select('villages.district_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return view('livewire.executive-summary', [
            ...$summary,
            'activeTab' => $this->activeTab,
            'villageId' => $this->villageId,
            'districtId' => $this->districtId,
            'villageOptions' => $options,
            'districts' => $districts,
            'canSelectVillage' => $this->canSelectVillage(),
            'canSelectDistrict' => $this->canSelectDistrict(),
            'periodLabel' => LocalTime::now()->translatedFormat('F Y'),
            'selectionLabel' => $this->villageId
                ? $data->villages($user)->findOrFail($this->villageId)->name
                : ($this->districtId ? ('Kecamatan '.(District::find($this->districtId)?->name ?? '')) : 'Seluruh cakupan akun'),
        ]);
    }

    private function canSelectDistrict(): bool
    {
        return $this->user()->hasActiveRole('super_admin') || $this->user()->scope_type === 'regency';
    }

    private function canSelectVillage(): bool
    {
        return $this->user()->hasActiveRole('super_admin') || in_array($this->user()->scope_type, ['district', 'regency'], true);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && ! $user->isCitizen(), 403);

        return $user;
    }
}
