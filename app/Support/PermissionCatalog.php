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
            'peraturan_desa' => [
                'label' => 'Buku Peraturan di Desa',
                'description' => 'Buku register Peraturan Desa, Peraturan Bersama Kepala Desa, dan Peraturan Kepala Desa sesuai Permendagri 47 Tahun 2016.',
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
            'inventaris_desa' => [
                'label' => 'Inventaris & Kekayaan Desa',
                'description' => 'Buku inventaris barang dan bangunan milik Pemerintah Desa sesuai Permendagri 47 Tahun 2016.',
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
                'description' => 'PBB-P2, jenis retribusi desa, tagihan, pembayaran, tunggakan, bukti bayar, dan ekspor penerimaan.',
                'actions' => ['view', 'manage', 'payment', 'export'],
            ],
            'agenda_desa' => [
                'label' => 'Agenda Desa',
                'description' => 'Melihat dan mengelola agenda kegiatan desa.',
                'actions' => ['view', 'manage'],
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
            'peraturan_desa.view' => ['administrasi_desa.view'],
            'peraturan_desa.manage' => ['administrasi_desa.view', 'peraturan_desa.view'],
            'keputusan_kepala_desa.view' => ['administrasi_desa.view'],
            'keputusan_kepala_desa.manage' => ['administrasi_desa.view', 'keputusan_kepala_desa.view'],
            'aparatur_pemerintah_desa.view' => ['administrasi_desa.view'],
            'aparatur_pemerintah_desa.manage' => ['administrasi_desa.view', 'aparatur_pemerintah_desa.view'],
            'inventaris_desa.view' => ['keuangan_desa.view'],
            'inventaris_desa.manage' => ['keuangan_desa.view', 'inventaris_desa.view'],
        ];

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
            'payment' => 'Catat Pembayaran',
            'process' => 'Proses',
        ][$action] ?? str($action)->replace('_', ' ')->title()->toString();
    }
}
