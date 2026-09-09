<?php

namespace App\Livewire;

use App\Models\LetterDisposition;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationReportData;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AdministrationReports extends Component
{
    private const STATUS_OPTIONS = [
        'INCOMING' => ['RECEIVED' => 'Diterima', 'REGISTERED' => 'Teregistrasi', 'DISPOSITION_PENDING' => 'Menunggu disposisi', 'DISPOSITION_ACTIVE' => 'Disposisi aktif', 'COMPLETED' => 'Selesai', 'ARCHIVED' => 'Diarsipkan'],
        'OUTGOING' => ['DRAFT' => 'Draft', 'IN_PRECHECK' => 'Pemeriksaan awal', 'IN_REVIEW' => 'Dalam review', 'PENDING_APPROVAL' => 'Menunggu persetujuan', 'REVISION_REQUIRED' => 'Perlu revisi', 'APPROVED' => 'Disetujui', 'SIGNED' => 'Ditandatangani', 'NUMBERED' => 'Bernomor', 'DISTRIBUTED' => 'Didistribusikan', 'ARCHIVED' => 'Diarsipkan'],
        'DISPOSITIONS' => ['PENDING' => 'Menunggu', 'READ' => 'Dibaca', 'IN_PROGRESS' => 'Dikerjakan', 'COMPLETED' => 'Selesai', 'RETURNED' => 'Dikembalikan', 'CANCELLED' => 'Dibatalkan'],
        'ARCHIVES' => ['ACTIVE' => 'Aktif', 'ARCHIVED' => 'Diarsipkan', 'DESTRUCTION_PROPOSED' => 'Diusulkan dimusnahkan'],
        'AGENDAS' => ['DRAFT' => 'Draft', 'SCHEDULED' => 'Terjadwal', 'IN_PROGRESS' => 'Berlangsung', 'COMPLETED' => 'Selesai', 'CANCELLED' => 'Dibatalkan'],
        'ANNOUNCEMENTS' => ['DRAFT' => 'Draft', 'IN_REVIEW' => 'Dalam review', 'REVISION_REQUIRED' => 'Perlu revisi', 'READY_TO_PUBLISH' => 'Siap terbit', 'SCHEDULED' => 'Terjadwal', 'PUBLISHED' => 'Terbit', 'EXPIRED' => 'Berakhir', 'RETRACTED' => 'Dicabut'],
    ];

    public array $filters = [];

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('laporan_administrasi.view'), 403);
        $this->filters = ['type' => 'INCOMING', 'start' => now()->startOfMonth()->toDateString(), 'end' => now()->toDateString(), 'village_id' => '', 'status' => '', 'classification' => ''];
    }

    public function updatedFiltersType(): void
    {
        $this->filters['status'] = '';
        $this->filters['classification'] = '';
    }

    public function render(AdministrationScope $scope): View
    {
        $validated = $this->validatedFilters();
        $query = AdministrationReportData::query($this->user(), $validated);
        $records = (clone $query)->limit(100)->get();
        $completedDispositions = $this->scopedDispositions($scope)->whereNotNull('completed_at')->whereBetween('completed_at', [$validated['start'].' 00:00:00', $validated['end'].' 23:59:59']);
        $durations = $completedDispositions->with('incomingLetter')->get()->map(fn (LetterDisposition $item) => $item->created_at->diffInMinutes($item->completed_at) / 60);

        return view('livewire.administration-reports', [
            'types' => AdministrationReportData::TYPES, 'headers' => AdministrationReportData::headers($validated['type']),
            'statusOptions' => self::STATUS_OPTIONS[$validated['type']] ?? [],
            'classificationEnabled' => in_array($validated['type'], ['INCOMING', 'OUTGOING', 'ARCHIVES'], true),
            'rows' => $records->map(fn ($record) => AdministrationReportData::row($validated['type'], $record)),
            'total' => (clone $query)->count(), 'slaHours' => $durations->isEmpty() ? null : round($durations->average(), 1),
            'overdueDispositions' => $this->scopedDispositions($scope)->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->whereDate('due_date', '<', now())->count(),
            'villages' => $scope->apply($this->user(), Village::query(), 'villages.id')
                ->when($validated['type'] !== 'AGENDAS', fn (Builder $query) => $query->whereIn('villages.id', $this->reportVillageIds($validated['type'])))
                ->orderBy('name')->get(),
            'canExport' => $this->user()->hasPermission('laporan_administrasi.export'),
            'queryString' => http_build_query($validated),
        ]);
    }

    private function validatedFilters(): array
    {
        return validator($this->filters, [
            'type' => ['required', 'in:'.implode(',', array_keys(AdministrationReportData::TYPES))],
            'start' => ['required', 'date', 'before_or_equal:end'], 'end' => ['required', 'date', 'after_or_equal:start'],
            'village_id' => ['nullable'], 'status' => ['nullable', 'string', 'max:32'], 'classification' => ['nullable', 'string', 'max:64'],
        ])->validate();
    }

    private function scopedDispositions(AdministrationScope $scope): Builder
    {
        return LetterDisposition::query()->whereHas('incomingLetter', fn (Builder $query) => $scope->apply($this->user(), $query, 'incoming_letters.village_id'));
    }

    private function reportVillageIds(string $type): QueryBuilder
    {
        return match ($type) {
            'INCOMING' => DB::table('incoming_letters')->select('village_id')->distinct(),
            'OUTGOING' => DB::table('outgoing_letters')->select('village_id')->distinct(),
            'DISPOSITIONS' => DB::table('letter_dispositions')
                ->join('incoming_letters', 'incoming_letters.id', '=', 'letter_dispositions.incoming_letter_id')
                ->select('incoming_letters.village_id')->distinct(),
            'ARCHIVES' => DB::table('digital_archives')->select('village_id')->distinct(),
            'AGENDAS' => DB::table('village_agendas')->whereNotNull('village_id')->select('village_id')->distinct(),
            'ANNOUNCEMENTS' => DB::table('village_announcements')->select('village_id')->distinct(),
        };
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
