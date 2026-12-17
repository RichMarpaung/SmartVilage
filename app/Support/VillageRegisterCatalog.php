<?php

namespace App\Support;

/**
 * Katalog seluruh buku administrasi dan register desa tambahan agar sesuai
 * standar Permendagri & format lengkap pembukuan desa.
 */
class VillageRegisterCatalog
{
    /**
     * @return array<string, array{
     *     key: string,
     *     category_key: string,
     *     category: string,
     *     name: string,
     *     subtitle: string,
     *     description: string,
     *     icon: string,
     *     tone: string,
     *     permission: string,
     *     manage_permission: string,
     *     books: array<string, array{label: string, code: string, title_label: string, subject_label: string, has_amount?: bool, statuses: array<string, string>}>
     * }>
     */
    public static function groups(): array
    {
        return [
            'finance_extra_books' => [
                'key' => 'finance_extra_books',
                'category_key' => 'keuangan_aset',
                'category' => 'Keuangan & Aset',
                'name' => 'Buku RAB, Kas Pembantu & Aset',
                'subtitle' => '5 Buku: Buku RAB, Kas Pembantu Kegiatan, Kas Pembantu Panjar, KIR (C9), Pemeliharaan & Penghapusan (C10)',
                'description' => 'Pencatatan Rencana Anggaran Biaya (RAB), kas pembantu per kegiatan/panjar, kartu inventaris ruangan, dan pemeliharaan/penghapusan aset.',
                'icon' => 'chart',
                'tone' => 'bg-purple-50 text-purple-800 ring-purple-600/20',
                'permission' => 'keuangan_desa.view',
                'manage_permission' => 'apbdes.manage',
                'books' => [
                    'C2_RAB' => ['label' => 'Buku RAB (C2)', 'code' => 'C2', 'title_label' => 'Uraian Pekerjaan / Item RAB', 'subject_label' => 'Bidang / Kegiatan', 'has_amount' => true, 'statuses' => ['DRAFT' => 'Draf', 'APPROVED' => 'Disetujui', 'REALIZED' => 'Terealisasi']],
                    'C3_KAS_KEGIATAN' => ['label' => 'Kas Pembantu Kegiatan (C3)', 'code' => 'C3', 'title_label' => 'Uraian Penerimaan / Belanja Kegiatan', 'subject_label' => 'Pelaksana Kegiatan', 'has_amount' => true, 'statuses' => ['MASUK' => 'Penerimaan', 'KELUAR' => 'Pengeluaran']],
                    'C7_KAS_PANJAR' => ['label' => 'Kas Pembantu Panjar (C7)', 'code' => 'C7', 'title_label' => 'Keperluan Panjar', 'subject_label' => 'Penerima Panjar', 'has_amount' => true, 'statuses' => ['DIBERIKAN' => 'Panjar Diberikan', 'DIPERTANGGUNGJAWABKAN' => 'Sudah SPJ']],
                    'C9_KIR' => ['label' => 'Kartu Inventaris Ruangan (C9)', 'code' => 'C9', 'title_label' => 'Nama Barang / Inventaris', 'subject_label' => 'Ruangan / Penanggung Jawab', 'has_amount' => true, 'statuses' => ['BAIK' => 'Baik', 'RUSAK_RINGAN' => 'Rusak Ringan', 'RUSAK_BERAT' => 'Rusak Berat']],
                    'C10_PEMELIHARAAN_PENGHAPUSAN' => ['label' => 'Pemeliharaan & Penghapusan (C10)', 'code' => 'C10', 'title_label' => 'Nama Barang / Tindakan', 'subject_label' => 'Berita Acara / Pelaksana', 'has_amount' => true, 'statuses' => ['DIPELIHARA' => 'Pemeliharaan', 'DIHAPUSKAN' => 'Penghapusan']],
                ],
            ],
            'development_books' => [
                'key' => 'development_books',
                'category_key' => 'pembangunan',
                'category' => 'Pembangunan Desa',
                'name' => 'Buku Administrasi Pembangunan',
                'subtitle' => '7 Buku: RKPDes, Kegiatan, Inventaris Hasil, Kader, RPJMDes, Monev, Musrenbang',
                'description' => 'Pembukuan lengkap perencanaan, pelaksanaan, pemantauan, kader pemberdayaan, dan usulan Musrenbang pembangunan desa.',
                'icon' => 'building',
                'tone' => 'bg-teal-50 text-teal-800 ring-teal-600/20',
                'permission' => 'administrasi_desa.view',
                'manage_permission' => 'peraturan_desa.manage',
                'books' => [
                    'D1_RKPDES' => ['label' => 'Rencana Kerja Pembangunan (D1)', 'code' => 'D1', 'title_label' => 'Nama Rencana Kegiatan', 'subject_label' => 'Pelaksana / Sumber Dana', 'has_amount' => true, 'statuses' => ['PLANNED' => 'Direncanakan', 'ONGOING' => 'Berjalan', 'DONE' => 'Selesai']],
                    'D2_KEGIATAN' => ['label' => 'Kegiatan Pembangunan (D2)', 'code' => 'D2', 'title_label' => 'Nama Proyek / Kegiatan', 'subject_label' => 'Pelaksana & Sumber Biaya', 'has_amount' => true, 'statuses' => ['ONGOING' => 'Sedang Dikerjakan', 'DONE' => 'Selesai 100%']],
                    'D3_INVENTARIS_PEMBANGUNAN' => ['label' => 'Inventaris Hasil Pembangunan (D3)', 'code' => 'D3', 'title_label' => 'Jenis / Hasil Pembangunan', 'subject_label' => 'Volume / Manfaat', 'has_amount' => true, 'statuses' => ['BAIK' => 'Berfungsi Baik', 'RUSAK_RINGAN' => 'Rusak Ringan']],
                    'D4_KADER' => ['label' => 'Kader Pemberdayaan (D4)', 'code' => 'D4', 'title_label' => 'Bidang Keahlian / Tugas', 'subject_label' => 'Nama Kader', 'has_amount' => false, 'statuses' => ['ACTIVE' => 'Aktif', 'INACTIVE' => 'Nonaktif']],
                    'D5_RPJMDES' => ['label' => 'Buku RPJM Desa (D5)', 'code' => 'D5', 'title_label' => 'Program / Sasaran 6 Tahun', 'subject_label' => 'Bidang Pembangunan', 'has_amount' => true, 'statuses' => ['PRIORITAS' => 'Prioritas', 'TERLAKSANA' => 'Terlaksana']],
                    'D6_MONEV_PEMBANGUNAN' => ['label' => 'Pemantauan & Evaluasi (D6)', 'code' => 'D6', 'title_label' => 'Kegiatan yang Dipantau', 'subject_label' => 'Tim Pemantau', 'has_amount' => true, 'statuses' => ['SESUAI' => 'Sesuai Target', 'PERLU_TINDAKLANJUT' => 'Perlu Tindak Lanjut']],
                    'D7_MUSRENBANG' => ['label' => 'Daftar Usulan Musrenbang (D7)', 'code' => 'D7', 'title_label' => 'Usulan Kegiatan', 'subject_label' => 'Pengusul / Dusun', 'has_amount' => true, 'statuses' => ['DIUSULKAN' => 'Diusulkan', 'DISETUJUI' => 'Masuk RKPDes', 'DITOLAK' => 'Ditunda']],
                ],
            ],
            'bpd_books' => [
                'key' => 'bpd_books',
                'category_key' => 'bpd',
                'category' => 'Administrasi BPD',
                'name' => 'Buku Administrasi BPD',
                'subtitle' => '14 Buku: Surat Masuk/Keluar, Ekspedisi, Kegiatan, Aspirasi, Rapat, Keputusan, Keuangan & Tamu BPD',
                'description' => 'Pembukuan resmi kesekretariatan dan kegiatan Badan Permusyawaratan Desa (BPD).',
                'icon' => 'shield',
                'tone' => 'bg-indigo-50 text-indigo-800 ring-indigo-600/20',
                'permission' => 'pemerintah_desa.view',
                'manage_permission' => 'pemerintah_desa.manage',
                'books' => [
                    'E01_SURAT_MASUK_BPD' => ['label' => 'Agenda Surat Masuk BPD (E01)', 'code' => 'E01', 'title_label' => 'Perihal Surat', 'subject_label' => 'Pengirim', 'has_amount' => false, 'statuses' => ['DITERIMA' => 'Diterima', 'DITINDAKLANJUTI' => 'Ditindaklanjuti']],
                    'E02_SURAT_KELUAR_BPD' => ['label' => 'Agenda Surat Keluar BPD (E02)', 'code' => 'E02', 'title_label' => 'Perihal Surat', 'subject_label' => 'Tujuan Surat', 'has_amount' => false, 'statuses' => ['TERKIRIM' => 'Terkirim']],
                    'E03_EKSPEDISI_BPD' => ['label' => 'Buku Ekspedisi BPD (E03)', 'code' => 'E03', 'title_label' => 'Isi Singkat Surat', 'subject_label' => 'Penerima / Tanda Terima', 'has_amount' => false, 'statuses' => ['DISERAHKAN' => 'Sudah Diserahkan']],
                    'E05_KEGIATAN_BPD' => ['label' => 'Data Kegiatan BPD (E05)', 'code' => 'E05', 'title_label' => 'Nama Kegiatan BPD', 'subject_label' => 'Pelaksana', 'has_amount' => false, 'statuses' => ['SELESAI' => 'Terlaksana', 'TERJADWAL' => 'Terjadwal']],
                    'E06_ASPIRASI_BPD' => ['label' => 'Aspirasi Masyarakat BPD (E06)', 'code' => 'E06', 'title_label' => 'Uraian Aspirasi', 'subject_label' => 'Warga / Lembaga Pengusul', 'has_amount' => false, 'statuses' => ['DITAMPUNG' => 'Ditampung', 'DIBAHAS' => 'Dibahas di Musdes', 'SELESAI' => 'Ditindaklanjuti']],
                    'E07_DAFTAR_HADIR_BPD' => ['label' => 'Daftar Hadir Rapat BPD (E07)', 'code' => 'E07', 'title_label' => 'Agenda Rapat', 'subject_label' => 'Nama Peserta Hadir', 'has_amount' => false, 'statuses' => ['HADIR' => 'Hadir', 'IZIN' => 'Izin']],
                    'E08_NOTULEN_BPD' => ['label' => 'Notulen Rapat BPD (E08)', 'code' => 'E08', 'title_label' => 'Materi / Pokok Rapat', 'subject_label' => 'Pimpinan & Notulis', 'has_amount' => false, 'statuses' => ['SAH' => 'Disahkan']],
                    'E09_PERDES_BPD' => ['label' => 'Peraturan Desa BPD (E09)', 'code' => 'E09', 'title_label' => 'Tentang / Judul Perdes', 'subject_label' => 'Pembahasan BPD', 'has_amount' => false, 'statuses' => ['DISEPAKATI' => 'Disepakati Bersama']],
                    'E10_KEPUTUSAN_BPD' => ['label' => 'Peraturan & Keputusan BPD (E10)', 'code' => 'E10', 'title_label' => 'Tentang Keputusan BPD', 'subject_label' => 'Penandatangan', 'has_amount' => false, 'statuses' => ['BERLAKU' => 'Berlaku']],
                    'E11_MUSDES_BPD' => ['label' => 'Keputusan Musdes BPD (E11)', 'code' => 'E11', 'title_label' => 'Keputusan Musyawarah Desa', 'subject_label' => 'Pimpinan Musdes', 'has_amount' => false, 'statuses' => ['DISETUJUI' => 'Disetujui Musdes']],
                    'E12_KEUANGAN_BPD' => ['label' => 'Laporan Keuangan BPD (E12)', 'code' => 'E12', 'title_label' => 'Uraian Penerimaan / Belanja BPD', 'subject_label' => 'Bendahara / Sumber', 'has_amount' => true, 'statuses' => ['MASUK' => 'Penerimaan', 'KELUAR' => 'Pengeluaran']],
                    'E13_INVENTARIS_BPD' => ['label' => 'Data Inventaris BPD (E13)', 'code' => 'E13', 'title_label' => 'Nama Barang Inventaris', 'subject_label' => 'Asal / Jumlah', 'has_amount' => true, 'statuses' => ['BAIK' => 'Baik', 'RUSAK' => 'Rusak']],
                    'E14_TAMU_BPD' => ['label' => 'Buku Tamu BPD (E14)', 'code' => 'E14', 'title_label' => 'Keperluan Kunjungan', 'subject_label' => 'Nama Tamu & Instansi', 'has_amount' => false, 'statuses' => ['SELESAI' => 'Diterima']],
                    'E15_BERITA_ACARA_BPD' => ['label' => 'Berita Acara Musyawarah (E15)', 'code' => 'E15', 'title_label' => 'Perihal Berita Acara', 'subject_label' => 'Pimpinan Rapat', 'has_amount' => false, 'statuses' => ['SAH' => 'Ditandatangani']],
                ],
            ],
            'service_register_books' => [
                'key' => 'service_register_books',
                'category_key' => 'umum_hukum',
                'category' => 'Hukum & Umum',
                'name' => 'Register Pelayanan & Operasional',
                'subtitle' => '7 Buku: Buku Tamu, Notulen, Daftar Hadir, Dokumentasi, Izin Keramaian, Perjalanan Dinas, Piket',
                'description' => 'Register harian pelayanan umum desa, rapat resmi, dokumentasi kegiatan, perjalanan dinas, dan piket perangkat.',
                'icon' => 'calendar',
                'tone' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                'permission' => 'administrasi_desa.view',
                'manage_permission' => 'peraturan_desa.manage',
                'books' => [
                    'F07_TAMU_DESA' => ['label' => 'Buku Tamu Desa (F07)', 'code' => 'F07', 'title_label' => 'Maksud & Tujuan Kunjungan', 'subject_label' => 'Nama Tamu / Instansi', 'has_amount' => false, 'statuses' => ['DITERIMA' => 'Diterima']],
                    'F08_NOTULEN_RAPAT' => ['label' => 'Buku Notulen Rapat (F08)', 'code' => 'F08', 'title_label' => 'Agenda & Kesimpulan Rapat', 'subject_label' => 'Pimpinan & Notulis', 'has_amount' => false, 'statuses' => ['SAH' => 'Disahkan']],
                    'F09_DAFTAR_HADIR' => ['label' => 'Buku Daftar Hadir (F09)', 'code' => 'F09', 'title_label' => 'Nama Kegiatan / Rapat', 'subject_label' => 'Nama Peserta', 'has_amount' => false, 'statuses' => ['HADIR' => 'Hadir', 'IZIN' => 'Izin']],
                    'F10_DOKUMENTASI_KEGIATAN' => ['label' => 'Dokumentasi Kegiatan (F10)', 'code' => 'F10', 'title_label' => 'Nama Kegiatan', 'subject_label' => 'Penanggung Jawab', 'has_amount' => false, 'statuses' => ['TERDOKUMENTASI' => 'Terdokumentasi']],
                    'F16_IZIN_KERAMAIAN' => ['label' => 'Register Izin Keramaian (F16)', 'code' => 'F16', 'title_label' => 'Jenis Acara / Kegiatan', 'subject_label' => 'Nama Pemohon', 'has_amount' => false, 'statuses' => ['DITERBITKAN' => 'Diterbitkan', 'SELESAI' => 'Selesai']],
                    'F17_PERJALANAN_DINAS' => ['label' => 'Agenda Perjalanan Dinas (F17)', 'code' => 'F17', 'title_label' => 'Maksud Perjalanan Dinas', 'subject_label' => 'Nama Pejabat / Perangkat', 'has_amount' => true, 'statuses' => ['BERANGKAT' => 'Bertugas', 'SELESAI' => 'Selesai & Laporan']],
                    'F18_PIKET_PERANGKAT' => ['label' => 'Buku Piket & Absensi (F18)', 'code' => 'F18', 'title_label' => 'Catatan Piket / Shift', 'subject_label' => 'Nama Perangkat', 'has_amount' => false, 'statuses' => ['HADIR' => 'Hadir', 'IZIN' => 'Izin', 'DINAS_LUAR' => 'Dinas Luar']],
                ],
            ],
            'additional_ntcr_book' => [
                'key' => 'additional_ntcr_book',
                'category_key' => 'kependudukan',
                'category' => 'Kependudukan',
                'name' => 'Buku Register NTCR Desa',
                'subtitle' => 'Register Nikah, Talak, Cerai, dan Rujuk (G5)',
                'description' => 'Pencatatan peristiwa Nikah, Talak, Cerai, dan Rujuk warga desa sesuai format administrasi tambahan.',
                'icon' => 'users',
                'tone' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
                'permission' => 'administrasi_penduduk.view',
                'manage_permission' => 'administrasi_penduduk.manage',
                'books' => [
                    'G5_NTCR' => ['label' => 'Register NTCR Desa (G5)', 'code' => 'G5', 'title_label' => 'Nama Pasangan (Suami & Istri)', 'subject_label' => 'Penghulu / KUA / Saksi', 'has_amount' => false, 'statuses' => ['NIKAH' => 'Nikah', 'TALAK' => 'Talak', 'CERAI' => 'Cerai', 'RUJUK' => 'Rujuk']],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findGroup(string $groupKey): ?array
    {
        return self::groups()[$groupKey] ?? null;
    }
}
