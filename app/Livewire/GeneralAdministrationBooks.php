<?php

namespace App\Livewire;

use App\Models\ExpeditionRegisterEntry;
use App\Models\GeneralAgendaEntry;
use App\Models\PromulgationRegisterEntry;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class GeneralAdministrationBooks extends Component
{
    public string $tab = 'agenda';

    public string $search = '';

    public int $year;

    public int $page = 1;

    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public ?string $detailUid = null;

    private const TABS = [
        'agenda' => ['permission' => 'buku_agenda.view', 'label' => 'Buku Agenda'],
        'expedition' => ['permission' => 'buku_ekspedisi.view', 'label' => 'Buku Ekspedisi'],
        'promulgation' => ['permission' => 'buku_lembaran_berita.view', 'label' => 'Lembaran & Berita Desa'],
    ];

    public function mount(): void
    {
        $this->year = (int) now()->format('Y');
        abort_unless($this->allowedTabs(), 403);
        $this->tab = array_key_first($this->allowedTabs());
        if ($this->user()->scope_type === 'village') {
            $village = Village::find($this->user()->scope_id);
            $this->villageId = $village?->id;
            $this->villageSearch = $village?->name ?? '';
            $this->selectedVillageLabel = $this->villageSearch;
        }
    }

    public function selectTab(string $tab): void
    {
        abort_unless(isset($this->allowedTabs()[$tab]), 403);
        $this->tab = $tab;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->resetList(closeDetail: false);
    }

    public function updatedYear(): void
    {
        $this->resetList();
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch !== $this->selectedVillageLabel) {
            $this->villageId = null;
            $this->selectedVillageLabel = '';
            $this->resetList();
        }
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
        $this->resetList();
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->registerQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function showDetail(string $uid): void
    {
        $this->registerQuery(withSearch: false)->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function render(AdministrationScope $scope): View
    {
        $query = $this->registerQuery();
        $detail = $this->detailUid
            ? $this->registerQuery(withSearch: false)->where('uid', $this->detailUid)->firstOrFail()
            : null;

        return view('livewire.general-administration-books', [
            'tabs' => $this->allowedTabs(),
            'table' => $this->tableData($query),
            'detail' => $detail,
            'villageOptions' => $this->villageOptions($scope),
            'requiresVillageSelection' => $this->user()->scope_type !== 'village',
            'printRoute' => $this->printRoute(),
            'bookLinks' => $this->bookLinks(),
            'yearOptions' => $this->yearOptions($scope),
            'canViewIncoming' => $this->user()->hasPermission('surat_masuk.view'),
            'canViewOutgoing' => $this->user()->hasPermission('surat_keluar.view'),
            'canViewRegulations' => $this->user()->hasPermission('peraturan_desa.view'),
        ]);
    }

    private function registerQuery(bool $withSearch = true): Builder
    {
        $scope = app(AdministrationScope::class);
        $term = '%'.trim($this->search).'%';

        if ($this->tab === 'expedition') {
            return $scope->apply($this->user(), ExpeditionRegisterEntry::query(), 'expedition_register_entries.village_id')
                ->with(['village', 'distribution.outgoingLetter'])
                ->when($this->villageId, fn (Builder $q) => $q->where('village_id', $this->villageId))
                ->where('year', $this->year)
                ->when($withSearch && $this->search, fn (Builder $q) => $q->whereHas('distribution.outgoingLetter', fn (Builder $letter) => $letter
                    ->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('recipient_name', 'like', $term)->orWhere('recipient_institution', 'like', $term))))
                ->orderBy('sequence');
        }

        if ($this->tab === 'promulgation') {
            return $scope->apply($this->user(), PromulgationRegisterEntry::query(), 'promulgation_register_entries.village_id')
                ->with(['village', 'regulation'])
                ->when($this->villageId, fn (Builder $q) => $q->where('village_id', $this->villageId))
                ->where('year', $this->year)
                ->when($withSearch && $this->search, fn (Builder $q) => $q->whereHas('regulation', fn (Builder $regulation) => $regulation
                    ->where(fn (Builder $search) => $search->where('regulation_number', 'like', $term)->orWhere('title', 'like', $term))))
                ->orderBy('sequence');
        }

        return $scope->apply($this->user(), GeneralAgendaEntry::query(), 'general_agenda_entries.village_id')
            ->with(['village', 'incomingLetter', 'outgoingLetter'])
            ->when($this->villageId, fn (Builder $q) => $q->where('village_id', $this->villageId))
            ->where('year', $this->year)
            ->when($withSearch && $this->search, fn (Builder $q) => $q->where(function (Builder $nested) use ($term): void {
                $nested->whereHas('incomingLetter', fn (Builder $letter) => $letter->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('sender_name', 'like', $term)->orWhere('sender_institution', 'like', $term)))
                    ->orWhereHas('outgoingLetter', fn (Builder $letter) => $letter->where(fn (Builder $search) => $search->where('letter_number', 'like', $term)->orWhere('subject', 'like', $term)->orWhere('recipient_name', 'like', $term)->orWhere('recipient_institution', 'like', $term)));
            }))->orderBy('sequence');
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        return ['total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total),
            'rows' => $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get()];
    }

    private function allowedTabs(): array
    {
        return collect(self::TABS)->filter(fn (array $tab) => $this->user()->hasPermission($tab['permission']))->all();
    }

    private function villageOptions(AdministrationScope $scope): array
    {
        if ($this->user()->scope_type === 'village' || mb_strlen(trim($this->villageSearch)) < 2) {
            return [];
        }
        $term = '%'.trim($this->villageSearch).'%';

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('code', 'like', $term))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => ['value' => $village->id, 'label' => $village->name, 'description' => 'Kode wilayah '.$village->code])->all();
    }

    private function printRoute(): ?string
    {
        if (! $this->villageId) {
            return null;
        }
        $permission = self::TABS[$this->tab]['permission'];
        $exportPermission = str_replace('.view', '.export', $permission);
        if (! $this->user()->hasPermission($exportPermission)) {
            return null;
        }

        return route('general-administration-books.print', ['book' => $this->tab, 'village_id' => $this->villageId, 'year' => $this->year, 'search' => $this->search]);
    }

    private function bookLinks(): array
    {
        $user = $this->user();

        return collect([
            ['permission' => 'peraturan_desa.view', 'label' => 'Buku Peraturan Desa', 'page' => 'administration_regulations', 'location' => 'Administrasi Desa'],
            ['permission' => 'keputusan_kepala_desa.view', 'label' => 'Buku Keputusan Kepala Desa', 'page' => 'administration_head_decisions', 'location' => 'Administrasi Desa'],
            ['permission' => 'inventaris_desa.view', 'label' => 'Buku Inventaris Desa', 'page' => 'finance_inventory', 'location' => 'Keuangan Desa'],
            ['permission' => 'aparatur_pemerintah_desa.view', 'label' => 'Buku Aparatur Desa', 'page' => 'administration_government', 'location' => 'Administrasi Desa'],
            ['permission' => 'tanah_kas_desa.view', 'label' => 'Buku Tanah Kas Desa', 'page' => 'finance_village_land', 'location' => 'Keuangan Desa'],
            ['permission' => 'tanah_di_desa.view', 'label' => 'Buku Tanah Desa', 'page' => 'administration_village_lands', 'location' => 'Administrasi Desa'],
        ])->filter(fn (array $book) => $user->hasPermission($book['permission']))->values()->all();
    }

    private function yearOptions(AdministrationScope $scope): array
    {
        $years = collect([(int) now()->format('Y'), $this->year]);
        $models = [
            'agenda' => GeneralAgendaEntry::class,
            'expedition' => ExpeditionRegisterEntry::class,
            'promulgation' => PromulgationRegisterEntry::class,
        ];
        foreach (array_keys($this->allowedTabs()) as $tab) {
            $years = $years->merge($scope->apply($this->user(), $models[$tab]::query())
                ->when($this->villageId, fn (Builder $query) => $query->where('village_id', $this->villageId))
                ->distinct()->pluck('year'));
        }

        return $years->map(fn ($year) => (int) $year)->unique()->sortDesc()->values()->all();
    }

    private function resetList(bool $closeDetail = true): void
    {
        $this->page = 1;
        if ($closeDetail) {
            $this->detailUid = null;
        }
    }

    private function user(): User
    {
        $user = auth()->user() ?? User::find(session('smart_village_user_id'));
        abort_unless($user, 401);

        return $user;
    }
}
