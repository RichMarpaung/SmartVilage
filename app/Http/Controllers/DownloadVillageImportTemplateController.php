<?php

namespace App\Http\Controllers;

use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadVillageImportTemplateController extends Controller
{
    public function regions(): StreamedResponse
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('wilayah_administrasi.manage'), 403);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Wilayah');

        $columns = [
            ['nama_dusun', 'Nama Dusun *', 'Dusun Topoyo Permai', 'Dusun Topoyo Permai', 'Dusun Pasar Sentral'],
            ['nomor_rw', 'Nomor RW (3 digit)', '001', '001', '002'],
            ['nomor_rt', 'Nomor RT (3 digit)', '001', '002', '001'],
        ];

        $this->buildSpreadsheet(
            $sheet,
            'TEMPLATE IMPOR WILAYAH ADMINISTRASI DESA (DUSUN, RW, RT)',
            'Isi data dusun, RW, dan RT. Jika RW atau RT belum ada di dusun tersebut, sistem akan membuatnya secara otomatis.',
            $columns
        );

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Impor_Wilayah_Administrasi_Desa.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function officials(): StreamedResponse
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('pemerintah_desa.manage') || $user->hasPermission('aparatur_pemerintah_desa.manage'), 403);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Aparatur');

        $columns = [
            ['nik', 'NIK (16 digit, penduduk desa)', '7604010101850001', '', '7604014205900002'],
            ['nama_pejabat', 'Nama Lengkap Pejabat *', 'ARMANSYAH, S.IP', 'HJ. SITTI MARWAH', 'KASIM BAHAR'],
            ['jabatan', 'Jabatan *', 'Sekretaris Desa', 'Kaur Keuangan', 'Kepala Dusun'],
            ['niap', 'NIAP (Nomor Induk Aparatur)', '19850101201501001', '19880502201602002', '19900305201803003'],
            ['nip', 'NIP (Jika PNS/P3K)', '', '', ''],
            ['jenis_kelamin', 'Jenis Kelamin (L/P)', 'L', 'P', 'L'],
            ['tempat_lahir', 'Tempat Lahir', 'Topoyo', 'Tobadak', 'Mamuju'],
            ['tanggal_lahir', 'Tanggal Lahir (YYYY-MM-DD)', '1985-01-01', '1988-05-02', '1990-03-05'],
            ['agama', 'Agama', 'ISLAM', 'ISLAM', 'ISLAM'],
            ['pangkat_golongan', 'Pangkat / Golongan', 'Penata Muda / III/a', 'Pengatur / II/c', ''],
            ['pendidikan_terakhir', 'Pendidikan Terakhir', 'DIPLOMA IV / STRATA I', 'DIPLOMA III', 'SLTA / SEDERAJAT'],
            ['nomor_sk', 'Nomor SK Pengangkatan *', '141/01/KPTS/DS-TPY/2023', '141/02/KPTS/DS-TPY/2023', '141/03/KPTS/DS-TPY/2023'],
            ['tanggal_sk', 'Tanggal SK (YYYY-MM-DD) *', '2023-01-02', '2023-01-02', '2023-01-05'],
            ['tanggal_mulai', 'Mulai Tugas (YYYY-MM-DD) *', '2023-01-02', '2023-01-02', '2023-01-05'],
            ['status_jabatan', 'Status (AKTIF / SELESAI)', 'AKTIF', 'AKTIF', 'AKTIF'],
            ['dusun', 'Nama Dusun (khusus Kadus)', '', '', 'Dusun Topoyo Permai'],
            ['keterangan', 'Keterangan Tambahan', 'Periode 2023-2029', 'Bendahara Desa', 'Kepala Dusun 1'],
        ];

        $this->buildSpreadsheet(
            $sheet,
            'TEMPLATE IMPOR APARATUR PEMERINTAH DESA & BPD',
            'Isi data aparat desa atau anggota BPD. Jika NIK penduduk desa diisi, data identitas dapat terisi otomatis dari profil kependudukan.',
            $columns
        );

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Impor_Aparatur_Desa.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function profile(): StreamedResponse
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('profil_desa.manage'), 403);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Profil Desa');

        $columns = [
            ['kode_lokal', 'Kode Desa Lokal', '76.06.01.2001'],
            ['alamat_kantor', 'Alamat Kantor *', 'Jl. Trans Sulawesi No. 12, Topoyo'],
            ['telepon', 'Telepon Kantor', '081234567890'],
            ['email', 'Email Resmi', 'kantor@topoyo.desa.id'],
            ['website', 'Website Desa', 'https://topoyo.desa.id'],
            ['moto', 'Moto Desa', 'Topoyo Bersatu, Maju, dan Sejahtera'],
            ['visi', 'Visi Desa', 'Terwujudnya tata kelola desa yang transparan, maju, dan berbudaya.'],
            ['misi', 'Misi (Gunakan ; untuk memisahkan misi)', '1. Meningkatkan pelayanan publik prima; 2. Mengembangkan pertanian modern; 3. Memperkuat kerukunan warga'],
            ['hari_jadi', 'Hari Jadi (YYYY-MM-DD)', '2012-12-14'],
            ['luas_wilayah', 'Luas Wilayah (Angka)', '48.50'],
            ['satuan_luas', 'Satuan Luas (KM2/HA/M2)', 'KM2'],
            ['latitude_kantor', 'Latitude Kantor Desa', '-2.0558120'],
            ['longitude_kantor', 'Longitude Kantor Desa', '119.2941540'],
        ];

        $this->buildSpreadsheet(
            $sheet,
            'TEMPLATE IMPOR PROFIL & IDENTITAS RESMI DESA',
            'Isi parameter identitas, alamat kantor, kontak, visi, misi, dan koordinat kantor desa. Data ini akan memperbarui versi aktif profil desa.',
            $columns
        );

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Impor_Profil_Desa.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function buildSpreadsheet($sheet, string $title, string $subtitle, array $columns): void
    {
        $lastColLetter = Coordinate::stringFromColumnIndex(count($columns));

        // Row 1: Title
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F5132'));
        $sheet->getRowDimension(1)->setRowHeight(26);

        // Row 2: Subtitle
        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF6C757D'));
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Row 3: Technical keys (hidden from end-user styling)
        $sheet->getRowDimension(3)->setVisible(false);

        // Row 4: Column Labels
        $sheet->getRowDimension(4)->setRowHeight(26);

        foreach ($columns as $idx => $col) {
            $colNum = $idx + 1;
            $colLetter = Coordinate::stringFromColumnIndex($colNum);

            // Technical key in row 3
            $sheet->setCellValueExplicit("{$colLetter}3", $col[0], DataType::TYPE_STRING);

            // Header label in row 4
            $sheet->setCellValue("{$colLetter}4", $col[1]);

            // Sample rows 5, 6, 7
            for ($sampleIdx = 2; $sampleIdx < count($col); $sampleIdx++) {
                $sampleRow = 3 + $sampleIdx; // row 5, 6, 7
                $sheet->setCellValueExplicit("{$colLetter}{$sampleRow}", $col[$sampleIdx], DataType::TYPE_STRING);
            }

            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // Header style
        $headerRange = "A4:{$lastColLetter}4";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '047857']]],
        ]);

        // Sample rows styling
        $maxSampleRows = max(array_map('count', $columns)) - 2;
        if ($maxSampleRows > 0) {
            $dataRange = "A5:{$lastColLetter}" . (4 + $maxSampleRows);
            $sheet->getStyle($dataRange)->applyFromArray([
                'font' => ['size' => 10],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
            ]);
        }
    }
}
