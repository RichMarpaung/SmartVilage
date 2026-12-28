<?php

namespace App\Support;

/**
 * Registri URL untuk setiap halaman portal. Setiap halaman memiliki route
 * sendiri (mis. /pengaduan/dashboard) sehingga tidak lagi ditumpuk pada
 * /dashboard?page=... .
 */
class PortalPages
{
    /**
     * @var array<string, string> page key => path (tanpa garis miring awal)
     */
    public const PATHS = [
        // Profil & Administrasi Desa
        'village_profile' => 'profil-desa',
        'village_books' => 'buku-desa',
        'finance_extra_books' => 'buku-desa/rab-kas-pembantu',
        'development_books' => 'buku-desa/pembangunan-desa',
        'bpd_books' => 'buku-desa/administrasi-bpd',
        'service_register_books' => 'buku-desa/register-pelayanan-umum',
        'additional_ntcr_book' => 'buku-desa/register-ntcr',
        'pertanahan_desa' => 'pertanahan-desa',
        'jdih' => 'jdih',
        'administration_profile' => 'administrasi-desa/profil',
        'administration_prodeskel' => 'administrasi-desa/prodeskel',
        'administration_incoming' => 'administrasi-desa/surat-masuk',
        'administration_outgoing' => 'administrasi-desa/surat-keluar',
        'administration_archives' => 'administrasi-desa/arsip-digital',
        'administration_agendas' => 'administrasi-desa/agenda',
        'administration_announcements' => 'administrasi-desa/pengumuman',
        'administration_audit' => 'administrasi-desa/audit',
        'administration_general_books' => 'administrasi-desa/buku-administrasi-umum',
        'administration_government' => 'administrasi-desa/pemerintahan',
        'administration_bpd' => 'administrasi-desa/bpd',
        'administration_organizations' => 'administrasi-desa/lembaga-desa',
        'administration_organization' => 'administrasi-desa/struktur-organisasi',
        'administration_officials' => 'administrasi-desa/aparat-desa',
        'administration_head_decisions' => 'administrasi-desa/keputusan-kepala-desa',
        'administration_regions' => 'administrasi-desa/wilayah',
        'administration_area_maps' => 'administrasi-desa/peta-wilayah',
        'administration_regulations' => 'administrasi-desa/peraturan',
        'administration_reports' => 'administrasi-desa/laporan',
        'administration_revenues' => 'administrasi-desa/pajak-retribusi',
        'administration_village_lands' => 'administrasi-desa/buku-tanah',

        // Kependudukan
        'population_residents' => 'kependudukan/penduduk',
        'population_family_cards' => 'kependudukan/kartu-keluarga',
        'population_documents' => 'kependudukan/dokumen',
        'population_inbox' => 'kependudukan/inbox-verifikasi',
        'population_administration_books' => 'kependudukan/buku-administrasi',
        'population_births' => 'kependudukan/kelahiran',
        'population_deaths' => 'kependudukan/kematian',
        'population_movements' => 'kependudukan/pindah-datang',
        'population_special' => 'kependudukan/data-khusus',
        'population_voters' => 'kependudukan/data-pemilih',
        'population_statistics' => 'kependudukan/statistik',
        'population_gis' => 'kependudukan/lokasi-kk',
        'population_reconciliations' => 'kependudukan/rekonsiliasi',
        'population_reports' => 'kependudukan/laporan',

        // Pelayanan Publik
        'public_service' => 'pelayanan-publik',
        'public_service_dashboard' => 'pelayanan-publik',
        'public_service_applications' => 'pelayanan-publik/permohonan',
        'public_service_verification' => 'pelayanan-publik/verifikasi',
        'public_service_approval' => 'pelayanan-publik/persetujuan',
        'public_service_documents' => 'pelayanan-publik/dokumen',
        'public_service_births' => 'pelayanan-publik/kelahiran',
        'public_service_deaths' => 'pelayanan-publik/kematian',
        'public_service_movements' => 'pelayanan-publik/pindah',
        'public_service_sktm' => 'pelayanan-publik/sktm',
        'public_service_domicile' => 'pelayanan-publik/domisili',
        'public_service_ktp_request' => 'pelayanan-publik/pengantar-ktp',
        'public_service_kk_request' => 'pelayanan-publik/pengantar-kk',
        'public_service_business' => 'pelayanan-publik/sku',
        'public_service_heir' => 'pelayanan-publik/ahli-waris',
        'public_service_marriage_intro' => 'pelayanan-publik/pengantar-nikah',
        'public_service_income' => 'pelayanan-publik/penghasilan',
        'public_service_unmarried' => 'pelayanan-publik/belum-menikah',
        'public_service_death_cert' => 'pelayanan-publik/keterangan-kematian',
        'public_service_loss' => 'pelayanan-publik/kehilangan',
        'public_service_land' => 'pelayanan-publik/tanah',
        'public_service_skck' => 'pelayanan-publik/skck',
        'public_service_movement_req' => 'pelayanan-publik/pindah-domisili',
        'public_service_stmt_domicile' => 'pelayanan-publik/pernyataan-domisili',
        'public_service_stmt_unmarried' => 'pelayanan-publik/pernyataan-belum-menikah',
        'public_service_stmt_poor' => 'pelayanan-publik/pernyataan-tidak-mampu',
        'public_service_stmt_heir' => 'pelayanan-publik/pernyataan-ahli-waris',
        'public_service_stmt_responsible' => 'pelayanan-publik/pernyataan-tanggung-jawab',
        'public_service_stmt_commitment' => 'pelayanan-publik/pernyataan-kesanggupan',
        'public_service_power_att_land' => 'pelayanan-publik/kuasa-jual-tanah',
        'public_service_power_att_heir' => 'pelayanan-publik/kuasa-ahli-waris',
        'public_service_power_att_docs' => 'pelayanan-publik/kuasa-pengambilan-dokumen',
        'public_service_numbers' => 'pelayanan-publik/penomoran',
        'public_service_workflows' => 'pelayanan-publik/alur-surat',
        'public_service_scan' => 'pelayanan-publik/scan-surat',

        // Keuangan Desa
        'finance_budget' => 'keuangan-desa/apbdes',
        'finance_receipts' => 'keuangan-desa/penerimaan',
        'finance_expenses' => 'keuangan-desa/pengeluaran',
        'finance_cash_book' => 'keuangan-desa/buku-kas',
        'finance_reports' => 'keuangan-desa/laporan',
        'finance_assets' => 'keuangan-desa/aset',
        'finance_inventory' => 'keuangan-desa/inventaris',
        'finance_village_land' => 'keuangan-desa/tanah-kas-desa',

        // Pengaduan
        'complaints' => 'pengaduan',
        'complaint_dashboard' => 'pengaduan/dashboard',
        'complaint_list' => 'pengaduan/daftar',
        'complaint_reports' => 'pengaduan/laporan',
        'complaint_settings' => 'pengaduan/pengaturan',

        // Anak Tidak Sekolah
        'ats' => 'anak-tidak-sekolah',

        // Kesehatan Desa (termasuk Penyakit Masyarakat, Puskesmas, Pengukuran, dan Stunting)
        'health' => 'kesehatan',
        'health_overview' => 'kesehatan/ringkasan',
        'health_programs' => 'kesehatan/imunisasi',
        'health_diseases' => 'kesehatan/penyakit',
        'health_puskesmas' => 'kesehatan/puskesmas',
        'health_measurements' => 'kesehatan/pengukuran',
        'health_stunting' => 'kesehatan/stunting',

        // Bantuan Sosial
        'bansos' => 'bantuan-sosial',

        // Portal Warga
        'citizen_services' => 'warga/pelayanan-publik',
        'citizen_land_parcels' => 'warga/pertanahan',
        'citizen_health' => 'warga/kesehatan',
        'citizen_bansos' => 'warga/bantuan-sosial',
        'citizen_social_assistance' => 'warga/bantuan-sosial',
        'citizen_births' => 'warga/surat-kelahiran',
        'citizen_deaths' => 'warga/surat-kematian',
        'citizen_movements' => 'warga/surat-pindah',
        'citizen_sktm' => 'warga/sktm',
        'citizen_domicile' => 'warga/surat-domisili',
        'citizen_ktp_request' => 'warga/surat-pengantar-ktp',
        'citizen_kk_request' => 'warga/surat-pengantar-kk',
        'citizen_business' => 'warga/surat-keterangan-usaha',
        'citizen_heir' => 'warga/surat-ahli-waris',
        'citizen_marriage_intro' => 'warga/surat-pengantar-nikah',
        'citizen_income' => 'warga/surat-penghasilan',
        'citizen_unmarried' => 'warga/surat-belum-menikah',
        'citizen_death_cert' => 'warga/surat-keterangan-kematian',
        'citizen_loss' => 'warga/surat-kehilangan',
        'citizen_land' => 'warga/surat-tanah',
        'citizen_skck' => 'warga/surat-skck',
        'citizen_movement_req' => 'warga/surat-pindah-domisili',
        'citizen_stmt_domicile' => 'warga/pernyataan-domisili',
        'citizen_stmt_unmarried' => 'warga/pernyataan-belum-menikah',
        'citizen_stmt_poor' => 'warga/pernyataan-tidak-mampu',
        'citizen_stmt_heir' => 'warga/pernyataan-ahli-waris',
        'citizen_stmt_responsible' => 'warga/pernyataan-tanggung-jawab',
        'citizen_stmt_commitment' => 'warga/pernyataan-kesanggupan',
        'citizen_power_att_land' => 'warga/kuasa-jual-tanah',
        'citizen_power_att_heir' => 'warga/kuasa-ahli-waris',
        'citizen_power_att_docs' => 'warga/kuasa-pengambilan-dokumen',
        'citizen_status' => 'warga/status-pengajuan',
        'citizen_profile' => 'warga/profil',
        'citizen_help' => 'warga/bantuan',
        'citizen_apply' => 'warga/ajukan',
        'citizen_complaints' => 'warga/pengaduan',
        'citizen_complaints_new' => 'warga/pengaduan/baru',
        'citizen_complaints_mine' => 'warga/pengaduan/saya',
        'citizen_registrations' => 'registrasi-masyarakat',

        // Master & Sistem
        'master_provinces' => 'master/provinsi',
        'master_regencies' => 'master/kabupaten',
        'master_districts' => 'master/kecamatan',
        'master_villages' => 'master/desa',
        'master_positions' => 'master/jabatan',
        'master_institutions' => 'master/instansi',
        'master_references' => 'master/referensi',
        'master_gis' => 'master/gis',
        'gis_desa' => 'gis-desa',
        'mapping' => 'pemetaan',
        'map_unified' => 'pemetaan/webgis',
        'map_families' => 'pemetaan/kk',
        'map_health' => 'pemetaan/faskes',
        'map_village_areas' => 'pemetaan/wilayah',
        'map_master' => 'pemetaan/master',
        'master_revenue_types' => 'master/jenis-pungutan',
        'user_accounts' => 'pengguna/akun',
        'user_roles' => 'pengguna/role',
        'user_permissions' => 'pengguna/permission',
        'user_login_audits' => 'pengguna/audit-login',
        'user_activities' => 'pengguna/aktivitas',
        'settings_overview' => 'pengaturan',
        'settings_profile' => 'pengaturan/profil',
        'settings_letters' => 'pengaturan/surat',
        'settings_regional_logos' => 'pengaturan/logo-wilayah',
    ];

