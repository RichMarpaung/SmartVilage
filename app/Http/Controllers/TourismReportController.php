<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\TourismDailyVisit;
use App\Models\User;
use App\Support\FinanceScope;
use App\Support\LocalTime;
use App\Support\SafeCsv;
use App\Support\TourismScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TourismReportController extends Controller
{
    public function print(Request $request, FinanceScope $villages, TourismScope $scope, RecordUserActivity $activity): Response
    {
        [$user,$village,$start,$end] = $this->input($request, $villages);
        $base = $this->query($user, $village->id, $start, $end, $scope);
        if ((clone $base)->count() > 1000) {
            abort(422, 'Laporan PDF melebihi 1.000 baris. Persempit periode atau gunakan CSV.');
        }
        $rows = $base->get();
        $summary = $this->summary($rows);
        $activity->handle($user, 'TOURISM_REPORT_PRINTED', 'Laporan pariwisata dicetak.', $village, null, compact('start', 'end'), $village->id);

        return Pdf::loadView('tourism.print', compact('village', 'start', 'end', 'rows', 'summary'))->setPaper('a4', 'landscape')->stream("laporan-pariwisata-{$start}-{$end}.pdf");
    }

    public function download(Request $request, FinanceScope $villages, TourismScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        [$user,$village,$start,$end] = $this->input($request, $villages);
        $activity->handle($user, 'TOURISM_REPORT_EXPORTED', 'Laporan pariwisata diekspor.', $village, null, compact('start', 'end'), $village->id);

        return response()->streamDownload(function () use ($user, $village, $start, $end, $scope) {
            $out = fopen('php://output', 'w');
            SafeCsv::write($out, ['Tanggal', 'Kode Destinasi', 'Destinasi', 'Kategori destinasi saat ini', 'Domestik', 'Mancanegara', 'Belum terklasifikasi', 'Total', 'Sumber']);
            DB::transaction(function () use ($user, $village, $start, $end, $scope, $out) {
                $this->query($user, $village->id, $start, $end, $scope)->chunkById(500, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        SafeCsv::write($out, [$row->visit_date->format('Y-m-d'), $row->destination->code, $row->destination->name, $row->destination->category->name, $row->domestic_count, $row->international_count, $row->unclassified_count, $row->total(), $row->source_note]);
                    }
                });
            });
            fclose($out);
        }, "laporan-pariwisata-{$start}-{$end}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function input(Request $request, FinanceScope $villages): array
    {
        /** @var User $user */ $user = $request->user();
        abort_unless($user?->hasPermission('pariwisata.export'), 403);
        $today = LocalTime::now()->toDateString();
        $data = $request->validate(['village_id' => ['required', 'integer', 'exists:villages,id'], 'start' => ['required', 'date', 'before_or_equal:'.$today], 'end' => ['required', 'date', 'after_or_equal:start', 'before_or_equal:'.$today]]);
        abort_if(CarbonImmutable::parse($data['start'])->diffInDays(CarbonImmutable::parse($data['end'])) > 365, 422, 'Rentang laporan maksimal 366 hari.');

        return [$user, $villages->villages($user)->findOrFail($data['village_id']), $data['start'], $data['end']];
    }

    private function query(User $user, int $villageId, string $start, string $end, TourismScope $scope)
    {
        return $scope->apply($user, TourismDailyVisit::query())->where('status', 'RECORDED')->whereBetween('visit_date', [$start, $end])->whereHas('destination', fn ($q) => $q->withTrashed()->where('village_id', $villageId))->with(['destination' => fn ($q) => $q->withTrashed()->with('category')])->orderBy('tourism_daily_visits.id');
    }

    private function summary($rows): array
    {
        return ['days' => $rows->count(), 'domestic' => (int) $rows->sum('domestic_count'), 'international' => (int) $rows->sum('international_count'), 'unclassified' => (int) $rows->sum('unclassified_count'), 'total' => (int) $rows->sum(fn ($r) => $r->total())];
    }
}
