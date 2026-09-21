<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageRevenueFinanceMapping;
use App\Models\VillageRevenuePayment;
use App\Models\VillageRevenueTypeSetting;
use App\Support\FinanceScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateVillageRevenueFinanceReceipt
{
    public function __construct(
        private FinanceScope $scope,
        private ManageVillageFinanceTransaction $finance,
        private RecordUserActivity $activity,
    ) {}

    public function handle(User $actor, VillageRevenuePayment $payment, int $cashAccountId): VillageFinanceTransaction
    {
        if (! $actor->hasPermission('pajak_retribusi.create_finance_receipt') || ! $actor->hasPermission('pendapatan_keuangan.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin membuat draft penerimaan.');
        }
        $payment->loadMissing(['bill.revenueType']);
        $villageId = (int) $payment->bill->village_id;
        if (! $this->scope->allowsVillage($actor, $villageId)) {
            throw new AuthorizationException('Pembayaran berada di luar cakupan wilayah Anda.');
        }

        return DB::transaction(function () use ($actor, $payment, $cashAccountId, $villageId): VillageFinanceTransaction {
            $locked = VillageRevenuePayment::query()->with(['bill.revenueType'])->lockForUpdate()->findOrFail($payment->id);
            if ($locked->village_finance_transaction_id) {
                return VillageFinanceTransaction::query()->findOrFail($locked->village_finance_transaction_id);
            }
            if ($locked->status !== 'VERIFIED' || $locked->bill->revenueType->authority_type !== 'VILLAGE_LEVY') {
                throw ValidationException::withMessages(['payment' => 'Hanya pembayaran retribusi desa terverifikasi yang dapat dibuatkan draft penerimaan.']);
            }
            $setting = VillageRevenueTypeSetting::query()->where('village_id', $villageId)->where('revenue_type_id', $locked->bill->revenue_type_id)
                ->where('is_enabled', true)->where('is_payable_in_village', true)->where('review_status', 'APPROVED')->first();
            if (! $setting) {
                throw ValidationException::withMessages(['payment' => 'Kewenangan pemungutan desa tidak aktif.']);
            }
            $mapping = VillageRevenueFinanceMapping::query()->with(['fiscalYear', 'budgetLine.budget', 'budgetLine.accountCode'])
                ->where('village_id', $villageId)->where('revenue_type_id', $locked->bill->revenue_type_id)
                ->whereHas('fiscalYear', fn ($query) => $query->where('year', $locked->paid_at->year)->where('status', 'OPEN'))
                ->where('is_active', true)->whereNotNull('approved_at')->first();
            if (! $mapping || $mapping->budgetLine->budget->village_id !== $villageId || $mapping->budgetLine->accountCode->type !== 'RECEIPT' || $mapping->budgetLine->budget->status !== 'APPROVED') {
                throw ValidationException::withMessages(['mapping' => 'Mapping akun pendapatan untuk tahun pembayaran belum sah.']);
            }
            $party = $locked->bill->resident_id
                ? ['party_type' => 'RESIDENT', 'party_id' => $locked->bill->resident_id]
                : ['party_type' => 'MANUAL', 'party_name' => $locked->bill->subject_name, 'manual_payee_reason' => 'Snapshot pihak pada pembayaran Pajak & Retribusi internal.'];
            $transaction = $this->finance->create($actor, 'RECEIPT', [
                'village_id' => $villageId, 'budget_line_id' => $mapping->village_budget_line_id,
                'cash_account_id' => $cashAccountId, 'transaction_date' => $locked->paid_at->toDateString(),
                'amount' => $locked->amount, 'description' => 'Penerimaan '.$locked->bill->revenueType->name.' · '.$locked->receipt_number,
                'notes' => 'Dibuat dari modul Pajak & Retribusi; masih berstatus draft.', ...$party,
            ]);
            $locked->update(['village_finance_transaction_id' => $transaction->id, 'version' => $locked->version + 1]);
            $this->activity->handle($actor, 'VILLAGE_REVENUE_FINANCE_DRAFT_CREATED', 'Draft penerimaan Keuangan Desa dibuat dari pembayaran.', $locked, null, ['finance_transaction_uid' => $transaction->uid], $villageId);

            return $transaction;
        });
    }
}
