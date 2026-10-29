<?php

namespace App\Livewire;

use App\Actions\ManageVillageInventory;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInventory;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VillageInventories extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

    public int $page = 1;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public ?int $registerVillageId = null;

    public bool $formOpen = false;

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public array $form = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('inventaris_desa.view'), 403);
        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->registerVillageId = $village?->id;
            $this->registerVillageSearch = $village?->name ?? '';
            $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch === $this->selectedRegisterVillageLabel) {
            return;
        }
        $this->registerVillageId = null;
        $this->selectedRegisterVillageLabel = '';
        $this->detailUid = null;
        $this->resetPage();
    }

    public function selectRegisterVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->inventoryQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function openCreate(): void
    {
        abort_unless($this->user()->hasPermission('inventaris_desa.manage'), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage();
        $this->editingUid = null;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->user()->hasPermission('inventaris_desa.manage'), 403);
        $inventory = $this->scopedInventories()->where('uid', $uid)->firstOrFail();
        $this->editingUid = $inventory->uid;
        $this->form = $inventory->only(['village_id', 'item_type', ...VillageInventory::QUANTITY_FIELDS]);
        $this->form['disposed_at'] = $inventory->disposed_at?->format('Y-m-d') ?? '';
        $this->form['notes'] = $inventory->notes ?? '';
        $this->initializeAdministrationVillage((int) $inventory->village_id);
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageInventory $manager): void
    {
        abort_unless($this->user()->hasPermission('inventaris_desa.manage'), 403);
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        $inventory = $this->editingUid
            ? $manager->update($this->user(), $this->scopedInventories()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $manager->create($this->user(), $payload);

        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $inventory->uid;
        $this->registerVillageId = (int) $inventory->village_id;
        $this->registerVillageSearch = $inventory->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing
            ? 'Catatan Inventaris dan Kekayaan Desa berhasil diperbarui.'
            : 'Catatan Inventaris dan Kekayaan Desa berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedInventories()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function render(AdministrationScope $scope): View
    {
        return view('livewire.village-inventories', [
            'table' => $this->tableData($this->inventoryQuery()),
            'detail' => $this->detailUid
                ? $this->scopedInventories()->with(['creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail()
                : null,
            'canManage' => $this->user()->hasPermission('inventaris_desa.manage'),
            'villageOptions' => $this->administrationVillageOptions($scope),
            'registerVillageOptions' => $this->registerVillageOptions($scope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    private function inventoryQuery(): Builder
    {
        return $this->scopedInventories()
            ->with(['village', 'creator', 'updater'])
            ->when($this->registerVillageId, fn (Builder $query) => $query->where('village_id', $this->registerVillageId))
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('item_type', 'like', '%'.trim($this->search).'%')
                ->orWhere('notes', 'like', '%'.trim($this->search).'%')))
            ->orderBy('item_type')
            ->orderBy('id');
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);
        $rows = $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get();

        return [
            'total' => $total, 'page' => $this->page, 'lastPage' => $lastPage,
            'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total), 'rows' => $rows,
        ];
    }

    private function resetPage(): void
    {
        $this->page = 1;
    }

    private function validatedForm(): array
    {
        $rules = [
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.item_type' => ['required', 'string', 'max:255'],
            'form.disposed_at' => ['nullable', 'date'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ];
        foreach (VillageInventory::QUANTITY_FIELDS as $field) {
            $rules['form.'.$field] = ['required', 'integer', 'min:0', 'max:4294967295'];
        }

        $payload = $this->validate($rules, [
            'form.*.required' => ':attribute wajib diisi.',
            'form.*.integer' => ':attribute harus berupa angka bulat.',
            'form.*.min' => ':attribute tidak boleh kurang dari nol.',
        ])['form'];

        $disposedTotal = collect(['disposed_damaged_qty', 'disposed_sold_qty', 'disposed_donated_qty'])
            ->sum(fn (string $field) => (int) $payload[$field]);
        if ($disposedTotal > 0 && blank($payload['disposed_at'] ?? null)) {
            throw ValidationException::withMessages([
                'form.disposed_at' => 'Tanggal penghapusan wajib diisi ketika ada barang yang dihapus.',
            ]);
        }

        $payload['disposed_at'] = blank($payload['disposed_at'] ?? null) ? null : $payload['disposed_at'];
        $payload['notes'] = blank($payload['notes'] ?? null) ? null : $payload['notes'];

        return $payload;
    }

    private function emptyForm(): array
    {
        return [
            'village_id' => '', 'item_type' => '',
            ...collect(VillageInventory::QUANTITY_FIELDS)->mapWithKeys(fn (string $field) => [$field => 0])->all(),
            'disposed_at' => '', 'notes' => '',
        ];
    }

    private function registerVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id, 'label' => $village->name,
                'description' => 'Kode wilayah '.$village->code,
            ])->all();
    }

    private function scopedInventories(): Builder
    {
        return app(AdministrationScope::class)->apply(
            $this->user(), VillageInventory::query(), 'village_inventories.village_id',
        );
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
