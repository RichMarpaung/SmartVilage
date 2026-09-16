<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Support\SafeCsv;
use App\Support\StuntingReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class StuntingReportController extends Controller
{
    public function __invoke(Request $request, string $format, StuntingReport $reports)
    {
        $user = $request->user();
        abort_unless($user?->hasPermission('stunting.export'), 403);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);
        $snapshot = $request->string('snapshot')->toString();
        $data = $snapshot ? $reports->snapshot($user, $snapshot)->payload : $reports->data($user, $request->only(['start', 'end', 'village_id', 'posyandu_id', 'hamlet_id', 'detail']));
        app(RecordUserActivity::class)->handle($user, 'STUNTING_REPORT_EXPORTED', 'Laporan agregat stunting diekspor.', after: ['format' => $format, 'snapshot' => $snapshot ?: null]);
        if ($format === 'pdf') {
            abort_if(count($data['rows']) + count($data['individual_rows'] ?? []) + count($data['intervention_rows'] ?? []) > 1000, 422, 'PDF maksimal 1.000 baris. Persempit cakupan atau gunakan CSV.');

            return Pdf::loadView('stunting.report', compact('data', 'snapshot'))->setPaper('a4', 'landscape')->stream('laporan-stunting.pdf', ['Attachment' => true]);
        }

        return response()->streamDownload(function () use ($data, $snapshot) {
            $out = fopen('php://output', 'w');
            SafeCsv::write($out, ['Laporan stunting', $data['filters']['start'], $data['filters']['end'], $data['generated_at'], $data['reference'], $snapshot ?: 'DRAF']);
            SafeCsv::write($out, [$data['definition']]);
            SafeCsv::write($out, ['Desa', 'Balita', 'Diukur', 'Sah', 'Pendek/sangat pendek', 'Belum diukur', 'Cakupan %', 'Kasus %', 'Ibu hamil', 'Penerima ANC', 'Keluarga berisiko', 'Rencana intervensi', 'Intervensi selesai', 'Pelayanan', 'Penerima pelayanan', 'Kunjungan terlambat']);
            foreach ($data['rows'] as $row) {
                SafeCsv::write($out, array_map(fn ($v) => $v ?? 'Belum ada data', array_values(array_diff_key($row, ['village_id' => true]))));
            }
            if ($data['comparison'] ?? null) {
                SafeCsv::write($out, ['Periode pembanding', $data['comparison']['start'], $data['comparison']['end']]);
                SafeCsv::write($out, ['Desa', 'Kasus sebelumnya %', 'Kasus sekarang %', 'Selisih poin persentase']);
                foreach ($data['comparison']['rows'] as $row) {
                    SafeCsv::write($out, array_map(fn ($v) => $v ?? 'Belum ada data', array_values($row)));
                }
            }
            if ($data['individual_rows'] ?? []) {
                SafeCsv::write($out, ['Daftar individu privat: hasil sah terakhir dalam periode. Jangan dibagikan tanpa kewenangan.']);
                SafeCsv::write($out, ['Kode sasaran', 'Nama dari referensi saat ini', 'Jenis sasaran', 'Desa', 'Posyandu', 'Tanggal lahir saat pendaftaran', 'Tanggal ukur', 'BB (kg)', 'PB/TB (cm)', 'Z PB/TB-U', 'Klasifikasi PB/TB-U', 'Tanggal ANC', 'Usia kehamilan (minggu)', 'Rencana intervensi', 'Pelayanan terlaksana']);
                foreach ($data['individual_rows'] as $row) {
                    SafeCsv::write($out, array_map(fn ($v) => $v ?? 'Belum ada data', array_values($row)));
                }
                SafeCsv::write($out, ['Daftar rencana intervensi privat']);
                SafeCsv::write($out, ['Kode intervensi', 'Nama sasaran', 'Desa', 'Kategori', 'Jenis', 'Mulai', 'Target selesai', 'Status']);
                foreach ($data['intervention_rows'] as $row) {
                    SafeCsv::write($out, array_values($row));
                }
            }
            fclose($out);
        }, 'laporan-stunting.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