    /**
     * Prefix untuk halaman modul dengan banyak sub-halaman.
     *
     * @var array<string, string>
     */
    private const PREFIXES = [
        'bumdes_' => 'bumdes',
        'agriculture_' => 'pertanian',
        'fishery_' => 'perikanan',
        'umkm_' => 'umkm',
        'tourism_' => 'pariwisata',
        'bansos_' => 'bantuan-sosial',
        'ats_' => 'anak-tidak-sekolah',
        'stunting_' => 'stunting',
        'complaint_' => 'pengaduan',
        'citizen_complaints_' => 'warga/pengaduan',
        'administration_' => 'administrasi-desa',
        'population_' => 'kependudukan',
        'public_service_' => 'pelayanan-publik',
        'finance_' => 'keuangan-desa',
        'master_' => 'master',
        'user_' => 'pengguna',
        'settings_' => 'pengaturan',
        'citizen_' => 'warga',
    ];

    /**
     * Sub-halaman yang ditulis dalam bahasa Indonesia untuk modul berprefix.
     *
     * @var array<string, string>
     */
    private const SUFFIXES = [
        'dashboard' => 'dashboard',
        'reports' => 'laporan',
        'audit' => 'audit-trail',
        'profile' => 'profil',
        'assets' => 'aset',
        'cash' => 'kas',
        'inventory' => 'persediaan',
        'parties' => 'mitra',
        'products' => 'produk',
        'purchases' => 'pembelian',
        'sales' => 'penjualan',
        'farmers' => 'petani',
        'groups' => 'kelompok',
        'lands' => 'lahan',
        'seasons' => 'musim-tanam',
        'cultivations' => 'tanam-panen',
        'assistance' => 'bantuan',
        'actors' => 'pelaku',
        'vessels' => 'armada',
        'facilities' => 'unit-budidaya',
        'capture' => 'produksi-tangkap',
        'culture' => 'produksi-budidaya',
        'businesses' => 'usaha',
        'legalities' => 'legalitas',
        'metrics' => 'perkembangan',
        'trainings' => 'pembinaan',
        'destinations' => 'destinasi',
        'attractions' => 'atraksi',
        'visits' => 'kunjungan',
        'programs' => 'program',
        'recipients' => 'penerima',
        'verification' => 'verifikasi',
        'distributions' => 'penyaluran',
        'records' => 'data',
        'schooling' => 'anak-bersekolah',
        'followups' => 'tindak-lanjut',
        'children' => 'anak',
        'pregnancies' => 'ibu-hamil',
        'sessions' => 'posyandu',
        'interventions' => 'intervensi',
        'education' => 'edukasi',
        'risks' => 'risiko',
        'transfers' => 'mutasi',
        'validation' => 'validasi',
        'assignments' => 'penugasan',
        'map' => 'peta',
    ];

