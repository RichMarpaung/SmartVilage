<?php

namespace App\Livewire;

use App\Models\Resident;
use App\Models\User;
use App\Support\VoterDataQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Component;

class VoterData extends Component
{
    public string $search = '';

    public string $genderFilter = '';

    public string $basisFilter = '';

    public string $electionDate = '';

    public int $page = 1;

    public ?string $detailUid = null;

    public function mount(): void
    {
        $this->authorizePermission('population.view');
        $this->electionDate = now()->format('Y-m-d');
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedGenderFilter(): void
    {
        $this->page = 1;
    }

    public function updatedBasisFilter(): void
    {
        $this->page = 1;
    }

    public function updatedElectionDate(): void
    {
        $this->page = 1;
        $this->resetValidation();
        $this->validateOnly('electionDate', ['electionDate' => ['required', 'date']], [], ['electionDate' => 'tanggal pemilihan']);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->genderFilter = '';
        $this->basisFilter = '';
        $this->electionDate = now()->format('Y-m-d');
        $this->page = 1;
        $this->resetValidation();
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $this->query()->where('uid', $uid)->firstOrFail()->uid;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData()['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(): View
    {
        $date = $this->referenceDate();

        return view('livewire.voter-data', [
            'table' => $this->tableData(),
            'stats' => $this->stats(),
            'detail' => $this->detailResident(),
            'referenceDate' => $date,
            'canExport' => $this->user()->hasPermission('laporan.view') && $this->user()->hasPermission('laporan.export'),
            'printUrl' => route('voter-data.print', $this->reportParameters($date)),
            'downloadUrl' => route('voter-data.download', $this->reportParameters($date)),
        ]);
    }

    private function tableData(): array
    {
        $query = $this->filteredQuery()->with(['village', 'hamlet', 'neighborhoodUnit']);
        $perPage = 15;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min($this->page, $lastPage);

        return [
            'rows' => $query->orderBy('full_name')->offset(($this->page - 1) * $perPage)->limit($perPage)->get(),
            'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total),
        ];
    }

    private function stats(): array
    {
        $query = $this->query();
        $cutoff = $this->referenceDate()->copy()->subYears(17)->toDateString();

        return [
            'total' => (clone $query)->count(),
            'male' => (clone $query)->where('gender', 'MALE')->count(),
            'female' => (clone $query)->where('gender', 'FEMALE')->count(),
            'marriageBasis' => (clone $query)->whereDate('birth_date', '>', $cutoff)->whereIn('marital_status', ['MARRIED', 'DIVORCED', 'WIDOWED'])->count(),
        ];
    }

    private function filteredQuery(): Builder
    {
        $query = $this->query();
        $query->when($this->search, function (Builder $query): void {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $query) => $query->where('full_name', 'like', $term)->orWhere('nik', 'like', $term)->orWhere('family_card_number', 'like', $term));
        });
        $query->when($this->genderFilter, fn (Builder $query) => $query->where('gender', $this->genderFilter));
        $cutoff = $this->referenceDate()->copy()->subYears(17)->toDateString();
        if ($this->basisFilter === 'AGE') {
            $query->whereDate('birth_date', '<=', $cutoff);
        }
        if ($this->basisFilter === 'MARRIAGE') {
            $query->whereDate('birth_date', '>', $cutoff)->whereIn('marital_status', ['MARRIED', 'DIVORCED', 'WIDOWED']);
        }

        return $query;
    }

    private function query(): Builder
    {
        return VoterDataQuery::make($this->user(), $this->referenceDate());
    }

    private function detailResident(): ?Resident
    {
        return $this->detailUid ? $this->query()->with(['village.district.regency.province', 'hamlet', 'neighborhoodUnit'])->where('uid', $this->detailUid)->firstOrFail() : null;
    }

    private function reportParameters(Carbon $date): array
    {
        return array_filter([
            'election_date' => $date->toDateString(),
            'search' => trim($this->search),
            'gender' => $this->genderFilter,
            'basis' => $this->basisFilter,
        ], fn (mixed $value) => $value !== '');
    }

    private function referenceDate(): Carbon
    {
        try {
            return Carbon::parse($this->electionDate)->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission), 403);
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
