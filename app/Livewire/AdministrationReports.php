<?php

namespace App\Livewire;

use App\Models\LetterDisposition;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationReportData;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class AdministrationReports extends Component
{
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
            'rows' => $records->map(fn ($record) => AdministrationReportData::row($validated['type'], $record)),
            'total' => (clone $query)->count(), 'slaHours' => $durations->isEmpty() ? null : round($durations->average(), 1),
            'overdueDispositions' => $this->scopedDispositions($scope)->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS'])->whereDate('due_date', '<', now())->count(),
            'villages' => $scope->apply($this->user(), Village::query(), 'villages.id')->orderBy('name')->get(),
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

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
