<?php

namespace App\Livewire;

use App\Actions\ImportAdministrativeRegions;
use App\Actions\RecordUserActivity;
use App\Models\AdministrativeAddressArea;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class AdministrativeRegions extends Component
{
    use WithFileUploads;

    public string $tab = 'summary';

    public string $search = '';

    public string $status = '';

    public int $page = 1;

    public ?int $villageId = null;

    public string $villageSearch = '';

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public ?string $notice = null;

    public bool $importModalOpen = false;

    public $importFile = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.view'), 403);
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->page = 1;
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['summary', 'hamlets', 'rw', 'rt', 'areas', 'map'], true), 404);
        if ($tab === 'map') {
            abort_unless($this->user()->hasPermission('gis_wilayah.view'), 403);
        }
        $this->tab = $tab;
        $this->page = 1;
        $this->search = '';
        $this->detailUid = null;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatus(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage') && $this->villageId, 403);
        $this->editingUid = null;
        $this->form = ['village_id' => $this->villageId, 'hamlet_id' => '', 'community_unit_id' => '', 'neighborhood_unit_id' => '', 'number' => '', 'name' => '', 'type' => 'ENVIRONMENT', 'description' => '', 'is_active' => true];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage'), 403);
        $record = $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $uid;
        $this->form = ['village_id' => $this->villageId, 'hamlet_id' => $record->hamlet_id ?? '', 'community_unit_id' => $record->community_unit_id ?? '', 'neighborhood_unit_id' => $record->neighborhood_unit_id ?? '', 'number' => $this->tab === 'rw' ? $record->number : ($this->tab === 'rt' ? $record->rt : ''), 'name' => $record->name ?? '', 'type' => $record->type ?? 'ENVIRONMENT', 'description' => $record->description ?? '', 'is_active' => $record->is_active];
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function showDetail(string $uid): void
    {
        $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
    }

    public function openImportModal(): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage') && $this->villageId, 403);
        $this->importFile = null;
        $this->importModalOpen = true;
        $this->resetValidation('importFile');
    }

    public function closeImportModal(): void
    {
        $this->importModalOpen = false;
        $this->importFile = null;
        $this->resetValidation('importFile');
    }

    public function executeImport(ImportAdministrativeRegions $importer): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage') && $this->villageId, 403);
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'importFile.required' => 'Silakan pilih berkas Excel terlebih dahulu.',
            'importFile.mimes' => 'Berkas harus berupa file spreadsheet Excel (.xlsx atau .xls).',
            'importFile.max' => 'Ukuran berkas tidak boleh melebihi 10 MB.',
        ]);

        $result = $importer->handle($this->user(), $this->importFile, $this->villageId);
        $this->notice = "Berhasil mengimpor wilayah: {$result['dusun_count']} dusun, {$result['rw_count']} RW, {$result['rt_count']} RT dari {$result['rows_processed']} baris data.";
        $this->closeImportModal();
        $this->page = 1;
    }

    public function save(RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage') && app(AdministrationScope::class)->allowsVillage($this->user(), (int) $this->villageId), 403);
        $rules = match ($this->tab) {
            'hamlets' => ['form.name' => ['required', 'string', 'max:255'], 'form.is_active' => ['boolean']],
            'rw' => ['form.hamlet_id' => ['required', Rule::exists('hamlets', 'id')->where('village_id', $this->villageId)], 'form.number' => ['required', 'string', 'max:8'], 'form.name' => ['nullable', 'string', 'max:255'], 'form.is_active' => ['boolean']],
            'rt' => ['form.community_unit_id' => ['required', 'exists:community_units,id'], 'form.number' => ['required', 'string', 'max:8'], 'form.is_active' => ['boolean']],
            'areas' => ['form.type' => ['required', Rule::in(array_keys(AdministrativeAddressArea::TYPES))], 'form.name' => ['required', 'string', 'max:255'], 'form.hamlet_id' => ['nullable', 'exists:hamlets,id'], 'form.community_unit_id' => ['nullable', 'exists:community_units,id'], 'form.neighborhood_unit_id' => ['nullable', 'exists:neighborhood_units,id'], 'form.description' => ['nullable', 'string', 'max:2000'], 'form.is_active' => ['boolean']],
            default => [],
        };
        $data = $this->validate($rules)['form'];
        DB::transaction(function () use ($data, $activity) {
            $model = $this->modelClass();
            $record = $this->editingUid ? $this->baseQuery()->where('uid', $this->editingUid)->firstOrFail() : new $model;
            $before = $record->exists ? $record->toArray() : null;
            if ($this->tab === 'hamlets') {
                $payload = ['village_id' => $this->villageId, 'name' => trim($data['name']), 'is_active' => $data['is_active']];
            } elseif ($this->tab === 'rw') {
                $payload = ['hamlet_id' => $data['hamlet_id'], 'number' => trim($data['number']), 'name' => $data['name'] ?: null, 'is_active' => $data['is_active']];
            } elseif ($this->tab === 'rt') {
                $rw = CommunityUnit::whereKey($data['community_unit_id'])->whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))->firstOrFail();
                $payload = ['hamlet_id' => $rw->hamlet_id, 'community_unit_id' => $rw->id, 'rt' => trim($data['number']), 'rw' => $rw->number, 'is_active' => $data['is_active']];
            } else {
                $data = $this->validateAreaParents($data);
                $payload = ['village_id' => $this->villageId, 'type' => $data['type'], 'name' => trim($data['name']), 'hamlet_id' => $data['hamlet_id'] ?: null, 'community_unit_id' => $data['community_unit_id'] ?: null, 'neighborhood_unit_id' => $data['neighborhood_unit_id'] ?: null, 'description' => $data['description'] ?: null, 'is_active' => $data['is_active']];
            }
            $record->fill($payload)->save();
            $activity->handle(
                $this->user(),
                $before ? 'ADMINISTRATIVE_REGION_UPDATED' : 'ADMINISTRATIVE_REGION_CREATED',
                $before ? 'Data wilayah administrasi diperbarui.' : 'Data wilayah administrasi ditambahkan.',
                $record,
                $before,
                $record->fresh()->toArray(),
                (int) $this->villageId,
            );
        });
        $this->notice = $this->editingUid ? 'Wilayah berhasil diperbarui.' : 'Wilayah berhasil ditambahkan.';
        $this->formOpen = false;
        $this->editingUid = null;
    }

    public function toggleStatus(string $uid, RecordUserActivity $activity): void
    {
        abort_unless($this->user()->hasPermission('wilayah_administrasi.manage'), 403);
        $record = $this->baseQuery()->where('uid', $uid)->firstOrFail();
        $before = $record->toArray();
        $record->update(['is_active' => ! $record->is_active]);
        $activity->handle($this->user(), 'ADMINISTRATIVE_REGION_STATUS_CHANGED', 'Status wilayah administrasi diubah.', $record, $before, $record->fresh()->toArray(), (int) $this->villageId);
        $this->notice = $record->is_active ? 'Wilayah diaktifkan.' : 'Wilayah dinonaktifkan tanpa menghapus riwayat relasinya.';
    }

    public function render(AdministrationScope $scope): View
    {
        $table = $this->tableData();
        $hamlets = $this->villageId ? Hamlet::where('village_id', $this->villageId)->orderBy('name')->get() : collect();
        $rws = $this->villageId ? CommunityUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))->with('hamlet')->orderBy('number')->get() : collect();
        $rts = $this->villageId ? NeighborhoodUnit::whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))->with(['hamlet', 'communityUnit'])->orderBy('rt')->get() : collect();

        return view('livewire.administrative-regions', ['table' => $table, 'detail' => $this->detailUid && ! in_array($this->tab, ['summary', 'map'], true) ? $this->baseQuery()->where('uid', $this->detailUid)->firstOrFail() : null, 'hamlets' => $hamlets, 'rws' => $rws, 'rts' => $rts, 'areaTypes' => AdministrativeAddressArea::TYPES, 'canManage' => $this->user()->hasPermission('wilayah_administrasi.manage'), 'canViewMap' => $this->user()->hasPermission('gis_wilayah.view'), 'canExport' => $this->user()->hasPermission('wilayah_administrasi.export'), 'printVillageUid' => $this->villageId ? Village::whereKey($this->villageId)->value('uid') : null, 'requiresVillageSelection' => $this->user()->scope_type !== 'village', 'villageOptions' => $this->villageOptions($scope), 'summary' => ['hamlets' => $hamlets->where('is_active', true)->count(), 'rw' => $rws->where('is_active', true)->count(), 'rt' => $rts->where('is_active', true)->count(), 'areas' => $this->villageId ? AdministrativeAddressArea::where('village_id', $this->villageId)->where('is_active', true)->count() : 0]]);
    }

    private function villageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->villageSearch);
        if ($this->user()->scope_type === 'village' || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => $village->code,
            ])
            ->all();
    }

    private function tableData(): array
    {
        if (! $this->villageId || in_array($this->tab, ['summary', 'map'], true)) {
            return ['rows' => collect(), 'total' => 0, 'page' => 1, 'lastPage' => 1, 'from' => 0, 'to' => 0];
        }
        $query = $this->baseQuery()->when($this->search, function (Builder $q) {
            $term = '%'.trim($this->search).'%';
            if ($this->tab === 'rt') {
                $q->where('rt', 'like', $term);
            } elseif ($this->tab === 'rw') {
                $q->where(fn ($n) => $n->where('number', 'like', $term)->orWhere('name', 'like', $term));
            } else {
                $q->where('name', 'like', $term);
            }
        })->when($this->status !== '', fn (Builder $q) => $q->where('is_active', $this->status === 'active'));
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = min($this->page, $last);
        $rows = $query->offset(($this->page - 1) * 10)->limit(10)->get();

        return ['rows' => $rows, 'total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $total ? (($this->page - 1) * 10) + 1 : 0, 'to' => min($this->page * 10, $total)];
    }

    private function baseQuery(): Builder
    {
        return match ($this->tab) {
            'hamlets' => Hamlet::query()->where('village_id', $this->villageId)->orderBy('name'), 'rw' => CommunityUnit::query()->whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))->with('hamlet')->orderBy('number'), 'rt' => NeighborhoodUnit::query()->whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))->with(['hamlet', 'communityUnit'])->orderBy('rt'), 'areas' => AdministrativeAddressArea::query()->where('village_id', $this->villageId)->with(['hamlet', 'communityUnit', 'neighborhoodUnit'])->orderBy('name'), default => Hamlet::query()->whereRaw('1=0')
        };
    }

    private function modelClass(): string
    {
        return match ($this->tab) {
            'hamlets' => Hamlet::class, 'rw' => CommunityUnit::class, 'rt' => NeighborhoodUnit::class, 'areas' => AdministrativeAddressArea::class
        };
    }

    private function validateAreaParents(array $data): array
    {
        $hamletId = $data['hamlet_id'] ? (int) $data['hamlet_id'] : null;
        $communityId = $data['community_unit_id'] ? (int) $data['community_unit_id'] : null;

        if ($data['hamlet_id']) {
            Hamlet::whereKey($data['hamlet_id'])->where('village_id', $this->villageId)->firstOrFail();
        }

        if ($data['community_unit_id']) {
            $community = CommunityUnit::whereKey($data['community_unit_id'])
                ->whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))
                ->firstOrFail();

            if ($hamletId && $hamletId !== (int) $community->hamlet_id) {
                throw ValidationException::withMessages(['form.community_unit_id' => 'RW yang dipilih tidak berada di dusun tersebut.']);
            }

            $hamletId = (int) $community->hamlet_id;
        }

        if ($data['neighborhood_unit_id']) {
            $neighborhood = NeighborhoodUnit::whereKey($data['neighborhood_unit_id'])
                ->whereHas('hamlet', fn (Builder $q) => $q->where('village_id', $this->villageId))
                ->firstOrFail();

            if ($communityId && $communityId !== (int) $neighborhood->community_unit_id) {
                throw ValidationException::withMessages(['form.neighborhood_unit_id' => 'RT yang dipilih tidak berada di RW tersebut.']);
            }

            if ($hamletId && $hamletId !== (int) $neighborhood->hamlet_id) {
                throw ValidationException::withMessages(['form.neighborhood_unit_id' => 'RT yang dipilih tidak berada di dusun tersebut.']);
            }

            $communityId = (int) $neighborhood->community_unit_id;
            $hamletId = (int) $neighborhood->hamlet_id;
        }

        $data['hamlet_id'] = $hamletId;
        $data['community_unit_id'] = $communityId;

        return $data;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
