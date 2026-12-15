<?php

namespace App\Livewire;

use App\Actions\ManageVillageAsset;
use App\Livewire\Concerns\InteractsWithAdministrationVillage;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageFinanceTransaction;
use App\Support\AdministrationScope;
use App\Support\FinanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class VillageAssets extends Component
{
    use InteractsWithAdministrationVillage;

    public string $search = '';

    public string $categoryFilter = '';

    public string $conditionFilter = '';

    public string $statusFilter = '';

    public int $page = 1;

    public ?int $registerVillageId = null;

    public string $registerVillageSearch = '';

    public string $selectedRegisterVillageLabel = '';

    public bool $formOpen = false;

    public bool $locationFormOpen = false;

    public bool $disposalFormOpen = false;

    public ?string $disposingUid = null;

    public array $disposalForm = [];

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public string $officialSearch = '';

    public string $selectedOfficialLabel = '';

    public string $transactionSearch = '';

    public string $selectedTransactionLabel = '';

    public array $form = [];

    public array $locationForm = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('aset_desa.view'), 403);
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

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedConditionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRegisterVillageSearch(): void
    {
        if ($this->registerVillageSearch !== $this->selectedRegisterVillageLabel) {
            $this->registerVillageId = null;
            $this->selectedRegisterVillageLabel = '';
            $this->detailUid = null;
            $this->resetPage();
        }
    }

    public function updatedOfficialSearch(): void
    {
        if ($this->officialSearch !== $this->selectedOfficialLabel) {
            $this->form['responsible_official_assignment_id'] = '';
            $this->form['responsible_user_id'] = '';
            $this->selectedOfficialLabel = '';
        }
    }

    public function updatedTransactionSearch(): void
    {
        if ($this->transactionSearch !== $this->selectedTransactionLabel) {
            $this->form['village_finance_transaction_id'] = '';
            $this->selectedTransactionLabel = '';
        }
    }

    public function updatedFormAcquisitionSource(string $value): void
    {
        if ($value !== 'OTHER') {
            $this->form['acquisition_source_detail'] = '';
        }
    }

    public function selectRegisterVillage(int $id, FinanceScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->registerVillageId = $village->id;
        $this->registerVillageSearch = $village->name;
        $this->selectedRegisterVillageLabel = $village->name;
        $this->detailUid = null;
        $this->resetPage();
    }

    public function selectOfficial(int $id): void
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        $account = User::query()->where('scope_type', 'village')->where('scope_id', $villageId)->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('code', '!=', 'masyarakat'))->findOrFail($id);
        $this->form['responsible_official_assignment_id'] = '';
        $this->form['responsible_user_id'] = $account->id;
        $this->officialSearch = $account->name;
        $this->selectedOfficialLabel = $this->officialSearch;
    }

    public function selectTransaction(int $id): void
    {
        $villageId = (int) ($this->form['village_id'] ?? 0);
        $transaction = VillageFinanceTransaction::query()->where('village_id', $villageId)->where('transaction_type', 'EXPENSE')->where('status', 'POSTED')->findOrFail($id);
        $this->form['village_finance_transaction_id'] = $transaction->id;
        $this->transactionSearch = $transaction->transaction_number.' · '.$transaction->description;
        $this->selectedTransactionLabel = $this->transactionSearch;
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);
        $this->form = $this->emptyForm();
        $this->initializeAdministrationVillage($this->registerVillageId);
        $this->editingUid = $this->detailUid = null;
        $this->officialSearch = $this->selectedOfficialLabel = '';
        $this->transactionSearch = $this->selectedTransactionLabel = '';
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function openEdit(string $uid): void
    {
        abort_unless($this->canManage(), 403);
        $asset = $this->scopedAssets()->with(['responsibleOfficial', 'responsibleUser', 'financeTransaction'])->where('uid', $uid)->firstOrFail();
        $this->editingUid = $asset->uid;
        $this->form = $asset->only([
            'village_id', 'asset_category_id', 'asset_location_id', 'responsible_official_assignment_id', 'responsible_user_id',
            'village_finance_transaction_id', 'name', 'brand', 'model', 'serial_number', 'acquisition_source',
            'acquisition_source_detail', 'acquisition_value', 'useful_life_years', 'residual_value',
            'ownership_status', 'condition', 'status', 'specification', 'notes',
        ]);
        $this->form['acquired_at'] = $asset->acquired_at->format('Y-m-d');
        $this->initializeAdministrationVillage((int) $asset->village_id);
        $this->officialSearch = $asset->responsibleUser?->name ?? ($asset->responsibleOfficial ? $asset->responsibleOfficial->official_name.' · '.$asset->responsibleOfficial->position_name : '');
        $this->selectedOfficialLabel = $this->officialSearch;
        $this->transactionSearch = $asset->financeTransaction ? $asset->financeTransaction->transaction_number.' · '.$asset->financeTransaction->description : '';
        $this->selectedTransactionLabel = $this->transactionSearch;
        $this->detailUid = null;
        $this->formOpen = true;
        $this->notice = null;
        $this->resetValidation();
    }

    public function save(ManageVillageAsset $manager): void
    {
        abort_unless($this->canManage(), 403);
        $this->enforceAdministrationVillageScope();
        $payload = $this->validatedForm();
        $asset = $this->editingUid
            ? $manager->update($this->user(), $this->scopedAssets()->where('uid', $this->editingUid)->firstOrFail(), $payload)
            : $manager->create($this->user(), $payload);
        $wasEditing = (bool) $this->editingUid;
        $this->formOpen = false;
        $this->editingUid = null;
        $this->detailUid = $asset->uid;
        $this->registerVillageId = (int) $asset->village_id;
        $this->registerVillageSearch = $asset->village?->name ?? $this->registerVillageSearch;
        $this->selectedRegisterVillageLabel = $this->registerVillageSearch;
        $this->notice = $wasEditing ? 'Data aset berhasil diperbarui.' : 'Aset berhasil dicatat dengan nomor '.$asset->inventory_number.'.';
    }

    public function openLocationForm(): void
    {
        abort_unless($this->canManage() && $this->registerVillageId, 403);
        $this->locationForm = ['code' => '', 'name' => '', 'description' => ''];
        $this->locationFormOpen = true;
        $this->resetValidation();
    }

    public function saveLocation(ManageVillageAsset $manager): void
    {
        abort_unless($this->canManage() && $this->registerVillageId, 403);
        $data = $this->validate([
            'locationForm.code' => ['required', 'string', 'max:32', Rule::unique('asset_locations', 'code')->where(fn ($q) => $q->where('village_id', $this->registerVillageId))],
            'locationForm.name' => ['required', 'string', 'max:255'],
            'locationForm.description' => ['nullable', 'string', 'max:1000'],
        ], ['locationForm.code.unique' => 'Kode lokasi sudah digunakan di desa ini.'])['locationForm'];
        $manager->createLocation($this->user(), (int) $this->registerVillageId, $data);
        $this->locationFormOpen = false;
        $this->notice = 'Lokasi aset berhasil ditambahkan.';
    }

    public function showDetail(string $uid): void
    {
        $this->scopedAssets()->where('uid', $uid)->firstOrFail();
        $this->detailUid = $uid;
        $this->notice = null;
    }

    public function openDisposal(string $uid): void
    {
        abort_unless($this->canManage(), 403);
        $asset = $this->scopedAssets()->where('uid', $uid)->firstOrFail();
        $this->disposingUid = $asset->uid;
        $this->disposalForm = [
            'disposal_method' => 'WRITE_OFF',
            'disposed_at' => now()->format('Y-m-d'),
            'disposal_notes' => '',
        ];
        $this->detailUid = null;
        $this->disposalFormOpen = true;
        $this->resetValidation();
    }

    public function saveDisposal(ManageVillageAsset $manager): void
    {
        abort_unless($this->canManage(), 403);
        $data = $this->validate([
            'disposalForm.disposal_method' => ['required', Rule::in(array_keys(VillageAsset::DISPOSAL_METHODS))],
            'disposalForm.disposed_at' => ['required', 'date', 'before_or_equal:today'],
            'disposalForm.disposal_notes' => ['required', 'string', 'max:2000'],
        ])['disposalForm'];

        $asset = $this->scopedAssets()->where('uid', (string) $this->disposingUid)->firstOrFail();
        $updated = $manager->dispose($this->user(), $asset, $data);
        $this->disposalFormOpen = false;
        $this->disposingUid = null;
        $this->detailUid = $updated->uid;
        $this->notice = 'Berita acara pemindahtanganan / penghapusan aset berhasil dicatat.';
    }

    public function nextPage(): void
    {
        if ($this->page < $this->tableData($this->assetQuery())['lastPage']) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(AdministrationScope $administrationScope, FinanceScope $financeScope): View
    {
        $detail = $this->detailUid ? $this->scopedAssets()->with(['village', 'category', 'location', 'responsibleOfficial.position', 'responsibleUser', 'financeTransaction', 'histories.actor', 'creator', 'updater'])->where('uid', $this->detailUid)->firstOrFail() : null;

        return view('livewire.village-assets', [
            'table' => $this->tableData($this->assetQuery()), 'stats' => $this->stats(), 'detail' => $detail,
            'categories' => AssetCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => $this->locationOptions(), 'officialOptions' => $this->officialOptions(),
            'transactionOptions' => $this->transactionOptions(), 'canManage' => $this->canManage(),
            'canExport' => $this->user()->hasPermission('aset_desa.export'),
            'villageOptions' => $this->administrationVillageOptions($administrationScope),
            'registerVillageOptions' => $this->registerVillageOptions($financeScope),
            'requiresVillageSelection' => $this->requiresAdministrationVillageSelection(),
            'conditions' => VillageAsset::CONDITIONS, 'statuses' => VillageAsset::STATUSES,
            'sources' => VillageAsset::ACQUISITION_SOURCES, 'ownershipStatuses' => VillageAsset::OWNERSHIP_STATUSES,
            'printVillageId' => $this->registerVillageId,
        ]);
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        $this->form['asset_location_id'] = $this->form['responsible_official_assignment_id'] = $this->form['responsible_user_id'] = $this->form['village_finance_transaction_id'] = '';
        $this->officialSearch = $this->selectedOfficialLabel = $this->transactionSearch = $this->selectedTransactionLabel = '';
    }

    private function validatedForm(): array
    {
        $data = $this->validate([
            'form.village_id' => ['required', 'integer', 'exists:villages,id'],
            'form.asset_category_id' => ['required', 'integer', 'exists:asset_categories,id'],
            'form.asset_location_id' => ['required', 'integer', 'exists:asset_locations,id'],
            'form.responsible_official_assignment_id' => ['nullable', 'integer'],
            'form.responsible_user_id' => ['nullable', 'integer'],
            'form.village_finance_transaction_id' => ['nullable', 'integer'],
            'form.name' => ['required', 'string', 'max:255'], 'form.brand' => ['nullable', 'string', 'max:255'],
            'form.model' => ['nullable', 'string', 'max:255'], 'form.serial_number' => ['nullable', 'string', 'max:255'],
            'form.acquired_at' => ['required', 'date', 'before_or_equal:today'],
            'form.acquisition_source' => ['required', Rule::in(array_keys(VillageAsset::ACQUISITION_SOURCES))],
            'form.acquisition_source_detail' => ['nullable', 'required_if:form.acquisition_source,OTHER', 'string', 'max:255'],
            'form.acquisition_value' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'form.useful_life_years' => ['nullable', 'integer', 'min:1', 'max:100'],
            'form.residual_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'form.ownership_status' => ['required', Rule::in(array_keys(VillageAsset::OWNERSHIP_STATUSES))],
            'form.condition' => ['required', Rule::in(array_keys(VillageAsset::CONDITIONS))],
            'form.status' => ['required', Rule::in(array_keys(VillageAsset::STATUSES))],
            'form.specification' => ['nullable', 'string', 'max:5000'], 'form.notes' => ['nullable', 'string', 'max:5000'],
        ], ['form.*.required' => ':attribute wajib diisi.', 'form.acquisition_value.min' => 'Nilai perolehan tidak boleh negatif.'])['form'];
        foreach (['responsible_official_assignment_id', 'responsible_user_id', 'village_finance_transaction_id', 'brand', 'model', 'serial_number', 'acquisition_source_detail', 'useful_life_years', 'specification', 'notes'] as $key) {
            $data[$key] = blank($data[$key] ?? null) ? null : $data[$key];
        }
        $data['residual_value'] = blank($data['residual_value'] ?? null) ? 0 : (float) $data['residual_value'];

        return $data;
    }

    private function emptyForm(): array
    {
        return ['village_id' => '', 'asset_category_id' => '', 'asset_location_id' => '', 'responsible_official_assignment_id' => '', 'responsible_user_id' => '',
            'village_finance_transaction_id' => '', 'name' => '', 'brand' => '', 'model' => '', 'serial_number' => '',
            'acquired_at' => now()->format('Y-m-d'), 'acquisition_source' => 'PURCHASE', 'acquisition_source_detail' => '',
            'acquisition_value' => '', 'useful_life_years' => '', 'residual_value' => 0, 'ownership_status' => 'VILLAGE_OWNED', 'condition' => 'GOOD', 'status' => 'ACTIVE',
            'specification' => '', 'notes' => ''];
    }

    private function assetQuery(): Builder
    {
        return $this->scopedAssets()->with(['village', 'category', 'location', 'responsibleOfficial', 'responsibleUser'])
            ->when($this->registerVillageId, fn (Builder $q) => $q->where('village_id', $this->registerVillageId))
            ->when($this->search, fn (Builder $q) => $q->where(fn (Builder $n) => $n->where('inventory_number', 'like', '%'.trim($this->search).'%')->orWhere('name', 'like', '%'.trim($this->search).'%')->orWhere('serial_number', 'like', '%'.trim($this->search).'%')))
            ->when($this->categoryFilter, fn (Builder $q) => $q->where('asset_category_id', $this->categoryFilter))
            ->when($this->conditionFilter, fn (Builder $q) => $q->where('condition', $this->conditionFilter))
            ->when($this->statusFilter, fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->latest('acquired_at')->latest('id');
    }

    private function tableData(Builder $query): array
    {
        $perPage = 12;
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        return ['total' => $total, 'page' => $this->page, 'lastPage' => $lastPage, 'from' => $total ? (($this->page - 1) * $perPage) + 1 : 0,
            'to' => min($this->page * $perPage, $total), 'rows' => $query->offset(($this->page - 1) * $perPage)->limit($perPage)->get()];
    }

    private function stats(): array
    {
        $query = $this->scopedAssets()->when($this->registerVillageId, fn (Builder $q) => $q->where('village_id', $this->registerVillageId));
        $activeAssets = (clone $query)->where('status', 'ACTIVE')->get(['acquisition_value', 'useful_life_years', 'residual_value', 'acquired_at', 'disposed_at']);
        $bookValue = $activeAssets->sum(fn (VillageAsset $a) => $a->depreciationSummary()['book_value']);

        return [
            'total' => (clone $query)->count(),
            'value' => (float) (clone $query)->where('status', 'ACTIVE')->sum('acquisition_value'),
            'book_value' => (float) $bookValue,
            'good' => (clone $query)->where('condition', 'GOOD')->count(),
            'damaged' => (clone $query)->whereIn('condition', ['LIGHT_DAMAGE', 'HEAVY_DAMAGE'])->count(),
        ];
    }

    private function locationOptions()
    {
        $id = (int) ($this->form['village_id'] ?? $this->registerVillageId);

        return $id ? AssetLocation::query()->where('village_id', $id)->where('is_active', true)->orderBy('name')->get() : collect();
    }

    private function officialOptions(): array
    {
        $id = (int) ($this->form['village_id'] ?? 0);
        $term = trim($this->officialSearch);
        if (! $this->formOpen || ! $id || mb_strlen($term) < 2) {
            return [];
        }

        return User::query()->with('roles')->where('scope_type', 'village')->where('scope_id', $id)->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('code', '!=', 'masyarakat'))
            ->where('name', 'like', "%{$term}%")
            ->limit(20)->get()->map(fn (User $account) => ['value' => $account->id, 'label' => $account->name, 'description' => $account->roles->pluck('name')->join(', ')])->all();
    }

    private function transactionOptions(): array
    {
        $id = (int) ($this->form['village_id'] ?? 0);
        $term = trim($this->transactionSearch);
        if (! $this->formOpen || ! $id || mb_strlen($term) < 2) {
            return [];
        }

        return VillageFinanceTransaction::query()->where('village_id', $id)->where('transaction_type', 'EXPENSE')->where('status', 'POSTED')->where(fn (Builder $q) => $q->where('transaction_number', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"))->latest('transaction_date')->limit(20)->get()->map(fn ($t) => ['value' => $t->id, 'label' => $t->transaction_number, 'description' => $t->description])->all();
    }

    private function registerVillageOptions(FinanceScope $scope): array
    {
        $term = trim($this->registerVillageSearch);
        if (! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->villages($this->user())->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))->orderBy('name')->limit(20)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])->all();
    }

    private function scopedAssets(): Builder
    {
        return app(FinanceScope::class)->apply($this->user(), VillageAsset::query(), 'village_assets.village_id');
    }

    private function canManage(): bool
    {
        return $this->user()->hasPermission('aset_desa.manage');
    }

    private function resetPage(): void
    {
        $this->page = 1;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
