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

        $rolePermissionMap = [
            'super_admin' => $permissions->keys()->all(),
            'admin_kabupaten' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'laporan.view', 'laporan.export',
            ],
            'admin_kecamatan' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'laporan.view', 'laporan.export',
            ],
            'kepala_desa' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'pelayanan_publik.approve',
                'administrasi_desa.view', 'administrasi_desa.approve',
                'laporan.view', 'laporan.export',
            ],
            'sekretaris_desa' => [
                'master_data.view', 'masyarakat.view', 'population.view',
                'pelayanan_publik.view', 'pelayanan_publik.verify',
                'administrasi_desa.view', 'administrasi_desa.create',
                'administrasi_desa.update', 'laporan.view',
            ],
            'kaur_tata_usaha' => [
                'master_data.view', 'masyarakat.view',
                'administrasi_desa.view', 'administrasi_desa.create',
                'administrasi_desa.update', 'laporan.view',
            ],
            'kasi_pemerintahan' => [
                'masyarakat.view', 'masyarakat.verify',
                'population.view', 'population.verify',
                'pelayanan_publik.view', 'laporan.view',
            ],
            'operator_desa' => [
                'masyarakat.view', 'masyarakat.create', 'masyarakat.update',
                'population.view', 'population.create', 'population.update', 'population.delete',
                'administrasi_desa.view', 'administrasi_desa.create',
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
