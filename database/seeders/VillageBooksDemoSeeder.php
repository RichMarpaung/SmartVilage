<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageRegisterEntry;
use App\Support\VillageRegisterCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VillageBooksDemoSeeder extends Seeder
{
    public function run(): void
    {
        $villageIds = User::query()
            ->where('scope_type', 'village')
            ->whereNotNull('scope_id')
            ->distinct()
            ->pluck('scope_id');

        if ($villageIds->isEmpty()) {
            $villageIds = Village::query()->limit(3)->pluck('id');
        }

        $samples = [
            'C2_RAB' => [
                ['num' => 'RAB-01/2026', 'date' => '2026-01-20', 'title' => 'Pembangunan Drainase Lingkungan Dusun Induk', 'subject' => 'Bidang Pelaksanaan Pembangunan', 'location' => 'Dusun Induk', 'amount' => 45000000, 'status' => 'APPROVED'],
                ['num' => 'RAB-02/2026', 'date' => '2026-02-05', 'title' => 'Pengadaan Meubelair Balai Desa', 'subject' => 'Bidang Penyelenggaraan Pemerintahan', 'location' => 'Kantor Desa', 'amount' => 18500000, 'status' => 'DRAFT'],
            ],
            'C3_KAS_KEGIATAN' => [
                ['num' => 'KK-01/2026', 'date' => '2026-02-12', 'title' => 'Pencairan Dana Kegiatan Drainase Tahap I', 'subject' => 'TPK Desa', 'location' => 'Dusun Induk', 'amount' => 25000000, 'status' => 'MASUK'],
                ['num' => 'KK-02/2026', 'date' => '2026-02-15', 'title' => 'Belanja Material Semen dan Pasir Drainase', 'subject' => 'TPK Desa', 'location' => 'Dusun Induk', 'amount' => 14500000, 'status' => 'KELUAR'],
            ],
            'C7_KAS_PANJAR' => [
                ['num' => 'PJR-01/2026', 'date' => '2026-03-02', 'title' => 'Panjar Operasional Musrenbang Desa', 'subject' => 'Kaur Perencanaan', 'location' => 'Aula Desa', 'amount' => 3500000, 'status' => 'DIPERTANGGUNGJAWABKAN'],
                ['num' => 'PJR-02/2026', 'date' => '2026-03-10', 'title' => 'Panjar Pelatihan Kader Posyandu', 'subject' => 'Kasi Kesejahteraan', 'location' => 'Balai Desa', 'amount' => 4200000, 'status' => 'DIBERIKAN'],
            ],
            'D1_RKPDES' => [
                ['num' => 'RKP-01/2026', 'date' => '2026-01-15', 'title' => 'Peningkatan Jalan Tani Dusun Timur', 'subject' => 'TPK Desa / Dana Desa', 'location' => 'Dusun Timur', 'amount' => 120000000, 'status' => 'ONGOING'],
                ['num' => 'RKP-02/2026', 'date' => '2026-01-15', 'title' => 'Rehabilitasi Posyandu Melati', 'subject' => 'TPK Desa / ADD', 'location' => 'Dusun Induk', 'amount' => 35000000, 'status' => 'PLANNED'],
            ],
            'D2_KEGIATAN' => [
                ['num' => 'KEG-01/2026', 'date' => '2026-02-10', 'title' => 'Rabat Beton Jalan Poros Dusun', 'subject' => 'TPK Desa (Swakelola)', 'location' => 'Dusun Induk', 'amount' => 85000000, 'status' => 'ONGOING'],
            ],
            'D3_INVENTARIS_PEMBANGUNAN' => [
                ['num' => 'IHP-01/2026', 'date' => '2026-01-30', 'title' => 'Gedung Posyandu Terpadu (1 Unit / 6x8 m)', 'subject' => '6x8 m · Pelayanan Kesehatan Ibu & Anak', 'location' => 'Dusun Induk', 'amount' => 95000000, 'status' => 'BAIK'],
            ],
            'D4_KADER' => [
                ['num' => 'KPM-01/2026', 'date' => '2026-01-10', 'title' => 'Pendampingan Perencanaan & Pemberdayaan Masyarakat', 'subject' => 'Siti Rahmah, S.Sos', 'location' => 'Dusun Induk', 'amount' => null, 'status' => 'ACTIVE'],
            ],
            'D5_RPJMDES' => [
                ['num' => 'RPJM-01/2026', 'date' => '2026-01-05', 'title' => 'Penguatan Infrastruktur Jalan Usaha Tani dan Irigasi', 'subject' => 'Bidang Pembangunan Desa', 'location' => 'Seluruh Dusun', 'amount' => 450000000, 'status' => 'PRIORITAS'],
            ],
            'D6_MONEV_PEMBANGUNAN' => [
                ['num' => 'MNV-01/2026', 'date' => '2026-03-08', 'title' => 'Monitoring Progres Rabat Beton Tahap I', 'subject' => 'Tim Monev Desa & BPD', 'location' => 'Dusun Induk', 'amount' => 85000000, 'status' => 'SESUAI'],
            ],
            'D7_MUSRENBANG' => [
                ['num' => 'MSR-01/2026', 'date' => '2026-02-20', 'title' => 'Pengadaan Lampu Penerangan Jalan Umum (PJU) Tenaga Surya', 'subject' => 'Musdus Dusun Sejahtera', 'location' => 'Dusun Sejahtera', 'amount' => 60000000, 'status' => 'DISETUJUI'],
            ],
            'E01_SURAT_MASUK_BPD' => [
                ['num' => 'BPD-SM/01/2026', 'date' => '2026-01-18', 'title' => 'Penyampaian Rancangan APBDes Tahun 2026', 'subject' => 'Kepala Desa', 'location' => 'Sekretariat BPD', 'amount' => null, 'status' => 'DITINDAKLANJUTI'],
            ],
            'E02_SURAT_KELUAR_BPD' => [
                ['num' => 'BPD-SK/01/2026', 'date' => '2026-01-22', 'title' => 'Undangan Rapat Pembahasan Rancangan Perdes APBDes', 'subject' => 'Kepala Desa & Perangkat', 'location' => 'Balai Desa', 'amount' => null, 'status' => 'TERKIRIM'],
            ],
            'E03_EKSPEDISI_BPD' => [
                ['num' => 'BPD-EKS/01/2026', 'date' => '2026-01-22', 'title' => 'Pengiriman Surat Undangan Musyawarah Desa', 'subject' => 'Sekretariat Desa (Diterima Kaur TU)', 'location' => 'Kantor Desa', 'amount' => null, 'status' => 'DISERAHKAN'],
            ],
            'E05_KEGIATAN_BPD' => [
                ['num' => 'BPD-KEG/01/2026', 'date' => '2026-02-04', 'title' => 'Penjaringan Aspirasi Masyarakat Triwulan I', 'subject' => 'Komisi Pembangunan BPD', 'location' => 'Dusun Timur', 'amount' => null, 'status' => 'SELESAI'],
            ],
            'E06_ASPIRASI_BPD' => [
                ['num' => 'ASP-01/2026', 'date' => '2026-02-04', 'title' => 'Usulan Perbaikan Saluran Irigasi Tersier Blok Sawah', 'subject' => 'Kelompok Tani Harapan', 'location' => 'Dusun Timur', 'amount' => null, 'status' => 'DIBAHAS'],
            ],
            'E07_DAFTAR_HADIR_BPD' => [
                ['num' => 'DH-BPD/01/2026', 'date' => '2026-02-10', 'title' => 'Rapat Paripurna Pembahasan RKPDes 2026', 'subject' => 'Ketua, Wakil, Sekretaris & Anggota BPD', 'location' => 'Ruang Rapat BPD', 'amount' => null, 'status' => 'HADIR'],
            ],
            'E08_NOTULEN_BPD' => [
                ['num' => 'NOT-BPD/01/2026', 'date' => '2026-02-10', 'title' => 'Kesepakatan Prioritas Pembangunan Infrastruktur & Ketahanan Pangan', 'subject' => 'Ketua BPD & Sekretaris BPD', 'location' => 'Ruang Rapat BPD', 'amount' => null, 'status' => 'SAH'],
            ],
            'E09_PERDES_BPD' => [
                ['num' => 'PERDES-01/2026', 'date' => '2026-01-28', 'title' => 'Peraturan Desa tentang APBDes Tahun Anggaran 2026', 'subject' => 'Disetujui Rapat Paripurna BPD', 'location' => 'Desa', 'amount' => null, 'status' => 'DISEPAKATI'],
            ],
            'E10_KEPUTUSAN_BPD' => [
                ['num' => 'KEP-BPD/01/2026', 'date' => '2026-01-28', 'title' => 'Persetujuan BPD atas Rancangan APBDes 2026', 'subject' => 'Ketua BPD', 'location' => 'Sekretariat BPD', 'amount' => null, 'status' => 'BERLAKU'],
            ],
            'E11_MUSDES_BPD' => [
                ['num' => 'MUSDES-01/2026', 'date' => '2026-02-18', 'title' => 'Penetapan Keluarga Penerima Manfaat (KPM) BLT Desa', 'subject' => 'Ketua BPD (Pimpinan Musdes)', 'location' => 'Aula Kantor Desa', 'amount' => null, 'status' => 'DISETUJUI'],
            ],
            'E12_KEUANGAN_BPD' => [
                ['num' => 'KEU-BPD/01/2026', 'date' => '2026-02-01', 'title' => 'Belanja ATK dan Rapat Operasional BPD Triwulan I', 'subject' => 'Bendahara / Alokasi Dana Desa', 'location' => 'Sekretariat BPD', 'amount' => 2750000, 'status' => 'KELUAR'],
            ],
            'E13_INVENTARIS_BPD' => [
                ['num' => 'INV-BPD/01/2026', 'date' => '2026-01-12', 'title' => 'Meja Rapat & Lemari Arsip BPD (1 Set)', 'subject' => 'Aset Desa · 1 Set', 'location' => 'Ruang BPD', 'amount' => 6500000, 'status' => 'BAIK'],
            ],
            'E14_TAMU_BPD' => [
                ['num' => 'TM-BPD/01/2026', 'date' => '2026-02-22', 'title' => 'Kunjungan Pembinaan Administrasi BPD', 'subject' => 'Kasi Pemerintahan Kecamatan', 'location' => 'Ruang BPD', 'amount' => null, 'status' => 'SELESAI'],
            ],
            'E15_BERITA_ACARA_BPD' => [
                ['num' => 'BA-BPD/01/2026', 'date' => '2026-02-18', 'title' => 'Berita Acara Musyawarah Desa Penetapan KPM BLT', 'subject' => 'Ketua BPD & Kepala Desa', 'location' => 'Aula Kantor Desa', 'amount' => null, 'status' => 'SAH'],
            ],
            'F07_TAMU_DESA' => [
                ['num' => 'TM-01/2026', 'date' => '2026-03-01', 'title' => 'Koordinasi Pendampingan Program Stunting & Posyandu', 'subject' => 'Tim Puskesmas Kecamatan', 'location' => 'Kantor Desa', 'amount' => null, 'status' => 'DITERIMA'],
            ],
            'F08_NOTULEN_RAPAT' => [
                ['num' => 'NOT-01/2026', 'date' => '2026-03-03', 'title' => 'Rapat Koordinasi Perangkat Desa Evaluasi Pelayanan Publik', 'subject' => 'Kepala Desa & Sekretaris Desa', 'location' => 'Ruang Rapat Desa', 'amount' => null, 'status' => 'SAH'],
            ],
            'F09_DAFTAR_HADIR' => [
                ['num' => 'DH-01/2026', 'date' => '2026-03-03', 'title' => 'Rapat Koordinasi Bulanan Perangkat Desa', 'subject' => 'Seluruh Perangkat Desa & Kadus', 'location' => 'Aula Kantor Desa', 'amount' => null, 'status' => 'HADIR'],
            ],
            'F10_DOKUMENTASI_KEGIATAN' => [
                ['num' => 'DOK-01/2026', 'date' => '2026-03-05', 'title' => 'Kerja Bakti Pembersihan Saluran Air Dusun', 'subject' => 'Kasi Kesejahteraan', 'location' => 'Dusun Induk', 'amount' => null, 'status' => 'TERDOKUMENTASI'],
            ],
            'F16_IZIN_KERAMAIAN' => [
                ['num' => 'IZK-01/2026', 'date' => '2026-03-07', 'title' => 'Pengantar Izin Keramaian Acara Syukuran Pernikahan', 'subject' => 'Ahmad Syarifuddin', 'location' => 'Dusun Induk', 'amount' => null, 'status' => 'DITERBITKAN'],
            ],
            'F17_PERJALANAN_DINAS' => [
                ['num' => 'SPPD-01/2026', 'date' => '2026-03-09', 'title' => 'Konsultasi Penyusunan Laporan Realisasi APBDes ke PMD Kabupaten', 'subject' => 'Sekretaris Desa & Kaur Keuangan', 'location' => 'Kantor PMD Kabupaten', 'amount' => 750000, 'status' => 'SELESAI'],
            ],
            'F18_PIKET_PERANGKAT' => [
                ['num' => 'PKT-01/2026', 'date' => '2026-03-11', 'title' => 'Piket Pelayanan Loket Administrasi Warga (Shift Pagi)', 'subject' => 'Kaur Tata Usaha & Operator', 'location' => 'Loket Kantor Desa', 'amount' => null, 'status' => 'HADIR'],
            ],
            'G5_NTCR' => [
                ['num' => 'NTCR-01/2026', 'date' => '2026-02-14', 'title' => 'Muh. Ridwan & Nurul Hidayah', 'subject' => 'KUA Kecamatan (Penghulu)', 'location' => 'Dusun Induk', 'amount' => null, 'status' => 'NIKAH'],
            ],
        ];

        $year = (int) now()->year;

        foreach ($villageIds as $villageId) {
            $village = Village::query()->find($villageId);
            if (! $village) {
                continue;
            }

            $actor = User::query()
                ->where('scope_type', 'village')
                ->where('scope_id', $village->id)
                ->first() ?? User::query()->first();

            if (! $actor) {
                continue;
            }

            foreach (VillageRegisterCatalog::groups() as $group) {
                foreach ($group['books'] as $bookCode => $meta) {
                    $rows = $samples[$bookCode] ?? [];
                    foreach ($rows as $row) {
                        VillageRegisterEntry::query()->updateOrCreate(
                            [
                                'village_id' => $village->id,
                                'book_code' => $bookCode,
                                'entry_number' => $row['num'],
                            ],
                            [
                                'uid' => VillageRegisterEntry::query()
                                    ->where('village_id', $village->id)
                                    ->where('book_code', $bookCode)
                                    ->where('entry_number', $row['num'])
                                    ->value('uid') ?? (string) Str::ulid(),
                                'fiscal_year' => $year,
                                'entry_date' => $row['date'],
                                'title' => $row['title'],
                                'subject_name' => $row['subject'],
                                'location_text' => $row['location'],
                                'amount' => $row['amount'],
                                'status' => $row['status'],
                                'notes' => 'Catatan awal '.$meta['label'].' Desa '.$village->name.'.',
                                'created_by' => $actor->id,
                                'updated_by' => $actor->id,
                            ],
                        );
                    }
                }
            }
        }
    }
}
