<?php

namespace App\Livewire;

use App\Actions\RecordFamilyCardLocation;
use App\Models\FamilyCard;
use App\Models\User;
use App\Support\MapConfiguration;
use App\Support\PopulationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class PopulationGis extends Component
{
    use WithPagination;

    public string $search = '';

    public string $thematicFilter = 'ALL';

    public ?string $detailUid = null;

    public bool $formOpen = false;

    public array $form = ['latitude' => '', 'longitude' => '', 'notes' => ''];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('gis_penduduk.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedThematicFilter(): void
    {
        $this->resetPage();
    }

    public function setThematicFilter(string $filter): void
    {
        if (in_array($filter, ['ALL', 'BIRTH', 'DEATH', 'OUTGOING', 'INCOMING', 'DISASTER_RISK'], true)) {
            $this->thematicFilter = $filter;
            $this->resetPage();
        }
    }

    public function showDetail(string $uid): void
    {
        $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function openForm(string $uid): void
    {
        abort_unless($this->user()->hasPermission('gis_penduduk.manage'), 403);
        $card = $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $current = $card->locations->firstWhere('is_current', true);
        $this->detailUid = $uid;
        $this->form = [
            'latitude' => $current?->latitude ?? '',
            'longitude' => $current?->longitude ?? '',
            'notes' => '',
        ];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(RecordFamilyCardLocation $recorder): void
    {
        $validated = $this->validate([
            'form.latitude' => ['required', 'numeric', 'between:-90,90'],
            'form.longitude' => ['required', 'numeric', 'between:-180,180'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ])['form'];
        $card = $this->baseQuery()->where('uid', $this->detailUid)->firstOrFail();
        $recorder->handle($this->user(), $card, $validated);
        $this->formOpen = false;
        $this->notice = 'Koordinat baru tersimpan. Versi lama dipertahankan dalam riwayat audit.';
    }

    public function render(): View
    {
        $filteredQuery = $this->filteredQuery();
        $detail = $this->detailUid ? (clone $this->baseQuery())->where('uid', $this->detailUid)->first() : null;

        $thematicCounts = [
            'ALL' => (clone $this->baseQuery())->count(),
            'BIRTH' => (clone $this->baseQuery())->whereHas('birthRegistrations')->count(),
            'DEATH' => (clone $this->baseQuery())->whereHas('deathRegistrations')->count(),
            'OUTGOING' => (clone $this->baseQuery())->whereHas('movementRegistrations', fn (Builder $q) => $q->where('movement_type', 'OUTGOING'))->count(),
            'INCOMING' => (clone $this->baseQuery())->whereHas('movementRegistrations', fn (Builder $q) => $q->where('movement_type', 'INCOMING'))->count(),
            'DISASTER_RISK' => (clone $this->baseQuery())->whereHas('socioeconomicProfiles', fn (Builder $q) => $q->where(fn (Builder $sq) => $sq->where('flood_risk', '!=', 'TIDAK_RAWAN')->orWhere('landslide_risk', '!=', 'TIDAK_RAWAN')))->count(),
        ];

        $mapOptions = MapConfiguration::options(
            $this->user(),
            $detail?->village,
            $detail?->address
        );

        return view('livewire.population-gis', [
            'cards' => (clone $filteredQuery)->orderBy('number')->paginate(15),
            'detail' => $detail,
            'canManage' => $this->user()->hasPermission('gis_penduduk.manage'),
            'thematicCounts' => $thematicCounts,
            'mapOptions' => $mapOptions,
        ]);
    }

    private function baseQuery(): Builder
    {
        return app(PopulationScope::class)->applyFamilyCards($this->user(), FamilyCard::query())
            ->with(['head', 'village.district.regency', 'locations.recorder']);
    }

    private function filteredQuery(): Builder
    {
        $query = $this->baseQuery()
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('number', 'like', '%'.$this->search.'%')
                ->orWhere('address', 'like', '%'.$this->search.'%')
                ->orWhereHas('head', fn (Builder $head) => $head->where('full_name', 'like', '%'.$this->search.'%'))
            ));

        return match ($this->thematicFilter) {
            'BIRTH' => $query->whereHas('birthRegistrations'),
            'DEATH' => $query->whereHas('deathRegistrations'),
            'OUTGOING' => $query->whereHas('movementRegistrations', fn (Builder $q) => $q->where('movement_type', 'OUTGOING')),
            'INCOMING' => $query->whereHas('movementRegistrations', fn (Builder $q) => $q->where('movement_type', 'INCOMING')),
            'DISASTER_RISK' => $query->whereHas('socioeconomicProfiles', fn (Builder $q) => $q->where(fn (Builder $sq) => $sq->where('flood_risk', '!=', 'TIDAK_RAWAN')->orWhere('landslide_risk', '!=', 'TIDAK_RAWAN'))),
            default => $query,
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }
}
