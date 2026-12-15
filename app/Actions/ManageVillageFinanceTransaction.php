<?php

namespace App\Actions;

use App\Models\Institution;
use App\Models\LetterNumberSequence;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudgetLine;
use App\Models\VillageCashAccount;
use App\Models\VillageFinanceTransaction;
use App\Support\FinanceScope;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ManageVillageFinanceTransaction
{
    public function __construct(
        private FinanceScope $scope,
        private RecordFinanceWorkflowEvent $workflow,
        private RecordUserActivity $activity,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(User $actor, string $type, array $data): VillageFinanceTransaction
    {
        $type = strtoupper($type);
        $module = $this->module($type);
        $villageId = (int) ($data['village_id'] ?? 0);
        $this->authorize($actor, $module.'.manage', $villageId);

        return DB::transaction(function () use ($actor, $type, $data, $villageId): VillageFinanceTransaction {
            $line = $this->validatedBudgetLine((int) ($data['budget_line_id'] ?? 0), $villageId, $type);
            $cash = VillageCashAccount::query()->whereKey($data['cash_account_id'] ?? null)->where('village_id', $villageId)->where('is_active', true)->first();
            if (! $cash) {
                throw ValidationException::withMessages(['cash_account_id' => 'Akun kas tidak tersedia untuk desa ini.']);
            }
            $date = $this->validatedDate((string) ($data['transaction_date'] ?? ''), $line);
            $amount = $this->validatedAmount($data['amount'] ?? null);
            [$payee, $snapshot, $manualReason] = $this->resolvePayee($data, $villageId);
            if (trim((string) ($data['description'] ?? '')) === '') {
                throw ValidationException::withMessages(['description' => 'Uraian transaksi wajib diisi.']);
            }
            $number = $this->nextNumber($villageId, $type, (int) $date->year);
            $transaction = VillageFinanceTransaction::query()->create([
                'village_id' => $villageId,
                'fiscal_year_id' => $line->budget->fiscal_year_id,
                'cash_account_id' => $cash->id,
                'transaction_number' => $number,
                'transaction_type' => $type,
                'transaction_date' => $date->toDateString(),
                'status' => 'DRAFT',
                'payee_type' => $payee?->getMorphClass(),
                'payee_id' => $payee?->getKey(),
                'payee_name_snapshot' => $snapshot,
                'manual_payee_reason' => $manualReason,
                'description' => trim((string) $data['description']),
                'notes' => $data['notes'] ?? null,
                ...$this->extractTaxAndSpjFields($type, $data),
                'created_by' => $actor->id,
            ]);
            $transaction->lines()->create(['village_budget_line_id' => $line->id, 'amount' => $amount, 'notes' => $data['line_notes'] ?? null]);
            $this->workflow->handle($actor, $transaction, 'CREATED', null, 'DRAFT');
            $this->activity->handle($actor, 'FINANCE_TRANSACTION_CREATED', "Transaksi {$number} dibuat.", $transaction, null, ['type' => $type, 'amount' => $amount], $villageId);

            return $transaction->load(['lines.budgetLine.accountCode', 'cashAccount']);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(User $actor, VillageFinanceTransaction $transaction, array $data): VillageFinanceTransaction
    {
        $this->authorize($actor, $this->module($transaction->transaction_type).'.manage', (int) $transaction->village_id);
        if (! in_array($transaction->status, ['DRAFT', 'REVISION_REQUIRED'], true) || $transaction->reversal_of_id) {
            throw ValidationException::withMessages(['transaction' => 'Transaksi tidak dapat diubah pada status saat ini.']);
        }

        return DB::transaction(function () use ($actor, $transaction, $data): VillageFinanceTransaction {
            $line = $this->validatedBudgetLine((int) ($data['budget_line_id'] ?? 0), (int) $transaction->village_id, $transaction->transaction_type);
            $cash = VillageCashAccount::query()->whereKey($data['cash_account_id'] ?? null)->where('village_id', $transaction->village_id)->where('is_active', true)->first();
            if (! $cash) {
                throw ValidationException::withMessages(['cash_account_id' => 'Akun kas tidak tersedia untuk desa ini.']);
            }
            $date = $this->validatedDate((string) ($data['transaction_date'] ?? ''), $line);
            $amount = $this->validatedAmount($data['amount'] ?? null);
            [$payee, $snapshot, $manualReason] = $this->resolvePayee($data, (int) $transaction->village_id);
            if (trim((string) ($data['description'] ?? '')) === '') {
                throw ValidationException::withMessages(['description' => 'Uraian transaksi wajib diisi.']);
            }
            $transaction->update([
                'fiscal_year_id' => $line->budget->fiscal_year_id, 'cash_account_id' => $cash->id,
                'transaction_date' => $date->toDateString(), 'status' => 'DRAFT',
                'payee_type' => $payee?->getMorphClass(), 'payee_id' => $payee?->getKey(),
                'payee_name_snapshot' => $snapshot, 'manual_payee_reason' => $manualReason,
                'description' => trim((string) $data['description']), 'notes' => $data['notes'] ?? null,
                ...$this->extractTaxAndSpjFields($transaction->transaction_type, $data, $transaction->spj_document_path),
                'review_notes' => null,
            ]);
            $transaction->lines()->delete();
            $transaction->lines()->create(['village_budget_line_id' => $line->id, 'amount' => $amount, 'notes' => $data['line_notes'] ?? null]);
            $this->activity->handle($actor, 'FINANCE_TRANSACTION_UPDATED', "Transaksi {$transaction->transaction_number} diperbarui.", $transaction, null, ['amount' => $amount], (int) $transaction->village_id);

            return $transaction->fresh(['lines.budgetLine.accountCode', 'cashAccount']);
        });
    }

    public function submitExpense(User $actor, VillageFinanceTransaction $transaction): void
    {
        $this->authorize($actor, 'pengeluaran_keuangan.manage', (int) $transaction->village_id);
        $this->ensure($transaction, 'EXPENSE', ['DRAFT', 'REVISION_REQUIRED']);
        DB::transaction(function () use ($actor, $transaction): void {
            $this->ensureBudgetAvailable($transaction);
            $from = $transaction->status;
            $transaction->update(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now(), 'review_notes' => null]);
            $this->transition($actor, $transaction, 'SUBMITTED', $from, 'SUBMITTED', 'Pengeluaran diajukan kepada Kepala Desa.');
        });
    }

    public function approveExpense(User $actor, VillageFinanceTransaction $transaction): void
    {
        $this->authorize($actor, 'pengeluaran_keuangan.approve', (int) $transaction->village_id);
        $this->ensure($transaction, 'EXPENSE', ['SUBMITTED']);
        if ((int) $transaction->submitted_by === (int) $actor->id) {
            throw ValidationException::withMessages(['transaction' => 'Pengaju tidak boleh menyetujui transaksi yang sama.']);
        }
        DB::transaction(function () use ($actor, $transaction): void {
            $this->ensureBudgetAvailable($transaction);
            $transaction->update(['status' => 'APPROVED', 'approved_by' => $actor->id, 'approved_at' => now(), 'review_notes' => null]);
            $this->transition($actor, $transaction, 'APPROVED', 'SUBMITTED', 'APPROVED', 'Pengeluaran disetujui.');
        });
    }

    public function requestExpenseRevision(User $actor, VillageFinanceTransaction $transaction, string $reason): void
    {
        $this->authorize($actor, 'pengeluaran_keuangan.approve', (int) $transaction->village_id);
        $this->ensure($transaction, 'EXPENSE', ['SUBMITTED']);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi.']);
        }
        $transaction->update(['status' => 'REVISION_REQUIRED', 'review_notes' => trim($reason), 'approved_by' => null, 'approved_at' => null]);
        $this->transition($actor, $transaction, 'REVISION_REQUESTED', 'SUBMITTED', 'REVISION_REQUIRED', trim($reason));
    }

    public function post(User $actor, VillageFinanceTransaction $transaction): void
    {
        $permission = $this->module($transaction->transaction_type).'.post';
        $this->authorize($actor, $permission, (int) $transaction->village_id);
        $expected = $transaction->transaction_type === 'RECEIPT' ? ['DRAFT'] : ['APPROVED'];
        $this->ensure($transaction, $transaction->transaction_type, $expected);
        DB::transaction(function () use ($actor, $transaction): void {
            if ($transaction->transaction_type === 'EXPENSE') {
                $this->ensureBudgetAvailable($transaction);
            }
            $from = $transaction->status;
            $transaction->update(['status' => 'POSTED', 'posted_by' => $actor->id, 'posted_at' => now()]);
            $this->transition($actor, $transaction, 'POSTED', $from, 'POSTED', 'Transaksi diposting ke Buku Kas Umum.');
        });
    }

    public function reverse(User $actor, VillageFinanceTransaction $transaction, string $reason): VillageFinanceTransaction
    {
        $this->authorize($actor, $this->module($transaction->transaction_type).'.post', (int) $transaction->village_id);
        $this->ensure($transaction, $transaction->transaction_type, ['POSTED']);
        if (trim($reason) === '' || $transaction->reversal()->exists()) {
            throw ValidationException::withMessages(['reason' => 'Alasan koreksi wajib diisi dan transaksi hanya dapat dikoreksi satu kali.']);
        }

        return DB::transaction(function () use ($actor, $transaction, $reason): VillageFinanceTransaction {
            $transaction->loadMissing('lines');
            $number = $this->nextNumber((int) $transaction->village_id, $transaction->transaction_type, (int) $transaction->transaction_date->year);
            $reversal = $transaction->replicate(['uid', 'transaction_number', 'status', 'reversal_of_id', 'created_by', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'posted_by', 'posted_at', 'reversed_by', 'reversed_at', 'created_at', 'updated_at']);
            $reversal->fill([
                'transaction_number' => $number, 'status' => 'POSTED', 'reversal_of_id' => $transaction->id,
                'description' => 'Koreksi '.$transaction->transaction_number.': '.trim($reason),
                'notes' => trim($reason), 'created_by' => $actor->id, 'posted_by' => $actor->id, 'posted_at' => now(),
            ])->save();
            foreach ($transaction->lines as $line) {
                $reversal->lines()->create(['village_budget_line_id' => $line->village_budget_line_id, 'amount' => $line->amount, 'notes' => trim($reason)]);
            }
            $transaction->update(['status' => 'REVERSED', 'reversed_by' => $actor->id, 'reversed_at' => now(), 'review_notes' => trim($reason)]);
            $this->workflow->handle($actor, $transaction, 'REVERSED', 'POSTED', 'REVERSED', trim($reason));
            $this->workflow->handle($actor, $reversal, 'POSTED_REVERSAL', null, 'POSTED', trim($reason));
            $this->activity->handle($actor, 'FINANCE_TRANSACTION_REVERSED', "Transaksi {$transaction->transaction_number} dikoreksi dengan {$number}.", $transaction, ['status' => 'POSTED'], ['status' => 'REVERSED', 'reason' => trim($reason)], (int) $transaction->village_id);

            return $reversal->load('lines');
        });
    }

    private function validatedBudgetLine(int $id, int $villageId, string $type): VillageBudgetLine
    {
        $line = VillageBudgetLine::query()->with(['budget.fiscalYear', 'accountCode'])->whereKey($id)->first();
        if (! $line || (int) $line->budget->village_id !== $villageId || $line->budget->status !== 'APPROVED' || $line->accountCode->type !== $type) {
            throw ValidationException::withMessages(['budget_line_id' => 'Rincian APBDes yang dipilih tidak valid atau belum disetujui.']);
        }

        return $line;
    }

    private function validatedDate(string $value, VillageBudgetLine $line): CarbonImmutable
    {
        if (trim($value) === '') {
            throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi wajib diisi.']);
        }

        try {
            $date = CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['transaction_date' => 'Tanggal transaksi tidak valid.']);
        }
        if ($date->lt($line->budget->fiscalYear->starts_at) || $date->gt($line->budget->fiscalYear->ends_at)) {
            throw ValidationException::withMessages(['transaction_date' => 'Tanggal harus berada dalam tahun anggaran.']);
        }

        return $date;
    }

    private function validatedAmount(mixed $value): string
    {
        try {
            $cents = Money::toCents($value);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => 'Nilai transaksi tidak valid.']);
        }
        if ($cents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nilai transaksi harus lebih dari nol.']);
        }

        return Money::decimal($cents);
    }

    /** @param array<string, mixed> $data @return array{0: ?Model, 1: string, 2: ?string} */
    private function resolvePayee(array $data, int $villageId): array
    {
        $type = strtoupper((string) ($data['party_type'] ?? 'MANUAL'));
        if ($type === 'RESIDENT') {
            $resident = Resident::query()->whereKey($data['party_id'] ?? null)->where('village_id', $villageId)->first();
            if (! $resident) {
                throw ValidationException::withMessages(['party_id' => 'Penduduk tidak ditemukan dalam desa ini.']);
            }

            return [$resident, $resident->full_name, null];
        }
        if ($type === 'INSTITUTION') {
            $institution = Institution::query()->whereKey($data['party_id'] ?? null)->where('is_active', true)->first();
            if (! $institution) {
                throw ValidationException::withMessages(['party_id' => 'Instansi tidak ditemukan.']);
            }

            return [$institution, $institution->name, null];
        }
        $name = trim((string) ($data['party_name'] ?? ''));
        $reason = trim((string) ($data['manual_payee_reason'] ?? ''));
        if ($name === '' || $reason === '') {
            throw ValidationException::withMessages(['party_name' => 'Nama dan alasan penggunaan pihak manual wajib diisi.']);
        }

        return [null, $name, $reason];
    }

    private function ensureBudgetAvailable(VillageFinanceTransaction $transaction): void
    {
        $line = $transaction->lines()->with('budgetLine')->firstOrFail();
        $budgetLine = VillageBudgetLine::query()->lockForUpdate()->findOrFail($line->village_budget_line_id);
        $used = 0;
        $rows = DB::table('village_finance_transaction_lines as lines')
            ->join('village_finance_transactions as transactions', 'transactions.id', '=', 'lines.village_finance_transaction_id')
            ->where('lines.village_budget_line_id', $budgetLine->id)
            ->where('transactions.id', '!=', $transaction->id)
            ->whereIn('transactions.status', ['SUBMITTED', 'APPROVED', 'POSTED', 'REVERSED'])
            ->get(['lines.amount', 'transactions.reversal_of_id']);
        foreach ($rows as $row) {
            $used += Money::toCents($row->amount) * ($row->reversal_of_id ? -1 : 1);
        }
        if ($used + Money::toCents($line->amount) > Money::toCents($budgetLine->amount)) {
            throw ValidationException::withMessages(['amount' => 'Nilai pengeluaran melebihi sisa anggaran.']);
        }
    }

    private function nextNumber(int $villageId, string $type, int $year): string
    {
        $sequenceType = $type === 'RECEIPT' ? 'FIN_RECEIPT' : 'FIN_EXPENSE';
        $sequence = LetterNumberSequence::query()->lockForUpdate()->firstOrCreate(
            ['village_id' => $villageId, 'type' => $sequenceType, 'year' => $year],
            ['current_number' => 0],
        );
        $sequence->increment('current_number');
        $villageCode = Village::query()->whereKey($villageId)->value('code');

        return sprintf('%s/%s/%d/%06d', $type === 'RECEIPT' ? 'PNM' : 'PNG', $villageCode, $year, $sequence->fresh()->current_number);
    }

    private function transition(User $actor, VillageFinanceTransaction $transaction, string $event, ?string $from, string $to, string $description): void
    {
        $this->workflow->handle($actor, $transaction, $event, $from, $to, $description);
        $this->activity->handle($actor, 'FINANCE_TRANSACTION_'.$event, $description, $transaction, ['status' => $from], ['status' => $to], (int) $transaction->village_id);
    }

    /** @param array<int, string> $statuses */
    private function ensure(VillageFinanceTransaction $transaction, string $type, array $statuses): void
    {
        if ($transaction->transaction_type !== $type || ! in_array($transaction->status, $statuses, true) || $transaction->reversal_of_id) {
            throw ValidationException::withMessages(['transaction' => 'Transaksi tidak dapat diproses pada status saat ini.']);
        }
    }

    private function module(string $type): string
    {
        return match ($type) {
            'RECEIPT' => 'pendapatan_keuangan',
            'EXPENSE' => 'pengeluaran_keuangan',
            default => throw ValidationException::withMessages(['transaction_type' => 'Jenis transaksi tidak valid.']),
        };
    }

    public function verifySpj(User $actor, VillageFinanceTransaction $transaction): VillageFinanceTransaction
    {
        $this->authorize($actor, 'pengeluaran_keuangan.approve', (int) $transaction->village_id);
        abort_unless($transaction->transaction_type === 'EXPENSE' && ! empty($transaction->spj_document_path), 422, 'Dokumen SPJ/kwitansi belum diunggah.');

        $transaction->update([
            'spj_verified_at' => now(),
            'spj_verified_by' => $actor->id,
        ]);

        $this->activity->handle($actor, 'FINANCE_SPJ_VERIFIED', "SPJ {$transaction->transaction_number} diverifikasi.", $transaction, null, ['spj_verified_at' => now()->toDateTimeString()], (int) $transaction->village_id);

        return $transaction->fresh();
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function extractTaxAndSpjFields(string $type, array $data, ?string $existingSpjPath = null): array
    {
        if ($type !== 'EXPENSE') {
            return [
                'tax_type' => null,
                'tax_amount' => 0,
                'tax_billing_code' => null,
                'tax_ntpn' => null,
                'tax_paid_at' => null,
                'spj_document_path' => $existingSpjPath,
            ];
        }

        $taxType = ($data['tax_type'] ?? 'NONE') ?: 'NONE';
        if (! array_key_exists($taxType, VillageFinanceTransaction::TAX_TYPES)) {
            $taxType = 'NONE';
        }
        $taxAmount = $taxType === 'NONE' ? 0 : round(max(0, (float) ($data['tax_amount'] ?? 0)), 2);

        return [
            'tax_type' => $taxType === 'NONE' ? null : $taxType,
            'tax_amount' => $taxAmount,
            'tax_billing_code' => $taxType === 'NONE' ? null : (trim((string) ($data['tax_billing_code'] ?? '')) ?: null),
            'tax_ntpn' => $taxType === 'NONE' ? null : (trim((string) ($data['tax_ntpn'] ?? '')) ?: null),
            'tax_paid_at' => $taxType === 'NONE' ? null : (($data['tax_paid_at'] ?? null) ?: null),
            'spj_document_path' => $data['spj_document_path'] ?? $existingSpjPath,
        ];
    }

    private function authorize(User $actor, string $permission, int $villageId): void
    {
        abort_unless($actor->hasPermission($permission) && $this->scope->allowsVillage($actor, $villageId), 403);
    }
}
