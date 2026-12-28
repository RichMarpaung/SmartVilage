<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PermissionCatalog
{
    /**
     * The access catalogue follows implemented screens and actions, not a
     * Cartesian product of every module and every possible action.
     */
    public static function modules(): array
    {
        return [
            'stunting' => [
                'label' => 'Stunting',
                'description' => 'Sasaran, Posyandu, antropometri, kehamilan, risiko, intervensi, kunjungan, edukasi, dan konvergensi.',
                'actions' => ['view', 'individual', 'register', 'input', 'submit', 'validate', 'correct', 'intervene', 'approve', 'schedule', 'educate', 'publish', 'export', 'finalize', 'map_individual', 'audit', 'assign', 'transfer'],
            ],
            'master_data' => [
                'label' => 'Master Wilayah',
                'description' => 'Provinsi, kabupaten/kota, kecamatan, desa, dusun, serta RT/RW.',
                'actions' => ['view', 'create', 'update', 'delete'],
            ],
            'population' => [
                'label' => 'Kependudukan',
                'description' => 'Data penduduk, kartu keluarga, data dasar keluarga, kesehatan, kelahiran, kematian, perpindahan, data khusus, DPT, statistik, dan laporan penduduk.',
                'actions' => ['view', 'create', 'update', 'delete', 'verify', 'approve'],
            ],
            'bansos' => [
                'label' => 'Bantuan Sosial',
                'description' => 'Program, calon dan penerima, verifikasi, penyaluran, audit, serta laporan bantuan sosial.',
                'actions' => ['view', 'manage', 'submit', 'verify', 'approve', 'distribute', 'download', 'audit', 'export'],
            ],
            'pengaduan' => [
                'label' => 'Pengaduan Masyarakat',
                'description' => 'Penerimaan, verifikasi, penugasan, tindak lanjut, referral sektoral, penyelesaian, dan audit pengaduan masyarakat.',
                'actions' => ['view', 'view_identity', 'submit', 'register', 'verify', 'assign', 'follow_up', 'resolve', 'close', 'link', 'download', 'rate', 'audit', 'export', 'configure'],
            ],
            'kesehatan_penduduk' => [
                'label' => 'Pengukuran Kesehatan Penduduk',
                'description' => 'Akses khusus untuk membaca, mencatat, dan mengoreksi pengukuran kesehatan. Tidak memberikan kewenangan validasi klinis.',
                'actions' => ['view', 'manage'],
            ],
            'administrasi_penduduk' => [
                'label' => 'Buku Administrasi Penduduk',
                'description' => 'Lima buku administrasi penduduk, register tamu, rekap bulanan, dan cetak sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage', 'finalize', 'export'],
            ],
            'dokumen_penduduk' => [
                'label' => 'Dokumen Penduduk',
                'description' => 'Pengajuan manual, pemrosesan Dukcapil, versi dokumen resmi, dan unduhan privat.',
                'actions' => ['view', 'create', 'process', 'upload', 'download'],
            ],
            'gis_penduduk' => [
                'label' => 'GIS Kependudukan Privat',
                'description' => 'Koordinat tingkat KK yang hanya dapat dilihat petugas berizin dan tidak dipublikasikan sebagai titik rumah.',
                'actions' => ['view', 'manage'],
            ],
            'pelayanan_publik' => [
                'label' => 'Pelayanan Publik',
                'description' => 'Pengajuan dan pemrosesan layanan kelahiran, kematian, serta perpindahan penduduk.',
                'actions' => ['view', 'create', 'update', 'verify', 'approve'],
            ],
            'administrasi_desa' => [
                'label' => 'Administrasi Desa',
                'description' => 'Akses ke kelompok menu administrasi desa.',
                'actions' => ['view'],
            ],
            'administrasi_dashboard' => [
                'label' => 'Dashboard Administrasi',
                'description' => 'Ringkasan pekerjaan surat, arsip, agenda, dan pengumuman desa.',
                'actions' => ['view'],
            ],
            'profil_desa' => [
                'label' => 'Profil Desa',
                'description' => 'Profil resmi desa dengan alur draf, pengajuan, dan persetujuan Kepala Desa.',
                'actions' => ['view', 'manage', 'submit', 'approve', 'export'],
            ],
            'wilayah_administrasi' => [
                'label' => 'Wilayah Administrasi',
                'description' => 'Dusun, RW, RT, area alamat, batas wilayah, dan polygon GIS desa.',
                'actions' => ['view', 'manage', 'export'],
            ],
            'pemerintah_desa' => [
                'label' => 'Pemerintah Desa',
                'description' => 'Struktur organisasi, perangkat desa, BPD, dan riwayat jabatan.',
                'actions' => ['view', 'manage'],
            ],
            'lembaga_desa' => [
                'label' => 'Lembaga & Unit Desa',
                'description' => 'LPM, PKK, Karang Taruna, Linmas, Posyandu, dan BUMDes.',
                'actions' => ['view', 'manage'],
            ],
            'peraturan_desa' => [
                'label' => 'Buku Peraturan di Desa',
                'description' => 'Buku register Peraturan Desa, Peraturan Bersama Kepala Desa, dan Peraturan Kepala Desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage'],
            ],
            'jdih' => [
                'label' => 'Jaringan Dokumentasi & Informasi Hukum (JDIH)',
                'description' => 'Katalog produk hukum, metadata JDIH, dan dokumen peraturan desa.',
                'actions' => ['view', 'manage'],
            ],
            'keputusan_kepala_desa' => [
                'label' => 'Keputusan Kepala Desa',
                'description' => 'Buku register Keputusan Kepala Desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage'],
            ],
            'aparatur_pemerintah_desa' => [
                'label' => 'Struktur Organisasi & Aparat Pemerintah Desa',
                'description' => 'Susunan pejabat aktif dan buku riwayat aparat Pemerintah Desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage'],
            ],
            'keuangan_desa' => [
                'label' => 'Keuangan Desa',
                'description' => 'Akses ke kelompok menu keuangan, aset, dan pertanggungjawaban desa.',
                'actions' => ['view'],
            ],
            'apbdes' => [
                'label' => 'APBDes & Ringkasan',
                'description' => 'Anggaran pendapatan dan belanja desa beserta ringkasan realisasinya.',
                'actions' => ['view', 'manage', 'submit', 'approve', 'export'],
            ],
            'pendapatan_keuangan' => [
                'label' => 'Penerimaan Desa',
                'description' => 'Pencatatan dan posting penerimaan kas desa.',
                'actions' => ['view', 'manage', 'post', 'export'],
            ],
            'pengeluaran_keuangan' => [
                'label' => 'Pengeluaran Desa',
                'description' => 'Pencatatan, persetujuan, dan posting pengeluaran kas desa.',
                'actions' => ['view', 'manage', 'approve', 'post', 'export'],
            ],
            'kas_desa' => [
                'label' => 'Buku Kas Umum',
                'description' => 'Buku kas yang terbentuk otomatis dari transaksi keuangan yang sudah diposting.',
                'actions' => ['view', 'manage', 'export'],
            ],
            'laporan_keuangan' => [
                'label' => 'Laporan Keuangan Desa',
                'description' => 'Laporan APBDes, realisasi, penerimaan, pengeluaran, dan Buku Kas Umum.',
                'actions' => ['view', 'export'],
            ],
            'inventaris_desa' => [
                'label' => 'Inventaris & Kekayaan Desa',
                'description' => 'Buku inventaris barang dan bangunan milik Pemerintah Desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage'],
            ],
            'aset_desa' => [
                'label' => 'Register Aset Desa',
                'description' => 'Register setiap unit aset, nomor inventaris, lokasi, kondisi, nilai, dan penanggung jawab.',
                'actions' => ['view', 'manage', 'export'],
            ],
            'tanah_kas_desa' => [
                'label' => 'Tanah Kas Desa',
                'description' => 'Buku register tanah kas dan kekayaan tanah milik Pemerintah Desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'manage'],
            ],
            'tanah_di_desa' => [
                'label' => 'Buku Tanah di Desa',
                'description' => 'Register seluruh bidang tanah dan pemegang hak dalam wilayah desa sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'view_identity', 'view_map_detail', 'manage', 'submit', 'verify', 'assign_survey', 'survey', 'manage_ownership', 'manage_legality', 'download', 'link_asset', 'link_sector', 'manage_dispute', 'audit', 'export', 'configure'],
            ],
            'bumdes' => [
                'label' => 'BUM Desa',
                'description' => 'Profil, unit usaha, produk, persediaan, transaksi, kas, aset, laporan, dan pengawasan BUM Desa.',
                'actions' => ['view', 'manage', 'operate', 'finance', 'approve', 'audit', 'export'],
            ],
            'pertanian' => [
                'label' => 'Pertanian',
                'description' => 'Petani, kelompok tani, lahan, musim tanam, produksi, bantuan, dashboard, dan laporan pertanian.',
                'actions' => ['view', 'manage', 'submit', 'verify', 'approve', 'distribute', 'export'],
            ],
            'perikanan' => [
                'label' => 'Perikanan',
                'description' => 'Pelaku, kelompok, armada, unit budidaya, produksi, bantuan, dashboard, audit, dan laporan perikanan.',
                'actions' => ['view', 'manage', 'manage_group', 'submit', 'verify', 'approve', 'distribute', 'audit', 'export'],
            ],
            'umkm' => [
                'label' => 'Usaha Mikro, Kecil, dan Menengah',
                'description' => 'Profil usaha, legalitas manual, produk, perkembangan bulanan, dashboard, laporan, dan audit UMKM.',
                'actions' => ['view', 'manage', 'submit', 'verify', 'approve', 'audit', 'export'],
            ],
            'pariwisata' => [
                'label' => 'Pariwisata Desa',
                'description' => 'Destinasi, atraksi, galeri, rekap kunjungan, laporan, dan audit pariwisata desa.',
                'actions' => ['view', 'manage', 'audit', 'export'],
            ],
            'buku_agenda' => [
                'label' => 'Buku Agenda',
                'description' => 'Register gabungan surat masuk dan surat keluar sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'export'],
            ],
            'buku_ekspedisi' => [
                'label' => 'Buku Ekspedisi',
                'description' => 'Register setiap pengiriman surat keluar sesuai Permendagri 47 Tahun 2016.',
                'actions' => ['view', 'export'],
            ],
            'buku_lembaran_berita' => [
                'label' => 'Buku Lembaran Desa dan Berita Desa',
                'description' => 'Register pengundangan peraturan dalam Lembaran Desa dan Berita Desa.',
                'actions' => ['view', 'export'],
            ],
            'gis_wilayah' => [
                'label' => 'Wilayah & Peta Desa',
                'description' => 'Pemetaan manual batas Desa, Dusun, dan RT/RW menggunakan GIS berbasis Leaflet.',
                'actions' => ['view', 'manage'],
            ],
            'prasarana_sarana' => [
                'label' => 'Prasarana & Sarana',
                'description' => 'Pendataan prasarana transportasi, energi/air/kebersihan, pemerintahan, peribadatan, dan olahraga.',
                'actions' => ['view', 'manage'],
            ],
            'lembaga_pendidikan' => [
                'label' => 'Sarana & Lembaga Pendidikan',
                'description' => 'Pendataan sekolah, guru, murid, lembaga keagamaan, dan kursus di desa.',
                'actions' => ['view', 'manage'],
            ],
            'anak_tidak_sekolah' => [
                'label' => 'Anak Tidak Sekolah',
                'description' => 'Pendataan dan pemantauan anak usia sekolah yang belum atau putus sekolah.',
                'actions' => ['view', 'manage'],
            ],
            'politik_adat' => [
                'label' => 'Politik, Adat & Kemasyarakatan',
                'description' => 'Pendataan partai politik, pemangku adat, ketenteraman, dan partisipasi masyarakat.',
                'actions' => ['view', 'manage'],
            ],
            'surat_masuk' => [
                'label' => 'Surat Masuk',
                'description' => 'Pencatatan, registrasi, dan pengarsipan surat masuk.',
                'actions' => ['view', 'create', 'update', 'register', 'archive'],
            ],
            'disposisi' => [
                'label' => 'Disposisi',
                'description' => 'Pembuatan, penerusan, dan penyelesaian disposisi surat.',
                'actions' => ['view', 'create', 'forward', 'complete'],
            ],
            'surat_keluar' => [
                'label' => 'Surat Keluar',
                'description' => 'Alur surat keluar dari draf hingga distribusi dan arsip.',
                'actions' => ['view', 'create', 'update', 'precheck', 'review', 'approve', 'sign', 'number', 'distribute', 'archive'],
            ],
            'arsip_digital' => [
                'label' => 'Arsip Digital & Dokumen',
                'description' => 'Versi dokumen, OCR, unduhan, pengelolaan arsip, dan keputusan retensi.',
                'actions' => ['view', 'upload', 'manage', 'download', 'retention_review'],
            ],
            'pajak_retribusi' => [
                'label' => 'Pajak & Retribusi',
                'description' => 'Pendataan internal wajib pajak dan objek, kewajiban, pembayaran retribusi desa, referensi pajak daerah, GIS, audit, serta laporan.',
                'actions' => [
                    'view', 'manage', 'payment', 'export', 'view_identity',
                    'view_map_detail', 'manage_taxpayer', 'manage_object', 'survey',
                    'verify', 'manage_obligation', 'void_payment', 'download',
                    'notify', 'create_finance_receipt', 'approve_finance_mapping', 'audit', 'configure',
                ],
            ],
            'agenda_desa' => [
                'label' => 'Agenda Desa',
                'description' => 'Agenda desa serta agenda Kecamatan dan Kabupaten yang berlaku pada wilayah turunannya.',
                'actions' => ['view', 'manage', 'manage_district', 'manage_regency'],
            ],
            'pengumuman' => [
                'label' => 'Pengumuman',
                'description' => 'Pembuatan, pemeriksaan, dan penerbitan pengumuman desa.',
                'actions' => ['view', 'create', 'review', 'publish'],
            ],
            'laporan_administrasi' => [
                'label' => 'Laporan Administrasi',
                'description' => 'Rekap administrasi desa dan ekspor laporan.',
                'actions' => ['view', 'export'],
            ],
            'audit_administrasi' => [
                'label' => 'Audit Administrasi',
                'description' => 'Riwayat aktivitas dan perubahan pada administrasi desa.',
                'actions' => ['view'],
            ],
            'pengaturan_administrasi' => [
                'label' => 'Pengaturan Administrasi',
                'description' => 'Konfigurasi penomoran, pejabat, delegasi, dan alur administrasi.',
                'actions' => ['manage'],
            ],
            'laporan' => [
                'label' => 'Laporan Kependudukan',
                'description' => 'Statistik, DPT, dan laporan kependudukan.',
                'actions' => ['view', 'export'],
            ],
        ];
    }

    public static function definitions(): Collection
    {
        return collect(self::modules())->flatMap(function (array $module, string $moduleCode): array {
            return collect($module['actions'])->mapWithKeys(function (string $action) use ($module, $moduleCode): array {
                $code = $moduleCode.'.'.$action;

                return [$code => [
                    'code' => $code,
                    'name' => $module['label'].' · '.self::actionLabel($action),
                    'module' => $moduleCode,
                    'action' => $action,
                ]];
            })->all();
        });
    }

    /**
     * Return the selected permission codes together with permissions required
     * to make their menu and actions reachable.
     *
     * @param  iterable<string>  $codes
     * @return array<int, string>
     */
    public static function withDependencies(iterable $codes): array
    {
        $dependencies = [
            'bansos.manage' => ['bansos.view'],
            'bansos.submit' => ['bansos.view'],
            'bansos.verify' => ['bansos.view'],
            'bansos.approve' => ['bansos.view'],
            'bansos.distribute' => ['bansos.view'],
            'bansos.download' => ['bansos.view'],
            'bansos.audit' => ['bansos.view'],
            'bansos.export' => ['bansos.view'],
            'pengaduan.view_identity' => ['pengaduan.view'],
            'pengaduan.submit' => ['pengaduan.view'],
            'pengaduan.register' => ['pengaduan.view'],
            'pengaduan.verify' => ['pengaduan.view'],
            'pengaduan.assign' => ['pengaduan.view'],
            'pengaduan.follow_up' => ['pengaduan.view'],
            'pengaduan.resolve' => ['pengaduan.view'],
            'pengaduan.close' => ['pengaduan.view'],
            'pengaduan.link' => ['pengaduan.view'],
            'pengaduan.download' => ['pengaduan.view'],
            'pengaduan.rate' => ['pengaduan.view'],
            'pengaduan.audit' => ['pengaduan.view'],
            'pengaduan.export' => ['pengaduan.view'],
            'pengaduan.configure' => ['pengaduan.view'],
            'kesehatan_penduduk.view' => ['population.view'],
            'kesehatan_penduduk.manage' => ['population.view', 'kesehatan_penduduk.view'],
            'administrasi_penduduk.manage' => ['administrasi_penduduk.view'],
            'administrasi_penduduk.finalize' => ['administrasi_penduduk.view'],
            'administrasi_penduduk.export' => ['administrasi_penduduk.view'],
            'profil_desa.view' => ['administrasi_desa.view'],
            'profil_desa.manage' => ['administrasi_desa.view', 'profil_desa.view'],
            'profil_desa.submit' => ['administrasi_desa.view', 'profil_desa.view'],
            'profil_desa.approve' => ['administrasi_desa.view', 'profil_desa.view'],
            'profil_desa.export' => ['administrasi_desa.view', 'profil_desa.view'],
            'wilayah_administrasi.view' => ['administrasi_desa.view'],
            'wilayah_administrasi.manage' => ['administrasi_desa.view', 'wilayah_administrasi.view'],
            'wilayah_administrasi.export' => ['administrasi_desa.view', 'wilayah_administrasi.view'],
            'pemerintah_desa.view' => ['administrasi_desa.view'],
            'pemerintah_desa.manage' => ['administrasi_desa.view', 'pemerintah_desa.view'],
            'lembaga_desa.view' => ['administrasi_desa.view'],
            'lembaga_desa.manage' => ['administrasi_desa.view', 'lembaga_desa.view'],
            'peraturan_desa.view' => ['administrasi_desa.view'],
            'peraturan_desa.manage' => ['administrasi_desa.view', 'peraturan_desa.view'],
            'keputusan_kepala_desa.view' => ['administrasi_desa.view'],
            'keputusan_kepala_desa.manage' => ['administrasi_desa.view', 'keputusan_kepala_desa.view'],
            'aparatur_pemerintah_desa.view' => ['administrasi_desa.view'],
            'aparatur_pemerintah_desa.manage' => ['administrasi_desa.view', 'aparatur_pemerintah_desa.view'],
            'inventaris_desa.view' => ['keuangan_desa.view'],
            'inventaris_desa.manage' => ['keuangan_desa.view', 'inventaris_desa.view'],
            'aset_desa.view' => ['keuangan_desa.view'],
            'aset_desa.manage' => ['keuangan_desa.view', 'aset_desa.view'],
            'aset_desa.export' => ['keuangan_desa.view', 'aset_desa.view'],
            'tanah_kas_desa.view' => ['keuangan_desa.view'],
            'tanah_kas_desa.manage' => ['keuangan_desa.view', 'tanah_kas_desa.view'],
            'bumdes.manage' => ['bumdes.view'],
            'bumdes.operate' => ['bumdes.view'],
            'bumdes.finance' => ['bumdes.view'],
            'bumdes.approve' => ['bumdes.view'],
            'bumdes.audit' => ['bumdes.view'],
            'bumdes.export' => ['bumdes.view'],
            'perikanan.manage' => ['perikanan.view'],
            'perikanan.manage_group' => ['perikanan.view'],
            'perikanan.submit' => ['perikanan.view'],
            'perikanan.verify' => ['perikanan.view'],
            'perikanan.approve' => ['perikanan.view'],
            'perikanan.distribute' => ['perikanan.view'],
            'perikanan.audit' => ['perikanan.view'],
            'perikanan.export' => ['perikanan.view'],
            'umkm.manage' => ['umkm.view'],
            'umkm.submit' => ['umkm.view'],
            'umkm.verify' => ['umkm.view'],
            'umkm.approve' => ['umkm.view'],
            'umkm.audit' => ['umkm.view'],
            'umkm.export' => ['umkm.view'],
            'pajak_retribusi.manage' => ['pajak_retribusi.view'],
            'pajak_retribusi.payment' => ['pajak_retribusi.view'],
            'pajak_retribusi.export' => ['pajak_retribusi.view'],
            'pajak_retribusi.view_identity' => ['pajak_retribusi.view'],
            'pajak_retribusi.view_map_detail' => ['pajak_retribusi.view'],
            'pajak_retribusi.manage_taxpayer' => ['pajak_retribusi.view'],
            'pajak_retribusi.manage_object' => ['pajak_retribusi.view'],
            'pajak_retribusi.survey' => ['pajak_retribusi.view'],
            'pajak_retribusi.verify' => ['pajak_retribusi.view'],
            'pajak_retribusi.manage_obligation' => ['pajak_retribusi.view'],
            'pajak_retribusi.void_payment' => ['pajak_retribusi.view'],
            'pajak_retribusi.download' => ['pajak_retribusi.view'],
            'pajak_retribusi.notify' => ['pajak_retribusi.view'],
            'pajak_retribusi.create_finance_receipt' => ['pajak_retribusi.view'],
            'pajak_retribusi.approve_finance_mapping' => ['pajak_retribusi.view'],
            'pajak_retribusi.audit' => ['pajak_retribusi.view'],
            'pajak_retribusi.configure' => ['pajak_retribusi.view'],
            'pariwisata.manage' => ['pariwisata.view'],
            'pariwisata.audit' => ['pariwisata.view'],
            'pariwisata.export' => ['pariwisata.view'],
            'apbdes.view' => ['keuangan_desa.view'],
            'apbdes.manage' => ['keuangan_desa.view', 'apbdes.view'],
            'apbdes.submit' => ['keuangan_desa.view', 'apbdes.view'],
            'apbdes.approve' => ['keuangan_desa.view', 'apbdes.view'],
            'apbdes.export' => ['keuangan_desa.view', 'apbdes.view'],
            'pendapatan_keuangan.view' => ['keuangan_desa.view'],
            'pendapatan_keuangan.manage' => ['keuangan_desa.view', 'pendapatan_keuangan.view'],
            'pendapatan_keuangan.post' => ['keuangan_desa.view', 'pendapatan_keuangan.view'],
            'pendapatan_keuangan.export' => ['keuangan_desa.view', 'pendapatan_keuangan.view'],
            'pengeluaran_keuangan.view' => ['keuangan_desa.view'],
            'pengeluaran_keuangan.manage' => ['keuangan_desa.view', 'pengeluaran_keuangan.view'],
            'pengeluaran_keuangan.approve' => ['keuangan_desa.view', 'pengeluaran_keuangan.view'],
            'pengeluaran_keuangan.post' => ['keuangan_desa.view', 'pengeluaran_keuangan.view'],
            'pengeluaran_keuangan.export' => ['keuangan_desa.view', 'pengeluaran_keuangan.view'],
            'kas_desa.view' => ['keuangan_desa.view'],
            'kas_desa.manage' => ['keuangan_desa.view', 'kas_desa.view'],
            'kas_desa.export' => ['keuangan_desa.view', 'kas_desa.view'],
            'laporan_keuangan.view' => ['keuangan_desa.view'],
            'laporan_keuangan.export' => ['keuangan_desa.view', 'laporan_keuangan.view'],
            'tanah_di_desa.view' => ['administrasi_desa.view'],
            'tanah_di_desa.view_identity' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.manage' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.view_map_detail' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.submit' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.verify' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.assign_survey' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.survey' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.manage_ownership' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.manage_legality' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.download' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.link_asset' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.link_sector' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.manage_dispute' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.audit' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.export' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'tanah_di_desa.configure' => ['administrasi_desa.view', 'tanah_di_desa.view'],
            'buku_agenda.view' => ['administrasi_desa.view'],
            'buku_agenda.export' => ['administrasi_desa.view', 'buku_agenda.view'],
            'buku_ekspedisi.view' => ['administrasi_desa.view'],
            'buku_ekspedisi.export' => ['administrasi_desa.view', 'buku_ekspedisi.view'],
            'buku_lembaran_berita.view' => ['administrasi_desa.view'],
            'buku_lembaran_berita.export' => ['administrasi_desa.view', 'buku_lembaran_berita.view'],
            'gis_wilayah.view' => ['administrasi_desa.view'],
            'gis_wilayah.manage' => ['administrasi_desa.view', 'gis_wilayah.view'],
            'agenda_desa.view' => ['administrasi_desa.view'],
            'agenda_desa.manage' => ['administrasi_desa.view', 'agenda_desa.view'],
            'agenda_desa.manage_district' => ['administrasi_desa.view', 'agenda_desa.view'],
            'agenda_desa.manage_regency' => ['administrasi_desa.view', 'agenda_desa.view'],
            'prasarana_sarana.manage' => ['prasarana_sarana.view'],
            'lembaga_pendidikan.manage' => ['lembaga_pendidikan.view'],
            'anak_tidak_sekolah.manage' => ['anak_tidak_sekolah.view'],
            'politik_adat.manage' => ['politik_adat.view'],
        ];

        foreach (self::modules()['stunting']['actions'] as $action) {
            $dependencies['stunting.'.$action] = ['stunting.view'];
            if (in_array($action, ['register', 'input', 'submit', 'validate', 'correct', 'intervene', 'schedule', 'map_individual', 'transfer'], true)) {
                $dependencies['stunting.'.$action][] = 'stunting.individual';
            }
        }

        return collect($codes)
            ->flatMap(fn (string $code) => [$code, ...($dependencies[$code] ?? [])])
            ->unique()
            ->values()
            ->all();
    }

    public static function module(string $module): array
    {
        return self::modules()[$module] ?? [
            'label' => str($module)->replace('_', ' ')->title()->toString(),
            'description' => 'Hak akses untuk fitur '.$module.'.',
            'actions' => [],
        ];
    }

    public static function actionLabel(string $action): string
    {
        return [
            'view' => 'Lihat',
            'create' => 'Tambah / Ajukan',
            'update' => 'Ubah',
            'delete' => 'Hapus / Arsipkan',
            'verify' => 'Verifikasi',
            'approve' => 'Setujui',
            'export' => 'Ekspor',
            'manage' => 'Kelola',
            'register' => 'Registrasi',
            'archive' => 'Arsipkan',
            'forward' => 'Teruskan',
            'complete' => 'Selesaikan',
            'precheck' => 'Pemeriksaan Awal',
            'review' => 'Review',
            'sign' => 'Tanda Tangani',
            'number' => 'Beri Nomor',
            'distribute' => 'Distribusikan',
            'upload' => 'Unggah',
            'download' => 'Unduh',
            'retention_review' => 'Putuskan Retensi',
            'publish' => 'Terbitkan',
            'submit' => 'Ajukan',
            'payment' => 'Catat Pembayaran',
            'process' => 'Proses',
            'finalize' => 'Finalisasi',
            'post' => 'Posting',
            'manage_district' => 'Kelola Agenda Kecamatan',
            'manage_regency' => 'Kelola Agenda Kabupaten',
            'manage_group' => 'Kelola Kelompok',
            'audit' => 'Audit',
        ][$action] ?? str($action)->replace('_', ' ')->title()->toString();
    }
}
