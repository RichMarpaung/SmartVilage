<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin' => ['Super Admin', 'Mengelola seluruh sistem, wilayah, akun, role, dan hak akses.'],
            'admin_kabupaten' => ['Admin Kabupaten', 'Memantau data, layanan, administrasi, dan laporan dalam cakupan kabupaten.'],
            'admin_kecamatan' => ['Admin Kecamatan', 'Memantau data, layanan, administrasi, dan laporan dalam cakupan kecamatan.'],
            'kepala_desa' => ['Kepala Desa', 'Memberi persetujuan akhir layanan dan memantau administrasi, pajak, retribusi, serta laporan desa.'],
            'sekretaris_desa' => ['Sekretaris Desa', 'Mereview administrasi serta mengelola arsip, agenda, pengumuman, pajak, retribusi, dan laporan desa.'],
            'kaur_tata_usaha' => ['Kaur Tata Usaha', 'Petugas utama surat, disposisi, arsip digital, konfirmasi OCR, retensi, agenda, pajak, retribusi, dan laporan administrasi.'],
            'kaur_keuangan' => ['Kaur Keuangan', 'Mengelola APBDes, transaksi kas, dan laporan keuangan desa.'],
            'kasi_pemerintahan' => ['Kasi Pemerintahan', 'Memverifikasi perubahan data penduduk, kartu keluarga, data khusus, dan layanan kependudukan.'],
            'operator_desa' => ['Operator Desa', 'Mencatat data penduduk, KK, kesehatan, layanan, tagihan, pembayaran, dan administrasi harian.'],
            'petugas_loket' => ['Petugas Loket', 'Menerima pengajuan dan melakukan pemeriksaan awal layanan masyarakat.'],
            'operator_pelayanan' => ['Operator Pelayanan', 'Memproses, memperbarui, dan memverifikasi pengajuan pelayanan publik.'],
            'ketua_rw' => ['Ketua RW', 'Mengakses informasi operasional terbatas pada RW yang dipimpin.'],
            'ketua_rt' => ['Ketua RT', 'Mengakses informasi operasional terbatas pada RT yang dipimpin.'],
            'masyarakat' => ['Masyarakat', 'Mengakses portal warga dan membuat pengajuan pelayanan publik.'],
            'direktur_bumdes' => ['Direktur BUM Desa', 'Mengelola dan menyetujui kegiatan usaha BUM Desa.'],
            'sekretaris_bumdes' => ['Sekretaris BUM Desa', 'Mengelola profil, unit, pengurus, dan administrasi usaha.'],
            'bendahara_bumdes' => ['Bendahara BUM Desa', 'Mengelola kas, transaksi, jurnal, dan laporan BUM Desa.'],
            'manajer_unit_bumdes' => ['Manajer Unit BUM Desa', 'Mengelola produk, persediaan, pembelian, dan penjualan unit usaha.'],
            'kasir_bumdes' => ['Kasir BUM Desa', 'Mencatat penjualan dan penerimaan pembayaran.'],
            'pengawas_bumdes' => ['Pengawas BUM Desa', 'Memantau laporan dan audit BUM Desa.'],
            'penyuluh_pertanian' => ['Penyuluh Pertanian Lapangan', 'Mengelola data teknis pertanian dan memverifikasi pengajuan bantuan.'],
            'ketua_kelompok_tani' => ['Ketua Kelompok Tani', 'Melihat data kelompok dan mengajukan bantuan pertanian.'],
            'penyuluh_perikanan' => ['Penyuluh Perikanan', 'Mengelola dan memverifikasi data teknis perikanan.'],
            'ketua_kelompok_nelayan' => ['Ketua Kelompok Nelayan', 'Mengelola data kelompok nelayan yang dipimpin.'],
            'ketua_pokdakan' => ['Ketua Pokdakan', 'Mengelola data kelompok pembudidaya yang dipimpin.'],
            'nelayan' => ['Nelayan', 'Melihat dan mengajukan data perikanan milik sendiri.'],
            'pembudidaya_ikan' => ['Pembudidaya Ikan', 'Melihat dan mengajukan data budidaya milik sendiri.'],
            'auditor_perikanan' => ['Auditor Perikanan', 'Membaca dan mengekspor data perikanan sesuai cakupan.'],
            'pendamping_umkm' => ['Pendamping UMKM', 'Mendampingi, memverifikasi, dan memantau perkembangan UMKM.'],
            'pelaku_umkm' => ['Pelaku UMKM', 'Mengelola dan mengajukan data usaha milik sendiri.'],
            'dinas_umkm' => ['Dinas Koperasi dan UMKM', 'Memantau data UMKM sesuai cakupan kabupaten.'],
            'auditor_umkm' => ['Auditor UMKM', 'Membaca laporan dan audit UMKM sesuai cakupan.'],
        ];

        $roleModels = collect($roles)->mapWithKeys(fn ($role, $code) => [
            $code => Role::updateOrCreate(
                ['code' => $code],
                ['uid' => $this->uidFor(Role::class, 'code', $code), 'name' => $role[0], 'description' => $role[1], 'is_system' => true],
            ),
        ]);

        $permissions = collect();
        foreach (PermissionCatalog::definitions() as $code => $definition) {
            $permissions->put($code, Permission::updateOrCreate(
                ['code' => $code],
                ['uid' => $this->uidFor(Permission::class, 'code', $code), ...$definition],
            ));
        }

        Permission::query()
            ->whereIn('module', ['master_data', 'masyarakat', 'population', 'administrasi_penduduk', 'pelayanan_publik', 'administrasi_desa', 'keputusan_kepala_desa', 'aparatur_pemerintah_desa', 'tanah_di_desa', 'buku_agenda', 'buku_ekspedisi', 'buku_lembaran_berita', 'gis_wilayah', 'keuangan_desa', 'apbdes', 'pendapatan_keuangan', 'pengeluaran_keuangan', 'kas_desa', 'laporan_keuangan', 'inventaris_desa', 'aset_desa', 'tanah_kas_desa', 'laporan', 'pengaturan'])
            ->whereNotIn('code', $permissions->keys())
            ->delete();

        $rolePermissionMap = [
            // Stunting grants are deliberately assigned by its additive seeder;
            // technical administration is not clinical validation authority.
            'super_admin' => $permissions->keys()->reject(fn (string $code) => str_starts_with($code, 'stunting.'))->all(),
            'admin_kabupaten' => [
                'master_data.view', 'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view', 'agenda_desa.view', 'agenda_desa.manage_regency',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'admin_kecamatan' => [
                'master_data.view', 'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view', 'agenda_desa.view', 'agenda_desa.manage_district',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'kepala_desa' => [
                'master_data.view', 'population.view', 'population.approve',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.process', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.approve',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'surat_masuk.view',
                'disposisi.view', 'disposisi.create', 'disposisi.forward', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.approve', 'surat_keluar.sign',
                'arsip_digital.view', 'arsip_digital.download', 'agenda_desa.view',
                'pengumuman.view', 'pengumuman.publish',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view', 'pengaturan_administrasi.manage',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'sekretaris_desa' => [
                'master_data.view', 'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.finalize', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_dashboard.view', 'keuangan_desa.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.manage',
                'gis_wilayah.view', 'gis_wilayah.manage',
                'inventaris_desa.view', 'inventaris_desa.manage',
                'tanah_kas_desa.view', 'tanah_kas_desa.manage',
                'surat_masuk.view', 'surat_masuk.create', 'surat_masuk.update',
                'surat_masuk.register', 'surat_masuk.archive',
                'disposisi.view', 'disposisi.create', 'disposisi.forward', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
                'surat_keluar.review', 'surat_keluar.distribute',
                'surat_keluar.archive',
                'arsip_digital.view', 'arsip_digital.upload', 'arsip_digital.manage',
                'arsip_digital.download', 'arsip_digital.retention_review',
                'agenda_desa.view', 'agenda_desa.manage',
                'pengumuman.view', 'pengumuman.create', 'pengumuman.review', 'pengumuman.publish',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view', 'pengaturan_administrasi.manage',
                'pajak_retribusi.view', 'pajak_retribusi.manage',
                'pajak_retribusi.payment', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'kaur_tata_usaha' => [
                'master_data.view',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'administrasi_desa.view', 'administrasi_dashboard.view', 'keuangan_desa.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.manage',
                'gis_wilayah.view', 'gis_wilayah.manage',
                'inventaris_desa.view', 'inventaris_desa.manage',
                'tanah_kas_desa.view', 'tanah_kas_desa.manage',
                'surat_masuk.view', 'surat_masuk.create', 'surat_masuk.update',
                'surat_masuk.register', 'surat_masuk.archive',
                'disposisi.view', 'disposisi.forward', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
                'surat_keluar.precheck', 'surat_keluar.number', 'surat_keluar.distribute',
                'surat_keluar.archive',
                'arsip_digital.view', 'arsip_digital.upload', 'arsip_digital.manage',
                'arsip_digital.download', 'arsip_digital.retention_review',
                'agenda_desa.view', 'agenda_desa.manage',
                'pengumuman.view', 'pengumuman.create',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view', 'laporan.view',
                'pajak_retribusi.view', 'pajak_retribusi.manage',
                'pajak_retribusi.payment', 'pajak_retribusi.export',
            ],
            'kaur_keuangan' => [],
            'kasi_pemerintahan' => [
                'population.view', 'population.verify',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'laporan.view', 'laporan.export',
            ],
            'operator_desa' => [
                'population.view', 'population.create', 'population.update', 'population.delete',
                'kesehatan_penduduk.view', 'kesehatan_penduduk.manage',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.create', 'pelayanan_publik.update',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.manage',
                'gis_wilayah.view', 'gis_wilayah.manage',
                'inventaris_desa.view', 'inventaris_desa.manage',
                'tanah_kas_desa.view', 'tanah_kas_desa.manage',
                'surat_masuk.view', 'surat_masuk.create', 'surat_masuk.update', 'surat_masuk.register',
                'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update', 'surat_keluar.distribute',
                'arsip_digital.view', 'arsip_digital.upload', 'arsip_digital.download',
                'agenda_desa.view', 'agenda_desa.manage',
                'pengumuman.view', 'pengumuman.create',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.manage',
                'pajak_retribusi.payment', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'petugas_loket' => [
                'pelayanan_publik.view',
                'pelayanan_publik.create', 'pelayanan_publik.verify',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process',
            ],
            'operator_pelayanan' => [
                'pelayanan_publik.view', 'pelayanan_publik.create',
                'pelayanan_publik.update', 'pelayanan_publik.verify',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
            ],
            'masyarakat' => [
                'pelayanan_publik.view', 'pelayanan_publik.create',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.download',
            ],
            'ketua_rw' => ['administrasi_desa.view', 'profil_desa.view', 'wilayah_administrasi.view', 'pemerintah_desa.view'],
            'ketua_rt' => ['administrasi_desa.view', 'profil_desa.view', 'wilayah_administrasi.view', 'pemerintah_desa.view'],
            'direktur_bumdes' => ['bumdes.view', 'bumdes.manage', 'bumdes.operate', 'bumdes.finance', 'bumdes.approve', 'bumdes.audit', 'bumdes.export'],
            'sekretaris_bumdes' => ['bumdes.view', 'bumdes.manage', 'bumdes.operate'],
            'bendahara_bumdes' => ['bumdes.view', 'bumdes.finance', 'bumdes.audit', 'bumdes.export'],
            'manajer_unit_bumdes' => ['bumdes.view', 'bumdes.operate'],
            'kasir_bumdes' => ['bumdes.view', 'bumdes.operate'],
            'pengawas_bumdes' => ['bumdes.view', 'bumdes.audit', 'bumdes.export'],
            'penyuluh_pertanian' => ['pertanian.view', 'pertanian.manage', 'pertanian.verify', 'pertanian.export'],
            'ketua_kelompok_tani' => ['pertanian.view', 'pertanian.submit'],
            'penyuluh_perikanan' => ['perikanan.view', 'perikanan.manage', 'perikanan.verify', 'perikanan.export'],
            'ketua_kelompok_nelayan' => ['perikanan.view', 'perikanan.manage_group', 'perikanan.submit'],
            'ketua_pokdakan' => ['perikanan.view', 'perikanan.manage_group', 'perikanan.submit'],
            'nelayan' => ['perikanan.view', 'perikanan.submit'],
            'pembudidaya_ikan' => ['perikanan.view', 'perikanan.submit'],
            'auditor_perikanan' => ['perikanan.view', 'perikanan.audit', 'perikanan.export'],
            'pendamping_umkm' => ['umkm.view', 'umkm.manage', 'umkm.verify', 'umkm.export'],
            'pelaku_umkm' => ['umkm.view', 'umkm.manage', 'umkm.submit'],
            'dinas_umkm' => ['umkm.view', 'umkm.audit', 'umkm.export'],
            'auditor_umkm' => ['umkm.view', 'umkm.audit', 'umkm.export'],
        ];

        foreach (['admin_kabupaten', 'admin_kecamatan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'pertanian.view', 'pertanian.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'pertanian.view', 'pertanian.approve', 'pertanian.export'];
        $rolePermissionMap['sekretaris_desa'] = [...$rolePermissionMap['sekretaris_desa'], 'pertanian.view', 'pertanian.verify', 'pertanian.export'];
        $rolePermissionMap['operator_desa'] = [...$rolePermissionMap['operator_desa'], 'pertanian.view', 'pertanian.manage', 'pertanian.submit', 'pertanian.distribute', 'pertanian.export'];

        foreach (['admin_kabupaten', 'admin_kecamatan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'perikanan.view', 'perikanan.audit', 'perikanan.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'perikanan.view', 'perikanan.approve', 'perikanan.export'];
        $rolePermissionMap['sekretaris_desa'] = [...$rolePermissionMap['sekretaris_desa'], 'perikanan.view', 'perikanan.verify', 'perikanan.export'];
        $rolePermissionMap['operator_desa'] = [...$rolePermissionMap['operator_desa'], 'perikanan.view', 'perikanan.manage', 'perikanan.submit', 'perikanan.distribute', 'perikanan.export'];

        foreach (['admin_kabupaten', 'admin_kecamatan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'umkm.view', 'umkm.audit', 'umkm.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'umkm.view', 'umkm.approve', 'umkm.audit', 'umkm.export'];
        $rolePermissionMap['sekretaris_desa'] = [...$rolePermissionMap['sekretaris_desa'], 'umkm.view', 'umkm.verify', 'umkm.audit', 'umkm.export'];
        $rolePermissionMap['operator_desa'] = [...$rolePermissionMap['operator_desa'], 'umkm.view', 'umkm.manage', 'umkm.submit', 'umkm.export'];
        $rolePermissionMap['direktur_bumdes'] = [...$rolePermissionMap['direktur_bumdes'], 'umkm.view', 'umkm.export'];

        foreach (['admin_kabupaten', 'admin_kecamatan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'pariwisata.view', 'pariwisata.audit', 'pariwisata.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'pariwisata.view', 'pariwisata.audit', 'pariwisata.export'];
        $rolePermissionMap['sekretaris_desa'] = [...$rolePermissionMap['sekretaris_desa'], 'pariwisata.view', 'pariwisata.audit', 'pariwisata.export'];
        $rolePermissionMap['operator_desa'] = [...$rolePermissionMap['operator_desa'], 'pariwisata.view', 'pariwisata.manage', 'pariwisata.export'];

        foreach (['admin_kabupaten', 'admin_kecamatan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'bumdes.view', 'bumdes.audit', 'bumdes.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'bumdes.view', 'bumdes.approve', 'bumdes.audit', 'bumdes.export'];
        foreach (['sekretaris_desa', 'kaur_keuangan', 'operator_desa'] as $roleCode) {
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'bumdes.view'];
        }

        $administrationAccess = [
            'super_admin' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.approve', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'admin_kabupaten' => ['profil_desa.view', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'admin_kecamatan' => ['profil_desa.view', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'kepala_desa' => ['profil_desa.view', 'profil_desa.approve', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'sekretaris_desa' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'kaur_tata_usaha' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'operator_desa' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'kasi_pemerintahan' => ['profil_desa.view'],
        ];
        $generalBookAccess = ['buku_agenda.view', 'buku_agenda.export', 'buku_ekspedisi.view', 'buku_ekspedisi.export', 'buku_lembaran_berita.view', 'buku_lembaran_berita.export'];
        foreach (['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $roleCode) {
            $administrationAccess[$roleCode] = [...$administrationAccess[$roleCode], ...$generalBookAccess];
        }
        foreach ($administrationAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...$rolePermissionMap[$roleCode], ...$codes]));
        }

        $financeRead = [
            'keuangan_desa.view', 'apbdes.view', 'apbdes.export',
            'pendapatan_keuangan.view', 'pendapatan_keuangan.export',
            'pengeluaran_keuangan.view', 'pengeluaran_keuangan.export',
            'kas_desa.view', 'kas_desa.export',
            'laporan_keuangan.view', 'laporan_keuangan.export',
        ];
        $financeAccess = [
            'admin_kabupaten' => $financeRead,
            'admin_kecamatan' => $financeRead,
            'kepala_desa' => [...$financeRead, 'apbdes.approve', 'pengeluaran_keuangan.approve'],
            'sekretaris_desa' => $financeRead,
            'kaur_keuangan' => [
                ...$financeRead, 'apbdes.manage', 'apbdes.submit',
                'pendapatan_keuangan.manage', 'pendapatan_keuangan.post',
                'pengeluaran_keuangan.manage', 'pengeluaran_keuangan.post',
                'kas_desa.manage',
            ],
            'operator_desa' => [
                'keuangan_desa.view', 'apbdes.view', 'apbdes.manage',
                'pendapatan_keuangan.view', 'pendapatan_keuangan.manage',
                'pengeluaran_keuangan.view', 'pengeluaran_keuangan.manage',
                'kas_desa.view', 'laporan_keuangan.view',
            ],
        ];
        foreach ($financeAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...$rolePermissionMap[$roleCode], ...$codes]));
        }

        $assetRead = ['keuangan_desa.view', 'aset_desa.view', 'aset_desa.export'];
        foreach (['admin_kabupaten', 'admin_kecamatan', 'kepala_desa'] as $roleCode) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...$rolePermissionMap[$roleCode], ...$assetRead]));
        }
        foreach (['sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'operator_desa'] as $roleCode) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...$rolePermissionMap[$roleCode], ...$assetRead, 'aset_desa.manage']));
        }

        foreach ($rolePermissionMap as $roleCode => $permissionCodes) {
            $roleModels[$roleCode]->permissions()->sync(
                $permissions->only($permissionCodes)->pluck('id')->all(),
            );
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function uidFor(string $model, string $column, string $value): string
    {
        return $model::query()->where($column, $value)->value('uid') ?? (string) Str::ulid();
    }
}
