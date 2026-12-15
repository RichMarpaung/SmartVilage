<?php

namespace App\Livewire;

use App\Actions\ManageVillageBudget;
use App\Actions\ManageVillageFinanceTransaction;
use App\Models\FinanceAccountCode;
use App\Models\Institution;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageCashAccount;
use App\Models\VillageFinanceTransaction;
use App\Support\FinanceScope;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class VillageFinance extends Component
{
    use WithFileUploads;
    public string $section = 'finance_budget';

    public string $search = '';

    public string $status = '';

    public int $page = 1;

    public int|string $year = 2026;

    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public bool $budgetFormOpen = false;

    public bool $lineFormOpen = false;

    public bool $transactionFormOpen = false;

    public ?string $editingTransactionUid = null;

    public ?string $detailUid = null;

    public ?string $reviewUid = null;

    public string $reviewMode = '';

    public string $reviewReason = '';

    public string $partySearch = '';

    public string $selectedPartyLabel = '';

    public array $budgetForm = [];

    public array $lineForm = [];

    public array $transactionForm = [];

    public $spjFile = null;

    public ?string $notice = null;

    public function mount(string $section = 'finance_budget'): void
    {
        $this->section = $section;
        $this->year = (int) now()->year;
        abort_unless($this->user()->hasPermission($this->viewPermission()), 403);
        if ($this->user()->scope_type === 'village') {
            $village = Village::query()->find($this->user()->scope_id);
            $this->villageId = $village?->id;
            $this->villageSearch = $village?->name ?? '';
            $this->selectedVillageLabel = $this->villageSearch;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatus(): void
    {
        $this->page = 1;
    }

    public function updatedYear(mixed $value = null): void
    {
        $numeric = is_numeric($value) ? (int) $value : 0;
        $this->year = ($numeric >= 2000 && $numeric <= 2100) ? $numeric : (int) now()->year;
        $this->page = 1;
        $this->closePanels();
    }

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch !== $this->selectedVillageLabel) {
            $this->villageId = null;
            $this->selectedVillageLabel = '';
            $this->closePanels();
        }
    }

    public function updatedTransactionFormPartyType(): void
    {
        $this->transactionForm['party_id'] = '';
        $this->partySearch = '';
        $this->selectedPartyLabel = '';
    }

    public function selectVillage(int $id, FinanceScope $scope): void
    {
        $village = $scope->villages($this->user())->findOrFail($id);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
        $this->selectedVillageLabel = $village->name;
        $this->page = 1;
        $this->closePanels();
    }

    public function selectParty(int $id): void
    {
        $type = $this->transactionForm['party_type'] ?? 'MANUAL';
        $villageId = $this->allowedVillageId();
        abort_unless($villageId && in_array($type, ['RESIDENT', 'INSTITUTION'], true), 403);
        $record = $type === 'RESIDENT'
            ? Resident::query()->where('village_id', $villageId)->findOrFail($id)
            : Institution::query()->where('is_active', true)->findOrFail($id);
        $label = $type === 'RESIDENT' ? $record->full_name : $record->name;
        $this->transactionForm['party_id'] = $record->id;
        $this->partySearch = $label;
        $this->selectedPartyLabel = $label;
    }

    public function openBudgetForm(): void
    {
        abort_unless($this->user()->hasPermission('apbdes.manage') && $this->villageId, 403);
        $this->budgetForm = ['year' => $this->year, 'notes' => ''];
        $this->budgetFormOpen = true;
        $this->resetValidation();
    }

    public function saveBudget(ManageVillageBudget $manager): void
    {
        $data = $this->validate(['budgetForm.year' => ['required', 'integer', 'between:2000,2100'], 'budgetForm.notes' => ['nullable', 'string', 'max:5000']])['budgetForm'];
        $manager->create($this->user(), (int) $this->villageId, (int) $data['year'], $data['notes'] ?: null);
        $this->year = (int) $data['year'];
        $this->budgetFormOpen = false;
        $this->notice = 'APBDes berhasil dibuat. Tambahkan rincian penerimaan dan pengeluaran.';
    }

    public function openLineForm(): void
    {
        abort_unless($this->user()->hasPermission('apbdes.manage') && $this->budget(), 403);
        $this->lineForm = ['account_code_id' => '', 'amount' => '', 'notes' => ''];
        $this->lineFormOpen = true;
        $this->resetValidation();
    }

    public function editLine(string $uid): void
    {
        $line = $this->budget()?->lines()->where('uid', $uid)->firstOrFail();
        $this->lineForm = ['uid' => $uid, 'account_code_id' => $line->finance_account_code_id, 'amount' => $line->amount, 'notes' => $line->notes];
        $this->lineFormOpen = true;
        $this->resetValidation();
    }

    public function saveLine(ManageVillageBudget $manager): void
    {
        $data = $this->validate([
            'lineForm.account_code_id' => ['required', 'integer'], 'lineForm.amount' => ['required', 'numeric', 'gt:0'],
            'lineForm.notes' => ['nullable', 'string', 'max:2000'],
        ])['lineForm'];
        $budget = $this->budgetOrFail();
        if (! empty($this->lineForm['uid'])) {
            $existing = $budget->lines()->where('uid', $this->lineForm['uid'])->firstOrFail();
            if ((int) $existing->finance_account_code_id !== (int) $data['account_code_id']) {
                $this->addError('lineForm.account_code_id', 'Kode rekening tidak dapat diubah. Hapus rincian lalu buat yang baru.');

                return;
            }
        }
        $manager->saveLine($this->user(), $budget, (int) $data['account_code_id'], (string) $data['amount'], $data['notes'] ?: null);
        $this->lineFormOpen = false;
        $this->notice = 'Rincian APBDes berhasil disimpan.';
    }

    public function deleteLine(string $uid, ManageVillageBudget $manager): void
    {
        $line = $this->budgetOrFail()->lines()->where('uid', $uid)->firstOrFail();
        $manager->deleteLine($this->user(), $line);
        $this->notice = 'Rincian APBDes dihapus.';
    }

    public function submitBudget(ManageVillageBudget $manager): void
    {
        $manager->submit($this->user(), $this->budgetOrFail());
        $this->notice = 'APBDes diajukan kepada Kepala Desa.';
    }

    public function approveBudget(ManageVillageBudget $manager): void
    {
        $manager->approve($this->user(), $this->budgetOrFail());
        $this->notice = 'APBDes disetujui dan dapat digunakan untuk transaksi.';
    }

    public function reviewBudget(string $decision, ManageVillageBudget $manager): void
    {
        if ($decision === 'REVISION') {
            $manager->requestRevision($this->user(), $this->budgetOrFail(), $this->reviewReason);
            $this->notice = 'APBDes dikembalikan untuk diperbaiki.';
        }
        $this->reviewUid = null;
        $this->reviewReason = '';
    }

    public function openTransactionForm(?string $uid = null): void
    {
        abort_unless($this->user()->hasPermission($this->transactionModule().'.manage') && $this->villageId, 403);
        $type = $this->transactionType();
        $transaction = $uid ? $this->scopedTransactions()->where('uid', $uid)->with('lines')->firstOrFail() : null;
        $this->editingTransactionUid = $transaction?->uid;
        $this->spjFile = null;
        $this->transactionForm = $transaction ? [
            'budget_line_id' => $transaction->lines->first()?->village_budget_line_id,
            'cash_account_id' => $transaction->cash_account_id,
            'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
            'amount' => $transaction->lines->first()?->amount,
            'party_type' => $transaction->payee_type === Resident::class ? 'RESIDENT' : ($transaction->payee_type === Institution::class ? 'INSTITUTION' : 'MANUAL'),
            'party_id' => $transaction->payee_id, 'party_name' => $transaction->payee_name_snapshot,
            'manual_payee_reason' => $transaction->manual_payee_reason, 'description' => $transaction->description, 'notes' => $transaction->notes,
            'tax_type' => $transaction->tax_type ?: 'NONE',
            'tax_amount' => (float) $transaction->tax_amount,
            'tax_billing_code' => $transaction->tax_billing_code ?? '',
            'tax_ntpn' => $transaction->tax_ntpn ?? '',
            'tax_paid_at' => $transaction->tax_paid_at?->format('Y-m-d') ?? '',
        ] : [
            'budget_line_id' => '', 'cash_account_id' => '', 'transaction_date' => now()->format('Y-m-d'),
            'amount' => '', 'party_type' => 'MANUAL', 'party_id' => '', 'party_name' => '',
            'manual_payee_reason' => '', 'description' => '', 'notes' => '', 'transaction_type' => $type,
            'tax_type' => 'NONE', 'tax_amount' => 0, 'tax_billing_code' => '', 'tax_ntpn' => '', 'tax_paid_at' => '',
        ];
        $this->partySearch = $transaction?->payee_name_snapshot ?? '';
        $this->selectedPartyLabel = $this->partySearch;
        $this->transactionFormOpen = true;
        $this->resetValidation();
    }

    public function saveTransaction(ManageVillageFinanceTransaction $manager): void
    {
        $validated = $this->validate([
            'transactionForm.budget_line_id' => ['required', 'integer'], 'transactionForm.cash_account_id' => ['required', 'integer'],
            'transactionForm.transaction_date' => ['required', 'date'], 'transactionForm.amount' => ['required', 'numeric', 'gt:0'],
            'transactionForm.party_type' => ['required', 'in:MANUAL,RESIDENT,INSTITUTION'], 'transactionForm.party_id' => ['nullable'],
            'transactionForm.party_name' => ['nullable', 'string', 'max:255'], 'transactionForm.manual_payee_reason' => ['nullable', 'string', 'max:1000'],
            'transactionForm.description' => ['required', 'string', 'max:5000'], 'transactionForm.notes' => ['nullable', 'string', 'max:5000'],
            'transactionForm.tax_type' => ['nullable', 'in:NONE,PPN,PPH_21,PPH_22,PPH_23,PPH_4_2'],
            'transactionForm.tax_amount' => ['nullable', 'numeric', 'min:0'],
            'transactionForm.tax_billing_code' => ['nullable', 'string', 'max:64'],
            'transactionForm.tax_ntpn' => ['nullable', 'string', 'max:64'],
            'transactionForm.tax_paid_at' => ['nullable', 'date'],
            'spjFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $payload = $validated['transactionForm'];
        $payload['village_id'] = $this->villageId;
        if ($this->spjFile) {
            $payload['spj_document_path'] = $this->spjFile->store("finance-spj/{$this->villageId}", 'local');
        }
        if ($this->editingTransactionUid) {
            $transaction = $this->scopedTransactions()->where('uid', $this->editingTransactionUid)->firstOrFail();
            $manager->update($this->user(), $transaction, $payload);
        } else {
            $manager->create($this->user(), $this->transactionType(), $payload);
        }
        $this->spjFile = null;
        $this->transactionFormOpen = false;
        $this->notice = 'Transaksi berhasil disimpan sebagai draf.';
    }

    public function verifySpj(string $uid, ManageVillageFinanceTransaction $manager): void
    {
        $manager->verifySpj($this->user(), $this->transaction($uid));
        $this->notice = 'Dokumen SPJ/kwitansi berhasil diverifikasi.';
    }

    public function submitExpense(string $uid, ManageVillageFinanceTransaction $manager): void
    {
        $manager->submitExpense($this->user(), $this->transaction($uid));
        $this->notice = 'Pengeluaran diajukan.';
    }

    public function approveExpense(string $uid, ManageVillageFinanceTransaction $manager): void
    {
        $manager->approveExpense($this->user(), $this->transaction($uid));
        $this->notice = 'Pengeluaran disetujui.';
    }

    public function postTransaction(string $uid, ManageVillageFinanceTransaction $manager): void
    {
        $manager->post($this->user(), $this->transaction($uid));
        $this->notice = 'Transaksi diposting ke Buku Kas Umum.';
    }

    public function openReview(string $uid): void
    {
        $transaction = $this->transaction($uid);
        $this->reviewUid = $uid;
        $this->reviewMode = $transaction->status === 'POSTED' ? 'REVERSE' : 'REVISION';
        $this->reviewReason = '';
        $this->detailUid = null;
    }

    public function reviseExpense(ManageVillageFinanceTransaction $manager): void
    {
        $manager->requestExpenseRevision($this->user(), $this->transaction((string) $this->reviewUid), $this->reviewReason);
        $this->reviewUid = null;
        $this->reviewMode = '';
        $this->notice = 'Pengeluaran dikembalikan untuk diperbaiki.';
    }

    public function reverseTransaction(ManageVillageFinanceTransaction $manager): void
    {
        $manager->reverse($this->user(), $this->transaction((string) $this->reviewUid), $this->reviewReason);
        $this->reviewUid = null;
        $this->reviewMode = '';
        $this->notice = 'Koreksi transaksi berhasil diposting tanpa menghapus riwayat.';
    }

    public function showDetail(string $uid): void
    {
        $this->transaction($uid);
        $this->detailUid = $uid;
    }

    public function nextPage(): void
    {
        $this->page = min($this->page + 1, $this->table()['lastPage']);
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function render(FinanceScope $scope): View
    {
        $budget = $this->budget();
        $transaction = $this->detailUid ? $this->scopedTransactions()->with(['lines.budgetLine.accountCode', 'cashAccount', 'workflowEvents.actor'])->where('uid', $this->detailUid)->firstOrFail() : null;

        $taxSummary = ['total' => 0.0, 'deposited' => 0.0, 'pending' => 0.0];
        if (in_array($this->section, ['finance_cash_book', 'finance_reports'], true) && $this->villageId) {
            $taxRows = $this->scopedTransactions()
                ->where('transaction_type', 'EXPENSE')
                ->whereIn('status', ['POSTED', 'REVERSED'])
                ->whereNotNull('tax_type')
                ->where('tax_amount', '>', 0)
                ->get(['tax_amount', 'tax_ntpn']);
            $taxSummary['total'] = (float) $taxRows->sum('tax_amount');
            $taxSummary['deposited'] = (float) $taxRows->filter(fn ($r) => ! empty($r->tax_ntpn))->sum('tax_amount');
            $taxSummary['pending'] = max(0.0, $taxSummary['total'] - $taxSummary['deposited']);
        }

        return view('livewire.village-finance', [
            'title' => $this->title(), 'budget' => $budget?->load(['fiscalYear', 'lines.accountCode']),
            'summary' => $this->summary($budget), 'taxSummary' => $taxSummary, 'table' => $this->table(), 'balances' => $this->cashBalances(), 'detail' => $transaction,
            'villageOptions' => $this->villageOptions($scope), 'requiresVillage' => $this->user()->scope_type !== 'village',
            'accountCodes' => FinanceAccountCode::query()->where('is_active', true)->where('is_postable', true)->orderBy('sort_order')->get(),
            'budgetLines' => $budget?->status === 'APPROVED' ? $budget->lines->where('accountCode.type', $this->transactionType()) : collect(),
            'cashAccounts' => $this->allowedVillageId() ? VillageCashAccount::query()->where('village_id', $this->allowedVillageId())->where('is_active', true)->orderBy('type')->get() : collect(),
            'partyOptions' => $this->partyOptions(), 'canManage' => $this->user()->hasPermission($this->section === 'finance_budget' ? 'apbdes.manage' : $this->transactionModule().'.manage'),
            'canApproveBudget' => $this->user()->hasPermission('apbdes.approve'), 'canApproveExpense' => $this->user()->hasPermission('pengeluaran_keuangan.approve'),
            'canPost' => in_array($this->section, ['finance_receipts', 'finance_expenses'], true) && $this->user()->hasPermission($this->transactionModule().'.post'),
            'canExport' => $this->user()->hasPermission('laporan_keuangan.export'),
            'reportLinks' => ['apbdes' => 'APBDes', 'realisasi' => 'Realisasi APBDes', 'bku' => 'Buku Kas Umum', 'penerimaan' => 'Daftar Penerimaan', 'pengeluaran' => 'Daftar Pengeluaran', 'tax_book' => 'Buku Pembantu Pajak'],
        ]);
    }

    private function budget(): ?VillageBudget
    {
        if (! $this->villageId) {
            return null;
        }

        $year = is_numeric($this->year) && (int) $this->year >= 2000 ? (int) $this->year : (int) now()->year;

        return app(FinanceScope::class)->apply($this->user(), VillageBudget::query())->where('village_id', $this->villageId)->whereHas('fiscalYear', fn (Builder $q) => $q->where('year', $year))->first();
    }

    private function budgetOrFail(): VillageBudget
    {
        return $this->budget() ?? abort(404);
    }

    private function summary(?VillageBudget $budget): array
    {
        $result = ['receipt_budget' => 0, 'expense_budget' => 0, 'receipt_realization' => 0, 'expense_realization' => 0, 'balance' => 0];
        if (! $budget) {
            return $result;
        }
        foreach ($budget->lines()->with(['accountCode', 'transactionLines.transaction'])->get() as $line) {
            $key = $line->accountCode->type === 'RECEIPT' ? 'receipt' : 'expense';
            $result[$key.'_budget'] += Money::toCents($line->amount);
            foreach ($line->transactionLines as $txLine) {
                if (in_array($txLine->transaction->status, ['POSTED', 'REVERSED'], true)) {
                    $result[$key.'_realization'] += Money::toCents($txLine->amount) * $txLine->transaction->sign();
                }
            }
        }
        $result['balance'] = $result['receipt_realization'] - $result['expense_realization'];

        return $result;
    }

    private function table(): array
    {
        $query = $this->scopedTransactions()->with(['lines.budgetLine.accountCode', 'cashAccount']);
        if ($this->section === 'finance_receipts') {
            $query->where('transaction_type', 'RECEIPT');
        }
        if ($this->section === 'finance_expenses') {
            $query->where('transaction_type', 'EXPENSE');
        }
        if ($this->section === 'finance_cash_book') {
            $query->whereIn('status', ['POSTED', 'REVERSED']);
        }
        if (! in_array($this->section, ['finance_receipts', 'finance_expenses', 'finance_cash_book'], true)) {
            $query->whereRaw('1 = 0');
        }
        $query->when($this->search, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('transaction_number', 'like', '%'.$this->search.'%')->orWhere('description', 'like', '%'.$this->search.'%')->orWhere('payee_name_snapshot', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn (Builder $q) => $q->where('status', $this->status));
        $total = $query->count();
        $last = max(1, (int) ceil($total / 10));
        $this->page = min($this->page, $last);
        $rows = $query->orderByDesc('transaction_date')->orderByDesc('id')->forPage($this->page, 10)->get();

        return ['rows' => $rows, 'total' => $total, 'page' => $this->page, 'lastPage' => $last, 'from' => $total ? (($this->page - 1) * 10) + 1 : 0, 'to' => min($this->page * 10, $total)];
    }

    private function scopedTransactions(): Builder
    {
        $query = app(FinanceScope::class)->apply($this->user(), VillageFinanceTransaction::query());
        if (! $this->villageId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('village_id', $this->villageId)->whereHas('fiscalYear', fn (Builder $q) => $q->where('year', $this->year));
    }

    private function cashBalances(): array
    {
        if ($this->section !== 'finance_cash_book') {
            return [];
        }
        $balance = 0;
        $balances = [];
        foreach ($this->scopedTransactions()->with('lines')->whereIn('status', ['POSTED', 'REVERSED'])->orderBy('transaction_date')->orderBy('id')->get() as $transaction) {
            $amount = $transaction->lines->sum(fn ($line) => Money::toCents($line->amount)) * $transaction->sign();
            $balance += $transaction->transaction_type === 'RECEIPT' ? $amount : -$amount;
            $balances[$transaction->id] = $balance;
        }

        return $balances;
    }

    private function transaction(string $uid): VillageFinanceTransaction
    {
        return $this->scopedTransactions()->where('uid', $uid)->firstOrFail();
    }

    private function villageOptions(FinanceScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $scope->villages($this->user())
            ->where(fn (Builder $q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')->limit(15)->get(['id', 'name', 'code'])
            ->map(fn (Village $v) => ['value' => $v->id, 'label' => $v->name, 'description' => 'Kode wilayah '.$v->code])->all();
    }

    private function partyOptions(): array
    {
        if (! $this->allowedVillageId() || ! in_array($this->transactionForm['party_type'] ?? '', ['RESIDENT', 'INSTITUTION'], true)) {
            return [];
        }

        if (mb_strlen(trim($this->partySearch)) < 2) {
            return [];
        }

        return ($this->transactionForm['party_type'] === 'RESIDENT'
            ? Resident::query()->where('village_id', $this->villageId)->where('full_name', 'like', '%'.$this->partySearch.'%')->limit(15)->get()->map(fn (Resident $r) => ['value' => $r->id, 'label' => $r->full_name, 'description' => $r->nik])
            : Institution::query()->where('is_active', true)->where('name', 'like', '%'.$this->partySearch.'%')->limit(15)->get()->map(fn (Institution $i) => ['value' => $i->id, 'label' => $i->name]))->all();
    }

    private function closePanels(): void
    {
        $this->budgetFormOpen = $this->lineFormOpen = $this->transactionFormOpen = false;
        $this->detailUid = $this->reviewUid = null;
    }

    private function allowedVillageId(): ?int
    {
        return $this->villageId && app(FinanceScope::class)->allowsVillage($this->user(), $this->villageId) ? $this->villageId : null;
    }

    private function transactionType(): string
    {
        return $this->section === 'finance_receipts' ? 'RECEIPT' : 'EXPENSE';
    }

    private function transactionModule(): string
    {
        return $this->transactionType() === 'RECEIPT' ? 'pendapatan_keuangan' : 'pengeluaran_keuangan';
    }

    private function viewPermission(): string
    {
        return match ($this->section) {
            'finance_budget' => 'apbdes.view', 'finance_receipts' => 'pendapatan_keuangan.view', 'finance_expenses' => 'pengeluaran_keuangan.view', 'finance_cash_book' => 'kas_desa.view', 'finance_reports' => 'laporan_keuangan.view', default => 'keuangan_desa.view'
        };
    }

    private function title(): string
    {
        return match ($this->section) {
            'finance_budget' => 'APBDes & Ringkasan', 'finance_receipts' => 'Penerimaan', 'finance_expenses' => 'Pengeluaran', 'finance_cash_book' => 'Buku Kas Umum', 'finance_reports' => 'Laporan', default => 'Keuangan Desa'
        };
    }

    private function user(): User
    {
        return auth()->user() ?? abort(401);
    }
}