    public static function path(string $page): ?string
    {
        if ($page === 'dashboard') {
            return 'dashboard';
        }

        if (isset(self::PATHS[$page])) {
            return self::PATHS[$page];
        }

        if (($prodeskel = ProdeskelSections::find($page)) !== null) {
            return $prodeskel['path'];
        }

        foreach (self::PREFIXES as $prefix => $segment) {
            if (str_starts_with($page, $prefix) && strlen($page) > strlen($prefix)) {
                $suffix = substr($page, strlen($prefix));

                return $segment.'/'.(self::SUFFIXES[$suffix] ?? str_replace('_', '-', $suffix));
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public static function url(string $page, array $query = []): string
    {
        $path = self::path($page);

        if ($path === null) {
            return route('dashboard', $query);
        }

        $url = url($path);

        return $query === [] ? $url : $url.'?'.http_build_query($query);
    }

    /**
     * Daftar seluruh halaman modul yang didaftarkan sebagai route.
     *
     * @return array<string, string> page key => path
     */
    public static function routes(): array
    {
        $pages = array_keys(self::PATHS);

        foreach (['bumdes_' => ['dashboard', 'profile', 'parties', 'products', 'inventory', 'purchases', 'sales', 'cash', 'assets', 'reports', 'audit'],
            'agriculture_' => ['dashboard', 'farmers', 'groups', 'lands', 'seasons', 'cultivations', 'assistance', 'reports'],
            'fishery_' => ['dashboard', 'actors', 'groups', 'vessels', 'facilities', 'capture', 'culture', 'assistance', 'reports'],
            'umkm_' => ['dashboard', 'businesses', 'legalities', 'products', 'metrics', 'trainings', 'reports', 'audit'],
            'tourism_' => ['dashboard', 'destinations', 'attractions', 'visits', 'reports', 'audit'],
            'bansos_' => ['programs', 'recipients', 'verification', 'distributions', 'reports'],
            'ats_' => ['dashboard', 'records', 'schooling', 'followups'],
        ] as $prefix => $suffixes) {
            foreach ($suffixes as $suffix) {
                $pages[] = $prefix.$suffix;
            }
        }

        foreach (array_keys(\App\Livewire\StuntingWorkspace::SECTIONS) as $section) {
            $pages[] = 'stunting_'.$section;
        }

        foreach (ProdeskelSections::keys() as $prodeskelKey) {
            $pages[] = $prodeskelKey;
        }

        $routes = [];
        foreach (array_unique($pages) as $page) {
            if (($path = self::path($page)) !== null) {
                $routes[$page] = $path;
            }
        }

        return $routes;
    }

    /**
     * Cari page key dari path URL (untuk menandai menu aktif).
     */
    public static function pageForPath(string $path): ?string
    {
        $path = trim($path, '/');

        if (in_array($path, ['warga/services', 'warga/status-pengajuan', 'warga/pelayanan-publik'], true)) {
            return 'citizen_services';
        }

        return array_search($path, self::routes(), true) ?: null;
    }
}
