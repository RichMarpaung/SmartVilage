<?php

namespace App\Livewire;

use App\Actions\ManageVillageRevenue;
use App\Actions\ManageVillageRevenueFinanceMapping;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudgetLine;
use App\Models\VillageRegulation;
use App\Models\VillageRevenueFinanceMapping;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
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

    public bool $configurationOpen = false;

    #[Locked]
    public ?string $configurationTypeUid = null;

    #[Locked]
    public ?int $activeVillageId = null;

    public array $configuration = [];

    public string $mappingBudgetLineId = '';

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.view'), 403);
        $this->activeVillageId = $this->user()->scope_type === 'village' ? (int) $this->user()->scope_id : null;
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

    public function openConfiguration(string $uid): void
    {
        abort_unless($this->activeVillageId && ($this->user()->hasPermission('pajak_retribusi.configure') || $this->user()->hasPermission('pajak_retribusi.approve_finance_mapping')), 403);
        $type = $this->visibleTypeQuery()->where('uid', $uid)->firstOrFail();
        abort_if($type->village_id && (int) $type->village_id !== $this->activeVillageId, 403);
        $setting = VillageRevenueTypeSetting::query()->where('village_id', $this->activeVillageId)->where('revenue_type_id', $type->id)->first();
        $this->configurationTypeUid = $type->uid;
        $this->configuration = [
            'legal_basis_source' => $type->authority_type === 'VILLAGE_LEVY' ? 'REGULATION' : 'MANUAL_REFERENCE',
            'village_regulation_id' => $setting?->village_regulation_id ?? '',
            'legal_basis_reference' => $setting?->legal_basis_reference ?? '',
            'manual_reference_reason' => $setting?->manual_reference_reason ?? '',
            'is_enabled' => $setting?->is_enabled ?? false,
            'is_payable_in_village' => $setting?->is_payable_in_village ?? false,
            'review_notes' => $setting?->review_notes ?? '',
        ];
        $this->mappingBudgetLineId = (string) (VillageRevenueFinanceMapping::query()
            ->where('village_id', $this->activeVillageId)->where('revenue_type_id', $type->id)
            ->latest('id')->value('village_budget_line_id') ?? '');
        $this->configurationOpen = true;
    }

    public function saveConfiguration(ManageVillageRevenue $manager): void
    {
        abort_unless($this->user()->hasPermission('pajak_retribusi.configure'), 403);
        abort_unless($this->activeVillageId && $this->configurationTypeUid, 403);
        $type = $this->visibleTypeQuery()->where('uid', $this->configurationTypeUid)->firstOrFail();
        $manager->configureType($this->user(), $type, [...$this->configuration, 'village_id' => $this->activeVillageId]);
        $this->configurationOpen = false;
        $this->configurationTypeUid = null;
        $this->notice = 'Konfigurasi '.$type->name.' untuk desa berhasil disimpan.';
    }

    public function saveFinanceMapping(ManageVillageRevenueFinanceMapping $manager): void
    {
        abort_unless($this->activeVillageId && $this->configurationTypeUid, 403);
        $validated = $this->validate(['mappingBudgetLineId' => ['required', 'integer']]);
        $type = $this->visibleTypeQuery()->where('uid', $this->configurationTypeUid)->firstOrFail();
        $manager->save($this->user(), $type, $this->activeVillageId, (int) $validated['mappingBudgetLineId']);
        $this->notice = 'Usulan mapping akun penerimaan disimpan dan menunggu persetujuan Kepala Desa.';
    }

    public function approveFinanceMapping(ManageVillageRevenueFinanceMapping $manager): void
    {
        abort_unless($this->activeVillageId && $this->configurationTypeUid, 403);
        $type = $this->visibleTypeQuery()->where('uid', $this->configurationTypeUid)->firstOrFail();
        $mapping = VillageRevenueFinanceMapping::query()->where('village_id', $this->activeVillageId)
            ->where('revenue_type_id', $type->id)->latest('id')->firstOrFail();
        $manager->approve($this->user(), $mapping);
        $this->notice = 'Mapping akun penerimaan telah disetujui.';
    }

    public function render(AdministrationScope $scope): View
    {
        $scopedVillageIds = $scope->apply($this->user(), Village::query(), 'villages.id')->select('villages.id');
        $types = VillageRevenueType::query()
            ->with(['village', 'settings' => fn ($query) => $query->when($this->activeVillageId, fn ($setting) => $setting->where('village_id', $this->activeVillageId))])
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
            'canConfigure' => $this->user()->hasPermission('pajak_retribusi.configure') && $this->activeVillageId,
            'canReviewMapping' => $this->user()->hasPermission('pajak_retribusi.approve_finance_mapping') && $this->activeVillageId,
            'regulations' => $this->activeVillageId ? VillageRegulation::query()->where('village_id', $this->activeVillageId)->latest('stipulated_at')->get() : collect(),
            'configurationType' => $this->configurationTypeUid ? $this->visibleTypeQuery()->where('uid', $this->configurationTypeUid)->first() : null,
            'financeMapping' => $this->configurationTypeUid && $this->activeVillageId ? VillageRevenueFinanceMapping::query()
                ->with(['fiscalYear', 'budgetLine.accountCode', 'creator', 'approver'])
                ->where('village_id', $this->activeVillageId)
                ->where('revenue_type_id', $this->visibleTypeQuery()->where('uid', $this->configurationTypeUid)->value('id'))
                ->latest('id')->first() : null,
            'receiptBudgetLines' => $this->activeVillageId ? VillageBudgetLine::query()
                ->with(['budget.fiscalYear', 'accountCode'])
                ->whereHas('budget', fn (Builder $query) => $query->where('village_id', $this->activeVillageId)->where('status', 'APPROVED'))
                ->whereHas('budget.fiscalYear', fn (Builder $query) => $query->where('status', 'OPEN'))
                ->whereHas('accountCode', fn (Builder $query) => $query->where('type', 'RECEIPT')->where('is_active', true)->where('is_postable', true))
                ->get() : collect(),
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
