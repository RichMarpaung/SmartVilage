<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadFamilyImportTemplateController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.create'), 403);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template DDK');

        $columns = [
            ['nomor_kk', 'Nomor KK (16 digit)', '7604010101230001', '7604010101230001'],
            ['alamat', 'Alamat Lengkap', 'Jl. Trans Sulawesi No. 12', 'Jl. Trans Sulawesi No. 12'],
            ['rt', 'RT (3 digit)', '001', '001'],
            ['rw', 'RW (3 digit)', '002', '002'],
            ['dusun', 'Nama Dusun', 'Dusun Harapan Baru', 'Dusun Harapan Baru'],
            ['kode_pos', 'Kode Pos', '91563', '91563'],
            ['tanggal_terbit_kk', 'Tgl Terbit KK (YYYY-MM-DD)', '2023-01-15', '2023-01-15'],
            ['nik', 'NIK (16 digit)', '7604010101900001', '7604014205920002'],
            ['nama_lengkap', 'Nama Lengkap Penduduk', 'MUHAMMAD ILHAM', 'NURHALIZA'],
            ['hubungan_keluarga', 'Hubungan (HEAD/HUSBAND/WIFE/CHILD/dll)', 'HEAD', 'WIFE'],
            ['jenis_kelamin', 'Jenis Kelamin (L/P)', 'L', 'P'],
            ['tempat_lahir', 'Tempat Lahir', 'Topoyo', 'Mamuju'],
            ['tanggal_lahir', 'Tanggal Lahir (YYYY-MM-DD)', '1990-01-01', '1992-05-02'],
            ['agama', 'Agama (ISLAM/KRISTEN/dll)', 'ISLAM', 'ISLAM'],
            ['status_perkawinan', 'Status Kawin (KAWIN/BELUM KAWIN/CERAI)', 'KAWIN', 'KAWIN'],
            ['pekerjaan', 'Pekerjaan', 'PETANI / PEKEBUN', 'MENGURUS RUMAH TANGGA'],
            ['pendidikan', 'Pendidikan Terakhir', 'SLTA / SEDERAJAT', 'DIPLOMA IV / STRATA I'],
            ['status_pendidikan', 'Status Pendidikan (TAMAT/SEDANG_SEKOLAH)', 'TAMAT', 'TAMAT'],
            ['penghasilan_bulanan', 'Penghasilan (Angka Rp)', '3500000', '0'],
            ['nomor_hp', 'Nomor HP/WA', '081234567890', '081234567891'],
            ['golongan_darah', 'Gol. Darah (A/B/AB/O/TIDAK TAHU)', 'O', 'A'],
            ['nomor_bpjs', 'Nomor Kartu BPJS', '0001234567891', '0001234567892'],
            ['status_bpjs', 'Status BPJS (ACTIVE/INACTIVE/PBI/NONE)', 'ACTIVE', 'ACTIVE'],
            ['penyakit_kronis', 'Penyakit Kronis (jika ada)', '', ''],
            ['faskes_rujukan', 'Faskes Rujukan', 'Puskesmas Topoyo', 'Puskesmas Topoyo'],
            ['disabilitas', 'Disabilitas (YA/TIDAK)', 'TIDAK', 'TIDAK'],
            ['jenis_disabilitas', 'Jenis Disabilitas', '', ''],
            ['npwp', 'Nomor NPWP', '98.765.432.1-001.000', ''],
            ['status_rumah', 'Status Rumah (MILIK_SENDIRI/SEWA/dll)', 'MILIK_SENDIRI', 'MILIK_SENDIRI'],
            ['jenis_rumah', 'Jenis Rumah (RUMAH_TAPAK/dll)', 'RUMAH_TAPAK', 'RUMAH_TAPAK'],
            ['luas_bangunan', 'Luas Bangunan (m2)', '72', '72'],
            ['luas_tanah', 'Luas Tanah (m2)', '120', '120'],
            ['jumlah_kamar', 'Jumlah Kamar Tidur', '3', '3'],
            ['sumber_air', 'Sumber Air Bersih (PDAM/SUMUR_BOR/dll)', 'SUMUR_BOR', 'SUMUR_BOR'],
            ['sanitasi', 'Sanitasi Jamban (SENDIRI/BERSAMA/UMUM)', 'SENDIRI', 'SENDIRI'],
            ['daya_listrik', 'Daya Listrik (e.g. 900 VA, 1300 VA)', '900 VA', '900 VA'],
            ['internet', 'Akses Internet Rumah (YA/TIDAK)', 'YA', 'YA'],
            ['status_pus', 'Pasangan Usia Subur (YA/TIDAK)', 'YA', 'YA'],
            ['peserta_kb', 'Peserta KB Aktif (YA/TIDAK)', 'YA', 'YA'],
            ['jenis_kontrasepsi', 'Jenis KB (SUNTIK/PIL/IUD/IMPLANT/dll)', 'SUNTIK', 'SUNTIK'],
            ['kategori_sejahtera', 'Kategori (PRA_SEJAHTERA/SEJAHTERA_I s.d III+)', 'SEJAHTERA_I', 'SEJAHTERA_I'],
            ['ikut_bkb', 'Ikut BKB (YA/TIDAK)', 'YA', 'YA'],
            ['ikut_bkr', 'Ikut BKR (YA/TIDAK)', 'TIDAK', 'TIDAK'],
            ['ikut_bkl', 'Ikut BKL (YA/TIDAK)', 'TIDAK', 'TIDAK'],
            ['ikut_uppka', 'Ikut UPPKA (YA/TIDAK)', 'YA', 'YA'],
            ['ikut_pik_r', 'Ikut PIK-R (YA/TIDAK)', 'TIDAK', 'TIDAK'],
        ];

        // Header Row
        foreach ($columns as $idx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit($colLetter.'1', $col[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit($colLetter.'2', $col[2], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit($colLetter.'3', $col[3], DataType::TYPE_STRING);

            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Header style
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $headerRange = "A1:{$lastCol}1";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E40AF'], // Indigo 800
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Sample rows styling
        $dataRange = "A2:{$lastCol}3";
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_HAIR,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-impor-data-dasar-keluarga.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
