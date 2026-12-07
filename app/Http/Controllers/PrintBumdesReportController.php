<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\Bumdes;
use App\Models\User;
use App\Support\BumdesScope;
use App\Support\SafeCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrintBumdesReportController extends Controller
{
    public function __invoke(Request $request, BumdesScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $bumdes, $year, $transactions, $summary, $products] = $this->data($request, $scope);
        $activity->handle($user, 'BUMDES_REPORT_PRINTED', "Laporan BUM Desa tahun {$year} dicetak.", $bumdes, null, ['year' => $year], (int) $bumdes->village_id);

        return Pdf::loadView('bumdes.print', ['bumdes' => $bumdes, 'year' => $year, 'transactions' => $transactions, 'products' => $products, 'summary' => $summary])
            ->setPaper('a4', 'landscape')->stream('laporan-bumdes-'.$year.'-'.str($bumdes->name)->slug().'.pdf');
    }

    public function download(Request $request, BumdesScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $bumdes, $year, $transactions] = $this->data($request, $scope);
        $activity->handle($user, 'BUMDES_REPORT_EXPORTED', "Laporan BUM Desa tahun {$year} diekspor.", $bumdes, null, ['year' => $year], (int) $bumdes->village_id);

        return response()->streamDownload(function () use ($transactions): void {
            $out = fopen('php://output', 'w');
            SafeCsv::write($out, ['Tanggal', 'Nomor', 'Jenis', 'Unit Usaha', 'Pihak/Akun', 'Uraian', 'Total', 'Dibayar', 'Sisa', 'Status']);
            foreach ($transactions as $t) {
                SafeCsv::write($out, [
                    $t->transaction_date?->format('Y-m-d'),
                    $t->number,
                    $t->type,
                    $t->businessUnit?->name ?? '-',
                    $t->party?->name ?? ($t->cashAccount?->name ?? '-'),
                    $t->description,
                    $t->total_amount,
                    $t->paid_amount,
                    $t->outstandingAmount(),
                    $t->status,
                ]);
            }
            fclose($out);
        }, 'laporan-bumdes-'.$year.'-'.str($bumdes->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request, BumdesScope $scope): array
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('bumdes.export'), 403);
        $filters = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'year' => ['required', 'integer', 'between:2000,2100']]);
        $bumdes = $scope->apply($user, Bumdes::query())->with('village.district.regency')->where('village_id', $filters['village_id'])->firstOrFail();
        $year = (int) $filters['year'];
        $transactions = $bumdes->transactions()->with(['businessUnit', 'party', 'cashAccount', 'lines'])
            ->whereYear('transaction_date', $year)->whereIn('status', ['POSTED', 'PARTIAL', 'PAID'])->orderBy('transaction_date')->orderBy('id')->get();
        $sales = (float) $transactions->where('type', 'SALE')->sum('total_amount');
        $otherRevenue = (float) $transactions->where('type', 'RECEIPT')->whereNull('settlement_of_id')->sum('total_amount');
        $expenses = (float) $transactions->where('type', 'EXPENSE')->whereNull('settlement_of_id')->sum('total_amount');
        $cost = (float) $transactions->where('type', 'SALE')->sum(fn ($transaction) => $transaction->lines->sum('cost_amount'));
        $summary = [
            'revenue' => $sales + $otherRevenue,
            'expense' => $expenses,
            'cost' => $cost,
            'profit' => $sales + $otherRevenue - $expenses - $cost,
            'receivable' => (float) $transactions->where('type', 'SALE')->sum(fn ($transaction) => $transaction->outstandingAmount()),
            'payable' => (float) $transactions->where('type', 'PURCHASE')->sum(fn ($transaction) => $transaction->outstandingAmount()),
        ];
        $products = $bumdes->products()->with('businessUnit')->where('type', 'GOODS')->orderBy('name')->get();

        return [$user, $bumdes, $year, $transactions, $summary, $products];
    }
}
