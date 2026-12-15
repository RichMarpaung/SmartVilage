<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudget;
use App\Models\VillageFinanceTransaction;
use App\Support\FinanceScope;
use App\Support\Money;
use App\Support\SafeCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrintVillageFinanceReportController extends Controller
{
    public function __invoke(string $report, Request $request, FinanceScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $villageId, $year, $village, $budget, $transactions, $titles] = $this->loadData($report, $request, $scope);
        $activity->handle($user, 'FINANCE_REPORT_PRINTED', $titles[$report]." tahun {$year} dicetak.", null, null, ['report' => $report, 'year' => $year], $villageId);

        return Pdf::loadView('village-finance.print', compact('report', 'titles', 'year', 'village', 'budget', 'transactions'))
            ->setPaper('a4', in_array($report, ['bku', 'tax_book'], true) ? 'landscape' : 'portrait')
            ->stream($report.'-'.$year.'-'.str($village->name)->slug().'.pdf');
    }

    public function download(string $report, Request $request, FinanceScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $villageId, $year, $village, $budget, $transactions, $titles] = $this->loadData($report, $request, $scope);
        $activity->handle($user, 'FINANCE_REPORT_EXPORTED', $titles[$report]." tahun {$year} diekspor.", null, null, ['report' => $report, 'year' => $year], $villageId);

        return response()->streamDownload(function () use ($report, $transactions): void {
            $out = fopen('php://output', 'w');
            if ($report === 'tax_book') {
                SafeCsv::write($out, ['Tanggal', 'Nomor Transaksi', 'Uraian', 'Pihak', 'Jenis Pajak', 'Nilai Pajak', 'Kode Billing', 'NTPN', 'Tanggal Setor']);
                foreach ($transactions as $tx) {
                    SafeCsv::write($out, [
                        $tx->transaction_date->format('Y-m-d'),
                        $tx->transaction_number,
                        $tx->description,
                        $tx->payee_name_snapshot,
                        VillageFinanceTransaction::TAX_TYPES[$tx->tax_type] ?? $tx->tax_type,
                        $tx->tax_amount,
                        $tx->tax_billing_code ?: '-',
                        $tx->tax_ntpn ?: '-',
                        $tx->tax_paid_at?->format('Y-m-d') ?? '-',
                    ]);
                }
            } else {
                SafeCsv::write($out, ['Tanggal', 'Nomor', 'Jenis', 'Kode Rekening', 'Uraian', 'Pihak', 'Kas/Bank', 'Nilai (Rp)', 'Saldo (Rp)']);
                foreach ($transactions as $tx) {
                    SafeCsv::write($out, [
                        $tx->transaction_date->format('Y-m-d'),
                        $tx->transaction_number,
                        $tx->transaction_type === 'RECEIPT' ? 'Penerimaan' : 'Pengeluaran',
                        $tx->lines->first()?->budgetLine?->accountCode?->code ?? '-',
                        $tx->description,
                        $tx->payee_name_snapshot,
                        $tx->cashAccount?->name ?? '-',
                        round($tx->report_amount_cents / 100, 2),
                        round($tx->report_balance_cents / 100, 2),
                    ]);
                }
            }
            fclose($out);
        }, $report.'-'.$year.'-'.str($village->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function loadData(string $report, Request $request, FinanceScope $scope): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('laporan_keuangan.export'), 403);
        abort_unless(in_array($report, ['apbdes', 'realisasi', 'bku', 'penerimaan', 'pengeluaran', 'tax_book'], true), 404);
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
            ->when($report === 'tax_book', fn ($query) => $query->where('transaction_type', 'EXPENSE')->whereNotNull('tax_type')->where('tax_amount', '>', 0))
            ->orderBy('transaction_date')->orderBy('id')->get();
        $balance = 0;
        foreach ($transactions as $transaction) {
            $amount = $transaction->lines->sum(fn ($line) => Money::toCents($line->amount)) * $transaction->sign();
            $balance += $transaction->transaction_type === 'RECEIPT' ? $amount : -$amount;
            $transaction->setAttribute('report_amount_cents', $amount);
            $transaction->setAttribute('report_balance_cents', $balance);
        }
        $titles = [
            'apbdes' => 'APBDes',
            'realisasi' => 'Laporan Realisasi APBDes',
            'bku' => 'Buku Kas Umum',
            'penerimaan' => 'Daftar Penerimaan',
            'pengeluaran' => 'Daftar Pengeluaran',
            'tax_book' => 'Buku Pembantu Pajak',
        ];

        return [$user, $villageId, $year, $village, $budget, $transactions, $titles];
    }
}
