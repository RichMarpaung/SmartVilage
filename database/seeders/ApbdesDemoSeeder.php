<?php

namespace Database\Seeders;

use App\Models\FinanceAccountCode;
use App\Models\FinanceFiscalYear;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageBudgetLine;
use App\Models\VillageCashAccount;
use App\Models\VillageFinanceTransaction;
use App\Models\VillageFinanceTransactionLine;
use Illuminate\Database\Seeder;
use RuntimeException;

class ApbdesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('ApbdesDemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $targets = [
            ['code' => '76.06.04.2002', 'short' => 'TOPOYO', 'creator' => 'operator_topoyo', 'approver' => 'kepala_topoyo'],
            ['code' => '76.06.01.2003', 'short' => 'TOBADAK', 'creator' => 'operator_tobadak', 'approver' => 'kepala_tobadak'],
            ['code' => '73.12.02.2005', 'short' => 'JAMPU', 'creator' => 'operator_desa', 'approver' => 'kepala_desa'],
        ];

        $fallbackUser = User::query()->where('username', 'super_admin')->first();
        $yearNumber = 2026;

        $receiptCode = FinanceAccountCode::query()
            ->where('type', 'RECEIPT')
            ->where('is_postable', true)
            ->orderBy('code')
            ->first();

        $bidangPlans = [
            '5.1' => ['budget' => '350000000.00', 'realized' => '280000000.00', 'desc' => 'Belanja operasional pemerintahan desa & penghasilan tetap'],
            '5.2' => ['budget' => '550000000.00', 'realized' => '410000000.00', 'desc' => 'Pembangunan jalan usaha tani & saluran drainase desa'],
            '5.3' => ['budget' => '180000000.00', 'realized' => '125000000.00', 'desc' => 'Pembinaan kepemudaan, PKK, dan lembaga kemasyarakatan'],
            '5.4' => ['budget' => '220000000.00', 'realized' => '150000000.00', 'desc' => 'Pelatihan UMKM, ketahanan pangan, dan penyertaan modal'],
            '5.5' => ['budget' => '150000000.00', 'realized' => '90000000.00', 'desc' => 'BLT Dana Desa & kesiapsiagaan penanggulangan bencana'],
        ];

        foreach ($targets as $target) {
            $village = Village::query()->where('code', $target['code'])->first();
            if (! $village) {
                continue;
            }

            $creator = User::query()->where('username', $target['creator'])->first() ?? $fallbackUser;
            $approver = User::query()->where('username', $target['approver'])->first() ?? $creator;
            if (! $creator) {
                continue;
            }

            $fiscalYear = FinanceFiscalYear::query()->firstOrCreate(
                ['village_id' => $village->id, 'year' => $yearNumber],
                [
                    'starts_at' => "{$yearNumber}-01-01",
                    'ends_at' => "{$yearNumber}-12-31",
                    'status' => 'OPEN',
                    'created_by' => $creator->id,
                ],
            );

            $cashAccount = VillageCashAccount::query()->firstOrCreate(
                ['village_id' => $village->id, 'name' => 'Rekening Kas Desa (RKD)'],
                [
                    'type' => 'BANK',
                    'account_number' => '0012-01-000'.str_pad((string) $village->id, 4, '0', STR_PAD_LEFT),
                    'is_active' => true,
                    'created_by' => $creator->id,
                ],
            );

            $budget = VillageBudget::query()->updateOrCreate(
                ['village_id' => $village->id, 'fiscal_year_id' => $fiscalYear->id],
                [
                    'status' => 'APPROVED',
                    'notes' => "APBDes {$village->name} Tahun Anggaran {$yearNumber}",
                    'submitted_by' => $creator->id,
                    'submitted_at' => now()->subMonths(2),
                    'approved_by' => $approver?->id ?? $creator->id,
                    'approved_at' => now()->subMonths(2)->addDay(),
                    'created_by' => $creator->id,
                ],
            );

            if ($receiptCode) {
                $receiptLine = VillageBudgetLine::query()->updateOrCreate(
                    ['village_budget_id' => $budget->id, 'finance_account_code_id' => $receiptCode->id],
                    [
                        'amount' => '1450000000.00',
                        'notes' => 'Transfer Dana Desa, ADD, dan PADesa',
                    ],
                );

                $receiptTx = VillageFinanceTransaction::query()->updateOrCreate(
                    ['village_id' => $village->id, 'transaction_number' => "APB-REC-{$target['short']}-{$yearNumber}-01"],
                    [
                        'fiscal_year_id' => $fiscalYear->id,
                        'cash_account_id' => $cashAccount->id,
                        'transaction_type' => 'RECEIPT',
                        'transaction_date' => "{$yearNumber}-02-15",
                        'status' => 'POSTED',
                        'description' => "Penerimaan Dana Desa & ADD Tahap I {$village->name}",
                        'created_by' => $creator->id,
                        'approved_by' => $approver?->id ?? $creator->id,
                        'approved_at' => now()->subMonth(),
                        'posted_at' => now()->subMonth(),
                    ],
                );

                VillageFinanceTransactionLine::query()->updateOrCreate(
                    ['village_finance_transaction_id' => $receiptTx->id, 'village_budget_line_id' => $receiptLine->id],
                    ['amount' => '1160000000.00'],
                );
            }

            foreach ($bidangPlans as $prefix => $plan) {
                $expenseCode = FinanceAccountCode::query()
                    ->where('type', 'EXPENSE')
                    ->where('is_postable', true)
                    ->where('code', 'like', $prefix.'%')
                    ->orderBy('code')
                    ->first();

                if (! $expenseCode) {
                    continue;
                }

                $expenseLine = VillageBudgetLine::query()->updateOrCreate(
                    ['village_budget_id' => $budget->id, 'finance_account_code_id' => $expenseCode->id],
                    [
                        'amount' => $plan['budget'],
                        'notes' => $plan['desc'],
                    ],
                );

                $txNumber = "APB-EXP-{$target['short']}-{$yearNumber}-".str_replace('.', '', $prefix);
                $expenseTx = VillageFinanceTransaction::query()->updateOrCreate(
                    ['village_id' => $village->id, 'transaction_number' => $txNumber],
                    [
                        'fiscal_year_id' => $fiscalYear->id,
                        'cash_account_id' => $cashAccount->id,
                        'transaction_type' => 'EXPENSE',
                        'transaction_date' => "{$yearNumber}-06-15",
                        'status' => 'POSTED',
                        'description' => $plan['desc'],
                        'created_by' => $creator->id,
                        'approved_by' => $approver?->id ?? $creator->id,
                        'approved_at' => now()->subWeeks(2),
                        'posted_at' => now()->subWeeks(2),
                    ],
                );

                VillageFinanceTransactionLine::query()->updateOrCreate(
                    ['village_finance_transaction_id' => $expenseTx->id, 'village_budget_line_id' => $expenseLine->id],
                    ['amount' => $plan['realized']],
                );
            }
        }
    }
}
