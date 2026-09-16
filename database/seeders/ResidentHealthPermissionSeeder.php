<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

class ResidentHealthPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = PermissionCatalog::definitions()
            ->filter(fn (array $definition) => $definition['module'] === 'kesehatan_penduduk')
            ->map(fn (array $definition) => Permission::firstOrCreate(['code' => $definition['code']], $definition));

        // Add only the new permissions. Preserve all existing role customization.
        Role::whereIn('code', ['super_admin', 'operator_desa'])->each(
            fn (Role $role) => $role->permissions()->syncWithoutDetaching($permissions->pluck('id')->all()),
        );
    }
}
