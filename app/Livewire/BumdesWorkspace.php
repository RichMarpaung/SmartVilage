<?php

namespace App\Livewire;

use App\Actions\ManageBumdesTransaction;
use App\Actions\RecordUserActivity;
use App\Models\Bumdes;
use App\Models\BumdesAsset;
use App\Models\BumdesCashAccount;
use App\Models\BumdesParty;
use App\Models\BumdesProduct;
use App\Models\BumdesStockMovement;
use App\Models\BumdesTransaction;
use App\Models\BumdesUnit;
use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Models\VillageAsset;
use App\Models\VillageOrganization;
use App\Support\BumdesScope;
use App\Support\FinanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class BumdesWorkspace extends Component
{
    public string $section = 'bumdes_dashboard';

    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public int $page = 1;

    public int $reportYear = 2026;

    public bool $formOpen = false;

    public string $formType = '';

    public ?string $editingUid = null;

    public ?string $detailUid = null;

    public ?string $stockCardUid = null;

    public array $form = [];

    public array $transactionLines = [];

    public string $residentSearch = '';

    public string $institutionSearch = '';

    public string $assetSearch = '';

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(string $section = 'bumdes_dashboard'): void
    {
        abort_unless($this->user()->hasPermission('bumdes.view'), 403);
        abort_unless(in_array($section, $this->sections(), true), 404);
        abort_unless($this->canViewSection($section), 403);
        $this->section = $section;
        $this->reportYear = (int) now()->year;
        if ($this->user()->scope_type === 'village') {
            $this->villageId = (int) $this->user()->scope_id;
        }
    }

    public function selectVillage(int $id, FinanceScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->resetList();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->form = [];
        $this->transactionLines = [];
        $this->editingUid = null;
        $this->resetValidation();
    }

    public function openProfile(): void
    {
        $this->authorizeAction('bumdes.manage');
        $record = $this->bumdes();
        $this->formType = 'profile';
        $this->editingUid = $record?->uid;
        $this->form = [
            'name' => $record?->name ?? '', 'registration_number' => $record?->registration_number ?? '',
            'legal_basis_number' => $record?->legal_basis_number ?? '', 'established_at' => $record?->established_at?->format('Y-m-d') ?? '',
            'address' => $record?->address ?? '', 'phone' => $record?->phone ?? '', 'email' => $record?->email ?? '',
            'status' => $record?->status ?? 'ACTIVE', 'notes' => $record?->notes ?? '',
        ];
        $this->formOpen = true;
    }

    public function openCreate(string $type): void
    {
        $permission = in_array($type, ['unit', 'party', 'product', 'asset'], true) ? 'bumdes.manage' : ($type === 'stock' ? 'bumdes.operate' : 'bumdes.finance');
        $this->authorizeAction($permission);
        abort_unless($this->bumdes(), 422);
        $this->formType = $type;
        $this->editingUid = null;
        $this->detailUid = null;
        $this->residentSearch = '';
        $this->institutionSearch = '';
        $this->form = match ($type) {
            'unit' => ['code' => '', 'name' => '', 'business_type' => 'PERDAGANGAN', 'manager_resident_id' => null, 'is_active' => true, 'notes' => ''],
            'party' => ['type' => 'CUSTOMER', 'reference_type' => 'MANUAL', 'reference_id' => null, 'name' => '', 'phone' => '', 'email' => '', 'address' => '', 'manual_reason' => '', 'is_active' => true],
            'product' => ['bumdes_unit_id' => null, 'code' => '', 'name' => '', 'type' => 'GOODS', 'category' => '', 'unit' => 'unit', 'purchase_price' => 0, 'selling_price' => 0, 'minimum_stock' => 0, 'is_active' => true],
            'cash' => ['bumdes_unit_id' => null, 'name' => '', 'type' => 'CASH', 'bank_name' => '', 'account_number' => '', 'is_active' => true],
            'stock' => ['bumdes_product_id' => null, 'direction' => 'IN', 'quantity' => 0, 'movement_date' => now()->toDateString(), 'notes' => ''],
            'asset' => ['bumdes_unit_id' => null, 'code' => '', 'name' => '', 'ownership' => 'BUMDES', 'village_asset_id' => null, 'acquired_at' => '', 'acquisition_value' => 0, 'location' => '', 'condition' => 'GOOD', 'person_in_charge' => '', 'notes' => ''],
            'transaction' => ['type' => $this->section === 'bumdes_purchases' ? 'PURCHASE' : ($this->section === 'bumdes_sales' ? 'SALE' : 'RECEIPT'), 'bumdes_unit_id' => null, 'bumdes_party_id' => null, 'bumdes_cash_account_id' => null, 'transaction_date' => now()->toDateString(), 'due_date' => '', 'description' => '', 'amount' => 0, 'paid_amount' => 0, 'village_reference_number' => '', 'notes' => ''],
            default => abort(404),
        };
        $this->transactionLines = $type === 'transaction' ? [['bumdes_product_id' => null, 'quantity' => 1, 'unit_price' => 0]] : [];
        $this->formOpen = true;
    }

    public function openEdit(string $type, string $uid): void
    {
        abort_unless(in_array($type, ['unit', 'party', 'product', 'cash', 'asset'], true), 404);
        $this->authorizeAction(in_array($type, ['cash'], true) ? 'bumdes.finance' : 'bumdes.manage');
        $record = $this->record($type, $uid);
        $this->formType = $type;
        $this->editingUid = $uid;
        $this->form = collect($record->getAttributes())->except(['id', 'uid', 'bumdes_id', 'created_at', 'updated_at', 'current_stock'])->map(fn ($value) => $value ?? '')->all();
        foreach (['established_at', 'acquired_at'] as $field) {
            if ($record->{$field} ?? null) {
                $this->form[$field] = $record->{$field}->format('Y-m-d');
            }
        }
        if ($type === 'party') {
            $this->form['reference_type'] = match ($record->reference_type) {
                Resident::class => 'RESIDENT',
                Institution::class => 'INSTITUTION',
                default => 'MANUAL',
            };
            $this->residentSearch = $record->reference_type === Resident::class ? $record->name : '';
            $this->institutionSearch = $record->reference_type === Institution::class ? $record->name : '';
        }
        if ($type === 'unit' && $record->manager_resident_id) {
            $this->residentSearch = $record->manager?->full_name ?? '';
        }
        if ($type === 'asset' && $record->village_asset_id) {
            $this->assetSearch = VillageAsset::query()->whereKey($record->village_asset_id)->value('name') ?? '';
        }
        $this->formOpen = true;
    }

    public function addTransactionLine(): void
    {
        $this->transactionLines[] = ['bumdes_product_id' => null, 'quantity' => 1, 'unit_price' => 0];
    }

    public function removeTransactionLine(int $index): void
    {
        unset($this->transactionLines[$index]);
        $this->transactionLines = array_values($this->transactionLines);
    }

    public function selectResident(int $id): void
    {
        $resident = Resident::query()->whereKey($id)->where('village_id', $this->villageId)->firstOrFail();
        $this->form['reference_type'] = 'RESIDENT';
        $this->form['reference_id'] = $resident->id;
        $this->form['name'] = $resident->full_name;
        $this->residentSearch = $resident->full_name;
    }

    public function selectManager(int $id): void
    {
        $resident = Resident::query()->whereKey($id)->where('village_id', $this->villageId)->firstOrFail();
        $this->form['manager_resident_id'] = $resident->id;
        $this->residentSearch = $resident->full_name;
    }

    public function selectInstitution(int $id): void
    {
        $institution = Institution::query()->whereKey($id)->where('is_active', true)->firstOrFail();
        $this->form['reference_type'] = 'INSTITUTION';
        $this->form['reference_id'] = $institution->id;
        $this->form['name'] = $institution->name;
        $this->institutionSearch = $institution->name;
    }

    public function updatedFormReferenceType(): void
    {
        if ($this->formType !== 'party') {
            return;
        }
        $this->form['reference_id'] = null;
        $this->form['name'] = '';
        $this->residentSearch = '';
        $this->institutionSearch = '';
    }

    public function updatedResidentSearch(): void
    {
        if ($this->formType === 'party' && ($this->form['reference_type'] ?? '') === 'RESIDENT' && $this->residentSearch !== ($this->form['name'] ?? '')) {
            $this->form['reference_id'] = null;
            $this->form['name'] = '';
        }
    }

    public function updatedInstitutionSearch(): void
    {
        if ($this->formType === 'party' && ($this->form['reference_type'] ?? '') === 'INSTITUTION' && $this->institutionSearch !== ($this->form['name'] ?? '')) {
            $this->form['reference_id'] = null;
            $this->form['name'] = '';
        }
    }

    public function selectVillageAsset(int $id): void
    {
        $asset = VillageAsset::query()->whereKey($id)->where('village_id', $this->villageId)->firstOrFail();
        $this->form['village_asset_id'] = $asset->id;
        $this->assetSearch = $asset->name;
    }

    public function save(RecordUserActivity $activity, ManageBumdesTransaction $transactions): void
    {
        try {
            match ($this->formType) {
                'profile' => $this->saveProfile($activity), 'unit' => $this->saveUnit($activity), 'party' => $this->saveParty($activity),
                'product' => $this->saveProduct($activity), 'cash' => $this->saveCash($activity), 'stock' => $this->saveStock($activity),
                'asset' => $this->saveAsset($activity), 'transaction' => $this->saveTransaction($transactions),
                'payment' => $this->savePayment($transactions), 'reversal' => $this->saveReversal($transactions), default => abort(404),
            };
            $this->closeForm();
            $this->notice = 'Data BUM Desa berhasil disimpan.';
            $this->error = null;
            $this->flash++;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $this->error = 'Data belum dapat disimpan. Periksa kembali isian Anda.';
            $this->flash++;
        }
    }

    public function post(string $uid, ManageBumdesTransaction $manager): void
    {
        $manager->post($this->user(), $this->transaction($uid));
        $this->notice = 'Transaksi berhasil diposting dan jurnal terbentuk.';
        $this->detailUid = null;
        $this->flash++;
    }

    public function showDetail(string $uid): void
    {
        $this->transaction($uid);
        $this->detailUid = $uid;
    }

    public function showStockCard(string $uid): void
    {
        $this->bumdesOrFail()->products()->where('uid', $uid)->where('type', 'GOODS')->firstOrFail();
        $this->stockCardUid = $uid;
    }

    public function closeStockCard(): void
    {
        $this->stockCardUid = null;
    }

    public function openStockAdjust(string $uid): void
    {
        $this->authorizeAction('bumdes.operate');
        $product = $this->bumdesOrFail()->products()->where('uid', $uid)->where('type', 'GOODS')->firstOrFail();
        $this->stockCardUid = null;
        $this->formType = 'stock';
        $this->editingUid = null;
        $this->form = [
            'bumdes_product_id' => $product->id,
            'direction' => 'IN',
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
            'notes' => '',
        ];
        $this->formOpen = true;
    }

    public function openPayment(string $uid): void
    {
        $this->authorizeAction('bumdes.finance');
        $transaction = $this->transaction($uid);
        abort_unless(in_array($transaction->status, ['POSTED', 'PARTIAL'], true), 422);
        $this->formType = 'payment';
        $this->editingUid = $uid;
        $this->detailUid = null;
        $this->form = ['bumdes_cash_account_id' => null, 'amount' => $transaction->outstandingAmount(), 'transaction_date' => now()->toDateString()];
        $this->formOpen = true;
    }

    public function openReversal(string $uid): void
    {
        $this->authorizeAction('bumdes.finance');
        $this->transaction($uid);
        $this->formType = 'reversal';
        $this->editingUid = $uid;
        $this->detailUid = null;
        $this->form = ['reason' => ''];
        $this->formOpen = true;
    }

    public function render(FinanceScope $scope): View
    {
        $bumdes = $this->bumdes();
        $table = $this->table();
        $isForm = $this->formOpen;
        $village = $this->villageId ? Village::query()->find($this->villageId) : null;

        $cashAccountsSummary = ($this->section === 'bumdes_cash' && $bumdes)
            ? $bumdes->cashAccounts()->orderBy('name')->get()->map(function (BumdesCashAccount $account) use ($bumdes): array {
                $tx = $bumdes->transactions()
                    ->where('bumdes_cash_account_id', $account->id)
                    ->whereIn('status', ['POSTED', 'PARTIAL', 'PAID']);
                $in = (float) (clone $tx)->whereIn('type', ['SALE', 'RECEIPT', 'CAPITAL'])->sum('paid_amount');
                $out = (float) (clone $tx)->whereIn('type', ['PURCHASE', 'EXPENSE', 'PADES'])->sum('paid_amount');

                return [
                    'uid' => $account->uid,
                    'name' => $account->name,
                    'type' => $account->type,
                    'bank_name' => $account->bank_name,
                    'account_number' => $account->account_number,
                    'is_active' => $account->is_active,
                    'balance' => $in - $out,
                ];
            })->all()
            : [];

        $stockCardProduct = ($this->stockCardUid && $bumdes)
            ? $bumdes->products()
                ->with(['businessUnit', 'stockMovements' => fn ($q) => $q->with('transaction')->latest('movement_date')->latest('id')->limit(30)])
                ->where('uid', $this->stockCardUid)
                ->first()
            : null;

        return view('livewire.bumdes-workspace', [
            'bumdes' => $bumdes,
            'village' => $village,
            'stats' => $this->stats($bumdes),
            'table' => $table,
            'cashAccountsSummary' => $cashAccountsSummary,
            'stockCardProduct' => $stockCardProduct,
            'detail' => $this->detailUid ? $this->transaction($this->detailUid)->load(['lines.product', 'journalLines', 'party', 'cashAccount', 'businessUnit']) : null,
            'units' => $isForm ? ($bumdes?->units()->orderBy('name')->get() ?? collect()) : collect(),
            'parties' => $isForm ? ($bumdes?->parties()->where('is_active', true)->orderBy('name')->get() ?? collect()) : collect(),
            'products' => $isForm ? ($bumdes?->products()->with('businessUnit')->where('is_active', true)->orderBy('name')->get() ?? collect()) : collect(),
            'cashAccounts' => $isForm ? ($bumdes?->cashAccounts()->where('is_active', true)->orderBy('name')->get() ?? collect()) : collect(),
            'villageOptions' => $this->villageOptions($scope),
            'residentOptions' => $isForm ? $this->referenceResidents() : [],
            'institutionOptions' => $isForm ? $this->referenceInstitutions() : [],
            'villageAssetOptions' => $isForm ? $this->referenceVillageAssets() : [],
            'canManage' => $this->user()->hasPermission('bumdes.manage'),
            'canOperate' => $this->user()->hasPermission('bumdes.operate'),
            'canFinance' => $this->user()->hasPermission('bumdes.finance'),
            'requiresVillage' => $this->user()->scope_type !== 'village',
            'sectionTitle' => $this->sectionTitle(),
        ]);
    }

    private function saveProfile(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.manage');
        abort_unless($this->villageId, 422);
        $data = $this->validate(['form.name' => ['required', 'string', 'max:255'], 'form.registration_number' => ['nullable', 'string', 'max:255'], 'form.legal_basis_number' => ['nullable', 'string', 'max:255'], 'form.established_at' => ['nullable', 'date'], 'form.address' => ['nullable', 'string', 'max:2000'], 'form.phone' => ['nullable', 'string', 'max:32'], 'form.email' => ['nullable', 'email', 'max:255'], 'form.status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])], 'form.notes' => ['nullable', 'string', 'max:3000']])['form'];
        $data['established_at'] = $data['established_at'] ?: null;
        $existing = $this->bumdes();
        $before = $existing?->toArray();
        $organization = VillageOrganization::query()->firstOrCreate(['village_id' => $this->villageId, 'type' => 'BUMDES'], ['name' => $data['name'], 'legal_basis_number' => $data['legal_basis_number'] ?: null, 'established_at' => $data['established_at'] ?: null, 'is_active' => $data['status'] === 'ACTIVE']);
        $record = Bumdes::query()->updateOrCreate(['village_id' => $this->villageId], [...$data, 'village_organization_id' => $organization->id]);
        $organization->update(['name' => $record->name, 'legal_basis_number' => $record->legal_basis_number, 'established_at' => $record->established_at, 'is_active' => $record->status === 'ACTIVE']);
        if (! $existing) {
            BumdesCashAccount::query()->create(['bumdes_id' => $record->id, 'name' => 'Kas Utama', 'type' => 'CASH', 'is_active' => true]);
        }
        $activity->handle($this->user(), $before ? 'BUMDES_PROFILE_UPDATED' : 'BUMDES_PROFILE_CREATED', $before ? 'Profil BUM Desa diperbarui.' : 'Profil BUM Desa dibuat.', $record, $before, $record->fresh()->toArray(), $this->villageId);
    }

    private function saveUnit(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.manage');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.code' => ['required', 'string', 'max:32'], 'form.name' => ['required', 'string', 'max:255'], 'form.business_type' => ['required', 'string', 'max:64'], 'form.manager_resident_id' => ['nullable', 'integer'], 'form.is_active' => ['boolean'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $data['manager_resident_id'] = $data['manager_resident_id'] ?: null;
        if ($data['manager_resident_id'] && ! Resident::query()->whereKey($data['manager_resident_id'])->where('village_id', $b->village_id)->exists()) {
            $this->addError('form.manager_resident_id', 'Pengelola harus merupakan penduduk desa ini.');
        }
        $record = $this->editingUid ? $this->record('unit', $this->editingUid) : new BumdesUnit(['bumdes_id' => $b->id]);
        $before = $record->exists ? $record->toArray() : null;
        if (BumdesUnit::query()->where('bumdes_id', $b->id)->where('code', $data['code'])->when($record->exists, fn (Builder $q) => $q->whereKeyNot($record->id))->exists()) {
            $this->addError('form.code', 'Kode unit sudah digunakan.');
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
        $record->fill($data)->save();
        $activity->handle($this->user(), $before ? 'BUMDES_UNIT_UPDATED' : 'BUMDES_UNIT_CREATED', 'Data unit usaha disimpan.', $record, $before, $record->fresh()->toArray(), (int) $b->village_id);
    }

    private function saveParty(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.manage');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.type' => ['required', Rule::in(['CUSTOMER', 'SUPPLIER', 'PARTNER'])], 'form.reference_type' => ['required', Rule::in(['RESIDENT', 'INSTITUTION', 'MANUAL'])], 'form.reference_id' => ['nullable', 'integer'], 'form.name' => ['required', 'string', 'max:255'], 'form.phone' => ['nullable', 'string', 'max:32'], 'form.email' => ['nullable', 'email'], 'form.address' => ['nullable', 'string', 'max:2000'], 'form.manual_reason' => ['nullable', 'string', 'max:1000'], 'form.is_active' => ['boolean']])['form'];
        if ($data['reference_type'] === 'MANUAL' && trim((string) $data['manual_reason']) === '') {
            throw ValidationException::withMessages(['form.manual_reason' => 'Alasan penggunaan data manual wajib diisi.']);
        }
        $reference = match ($data['reference_type']) {
            'RESIDENT' => Resident::query()->whereKey($data['reference_id'])->where('village_id', $b->village_id)->first(), 'INSTITUTION' => Institution::query()->whereKey($data['reference_id'])->where('is_active', true)->first(), default => null
        };
        if ($data['reference_type'] !== 'MANUAL' && ! $reference) {
            throw ValidationException::withMessages(['form.reference_id' => 'Referensi tidak valid.']);
        }
        $record = $this->editingUid ? $this->record('party', $this->editingUid) : new BumdesParty(['bumdes_id' => $b->id]);
        $before = $record->exists ? $record->toArray() : null;
        $record->fill([...$data, 'name' => $reference?->getAttribute($reference instanceof Resident ? 'full_name' : 'name') ?? $data['name'], 'reference_type' => $reference?->getMorphClass(), 'reference_id' => $reference?->getKey(), 'manual_reason' => $reference ? null : $data['manual_reason']])->save();
        $activity->handle($this->user(), $before ? 'BUMDES_PARTY_UPDATED' : 'BUMDES_PARTY_CREATED', 'Data pelanggan/supplier disimpan.', $record, $before, $record->fresh()->toArray(), (int) $b->village_id);
    }

    private function saveProduct(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.manage');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.bumdes_unit_id' => ['required', 'integer'], 'form.code' => ['required', 'string', 'max:64'], 'form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['GOODS', 'SERVICE'])], 'form.category' => ['nullable', 'string', 'max:100'], 'form.unit' => ['required', 'string', 'max:32'], 'form.purchase_price' => ['required', 'numeric', 'min:0'], 'form.selling_price' => ['required', 'numeric', 'min:0'], 'form.minimum_stock' => ['required', 'numeric', 'min:0'], 'form.is_active' => ['boolean']])['form'];
        abort_unless($b->units()->whereKey($data['bumdes_unit_id'])->exists(), 422);
        $record = $this->editingUid ? $this->record('product', $this->editingUid) : new BumdesProduct(['bumdes_id' => $b->id, 'current_stock' => 0]);
        $before = $record->exists ? $record->toArray() : null;
        if ($b->products()->where('code', $data['code'])->when($record->exists, fn (Builder $q) => $q->whereKeyNot($record->id))->exists()) {
            throw ValidationException::withMessages(['form.code' => 'Kode produk sudah digunakan.']);
        }
        $record->fill($data)->save();
        $activity->handle($this->user(), $before ? 'BUMDES_PRODUCT_UPDATED' : 'BUMDES_PRODUCT_CREATED', 'Data produk/jasa disimpan.', $record, $before, $record->fresh()->toArray(), (int) $b->village_id);
    }

    private function saveCash(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.finance');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.bumdes_unit_id' => ['nullable', 'integer'], 'form.name' => ['required', 'string', 'max:255'], 'form.type' => ['required', Rule::in(['CASH', 'BANK'])], 'form.bank_name' => ['nullable', 'string', 'max:255'], 'form.account_number' => ['nullable', 'string', 'max:255'], 'form.is_active' => ['boolean']])['form'];
        $data['bumdes_unit_id'] = $data['bumdes_unit_id'] ?: null;
        if ($data['bumdes_unit_id'] && ! $b->units()->whereKey($data['bumdes_unit_id'])->exists()) {
            abort(422);
        }
        $record = $this->editingUid ? $this->record('cash', $this->editingUid) : new BumdesCashAccount(['bumdes_id' => $b->id]);
        $before = $record->exists ? $record->toArray() : null;
        $record->fill($data)->save();
        $activity->handle($this->user(), $before ? 'BUMDES_CASH_UPDATED' : 'BUMDES_CASH_CREATED', 'Akun kas/bank disimpan.', $record, $before, $record->fresh()->toArray(), (int) $b->village_id);
    }

    private function saveStock(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.operate');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.bumdes_product_id' => ['required', 'integer'], 'form.direction' => ['required', Rule::in(['IN', 'OUT'])], 'form.quantity' => ['required', 'numeric', 'gt:0'], 'form.movement_date' => ['required', 'date'], 'form.notes' => ['required', 'string', 'max:1000']])['form'];
        DB::transaction(function () use ($activity, $b, $data): void {
            $product = $b->products()->whereKey($data['bumdes_product_id'])->where('type', 'GOODS')->lockForUpdate()->firstOrFail();
            $before = $product->toArray();
            $balance = round((float) $product->current_stock + ((float) $data['quantity'] * ($data['direction'] === 'IN' ? 1 : -1)), 3);
            if ($balance < 0) {
                throw ValidationException::withMessages(['form.quantity' => 'Penyesuaian akan membuat stok negatif.']);
            }
            $product->update(['current_stock' => $balance]);
            BumdesStockMovement::query()->create(['bumdes_id' => $b->id, 'bumdes_product_id' => $product->id, 'type' => 'ADJUSTMENT_'.$data['direction'], 'quantity' => $data['quantity'], 'balance_after' => $balance, 'movement_date' => $data['movement_date'], 'notes' => $data['notes'], 'created_by' => $this->user()->id]);
            $activity->handle($this->user(), 'BUMDES_STOCK_ADJUSTED', 'Stok produk disesuaikan.', $product, $before, $product->fresh()->toArray(), (int) $b->village_id);
        });
    }

    private function saveAsset(RecordUserActivity $activity): void
    {
        $this->authorizeAction('bumdes.manage');
        $b = $this->bumdesOrFail();
        $data = $this->validate(['form.bumdes_unit_id' => ['nullable', 'integer'], 'form.code' => ['required', 'string', 'max:64'], 'form.name' => ['required', 'string', 'max:255'], 'form.ownership' => ['required', Rule::in(['BUMDES', 'VILLAGE_USE'])], 'form.village_asset_id' => ['nullable', 'integer'], 'form.acquired_at' => ['nullable', 'date'], 'form.acquisition_value' => ['required', 'numeric', 'min:0'], 'form.location' => ['nullable', 'string', 'max:255'], 'form.condition' => ['required', Rule::in(['GOOD', 'MINOR_DAMAGE', 'MAJOR_DAMAGE'])], 'form.person_in_charge' => ['nullable', 'string', 'max:255'], 'form.notes' => ['nullable', 'string', 'max:2000']])['form'];
        $data['bumdes_unit_id'] = $data['bumdes_unit_id'] ?: null;
        $data['acquired_at'] = $data['acquired_at'] ?: null;
        if ($data['ownership'] === 'VILLAGE_USE' && (! $data['village_asset_id'] || ! VillageAsset::query()->whereKey($data['village_asset_id'])->where('village_id', $b->village_id)->exists())) {
            throw ValidationException::withMessages(['form.village_asset_id' => 'Aset desa sumber wajib dipilih dari register desa yang sama.']);
        }
        if ($data['ownership'] === 'BUMDES') {
            $data['village_asset_id'] = null;
        }
        $record = $this->editingUid ? $this->record('asset', $this->editingUid) : new BumdesAsset(['bumdes_id' => $b->id]);
        $before = $record->exists ? $record->toArray() : null;
        $record->fill($data)->save();
        $activity->handle($this->user(), $before ? 'BUMDES_ASSET_UPDATED' : 'BUMDES_ASSET_CREATED', 'Data aset BUM Desa disimpan.', $record, $before, $record->fresh()->toArray(), (int) $b->village_id);
    }

    private function saveTransaction(ManageBumdesTransaction $manager): void
    {
        $rules = ['form.type' => ['required', Rule::in(['SALE', 'PURCHASE', 'RECEIPT', 'EXPENSE', 'CAPITAL', 'PADES'])], 'form.bumdes_unit_id' => ['nullable', 'integer'], 'form.bumdes_party_id' => ['nullable', 'integer'], 'form.bumdes_cash_account_id' => ['nullable', 'integer'], 'form.transaction_date' => ['required', 'date'], 'form.due_date' => ['nullable', 'date', 'after_or_equal:form.transaction_date'], 'form.description' => ['required', 'string', 'max:2000'], 'form.amount' => ['nullable', 'numeric', 'min:0'], 'form.paid_amount' => ['required', 'numeric', 'min:0'], 'form.village_reference_number' => ['nullable', 'string', 'max:255'], 'form.notes' => ['nullable', 'string', 'max:2000'], 'transactionLines.*.bumdes_product_id' => ['nullable', 'integer'], 'transactionLines.*.quantity' => ['nullable', 'numeric', 'gt:0'], 'transactionLines.*.unit_price' => ['nullable', 'numeric', 'min:0']];
        $this->validate($rules);
        $manager->create($this->user(), $this->bumdesOrFail(), $this->form, $this->transactionLines);
    }

    private function savePayment(ManageBumdesTransaction $manager): void
    {
        $data = $this->validate(['form.bumdes_cash_account_id' => ['required', 'integer'], 'form.amount' => ['required', 'numeric', 'gt:0'], 'form.transaction_date' => ['required', 'date']])['form'];
        $cash = $this->bumdesOrFail()->cashAccounts()->whereKey($data['bumdes_cash_account_id'])->firstOrFail();
        $manager->recordPayment($this->user(), $this->transaction((string) $this->editingUid), $cash, $data['amount'], $data['transaction_date']);
    }

    private function saveReversal(ManageBumdesTransaction $manager): void
    {
        $reason = $this->validate(['form.reason' => ['required', 'string', 'max:1000']])['form']['reason'];
        $manager->reverse($this->user(), $this->transaction((string) $this->editingUid), $reason);
    }

    private function table(): array
    {
        $b = $this->bumdes();
        if (! $b) {
            return $this->paginate(collect());
        }
        $query = match ($this->section) {
            'bumdes_profile' => $b->units()->with('manager'), 'bumdes_parties' => $b->parties(), 'bumdes_products' => $b->products()->with('businessUnit'),
            'bumdes_inventory' => $b->products()->with('businessUnit')->where('type', 'GOODS'), 'bumdes_sales' => $b->transactions()->with(['party', 'businessUnit'])->where('type', 'SALE'),
            'bumdes_purchases' => $b->transactions()->with(['party', 'businessUnit'])->where('type', 'PURCHASE'), 'bumdes_cash' => $b->transactions()->with('cashAccount')->whereIn('type', ['RECEIPT', 'EXPENSE', 'CAPITAL', 'PADES']),
            'bumdes_assets' => $b->assets()->with('businessUnit'), 'bumdes_audit' => UserActivityLog::query()->with('actor')->where('village_id', $b->village_id)->where('action', 'like', 'BUMDES_%'),
            default => $b->transactions()->with(['party', 'businessUnit'])->whereIn('status', ['POSTED', 'PARTIAL', 'PAID']),
        };
        $query->when($this->search, function ($q): void {
            $term = '%'.trim($this->search).'%';
            $q->where(function (Builder $nested) use ($term): void {
                foreach (match ($this->section) {
                    'bumdes_profile' => ['code', 'name', 'business_type'], 'bumdes_parties' => ['name', 'phone', 'email'], 'bumdes_products', 'bumdes_inventory', 'bumdes_assets' => ['code', 'name'], 'bumdes_audit' => ['action', 'description'], default => ['number', 'description']
                } as $column) {
                    $nested->orWhere($column, 'like', $term);
                }
            });
        });

        return $this->paginateQuery($query->latest());
    }

    private function paginateQuery($query): array
    {
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = min(max(1, $this->page), $last);
        $from = $total ? (($this->page - 1) * 10) + 1 : 0;

        return ['rows' => $query->offset(($this->page - 1) * 10)->limit(10)->get(), 'total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $from, 'to' => min($this->page * 10, $total)];
    }

    private function paginate($rows): array
    {
        return ['rows' => $rows, 'total' => 0, 'page' => 1, 'lastPage' => 1, 'from' => 0, 'to' => 0];
    }

    private function stats(?Bumdes $b): array
    {
        if (! $b) {
            return ['units' => 0, 'revenue' => 0, 'expense' => 0, 'profit' => 0, 'cash' => 0, 'receivable' => 0, 'payable' => 0, 'low_stock' => 0];
        }

        return Cache::remember("bumdes_stats_{$b->id}", 30, function () use ($b) {
            $effective = $b->transactions()->whereIn('status', ['POSTED', 'PARTIAL', 'PAID']);
            $sales = (float) (clone $effective)->where('type', 'SALE')->sum('total_amount');
            $receipts = (float) (clone $effective)->where('type', 'RECEIPT')->whereNull('settlement_of_id')->sum('total_amount');
            $expenses = (float) (clone $effective)->where('type', 'EXPENSE')->whereNull('settlement_of_id')->sum('total_amount');
            $cashIn = (float) (clone $effective)->whereIn('type', ['SALE', 'RECEIPT', 'CAPITAL'])->whereNull('settlement_of_id')->sum('paid_amount');
            $cashOut = (float) (clone $effective)->whereIn('type', ['PURCHASE', 'EXPENSE', 'PADES'])->whereNull('settlement_of_id')->sum('paid_amount');

            return [
                'units' => $b->units()->where('is_active', true)->count(),
                'revenue' => $sales + $receipts,
                'expense' => $expenses,
                'profit' => $sales + $receipts - $expenses - (float) $b->transactions()->whereIn('status', ['POSTED', 'PARTIAL', 'PAID'])->where('type', 'SALE')->withSum('lines', 'cost_amount')->get()->sum('lines_sum_cost_amount'),
                'cash' => $cashIn - $cashOut,
                'receivable' => (float) $b->transactions()->where('type', 'SALE')->whereIn('status', ['POSTED', 'PARTIAL'])->selectRaw('SUM(total_amount - paid_amount) amount')->value('amount'),
                'payable' => (float) $b->transactions()->where('type', 'PURCHASE')->whereIn('status', ['POSTED', 'PARTIAL'])->selectRaw('SUM(total_amount - paid_amount) amount')->value('amount'),
                'low_stock' => $b->products()->where('type', 'GOODS')->whereColumn('current_stock', '<=', 'minimum_stock')->count(),
            ];
        });
    }

    private function bumdes(): ?Bumdes
    {
        return $this->villageId ? app(BumdesScope::class)->apply($this->user(), Bumdes::query())->where('village_id', $this->villageId)->first() : null;
    }

    private function bumdesOrFail(): Bumdes
    {
        return $this->bumdes() ?? abort(404);
    }

    private function transaction(string $uid): BumdesTransaction
    {
        return $this->bumdesOrFail()->transactions()->where('uid', $uid)->firstOrFail();
    }

    private function record(string $type, string $uid)
    {
        $b = $this->bumdesOrFail();

        return (match ($type) {
            'unit' => $b->units(), 'party' => $b->parties(), 'product' => $b->products(), 'cash' => $b->cashAccounts(), 'asset' => $b->assets(), default => abort(404)
        })->where('uid', $uid)->firstOrFail();
    }

    private function villageOptions(FinanceScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $scope->villages($this->user())
            ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Village $v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])
            ->all();
    }

    private function referenceResidents(): array
    {
        return ! $this->villageId ? [] : Resident::query()->where('village_id', $this->villageId)->when($this->residentSearch, fn (Builder $q) => $q->where('full_name', 'like', '%'.trim($this->residentSearch).'%'))->orderBy('full_name')->limit(20)->get()->map(fn (Resident $r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => $r->nik])->all();
    }

    private function referenceInstitutions(): array
    {
        return Institution::query()->where('is_active', true)->when($this->institutionSearch, fn (Builder $q) => $q->where('name', 'like', '%'.trim($this->institutionSearch).'%'))->orderBy('name')->limit(20)->get()->map(fn (Institution $i) => ['value' => $i->id, 'label' => $i->name, 'description' => $i->code])->all();
    }

    private function referenceVillageAssets(): array
    {
        return ! $this->villageId ? [] : VillageAsset::query()->where('village_id', $this->villageId)->when($this->assetSearch, fn (Builder $q) => $q->where(fn (Builder $n) => $n->where('name', 'like', '%'.trim($this->assetSearch).'%')->orWhere('inventory_number', 'like', '%'.trim($this->assetSearch).'%')))->orderBy('name')->limit(20)->get()->map(fn (VillageAsset $a) => ['value' => $a->id, 'label' => $a->name, 'description' => $a->inventory_number])->all();
    }

    private function authorizeAction(string $permission): void
    {
        abort_unless($this->user()->hasPermission($permission) && (! $this->villageId || app(FinanceScope::class)->allowsVillage($this->user(), $this->villageId)), 403);
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 401);

        return $u;
    }

    private function resetList(): void
    {
        $this->page = 1;
        $this->search = '';
        $this->detailUid = null;
        $this->closeForm();
    }

    private function sections(): array
    {
        return ['bumdes_dashboard', 'bumdes_profile', 'bumdes_parties', 'bumdes_products', 'bumdes_inventory', 'bumdes_sales', 'bumdes_purchases', 'bumdes_cash', 'bumdes_assets', 'bumdes_reports', 'bumdes_audit'];
    }

    private function canViewSection(string $section): bool
    {
        $permissions = match ($section) {
            'bumdes_dashboard' => ['bumdes.manage', 'bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export'],
            'bumdes_cash', 'bumdes_reports' => ['bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export'],
            'bumdes_assets' => ['bumdes.manage', 'bumdes.approve', 'bumdes.audit'],
            'bumdes_audit' => ['bumdes.audit'],
            default => ['bumdes.view'],
        };

        return collect($permissions)->contains(fn (string $permission) => $this->user()->hasPermission($permission));
    }

    private function sectionTitle(): string
    {
        return ['bumdes_dashboard' => 'Dashboard BUM Desa', 'bumdes_profile' => 'Profil & Unit Usaha', 'bumdes_parties' => 'Pelanggan & Supplier', 'bumdes_products' => 'Produk & Jasa', 'bumdes_inventory' => 'Persediaan', 'bumdes_sales' => 'Penjualan', 'bumdes_purchases' => 'Pembelian', 'bumdes_cash' => 'Kas & Bank', 'bumdes_assets' => 'Aset BUM Desa', 'bumdes_reports' => 'Laporan BUM Desa', 'bumdes_audit' => 'Audit Trail BUM Desa'][$this->section];
    }
}
