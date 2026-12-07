<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ComplaintAgencyRoleSeeder extends Seeder
{
    public function run(): void
    {
        $agencyPermissions = Permission::query()
            ->whereIn('code', ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.download'])
            ->pluck('id');

        $operatorPermissions = Permission::query()
            ->whereIn('code', ['pengaduan.view', 'pengaduan.assign', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.download'])
            ->pluck('id');

        $staffRole = Role::query()->updateOrCreate(
            ['code' => 'petugas_dinas'],
            [
                'uid' => Role::query()->where('code', 'petugas_dinas')->value('uid') ?? (string) Str::ulid(),
                'name' => 'Petugas Dinas',
                'description' => 'Menangani dan menindaklanjuti pengaduan sesuai bidang pada instansinya dalam cakupan kabupaten.',
                'is_system' => true,
            ],
        );
        $staffRole->permissions()->syncWithoutDetaching($agencyPermissions);

        $operatorRole = Role::query()->updateOrCreate(
            ['code' => 'operator_dinas'],
            [
                'uid' => Role::query()->where('code', 'operator_dinas')->value('uid') ?? (string) Str::ulid(),
                'name' => 'Operator Dinas',
                'description' => 'Titik masuk utama pengaduan pada OPD/Dinas tingkat kabupaten untuk memilah dan mendisposisikan tugas ke bidang terkait.',
                'is_system' => true,
            ],
        );
        $operatorRole->permissions()->syncWithoutDetaching($operatorPermissions);
    }
}
