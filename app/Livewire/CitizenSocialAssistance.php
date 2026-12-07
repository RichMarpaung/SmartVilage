<?php

namespace App\Livewire;

use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Support\SocialAssistanceCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class CitizenSocialAssistance extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public int $page = 1;

    public int $perPage = 10;

    public ?string $detailUid = null;

    public bool $detailModalOpen = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCitizen(), 403);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->page = 1;
    }

    public function openDetail(string $uid): void
    {
        $this->detailUid = $uid;
        $this->detailModalOpen = true;
    }

    public function closeDetail(): void
    {
        $this->detailUid = null;
        $this->detailModalOpen = false;
    }

    public function previousPage(): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function nextPage(int $lastPage): void
    {
        if ($this->page < $lastPage) {
            $this->page++;
        }
    }

    private function baseQuery(): Builder
    {
        $user = auth()->user();
        $resident = $user?->resident;

        $familyCardId = $resident?->family_card_id;
        $familyCardNumber = $resident?->family_card_number;

        $residentIds = $resident ? Resident::query()
            ->where(function ($q) use ($resident, $familyCardNumber) {
                if ($familyCardNumber) {
                    $q->where('family_card_number', $familyCardNumber);
                } else {
                    $q->where('id', $resident->id);
                }
            })
            ->pluck('id')
            ->all() : ($user?->resident_id ? [$user->resident_id] : []);

        return SocialAssistanceApplication::query()
            ->with(['program.village', 'resident', 'familyCard.head', 'activeDistributions'])
            ->where(function (Builder $q) use ($residentIds, $familyCardId, $familyCardNumber) {
                $hasCondition = false;
                if (! empty($residentIds)) {
                    $q->whereIn('resident_id', $residentIds);
                    $hasCondition = true;
                }
                if ($familyCardId) {
                    $q->orWhere('family_card_id', $familyCardId);
                    $hasCondition = true;
                } elseif ($familyCardNumber) {
                    $q->orWhereHas('familyCard', fn ($fc) => $fc->where('number', $familyCardNumber));
                    $hasCondition = true;
                }

                if (! $hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            });
    }

    public function render(): View
    {
        $user = auth()->user();
        $resident = $user?->resident;

        $filteredQuery = (clone $this->baseQuery())
            ->when($this->search !== '', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereHas('program', fn ($p) => $p->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('resident', fn ($r) => $r->where('full_name', 'like', '%'.$this->search.'%')->orWhere('nik', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->statusFilter !== '', function (Builder $q) {
                $q->where('status', $this->statusFilter);
            })
            ->latest('decided_at')
            ->latest('id');

        $total = (clone $filteredQuery)->count();
        $lastPage = max(1, (int) ceil($total / $this->perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        $from = $total > 0 ? (($this->page - 1) * $this->perPage) + 1 : 0;
        $to = min($this->page * $this->perPage, $total);

        $applications = (clone $filteredQuery)
            ->skip(($this->page - 1) * $this->perPage)
            ->take($this->perPage)
            ->get();

        // Statistik bantuan sosial keluarga
        $allApplications = (clone $this->baseQuery())->get();
        $approvedApplications = $allApplications->whereIn('status', ['APPROVED', 'PARTIALLY_DISTRIBUTED', 'DISTRIBUTED']);
        $totalPrograms = $approvedApplications->count();
        $totalDistributedValue = (float) $allApplications->sum(fn ($app) => $app->activeDistributions->sum('value'));

        $latestDistribution = null;
        foreach ($allApplications as $app) {
            foreach ($app->activeDistributions as $dist) {
                if (! $latestDistribution || ($dist->distributed_at && $latestDistribution['date'] && $dist->distributed_at->gt($latestDistribution['date']))) {
                    $latestDistribution = [
                        'date' => $dist->distributed_at,
                        'program' => $app->program?->name,
                        'value' => (float) $dist->value,
                    ];
                }
            }
        }

        $detailApplication = null;
        if ($this->detailUid) {
            $detailApplication = (clone $this->baseQuery())
                ->with(['program.village', 'resident', 'familyCard.head', 'activeDistributions.distributor', 'events'])
                ->where('uid', $this->detailUid)
                ->first();
        }

        return view('livewire.citizen-social-assistance', [
            'resident' => $resident,
            'applications' => $applications,
            'catalog' => SocialAssistanceCatalog::all(),
            'total' => $total,
            'from' => $from,
            'to' => $to,
            'lastPage' => $lastPage,
            'totalPrograms' => $totalPrograms,
            'totalDistributedValue' => $totalDistributedValue,
            'latestDistribution' => $latestDistribution,
            'detailApplication' => $detailApplication,
        ]);
    }
}
