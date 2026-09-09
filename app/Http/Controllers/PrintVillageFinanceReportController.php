<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageFinanceTransaction;
use App\Support\FinanceScope;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageFinanceReportController extends Controller
{
    public function __invoke(string $report, Request $request, FinanceScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('laporan_keuangan.export'), 403);
        abort_unless(in_array($report, ['apbdes', 'realisasi', 'bku', 'penerimaan', 'pengeluaran'], true), 404);
        $filters = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'year' => ['required', 'integer', 'between:2000,2100']]);
        $villageId = (int) $filters['village_id'];
        $year = (int) $filters['year'];
        abort_unless($scope->allowsVillage($user, $villageId), 403);

        $village = Village::query()->with('district.regency.province')->findOrFail($villageId);
        $budget = VillageBudget::query()->with(['fiscalYear', 'lines.accountCode', 'lines.transactionLines.transaction'])
            ->where('village_id', $villageId)->whereHas('fiscalYear', fn ($query) => $query->where('year', $year))->first();
        $transactions = VillageFinanceTransaction::query()->with(['lines.budgetLine.accountCode', 'cashAccount'])
            ->where('village_id', $villageId)->whereHas('fiscalYear', fn ($query) => $query->where('year', $year))
            ->whereIn('status', ['POSTED', 'REVERSED'])
            ->when($report === 'penerimaan', fn ($query) => $query->where('transaction_type', 'RECEIPT'))
            ->when($report === 'pengeluaran', fn ($query) => $query->where('transaction_type', 'EXPENSE'))
            ->orderBy('transaction_date')->orderBy('id')->get();
        $balance = 0;
        foreach ($transactions as $transaction) {
            $amount = $transaction->lines->sum(fn ($line) => Money::toCents($line->amount)) * $transaction->sign();
            $balance += $transaction->transaction_type === 'RECEIPT' ? $amount : -$amount;
            $transaction->setAttribute('report_amount_cents', $amount);
            $transaction->setAttribute('report_balance_cents', $balance);
        }
        $titles = ['apbdes' => 'APBDes', 'realisasi' => 'Laporan Realisasi APBDes', 'bku' => 'Buku Kas Umum', 'penerimaan' => 'Daftar Penerimaan', 'pengeluaran' => 'Daftar Pengeluaran'];
        $activity->handle($user, 'FINANCE_REPORT_PRINTED', $titles[$report]." tahun {$year} dicetak.", null, null, ['report' => $report, 'year' => $year], $villageId);

        return Pdf::loadView('village-finance.print', compact('report', 'titles', 'year', 'village', 'budget', 'transactions'))
            ->setPaper('a4', $report === 'bku' ? 'landscape' : 'portrait')
            ->stream($report.'-'.$year.'-'.str($village->name)->slug().'.pdf');
    }
}
