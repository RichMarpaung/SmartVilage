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
            'kaur_perencanaan' => ['Kaur Perencanaan', 'Mengkoordinasikan urusan perencanaan desa, data spasial/GIS wilayah, inventaris, dan administrasi pembangunan.'],
            'kasi_pemerintahan' => ['Kasi Pemerintahan', 'Memverifikasi perubahan data penduduk, kartu keluarga, data khusus, dan layanan kependudukan.'],
            'kasi_kesejahteraan' => ['Kasi Kesejahteraan', 'Melaksanakan pembangunan sarana prasarana desa, kesehatan, pendidikan, dan pendataan sosial budaya.'],
            'kasi_pelayanan' => ['Kasi Pelayanan', 'Melaksanakan penyuluhan, pelayanan kependudukan, permohonan surat keterangan, dan pencatatan sipil.'],
            'kepala_dusun' => ['Kepala Dusun', 'Membantu Kepala Desa dalam pelaksanaan tugas di wilayah dusun: ketentraman, pendataan, dan peta wilayah dusun.'],
            'inspektorat' => ['Inspektorat Kabupaten', 'Melakukan pengawasan, pemeriksaan, dan audit kepatuhan administrasi dan keuangan desa se-kabupaten.'],
            'operator_desa' => ['Operator Desa', 'Mencatat data penduduk, KK, kesehatan, layanan, tagihan, pembayaran, dan administrasi harian.'],
            'petugas_survei_persil' => ['Petugas Survei Persil', 'Melaksanakan pendataan dan pengukuran persil berdasarkan penugasan aktif.'],
            'auditor_persil' => ['Auditor Persil', 'Membaca data dan histori Persil tanpa kewenangan perubahan.'],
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
            'petugas_pendataan_pajak' => ['Petugas Pendataan Pajak', 'Melakukan pendataan dan survei objek pajak internal sesuai penugasan aktif.'],
            'auditor_pajak' => ['Auditor Pajak', 'Membaca data dan audit Pajak Desa sesuai cakupan tanpa mengubah data.'],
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
                'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view', 'agenda_desa.view', 'agenda_desa.manage_regency',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'admin_kecamatan' => [
                'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view', 'agenda_desa.view', 'agenda_desa.manage_district',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'kepala_desa' => [
                'population.view', 'population.approve',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.process', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.approve',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.view_identity', 'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view', 'surat_masuk.view',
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
                'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.finalize', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_dashboard.view', 'keuangan_desa.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.manage',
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
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_dashboard.view', 'keuangan_desa.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.manage',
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
            'kaur_perencanaan' => [
                'population.view',
                'administrasi_desa.view', 'administrasi_dashboard.view',
                'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view',
                'tanah_di_desa.view', 'tanah_di_desa.view_identity',
                'gis_wilayah.view', 'gis_wilayah.manage',
                'inventaris_desa.view', 'tanah_kas_desa.view',
                'surat_masuk.view', 'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'laporan.view', 'laporan.export',
            ],
            'kasi_pemerintahan' => [
                'population.view', 'population.verify',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view',
                'surat_masuk.view', 'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
                'laporan.view', 'laporan.export',
            ],
            'kasi_kesejahteraan' => [
                'population.view',
                'kesehatan_penduduk.view', 'kesehatan_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view',
                'aparatur_pemerintah_desa.view', 'laporan_administrasi.view', 'laporan.view',
                'surat_masuk.view', 'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
            ],
            'kasi_pelayanan' => [
                'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'pelayanan_publik.create', 'pelayanan_publik.update', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'laporan.view',
                'surat_masuk.view', 'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update',
            ],
            'kepala_dusun' => [
                'population.view',
                'administrasi_penduduk.view',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.create',
                'administrasi_desa.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view',
                'gis_wilayah.view', 'pengumuman.view', 'laporan.view',
            ],
            'inspektorat' => [
                'population.view',
                'administrasi_penduduk.view', 'administrasi_penduduk.export',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view',
                'aparatur_pemerintah_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.view_identity',
                'gis_wilayah.view', 'inventaris_desa.view', 'tanah_kas_desa.view',
                'surat_masuk.view', 'surat_keluar.view',
                'arsip_digital.view', 'arsip_digital.download',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view', 'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'operator_desa' => [
                'population.view', 'population.create', 'population.update', 'population.delete',
                'kesehatan_penduduk.view', 'kesehatan_penduduk.manage',
                'administrasi_penduduk.view', 'administrasi_penduduk.manage', 'administrasi_penduduk.export',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.create', 'pelayanan_publik.update', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.manage',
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
            $rolePermissionMap[$roleCode] = [...$rolePermissionMap[$roleCode], 'bansos.view', 'bansos.download', 'bansos.audit', 'bansos.export'];
        }
        $rolePermissionMap['kepala_desa'] = [...$rolePermissionMap['kepala_desa'], 'bansos.view', 'bansos.download', 'bansos.approve', 'bansos.audit', 'bansos.export'];
        $rolePermissionMap['sekretaris_desa'] = [...$rolePermissionMap['sekretaris_desa'], 'bansos.view', 'bansos.download', 'bansos.verify', 'bansos.audit', 'bansos.export'];
        $rolePermissionMap['kasi_kesejahteraan'] = [...$rolePermissionMap['kasi_kesejahteraan'], 'bansos.view', 'bansos.download', 'bansos.verify', 'bansos.audit', 'bansos.export'];
        $rolePermissionMap['operator_desa'] = [...$rolePermissionMap['operator_desa'], 'bansos.view', 'bansos.download', 'bansos.manage', 'bansos.submit', 'bansos.distribute', 'bansos.export'];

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
        $sectorViewOnly = ['prasarana_sarana.view', 'lembaga_pendidikan.view', 'anak_tidak_sekolah.view', 'politik_adat.view'];
        $sectorManage = [...$sectorViewOnly, 'prasarana_sarana.manage', 'lembaga_pendidikan.manage', 'anak_tidak_sekolah.manage', 'politik_adat.manage'];
        foreach (['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $roleCode) {
            $administrationAccess[$roleCode] = [...$administrationAccess[$roleCode], ...$sectorManage];
        }
        foreach (['admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'kasi_pemerintahan'] as $roleCode) {
            $administrationAccess[$roleCode] = [...$administrationAccess[$roleCode], ...$sectorViewOnly];
        }
        foreach (['kaur_perencanaan', 'kasi_kesejahteraan'] as $roleCode) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...($rolePermissionMap[$roleCode] ?? []), ...$sectorManage]));
        }
        $rolePermissionMap['kasi_pelayanan'] = array_values(array_unique([...($rolePermissionMap['kasi_pelayanan'] ?? []), ...$sectorViewOnly]));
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

        $complaintAccess = [
            'admin_kabupaten' => ['pengaduan.view', 'pengaduan.audit', 'pengaduan.export'],
            'admin_kecamatan' => ['pengaduan.view', 'pengaduan.audit', 'pengaduan.export'],
            'kepala_desa' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.assign', 'pengaduan.close', 'pengaduan.link', 'pengaduan.download', 'pengaduan.audit', 'pengaduan.export'],
            'sekretaris_desa' => collect(PermissionCatalog::modules()['pengaduan']['actions'])->map(fn (string $action) => 'pengaduan.'.$action)->all(),
            'operator_desa' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.assign', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.link', 'pengaduan.download', 'pengaduan.audit', 'pengaduan.export'],
            'petugas_loket' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.download'],
            'operator_pelayanan' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.assign', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.link', 'pengaduan.download'],
            'ketua_rw' => ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.download'],
            'ketua_rt' => ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.download'],
            'masyarakat' => ['pengaduan.view', 'pengaduan.submit', 'pengaduan.download', 'pengaduan.rate'],
        ];
        foreach ($complaintAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...$rolePermissionMap[$roleCode], ...$codes]));
        }

        $taxAccess = [
            'admin_kabupaten' => ['pajak_retribusi.view', 'pajak_retribusi.export', 'pajak_retribusi.audit'],
            'admin_kecamatan' => ['pajak_retribusi.view', 'pajak_retribusi.export', 'pajak_retribusi.audit'],
            'kepala_desa' => ['pajak_retribusi.view', 'pajak_retribusi.view_identity', 'pajak_retribusi.view_map_detail', 'pajak_retribusi.verify', 'pajak_retribusi.download', 'pajak_retribusi.audit', 'pajak_retribusi.export', 'pajak_retribusi.approve_finance_mapping'],
            'sekretaris_desa' => ['pajak_retribusi.view', 'pajak_retribusi.manage', 'pajak_retribusi.payment', 'pajak_retribusi.export', 'pajak_retribusi.view_identity', 'pajak_retribusi.view_map_detail', 'pajak_retribusi.manage_taxpayer', 'pajak_retribusi.manage_object', 'pajak_retribusi.survey', 'pajak_retribusi.verify', 'pajak_retribusi.manage_obligation', 'pajak_retribusi.void_payment', 'pajak_retribusi.download', 'pajak_retribusi.notify', 'pajak_retribusi.audit', 'pajak_retribusi.configure'],
            'kaur_tata_usaha' => ['pajak_retribusi.view', 'pajak_retribusi.manage', 'pajak_retribusi.payment', 'pajak_retribusi.export', 'pajak_retribusi.view_identity', 'pajak_retribusi.view_map_detail', 'pajak_retribusi.manage_taxpayer', 'pajak_retribusi.manage_object', 'pajak_retribusi.survey', 'pajak_retribusi.manage_obligation', 'pajak_retribusi.download', 'pajak_retribusi.notify'],
            'kaur_keuangan' => ['pajak_retribusi.view', 'pajak_retribusi.payment', 'pajak_retribusi.export', 'pajak_retribusi.view_identity', 'pajak_retribusi.void_payment', 'pajak_retribusi.download', 'pajak_retribusi.create_finance_receipt', 'pajak_retribusi.audit'],
            'operator_desa' => ['pajak_retribusi.view', 'pajak_retribusi.manage', 'pajak_retribusi.payment', 'pajak_retribusi.export', 'pajak_retribusi.view_identity', 'pajak_retribusi.view_map_detail', 'pajak_retribusi.manage_taxpayer', 'pajak_retribusi.manage_object', 'pajak_retribusi.survey', 'pajak_retribusi.manage_obligation', 'pajak_retribusi.download', 'pajak_retribusi.notify'],
            'petugas_pendataan_pajak' => ['pajak_retribusi.view', 'pajak_retribusi.view_identity', 'pajak_retribusi.view_map_detail', 'pajak_retribusi.manage_taxpayer', 'pajak_retribusi.manage_object', 'pajak_retribusi.survey', 'pajak_retribusi.download'],
            'auditor_pajak' => ['pajak_retribusi.view', 'pajak_retribusi.audit', 'pajak_retribusi.export'],
        ];
        foreach ($taxAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...($rolePermissionMap[$roleCode] ?? []), ...$codes]));
        }

        $landAccess = [
            'kepala_desa' => ['tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.view_map_detail', 'tanah_di_desa.verify', 'tanah_di_desa.download', 'tanah_di_desa.audit', 'tanah_di_desa.export'],
            'sekretaris_desa' => collect(PermissionCatalog::modules()['tanah_di_desa']['actions'])->map(fn (string $action) => 'tanah_di_desa.'.$action)->all(),
            'kaur_tata_usaha' => ['tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.view_map_detail', 'tanah_di_desa.manage', 'tanah_di_desa.submit', 'tanah_di_desa.assign_survey', 'tanah_di_desa.survey', 'tanah_di_desa.manage_ownership', 'tanah_di_desa.manage_legality', 'tanah_di_desa.download', 'tanah_di_desa.link_asset', 'tanah_di_desa.link_sector', 'tanah_di_desa.manage_dispute', 'tanah_di_desa.export'],
            'operator_desa' => ['tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.view_map_detail', 'tanah_di_desa.manage', 'tanah_di_desa.submit', 'tanah_di_desa.survey', 'tanah_di_desa.manage_ownership', 'tanah_di_desa.manage_legality', 'tanah_di_desa.download', 'tanah_di_desa.link_asset', 'tanah_di_desa.link_sector', 'tanah_di_desa.manage_dispute', 'tanah_di_desa.export'],
            'petugas_survei_persil' => ['administrasi_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.view_identity', 'tanah_di_desa.view_map_detail', 'tanah_di_desa.survey', 'tanah_di_desa.download'],
            'auditor_persil' => ['administrasi_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.audit', 'tanah_di_desa.export'],
            'masyarakat' => ['administrasi_desa.view', 'tanah_di_desa.view'],
        ];
        foreach ($landAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...($rolePermissionMap[$roleCode] ?? []), ...$codes]));
        }

        $jdihAccess = [
            'admin_kabupaten' => ['jdih.view', 'jdih.manage'],
            'admin_kecamatan' => ['jdih.view'],
            'kepala_desa' => ['jdih.view'],
            'sekretaris_desa' => ['jdih.view', 'jdih.manage'],
            'kaur_tata_usaha' => ['jdih.view', 'jdih.manage'],
            'operator_desa' => ['jdih.view', 'jdih.manage'],
        ];
        foreach ($jdihAccess as $roleCode => $codes) {
            $rolePermissionMap[$roleCode] = array_values(array_unique([...($rolePermissionMap[$roleCode] ?? []), ...$codes]));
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
