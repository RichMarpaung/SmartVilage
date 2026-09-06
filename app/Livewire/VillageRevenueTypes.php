<?php

namespace App\Livewire;

use App\Actions\ManageVillageRevenue;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRevenueType;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class VillageRevenueTypes extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public string $origin = '';

    public bool $formOpen = false;

    #[Locked]
    public ?string $editingUid = null;

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public array $type = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.view'), 403);
        $this->resetTypeForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedOrigin(): void
    {
        $this->resetPage();
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch === $this->selectedVillageLabel) {
            return;
        }

        $this->type['village_id'] = '';
        $this->selectedVillageLabel = '';
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->editingUid = null;
        $this->resetTypeForm();
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        $this->authorizeManage();
        $type = $this->findEditableType($uid);
        $this->editingUid = $type->uid;
        $this->type = [
            'village_id' => $type->village_id,
            'code' => $type->code,
            'name' => $type->name,
            'category' => $type->category,
            'billing_cycle' => $type->billing_cycle,
            'object_number_label' => $type->object_number_label ?? '',
            'description' => $type->description ?? '',
        ];
        $this->selectedVillageLabel = $type->village?->name ?? '';
        $this->villageSearch = $this->selectedVillageLabel;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingUid = null;
        $this->resetValidation();
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->type['village_id'] = $village->id;
        $this->selectedVillageLabel = $village->name;
        $this->villageSearch = $village->name;
        $this->resetValidation('type.village_id');
    }

    public function save(ManageVillageRevenue $manager): void
    {
        $this->authorizeManage();
        $validated = $this->validate([
            'type.village_id' => ['required', 'integer'],
            'type.code' => ['required', 'string', 'max:64'],
            'type.name' => ['required', 'string', 'max:255'],
            'type.category' => ['required', 'in:TAX,LEVY'],
            'type.billing_cycle' => ['required', 'in:ONCE,MONTHLY,QUARTERLY,ANNUAL'],
            'type.object_number_label' => ['nullable', 'string', 'max:64'],
            'type.description' => ['nullable', 'string', 'max:1000'],
        ])['type'];

        if ($this->editingUid) {
            $saved = $manager->updateType($this->user(), $this->findEditableType($this->editingUid), $validated);
            $this->notice = 'Jenis pungutan '.$saved->name.' berhasil diperbarui.';
        } else {
            $saved = $manager->createType($this->user(), $validated);
            $this->notice = 'Jenis pungutan '.$saved->name.' berhasil ditambahkan.';
        }

        $this->closeForm();
    }

    public function toggleStatus(string $uid, ManageVillageRevenue $manager): void
    {
        $type = $manager->toggleTypeStatus($this->user(), $this->findEditableType($uid));
        $this->notice = 'Jenis pungutan '.$type->name.' berhasil '.($type->is_active ? 'diaktifkan.' : 'dinonaktifkan.');
    }

    public function render(AdministrationScope $scope): View
    {
        $scopedVillageIds = $scope->apply($this->user(), Village::query(), 'villages.id')->select('villages.id');
        $types = VillageRevenueType::query()
            ->with('village')
            ->where(fn (Builder $query) => $query->whereNull('village_id')->orWhereIn('village_id', clone $scopedVillageIds))
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('code', 'like', '%'.$this->search.'%')
                ->orWhere('description', 'like', '%'.$this->search.'%')
                ->orWhereHas('village', fn (Builder $village) => $village->where('name', 'like', '%'.$this->search.'%'))))
            ->when($this->category, fn (Builder $query) => $query->where('category', $this->category))
            ->when($this->origin === 'SYSTEM', fn (Builder $query) => $query->whereNull('village_id'))
            ->when($this->origin === 'LOCAL', fn (Builder $query) => $query->whereNotNull('village_id'))
            ->orderByRaw('village_id IS NOT NULL')
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.village-revenue-types', [
            'types' => $types,
            'villageOptions' => $this->villageOptions($scope),
            'canManage' => $this->user()->hasPermission('pajak_retribusi.manage'),
        ]);
    }

    private function findEditableType(string $uid): VillageRevenueType
    {
        $type = $this->visibleTypeQuery()->with('village')->where('uid', $uid)->firstOrFail();
        abort_if($type->is_system || ! $type->village_id, 403);

        return $type;
    }

    private function visibleTypeQuery(): Builder
    {
        $villageIds = app(AdministrationScope::class)->apply($this->user(), Village::query(), 'villages.id')->select('villages.id');

        return VillageRevenueType::query()->where(fn (Builder $query) => $query->whereNull('village_id')->orWhereIn('village_id', $villageIds));
    }

    private function resetTypeForm(): void
    {
        $villageId = $this->user()->scope_type === 'village' ? $this->user()->scope_id : null;
        $villageName = $villageId ? Village::query()->whereKey($villageId)->value('name') : null;
        $this->type = ['village_id' => $villageId ?: '', 'code' => '', 'name' => '', 'category' => 'LEVY', 'billing_cycle' => 'MONTHLY', 'object_number_label' => '', 'description' => ''];
        $this->selectedVillageLabel = $villageName ?? '';
        $this->villageSearch = $this->selectedVillageLabel;
    }

    private function villageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (! $this->formOpen || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => ['value' => $village->id, 'label' => $village->name, 'description' => 'Kode wilayah '.$village->code])
            ->all();
    }

    private function authorizeManage(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.manage'), 403);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
