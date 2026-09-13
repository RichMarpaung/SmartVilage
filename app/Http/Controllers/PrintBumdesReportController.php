<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\Bumdes;
use App\Models\User;
use App\Support\BumdesScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintBumdesReportController extends Controller
{
    public function __invoke(Request $request, BumdesScope $scope, RecordUserActivity $activity): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('bumdes.export'), 403);
        $filters = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'year' => ['required', 'integer', 'between:2000,2100']]);
        $bumdes = $scope->apply($user, Bumdes::query())->with('village.district.regency')->where('village_id', $filters['village_id'])->firstOrFail();
        $transactions = $bumdes->transactions()->with(['businessUnit', 'party', 'cashAccount', 'lines'])
            ->whereYear('transaction_date', $filters['year'])->whereIn('status', ['POSTED', 'PARTIAL', 'PAID'])->orderBy('transaction_date')->orderBy('id')->get();
        $sales = (float) $transactions->where('type', 'SALE')->sum('total_amount');
        $otherRevenue = (float) $transactions->where('type', 'RECEIPT')->whereNull('settlement_of_id')->sum('total_amount');
        $expenses = (float) $transactions->where('type', 'EXPENSE')->whereNull('settlement_of_id')->sum('total_amount');
        $cost = (float) $transactions->where('type', 'SALE')->sum(fn ($transaction) => $transaction->lines->sum('cost_amount'));
        $summary = ['revenue' => $sales + $otherRevenue, 'expense' => $expenses, 'cost' => $cost, 'profit' => $sales + $otherRevenue - $expenses - $cost,
            'receivable' => (float) $transactions->where('type', 'SALE')->sum(fn ($transaction) => $transaction->outstandingAmount()),
            'payable' => (float) $transactions->where('type', 'PURCHASE')->sum(fn ($transaction) => $transaction->outstandingAmount())];
        $products = $bumdes->products()->with('businessUnit')->where('type', 'GOODS')->orderBy('name')->get();
        $activity->handle($user, 'BUMDES_REPORT_PRINTED', "Laporan BUM Desa tahun {$filters['year']} dicetak.", $bumdes, null, ['year' => $filters['year']], (int) $bumdes->village_id);

        return Pdf::loadView('bumdes.print', ['bumdes' => $bumdes, 'year' => (int) $filters['year'], 'transactions' => $transactions, 'products' => $products, 'summary' => $summary])
            ->setPaper('a4', 'landscape')->stream('laporan-bumdes-'.$filters['year'].'-'.str($bumdes->name)->slug().'.pdf');
    }
}
