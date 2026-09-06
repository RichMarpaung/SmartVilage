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
            'kasi_pemerintahan' => ['Kasi Pemerintahan', 'Memverifikasi perubahan data penduduk, kartu keluarga, data khusus, dan layanan kependudukan.'],
            'operator_desa' => ['Operator Desa', 'Mencatat data penduduk, KK, kesehatan, layanan, tagihan, pembayaran, dan administrasi harian.'],
            'petugas_loket' => ['Petugas Loket', 'Menerima pengajuan dan melakukan pemeriksaan awal layanan masyarakat.'],
            'operator_pelayanan' => ['Operator Pelayanan', 'Memproses, memperbarui, dan memverifikasi pengajuan pelayanan publik.'],
            'masyarakat' => ['Masyarakat', 'Mengakses portal warga dan membuat pengajuan pelayanan publik.'],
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
            ->whereIn('module', ['master_data', 'masyarakat', 'population', 'pelayanan_publik', 'administrasi_desa', 'keputusan_kepala_desa', 'aparatur_pemerintah_desa', 'keuangan_desa', 'inventaris_desa', 'laporan', 'pengaturan'])
            ->whereNotIn('code', $permissions->keys())
            ->delete();

        $rolePermissionMap = [
            'super_admin' => $permissions->keys()->all(),
            'admin_kabupaten' => [
                'master_data.view', 'population.view',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'inventaris_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'admin_kecamatan' => [
                'master_data.view', 'population.view',
                'dokumen_penduduk.view', 'dokumen_penduduk.download',
                'pelayanan_publik.view', 'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'inventaris_desa.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'pajak_retribusi.view', 'pajak_retribusi.export',
                'laporan.view', 'laporan.export',
            ],
            'kepala_desa' => [
                'master_data.view', 'population.view', 'population.approve',
                'dokumen_penduduk.view', 'dokumen_penduduk.process', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.approve',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view', 'peraturan_desa.view', 'keputusan_kepala_desa.view', 'aparatur_pemerintah_desa.view', 'inventaris_desa.view', 'surat_masuk.view',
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
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_dashboard.view', 'keuangan_desa.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'inventaris_desa.view', 'inventaris_desa.manage',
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
                'inventaris_desa.view', 'inventaris_desa.manage',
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
            'kasi_pemerintahan' => [
                'population.view', 'population.verify',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'laporan.view', 'laporan.export',
            ],
            'operator_desa' => [
                'population.view', 'population.create', 'population.update', 'population.delete',
                'dokumen_penduduk.view', 'dokumen_penduduk.create', 'dokumen_penduduk.process', 'dokumen_penduduk.upload', 'dokumen_penduduk.download',
                'gis_penduduk.view', 'gis_penduduk.manage',
                'pelayanan_publik.view', 'pelayanan_publik.create', 'pelayanan_publik.update',
                'administrasi_desa.view', 'keuangan_desa.view',
                'administrasi_dashboard.view',
                'peraturan_desa.view', 'peraturan_desa.manage',
                'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
                'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
                'inventaris_desa.view', 'inventaris_desa.manage',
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
        ];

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
