<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\DocumentApplication;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\PopulationChangeRequest;
use App\Models\PopulationReconciliation;
use App\Models\User;
use App\Support\AdministrationScope;
use App\Support\LetterWorkflow;
use App\Support\OutgoingLetterAccess;
use App\Support\PopulationScope;
use App\Support\VoterDataQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class PopulationWorkflowInbox extends Component
{
    use WithPagination;

    public string $type = '';

    public string $status = '';

    public string $age = '';

    public string $search = '';

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('population.view') || $this->user()->hasPermission('pelayanan_publik.view'), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['type', 'status', 'age', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $items = $this->items()
            ->when($this->type, fn (Collection $items) => $items->where('type', $this->type))
            ->when($this->status, fn (Collection $items) => $items->where('status', $this->status))
            ->when($this->search, fn (Collection $items) => $items->filter(fn (array $item) => str_contains(mb_strtolower($item['person'].' '.$item['reference']), mb_strtolower($this->search))))
            ->when($this->age === 'TODAY', fn (Collection $items) => $items->filter(fn (array $item) => $item['created_at']->isToday()))
            ->when($this->age === '1_3_DAYS', fn (Collection $items) => $items->filter(fn (array $item) => $item['created_at']->between(now()->subDays(3), now()->subDay())))
            ->when($this->age === 'OVER_3_DAYS', fn (Collection $items) => $items->filter(fn (array $item) => $item['created_at']->lt(now()->subDays(3))))
            ->sortBy('created_at')->values();
        $perPage = 15;
        $page = $this->getPage();
        $paginator = new LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, ['path' => request()->url(), 'pageName' => 'page']);

        return view('livewire.population-workflow-inbox', [
            'items' => $paginator,
            'counts' => ['total' => $items->count(), 'overdue' => $items->filter(fn (array $item) => $item['created_at']->lt(now()->subDays(3)))->count()],
        ]);
    }

    private function items(): Collection
    {
        $villageIds = VoterDataQuery::scopedVillages($this->user())->select('villages.id');
        $items = collect();
        PopulationChangeRequest::query()->with('resident')->whereIn('status', ['PENDING'])->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            $items->push($this->item('RESIDENT_CHANGE', 'Perubahan Penduduk', $item->resident?->full_name ?? '-', $item->uid, $item->status, $item->created_at, 'population_residents', 'Verifikasi usulan perubahan'));
        });
        BirthRegistration::query()->with('familyCard')->whereIn('status', ['PENDING', 'VERIFIED'])->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            $items->push($this->item('BIRTH', 'Kelahiran', $item->child_name, $item->registration_number, $item->status, $item->created_at, 'public_service_births', app(LetterWorkflow::class)->description($item)));
        });
        DeathRegistration::query()->with('resident')->whereIn('status', ['PENDING', 'VERIFIED'])->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            $items->push($this->item('DEATH', 'Kematian', $item->resident?->full_name ?? '-', $item->registration_number, $item->status, $item->created_at, 'public_service_deaths', app(LetterWorkflow::class)->description($item)));
        });
        MovementRegistration::query()->whereIn('status', ['PENDING', 'VERIFIED'])->where(fn (Builder $query) => $query->whereIn('origin_village_id', clone $villageIds)->orWhereIn('destination_village_id', clone $villageIds))->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            $items->push($this->item('MOVEMENT', 'Pindah/Datang', $item->full_name, $item->registration_number, $item->status, $item->created_at, 'public_service_movements', app(LetterWorkflow::class)->description($item)));
        });
        if (OutgoingLetterAccess::allows($this->user(), 'SKTM', 'view')) {
            app(AdministrationScope::class)->apply($this->user(), OutgoingLetter::query(), 'outgoing_letters.village_id')
                ->where('letter_type', 'SKTM')->whereIn('status', ['IN_PRECHECK', 'IN_REVIEW', 'PENDING_APPROVAL', 'SIGNED'])->latest()->limit(100)->get()->each(function ($item) use ($items): void {
                    $items->push($this->item('SKTM', 'Surat Tidak Mampu', $item->recipient_name, $item->letter_number ?: $item->uid, $item->serviceStatus(), $item->created_at, 'public_service_sktm', app(LetterWorkflow::class)->description($item)));
                });
        }
        DocumentApplication::query()->with('resident')->whereIn('village_id', clone $villageIds)->whereNotIn('status', ['DOCUMENT_RECEIVED'])->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            $items->push($this->item('DOCUMENT', 'Dokumen Dukcapil', $item->resident?->full_name ?? '-', $item->uid, $item->status, $item->created_at, 'population_documents', 'Perbarui status manual Dukcapil'));
        });
        PopulationReconciliation::query()->with('subject')->where('status', 'READY_TO_RECONCILE')->latest()->limit(100)->get()->each(function ($item) use ($items): void {
            if ($item->subject && $this->allowsSubject($item->subject)) {
                $items->push($this->item('RECONCILIATION', 'Rekonsiliasi', class_basename($item->subject), $item->external_reference ?? $item->uid, $item->status, $item->created_at, 'population_reconciliations', 'Terapkan konfirmasi resmi ke master'));
            }
        });

        return $items;
    }

    private function item(string $type, string $label, string $person, string $reference, string $status, $createdAt, string $page, string $nextAction): array
    {
        return compact('type', 'label', 'person', 'reference', 'status', 'createdAt', 'page', 'nextAction') + ['created_at' => $createdAt];
    }

    private function allowsSubject($subject): bool
    {
        $scope = app(PopulationScope::class);

        return match (true) {
            $subject instanceof BirthRegistration => $scope->allowsFamilyCard($this->user(), $subject->familyCard),
            $subject instanceof DeathRegistration => $scope->allowsResident($this->user(), $subject->resident),
            $subject instanceof MovementRegistration => $scope->allowsVillage($this->user(), $subject->movement_type === 'ARRIVAL' ? $subject->destination_village_id : $subject->origin_village_id),
            default => false,
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }
}
