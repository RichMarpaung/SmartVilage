<?php

namespace App\Livewire;

use App\Actions\RecordFamilyCardLocation;
use App\Models\FamilyCard;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class PopulationGis extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $detailUid = null;

    public bool $formOpen = false;

    public array $form = ['latitude' => '', 'longitude' => '', 'accuracy_meters' => '', 'privacy_consent_reference' => '', 'notes' => ''];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('gis_penduduk.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function showDetail(string $uid): void
    {
        $this->query()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function openForm(string $uid): void
    {
        abort_unless($this->user()->hasPermission('gis_penduduk.manage'), 403);
        $card = $this->query()->where('uid', $uid)->firstOrFail();
        $current = $card->locations->firstWhere('is_current', true);
        $this->detailUid = $uid;
        $this->form = [
            'latitude' => $current?->latitude ?? '',
            'longitude' => $current?->longitude ?? '',
            'accuracy_meters' => $current?->accuracy_meters ?? '',
            'privacy_consent_reference' => '',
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
            'form.accuracy_meters' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'form.privacy_consent_reference' => ['required', 'string', 'max:255'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ])['form'];
        $card = $this->query()->where('uid', $this->detailUid)->firstOrFail();
        $recorder->handle($this->user(), $card, $validated);
        $this->formOpen = false;
        $this->notice = 'Koordinat baru tersimpan. Versi lama dipertahankan dalam riwayat audit.';
    }

    public function render(): View
    {
        $query = $this->query();

        return view('livewire.population-gis', [
            'cards' => (clone $query)->orderBy('number')->paginate(15),
            'detail' => $this->detailUid ? (clone $query)->where('uid', $this->detailUid)->firstOrFail() : null,
            'canManage' => $this->user()->hasPermission('gis_penduduk.manage'),
        ]);
    }

    private function query(): Builder
    {
        return app(AdministrationScope::class)->apply($this->user(), FamilyCard::query(), 'family_cards.village_id')
            ->with(['head', 'village', 'locations.recorder'])
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('number', 'like', '%'.$this->search.'%')->orWhere('address', 'like', '%'.$this->search.'%')->orWhereHas('head', fn (Builder $head) => $head->where('full_name', 'like', '%'.$this->search.'%'))));
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }
}
