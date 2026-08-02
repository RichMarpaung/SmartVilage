<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin' => 'Super Admin',
            'admin_kabupaten' => 'Admin Kabupaten',
            'admin_kecamatan' => 'Admin Kecamatan',
            'kepala_desa' => 'Kepala Desa',
            'sekretaris_desa' => 'Sekretaris Desa',
            'kaur_tata_usaha' => 'Kaur Tata Usaha',
            'kasi_pemerintahan' => 'Kasi Pemerintahan',
            'operator_desa' => 'Operator Desa',
            'petugas_loket' => 'Petugas Loket',
            'operator_pelayanan' => 'Operator Pelayanan',
            'masyarakat' => 'Masyarakat',
        ];

        $roleModels = collect($roles)->mapWithKeys(fn ($name, $code) => [
            $code => Role::updateOrCreate(
                ['code' => $code],
                ['uid' => $this->uidFor(Role::class, 'code', $code), 'name' => $name, 'description' => $name, 'is_system' => true],
            ),
        ]);

        $modules = [
            'master_data' => 'Master Data',
            'masyarakat' => 'Masyarakat',
            'population' => 'Kependudukan',
            'pelayanan_publik' => 'Pelayanan Publik',
            'administrasi_desa' => 'Administrasi Desa',
            'laporan' => 'Laporan',
            'pengaturan' => 'Pengaturan',
        ];
        $actions = ['view', 'create', 'update', 'delete', 'approve', 'verify', 'export', 'manage'];

        $permissions = collect();
        foreach ($modules as $module => $moduleName) {
            foreach ($actions as $action) {
                $code = "{$module}.{$action}";
                $permissions->put($code, Permission::updateOrCreate(
                    ['code' => $code],
                    [
                        'uid' => $this->uidFor(Permission::class, 'code', $code),
                        'name' => "{$moduleName} ".str($action)->headline(),
                        'module' => $module,
                        'action' => $action,
                    ],
                ));
            }
        }

        $administrationPermissions = [
            'administrasi_dashboard' => ['Dashboard Administrasi', ['view']],
            'surat_masuk' => ['Surat Masuk', ['view', 'create', 'update', 'register', 'archive']],
            'disposisi' => ['Disposisi', ['view', 'create', 'forward', 'complete']],
            'surat_keluar' => ['Surat Keluar', ['view', 'create', 'update', 'precheck', 'review', 'approve', 'sign', 'number', 'distribute', 'archive']],
            'arsip_digital' => ['Arsip Digital', ['view', 'upload', 'manage', 'download', 'retention_review']],
            'agenda_desa' => ['Agenda Desa', ['view', 'manage']],
            'pengumuman' => ['Pengumuman', ['view', 'create', 'review', 'publish']],
            'laporan_administrasi' => ['Laporan Administrasi', ['view', 'export']],
            'audit_administrasi' => ['Audit Administrasi', ['view']],
            'pengaturan_administrasi' => ['Pengaturan Administrasi', ['manage']],
        ];

        foreach ($administrationPermissions as $module => [$moduleName, $moduleActions]) {
            foreach ($moduleActions as $action) {
                $code = "{$module}.{$action}";
                $permissions->put($code, Permission::updateOrCreate(
                    ['code' => $code],
                    [
                        'uid' => $this->uidFor(Permission::class, 'code', $code),
                        'name' => "{$moduleName} ".str($action)->headline(),
                        'module' => $module,
                        'action' => $action,
                    ],
                ));
            }
        }

        $rolePermissionMap = [
            'super_admin' => $permissions->keys()->all(),
            'admin_kabupaten' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'administrasi_desa.view',
                'administrasi_dashboard.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'laporan.view', 'laporan.export',
            ],
            'admin_kecamatan' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'administrasi_desa.view',
                'administrasi_dashboard.view', 'laporan_administrasi.view',
                'laporan_administrasi.export', 'audit_administrasi.view',
                'laporan.view', 'laporan.export',
            ],
            'kepala_desa' => [
                'master_data.view', 'masyarakat.view', 'population.view', 'population.approve',
                'pelayanan_publik.view', 'pelayanan_publik.approve',
                'administrasi_desa.view', 'administrasi_desa.approve',
                'administrasi_dashboard.view', 'surat_masuk.view',
                'disposisi.view', 'disposisi.create', 'disposisi.forward', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.approve', 'surat_keluar.sign',
                'arsip_digital.view', 'arsip_digital.download', 'agenda_desa.view',
                'pengumuman.view', 'pengumuman.publish',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view', 'pengaturan_administrasi.manage',
                'laporan.view', 'laporan.export',
            ],
            'sekretaris_desa' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_desa.create',
                'administrasi_desa.update', 'administrasi_dashboard.view',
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
                'laporan.view', 'laporan.export',
            ],
            'kaur_tata_usaha' => [
                'master_data.view', 'masyarakat.view',
                'administrasi_desa.view', 'administrasi_desa.create',
                'administrasi_desa.update', 'administrasi_dashboard.view',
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
            ],
            'kasi_pemerintahan' => [
                'masyarakat.view', 'masyarakat.verify',
                'population.view', 'population.verify',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'laporan.view', 'laporan.export',
            ],
            'operator_desa' => [
                'masyarakat.view', 'masyarakat.create', 'masyarakat.update',
                'population.view', 'population.create', 'population.update', 'population.delete',
                'pelayanan_publik.view', 'pelayanan_publik.create', 'pelayanan_publik.update',
                'administrasi_desa.view', 'administrasi_desa.create',
                'administrasi_dashboard.view',
                'surat_masuk.view', 'surat_masuk.create', 'surat_masuk.update', 'surat_masuk.register',
                'disposisi.view', 'disposisi.complete',
                'surat_keluar.view', 'surat_keluar.create', 'surat_keluar.update', 'surat_keluar.distribute',
                'arsip_digital.view', 'arsip_digital.upload', 'arsip_digital.download',
                'agenda_desa.view', 'agenda_desa.manage',
                'pengumuman.view', 'pengumuman.create',
                'laporan_administrasi.view', 'laporan_administrasi.export',
                'audit_administrasi.view',
                'laporan.view', 'laporan.export',
            ],
            'petugas_loket' => [
                'masyarakat.view', 'pelayanan_publik.view',
                'pelayanan_publik.create', 'pelayanan_publik.verify',
            ],
            'operator_pelayanan' => [
                'pelayanan_publik.view', 'pelayanan_publik.create',
                'pelayanan_publik.update', 'pelayanan_publik.verify',
            ],
            'masyarakat' => [
                'pelayanan_publik.view', 'pelayanan_publik.create',
                'masyarakat.view',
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
