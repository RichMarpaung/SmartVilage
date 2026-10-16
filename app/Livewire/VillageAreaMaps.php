<?php

namespace App\Livewire;

use App\Actions\RecordAdministrativeAreaGeometry;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\AdministrativeAddressArea;
use App\Models\AdministrativeAreaGeometry;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

class VillageAreaMaps extends Component
{
    use InteractsWithAdministrationVillage;

    public bool $embedded = false;

    public string $search = '';

    public string $level = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public ?int $registerVillageId = null;

    public bool $editorOpen = false;

    public ?string $editingAreaKey = null;

    public ?string $detailAreaKey = null;

    public string $geometryGeoJson = '';

    public string $outsideParentReason = '';

    public string $geometryNotes = '';

    public ?string $notice = null;

    public function mount(?int $villageId = null): void
    {
        abort_unless($this->user()->hasPermission('gis_wilayah.view'), 403);
        if ($villageId && app(AdministrationScope::class)->allowsVillage($this->user(), $villageId)) {
            $village = Village::find($villageId);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        } elseif ($this->user()->scope_type === 'village') {
            $village = Village::find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedLevel(): void
    {
        $this->page = 1;
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch !== $this->selectedRegisterVillageLabel) {
            $this->registerVillageId = null;
            $this->selectedRegisterVillageLabel = '';
            $this->detailAreaKey = null;
            $this->page = 1;
        }
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailAreaKey = null;
        $this->page = 1;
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

    public function openEditor(string $areaKey): void
    {
        abort_unless($this->user()->hasPermission('gis_wilayah.manage'), 403);
        $row = $this->areaRows()->firstWhere('key', $areaKey) ?? abort(404);
        $current = $this->currentGeometry($row['level'], $row['id']);
        $this->editingAreaKey = $areaKey;
        $this->detailAreaKey = null;
        $this->geometryGeoJson = $current ? json_encode($current->geojson, JSON_THROW_ON_ERROR) : '';
        $this->outsideParentReason = '';
        $this->geometryNotes = $current?->notes ?? '';
        $this->editorOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(RecordAdministrativeAreaGeometry $recorder): void
    {
        abort_unless($this->editingAreaKey, 404);
        $row = $this->areaRows()->firstWhere('key', $this->editingAreaKey) ?? abort(404);
        $validated = $this->validate([
            'geometryGeoJson' => ['required', 'json', 'max:1000000'],
            'outsideParentReason' => ['nullable', 'string', 'max:2000'],
            'geometryNotes' => ['nullable', 'string', 'max:2000'],
        ], ['geometryGeoJson.required' => 'Gambar polygon batas wilayah terlebih dahulu.']);
        $record = $recorder->handle($this->user(), [
            'village_id' => $this->registerVillageId, 'area_level' => $row['level'], 'area_id' => $row['id'],
            'geojson' => $validated['geometryGeoJson'], 'outside_parent_reason' => $validated['outsideParentReason'], 'notes' => $validated['geometryNotes'],
        ]);
        $this->editorOpen = false;
        $this->editingAreaKey = null;
        $this->detailAreaKey = $row['key'];
        $this->notice = 'Batas '.$row['label'].' tersimpan sebagai versi '.$record->version.'.';
    }

    public function showDetail(string $areaKey): void
    {
        $this->areaRows()->firstWhere('key', $areaKey) ?? abort(404);
        $this->detailAreaKey = $areaKey;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        $table = $this->tableData();
        $detailRow = $this->detailAreaKey ? $this->areaRows()->firstWhere('key', $this->detailAreaKey) : null;
        $detail = $detailRow ? $this->currentGeometry($detailRow['level'], $detailRow['id']) : null;

        return view('livewire.village-area-maps', [
            'table' => $table, 'levels' => AdministrativeAreaGeometry::LEVELS,
            'detailRow' => $detailRow, 'detail' => $detail,
            'history' => $detailRow ? $this->geometryQuery($detailRow['level'], $detailRow['id'])->with('creator')->orderByDesc('version')->get() : collect(),
            'canManage' => $this->user()->hasPermission('gis_wilayah.manage'),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
        ]);
    }

    private function areaRows(): Collection
    {
        if (! $this->registerVillageId || ! app(AdministrationScope::class)->allowsVillage($this->user(), $this->registerVillageId)) {
            return collect();
        }
        $village = Village::query()->with(['hamlets.communityUnits', 'hamlets.neighborhoodUnits.communityUnit', 'administrativeAddressAreas.neighborhoodUnit', 'administrativeAddressAreas.communityUnit', 'administrativeAddressAreas.hamlet'])->findOrFail($this->registerVillageId);
        $rows = collect([['key' => 'VILLAGE:'.$village->id, 'level' => 'VILLAGE', 'id' => $village->id, 'label' => 'Desa '.$village->name, 'parent' => '—']]);
        foreach ($village->hamlets->sortBy('name') as $hamlet) {
            $hamletLabel = str_starts_with(mb_strtolower($hamlet->name), 'dusun ') ? $hamlet->name : 'Dusun '.$hamlet->name;
            $rows->push(['key' => 'HAMLET:'.$hamlet->id, 'level' => 'HAMLET', 'id' => $hamlet->id, 'label' => $hamletLabel, 'parent' => 'Desa '.$village->name]);
            foreach ($hamlet->communityUnits->sortBy('number') as $rw) {
                $rows->push(['key' => 'COMMUNITY:'.$rw->id, 'level' => 'COMMUNITY', 'id' => $rw->id, 'label' => 'RW '.$rw->number, 'parent' => $hamletLabel]);
            }
            foreach ($hamlet->neighborhoodUnits->sortBy(fn ($unit) => $unit->rw.'-'.$unit->rt) as $unit) {
                $rows->push(['key' => 'NEIGHBORHOOD:'.$unit->id, 'level' => 'NEIGHBORHOOD', 'id' => $unit->id, 'label' => 'RT '.$unit->rt.' / RW '.$unit->rw, 'parent' => $hamletLabel]);
            }
        }
        foreach ($village->administrativeAddressAreas->sortBy('name') as $area) {
            $parent = $area->neighborhoodUnit ? 'RT '.$area->neighborhoodUnit->rt : ($area->communityUnit ? 'RW '.$area->communityUnit->number : ($area->hamlet?->name ?? 'Desa '.$village->name));
            $rows->push(['key' => 'ADDRESS_AREA:'.$area->id, 'level' => 'ADDRESS_AREA', 'id' => $area->id, 'label' => (AdministrativeAddressArea::TYPES[$area->type] ?? 'Area').' '.$area->name, 'parent' => $parent]);
        }

        return $rows->when($this->level, fn (Collection $items) => $items->where('level', $this->level))->when($this->search, fn (Collection $items) => $items->filter(fn (array $row) => str_contains(mb_strtolower($row['label'].' '.$row['parent']), mb_strtolower(trim($this->search)))))->values();
    }

    private function tableData(): array
    {
        $rows = $this->areaRows();
        $perPage = 12;
        $total = $rows->count();
        $last = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $last);
        $pageRows = $rows->slice(($this->page - 1) * $perPage, $perPage)->map(function (array $row) {
            $row['geometry'] = $this->currentGeometry($row['level'], $row['id']);

            return $row;
        })->values();

        return ['rows' => $pageRows, 'total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0, 'to' => min($this->page * $perPage, $total)];
    }

    private function currentGeometry(string $level, int $id): ?AdministrativeAreaGeometry
    {
        return $this->geometryQuery($level, $id)->with(['creator', 'village', 'hamlet', 'communityUnit.hamlet', 'neighborhoodUnit.hamlet', 'administrativeAddressArea'])->where('is_current', true)->first();
    }

    private function geometryQuery(string $level, int $id): Builder
    {
        $query = AdministrativeAreaGeometry::query()->where('village_id', $this->registerVillageId)->where('area_level', $level);

        return match ($level) {
            'HAMLET' => $query->where('hamlet_id', $id)->whereNull('community_unit_id')->whereNull('neighborhood_unit_id')->whereNull('administrative_address_area_id'),
            'COMMUNITY' => $query->where('community_unit_id', $id)->whereNull('neighborhood_unit_id')->whereNull('administrative_address_area_id'),
            'NEIGHBORHOOD' => $query->where('neighborhood_unit_id', $id)->whereNull('administrative_address_area_id'),
            'ADDRESS_AREA' => $query->where('administrative_address_area_id', $id),
            default => $query->whereNull('hamlet_id')->whereNull('community_unit_id')->whereNull('neighborhood_unit_id')->whereNull('administrative_address_area_id')
        };
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))->orderBy('name')->limit(20)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])->all();
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
