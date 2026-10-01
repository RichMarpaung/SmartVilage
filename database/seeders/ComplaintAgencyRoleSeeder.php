<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ComplaintAgencyRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'petugas_dinas'],
            ['name' => 'Petugas Dinas', 'description' => 'Menangani pengaduan yang ditugaskan kepada instansinya dalam cakupan kabupaten.', 'is_system' => true],
        );
        $role->permissions()->syncWithoutDetaching(
            Permission::query()->whereIn('code', ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.download'])->pluck('id'),
        );
    }
}
