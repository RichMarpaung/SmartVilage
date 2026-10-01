<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\Complaint;
use App\Support\ComplaintScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintReportController extends Controller
{
    public function print(Request $request)
    {
        [$actor, $query] = $this->query($request);
        $rows = $query->with(['village', 'category'])->orderBy('submitted_at')->limit(5000)->get();
        app(RecordUserActivity::class)->handle($actor, 'COMPLAINT_REPORT_PRINTED', 'Laporan pengaduan dicetak.', after: ['rows' => $rows->count()]);

        return response()->view('complaints.report', ['rows' => $rows, 'printedAt' => now()])->header('Cache-Control', 'private, no-store');
    }

    public function csv(Request $request)
    {
        [$actor, $query] = $this->query($request);
        app(RecordUserActivity::class)->handle($actor, 'COMPLAINT_REPORT_EXPORTED', 'Laporan pengaduan diekspor.');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor Tiket', 'Desa', 'Kategori', 'Judul', 'Tipe', 'Status', 'Batas Respons', 'Batas Penyelesaian', 'Diajukan', 'Selesai']);
            $query->with(['village', 'category'])->orderBy('id')->chunkById(500, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [$row->ticket_number, $row->village?->name, $row->category?->name, $row->title, $row->urgency === 'EMERGENCY' ? 'Darurat' : 'Normal', $row->status, $row->response_due_at?->format('Y-m-d H:i'), $row->resolution_due_at?->format('Y-m-d H:i'), $row->submitted_at?->format('Y-m-d H:i'), $row->resolved_at?->format('Y-m-d H:i')]);
                }
            });
            fclose($out);
        }, 'laporan-pengaduan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function query(Request $request): array
    {
        $actor = $request->user();
        abort_unless($actor?->hasPermission('pengaduan.export'), 403);
        $data = $request->validate(['village_id' => ['nullable', 'integer'], 'status' => ['nullable', 'string', 'max:24'], 'urgency' => ['nullable', Rule::in(['NORMAL', 'EMERGENCY'])], 'start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start']]);
        $query = app(ComplaintScope::class)->apply($actor, Complaint::query())->whereNotIn('status', ['DRAFT', 'CANCELLED'])
            ->when($data['village_id'] ?? null, fn (Builder $q, $id) => $q->where('village_id', $id))
            ->when($data['urgency'] ?? null, fn (Builder $q, $urgency) => $q->where('urgency', $urgency))
            ->when($data['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($data['start'] ?? null, fn (Builder $q, $start) => $q->whereDate('submitted_at', '>=', $start))
            ->when($data['end'] ?? null, fn (Builder $q, $end) => $q->whereDate('submitted_at', '<=', $end));

        return [$actor, $query];
    }
}
