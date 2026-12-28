<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\UmkmBusiness;
use App\Models\UmkmMonthlyMetric;
use App\Models\UmkmTraining;
use App\Models\User;
use App\Support\FinanceScope;
use App\Support\SafeCsv;
use App\Support\UmkmScope;
use App\Support\VillageOfficerIdentity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UmkmReportController extends Controller
{
    public function print(Request $request, FinanceScope $villages, UmkmScope $scope, RecordUserActivity $activity): Response
    {
        [$user, $village, $year, $businesses, $metrics, $summary, $trainings, $villageHead] = $this->data($request, $villages, $scope);
        $activity->handle($user, 'UMKM_REPORT_PRINTED', "Laporan UMKM tahun {$year} dicetak.", $village, null, ['year' => $year], $village->id);

        return Pdf::loadView('umkm.print', compact('village', 'year', 'businesses', 'metrics', 'summary', 'trainings', 'villageHead'))
            ->setPaper('a4', 'landscape')->stream("laporan-umkm-{$year}-".str($village->name)->slug().'.pdf');
    }

    public function download(Request $request, FinanceScope $villages, UmkmScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user, $village, $year, $businesses, $metrics] = $this->data($request, $villages, $scope);
        $activity->handle($user, 'UMKM_REPORT_EXPORTED', "Laporan UMKM tahun {$year} diekspor.", $village, null, ['year' => $year], $village->id);

        return response()->streamDownload(function () use ($businesses, $metrics): void {
            $out = fopen('php://output', 'w');
            SafeCsv::write($out, ['Kode', 'Nama Usaha', 'Pemilik', 'Sektor', 'Skala', 'Status', 'Jumlah Produk', 'Legalitas Terverifikasi', 'Omzet Tahunan', 'Pengeluaran Tahunan', 'Laba Sederhana']);
            foreach ($businesses as $business) {
                $rows = $metrics->where('umkm_business_id', $business->id);
                $turnover = (float) $rows->sum('turnover');
                $expenses = (float) $rows->sum('expenses');
                SafeCsv::write($out, [$business->code, $business->name, $business->owner->full_name, $business->category->name, $business->scale, $business->operational_status, $business->products_count, $business->verified_legalities_count, $turnover, $expenses, $turnover - $expenses]);
            }
            fclose($out);
        }, "laporan-umkm-{$year}-".str($village->name)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request, FinanceScope $villages, UmkmScope $scope): array
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('umkm.export'), 403);
        $input = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'year' => ['required', 'integer', 'between:2000,2100']]);
        $village = $villages->villages($user)->with('district.regency.province')->findOrFail($input['village_id']);
        $year = (int) $input['year'];

        $businesses = $scope->apply($user, UmkmBusiness::query())
            ->where('village_id', $village->id)
            ->with(['owner', 'category', 'legalities', 'products'])
            ->withCount([
                'products' => fn ($q) => $q->where('is_active', true),
                'legalities as verified_legalities_count' => fn ($q) => $q->where('status', 'VERIFIED'),
            ])
            ->orderBy('name')
            ->get();

        $metrics = $scope->apply($user, UmkmMonthlyMetric::query())
            ->whereIn('umkm_business_id', $businesses->pluck('id'))
            ->whereYear('period_month', $year)
            ->orderBy('period_month')
            ->get();

        $trainings = $scope->apply($user, UmkmTraining::query())
            ->where('village_id', $village->id)
            ->withCount('participants')
            ->orderByDesc('starts_at')
            ->get();

        $summary = [
            'businesses' => $businesses->where('verification_status', 'APPROVED')->where('operational_status', 'ACTIVE')->count(),
            'owners' => $businesses->pluck('owner_resident_id')->unique()->count(),
            'products' => $businesses->sum('products_count'),
            'legalities' => $businesses->sum('verified_legalities_count'),
            'turnover' => (float) $metrics->sum('turnover'),
            'expenses' => (float) $metrics->sum('expenses'),
        ];

        $villageHead = VillageOfficerIdentity::forRole($village->id, 'kepala_desa');

        return [$user, $village, $year, $businesses, $metrics, $summary, $trainings, $villageHead];
    }
}
