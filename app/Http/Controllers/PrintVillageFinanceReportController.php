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
    private const TITLES = [
        'apbdes' => 'APBDes',
        'realisasi' => 'Laporan Realisasi APBDes',
        'bku' => 'Buku Kas Umum',
        'penerimaan' => 'Daftar Penerimaan',
        'pengeluaran' => 'Daftar Pengeluaran',
        'buku_pajak' => 'Buku Pembantu Pajak',
    ];

    public function __invoke(string $report, Request $request, FinanceScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $villageId, $year, $village, $budget, $transactions] = $this->data($report, $request, $scope);
        $titles = self::TITLES;
        $activity->handle($user, 'FINANCE_REPORT_PRINTED', $titles[$report]." tahun {$year} dicetak.", null, null, ['report' => $report, 'year' => $year], $villageId);

        return Pdf::loadView('village-finance.print', compact('report', 'titles', 'year', 'village', 'budget', 'transactions'))
            ->setPaper('a4', in_array($report, ['bku', 'buku_pajak'], true) ? 'landscape' : 'portrait')
            ->stream($report.'-'.$year.'-'.str($village->name)->slug().'.pdf');
    }

    public function download(string $report, Request $request, FinanceScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $villageId, $year, $village, $budget, $transactions] = $this->data($report, $request, $scope);
        $titles = self::TITLES;
        $activity->handle($user, 'FINANCE_REPORT_EXPORTED', $titles[$report]." tahun {$year} diekspor.", null, null, ['report' => $report, 'year' => $year], $villageId);

        return response()->streamDownload(function () use ($report, $budget, $transactions): void {
            $out = fopen('php://output', 'w');
            if ($report === 'buku_pajak') {
                SafeCsv::write($out, ['Tanggal', 'Nomor Transaksi', 'Uraian', 'Pihak', 'Jenis Pajak', 'Nilai Pajak', 'Kode Billing/NTPN', 'Tanggal Setor']);
                foreach ($transactions as $t) {
                    SafeCsv::write($out, [
                        $t->transaction_date->format('Y-m-d'),
                        $t->transaction_number,
                        $t->description,
                        $t->payee_name_snapshot,
                        VillageFinanceTransaction::TAX_TYPES[$t->tax_type] ?? ($t->tax_type ?: '-'),
                        $t->tax_amount,
                        $t->tax_billing_code ?: '-',
                        $t->tax_remitted_at?->format('Y-m-d') ?? 'Belum disetor',
                    ]);
                }
            } elseif (in_array($report, ['apbdes', 'realisasi'], true)) {
                SafeCsv::write($out, ['Kode Rekening', 'Uraian', 'Jenis', 'Anggaran', 'Realisasi']);
                foreach ($budget?->lines?->sortBy('accountCode.sort_order') ?? [] as $line) {
                    $realized = 0;
                    foreach ($line->transactionLines as $txLine) {
                        if (in_array($txLine->transaction->status, ['POSTED', 'REVERSED'], true)) {
                            $realized += Money::toCents($txLine->amount) * $txLine->transaction->sign();
                        }
                    }
                    SafeCsv::write($out, [
                        $line->accountCode->code,
                        $line->accountCode->name,
                        $line->accountCode->type === 'RECEIPT' ? 'Penerimaan' : 'Pengeluaran',
                        $line->amount,
                        number_format($realized / 100, 2, '.', ''),
                    ]);
                }
            } else {
                SafeCsv::write($out, ['Tanggal', 'Nomor', 'Jenis', 'Uraian', 'Pihak', 'Kas/Bank', 'Nilai', 'Saldo']);
                foreach ($transactions as $t) {
                    SafeCsv::write($out, [
                        $t->transaction_date->format('Y-m-d'),
                        $t->transaction_number,
                        $t->transaction_type === 'RECEIPT' ? 'Penerimaan' : 'Pengeluaran',
                        $t->description,
                        $t->payee_name_snapshot,
                        $t->cashAccount?->name ?? '-',
                        number_format($t->report_amount_cents / 100, 2, '.', ''),
                        number_format($t->report_balance_cents / 100, 2, '.', ''),
                    ]);
                }
            }
            fclose($out);
        }, $report.'-'.$year.'-'.str($village->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(string $report, Request $request, FinanceScope $scope): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('laporan_keuangan.export'), 403);
        abort_unless(array_key_exists($report, self::TITLES), 404);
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
            ->when($report === 'buku_pajak', fn ($query) => $query->where('tax_amount', '>', 0))
            ->orderBy('transaction_date')->orderBy('id')->get();
        $balance = 0;
        foreach ($transactions as $transaction) {
            $amount = $transaction->lines->sum(fn ($line) => Money::toCents($line->amount)) * $transaction->sign();
            $balance += $transaction->transaction_type === 'RECEIPT' ? $amount : -$amount;
            $transaction->setAttribute('report_amount_cents', $amount);
            $transaction->setAttribute('report_balance_cents', $balance);
        }

        return [$user, $villageId, $year, $village, $budget, $transactions];
    }
}
