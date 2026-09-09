<?php

namespace App\Actions;

use App\Models\FinanceAccountCode;
use App\Models\FinanceFiscalYear;
use App\Models\User;
use App\Models\VillageBudget;
use App\Models\VillageBudgetLine;
use App\Models\VillageCashAccount;
use App\Support\FinanceScope;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ManageVillageBudget
{
    public function __construct(
        private FinanceScope $scope,
        private RecordFinanceWorkflowEvent $workflow,
        private RecordUserActivity $activity,
    ) {}

    public function create(User $actor, int $villageId, int $year, ?string $notes = null): VillageBudget
    {
        $this->authorize($actor, 'apbdes.manage', $villageId);
        if ($year < 2000 || $year > 2100) {
            throw ValidationException::withMessages(['year' => 'Tahun anggaran tidak valid.']);
        }

        return DB::transaction(function () use ($actor, $villageId, $year, $notes): VillageBudget {
            $fiscalYear = FinanceFiscalYear::query()->firstOrCreate(
                ['village_id' => $villageId, 'year' => $year],
                ['starts_at' => "$year-01-01", 'ends_at' => "$year-12-31", 'status' => 'OPEN', 'created_by' => $actor->id],
            );
            if ($fiscalYear->budget()->exists()) {
                throw ValidationException::withMessages(['year' => 'APBDes untuk tahun ini sudah tersedia.']);
            }
            foreach ([['Kas Tunai', 'CASH'], ['Rekening Bank Desa', 'BANK']] as [$name, $type]) {
                VillageCashAccount::query()->firstOrCreate(
                    ['village_id' => $villageId, 'name' => $name],
                    ['type' => $type, 'is_active' => true, 'created_by' => $actor->id],
                );
            }
            $budget = VillageBudget::query()->create([
                'village_id' => $villageId, 'fiscal_year_id' => $fiscalYear->id,
                'status' => 'DRAFT', 'notes' => $notes, 'created_by' => $actor->id,
            ]);
            $this->workflow->handle($actor, $budget, 'CREATED', null, 'DRAFT');
            $this->activity->handle($actor, 'FINANCE_BUDGET_CREATED', "APBDes tahun {$year} dibuat.", $budget, null, ['status' => 'DRAFT'], $villageId);

            return $budget;
        });
    }

    public function saveLine(User $actor, VillageBudget $budget, int $accountCodeId, string $amount, ?string $notes = null): VillageBudgetLine
    {
        $this->authorize($actor, 'apbdes.manage', (int) $budget->village_id);
        $this->ensureEditable($budget);
        try {
            $cents = Money::toCents($amount);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => 'Nilai anggaran tidak valid.']);
        }
        if ($cents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nilai anggaran harus lebih dari nol.']);
        }
        $account = FinanceAccountCode::query()->whereKey($accountCodeId)->where('is_active', true)->where('is_postable', true)->first();
        if (! $account) {
            throw ValidationException::withMessages(['account_code_id' => 'Kode rekening tidak tersedia.']);
        }

        return DB::transaction(function () use ($actor, $budget, $account, $cents, $notes): VillageBudgetLine {
            $line = VillageBudgetLine::query()->updateOrCreate(
                ['village_budget_id' => $budget->id, 'finance_account_code_id' => $account->id],
                ['amount' => Money::decimal($cents), 'notes' => $notes],
            );
            $this->activity->handle($actor, 'FINANCE_BUDGET_LINE_SAVED', 'Rincian APBDes disimpan.', $budget, null, ['account' => $account->code, 'amount' => Money::decimal($cents)], (int) $budget->village_id);

            return $line;
        });
    }

    public function deleteLine(User $actor, VillageBudgetLine $line): void
    {
        $budget = $line->budget;
        $this->authorize($actor, 'apbdes.manage', (int) $budget->village_id);
        $this->ensureEditable($budget);
        if ($line->transactionLines()->exists()) {
            throw ValidationException::withMessages(['line' => 'Rincian yang sudah dipakai transaksi tidak dapat dihapus.']);
        }
        $line->delete();
        $this->activity->handle($actor, 'FINANCE_BUDGET_LINE_DELETED', 'Rincian APBDes dihapus.', $budget, null, null, (int) $budget->village_id);
    }

    public function submit(User $actor, VillageBudget $budget): void
    {
        $this->authorize($actor, 'apbdes.submit', (int) $budget->village_id);
        $this->ensureEditable($budget);
        $types = $budget->lines()->join('finance_account_codes', 'finance_account_codes.id', '=', 'village_budget_lines.finance_account_code_id')->distinct()->pluck('finance_account_codes.type');
        if (! $types->contains('RECEIPT') || ! $types->contains('EXPENSE')) {
            throw ValidationException::withMessages(['budget' => 'APBDes harus memiliki anggaran penerimaan dan pengeluaran.']);
        }
        $from = $budget->status;
        $budget->update(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now(), 'review_notes' => null]);
        $this->workflow->handle($actor, $budget, 'SUBMITTED', $from, 'SUBMITTED');
        $this->activity->handle($actor, 'FINANCE_BUDGET_SUBMITTED', 'APBDes diajukan kepada Kepala Desa.', $budget, ['status' => $from], ['status' => 'SUBMITTED'], (int) $budget->village_id);
    }

    public function approve(User $actor, VillageBudget $budget): void
    {
        $this->authorize($actor, 'apbdes.approve', (int) $budget->village_id);
        if ($budget->status !== 'SUBMITTED') {
            throw ValidationException::withMessages(['budget' => 'Hanya APBDes yang diajukan yang dapat disetujui.']);
        }
        if ((int) $budget->submitted_by === (int) $actor->id) {
            throw ValidationException::withMessages(['budget' => 'Pengaju tidak boleh menyetujui APBDes yang sama.']);
        }
        $budget->update(['status' => 'APPROVED', 'approved_by' => $actor->id, 'approved_at' => now(), 'review_notes' => null]);
        $this->workflow->handle($actor, $budget, 'APPROVED', 'SUBMITTED', 'APPROVED');
        $this->activity->handle($actor, 'FINANCE_BUDGET_APPROVED', 'APBDes disetujui.', $budget, ['status' => 'SUBMITTED'], ['status' => 'APPROVED'], (int) $budget->village_id);
    }

    public function requestRevision(User $actor, VillageBudget $budget, string $reason): void
    {
        $this->authorize($actor, 'apbdes.approve', (int) $budget->village_id);
        if ($budget->status !== 'SUBMITTED' || trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi untuk APBDes yang sedang diajukan.']);
        }
        $budget->update(['status' => 'REVISION_REQUIRED', 'review_notes' => trim($reason), 'approved_by' => null, 'approved_at' => null]);
        $this->workflow->handle($actor, $budget, 'REVISION_REQUESTED', 'SUBMITTED', 'REVISION_REQUIRED', trim($reason));
        $this->activity->handle($actor, 'FINANCE_BUDGET_REVISION_REQUESTED', 'Perbaikan APBDes diminta.', $budget, ['status' => 'SUBMITTED'], ['status' => 'REVISION_REQUIRED', 'reason' => trim($reason)], (int) $budget->village_id);
    }

    private function ensureEditable(VillageBudget $budget): void
    {
        if (! in_array($budget->status, ['DRAFT', 'REVISION_REQUIRED'], true)) {
            throw ValidationException::withMessages(['budget' => 'APBDes tidak dapat diubah pada status saat ini.']);
        }
    }

    private function authorize(User $actor, string $permission, int $villageId): void
    {
        abort_unless($actor->hasPermission($permission) && $this->scope->allowsVillage($actor, $villageId), 403);
    }
}
