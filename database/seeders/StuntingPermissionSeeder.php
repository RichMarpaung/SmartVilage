<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StuntingPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = PermissionCatalog::definitions()->where('module', 'stunting')
            ->mapWithKeys(fn (array $d) => [$d['action'] => Permission::firstOrCreate(['code' => $d['code']], $d)->id]);
        $clinical = ['view', 'individual', 'register', 'input', 'submit', 'validate', 'correct', 'intervene', 'schedule', 'educate', 'publish', 'export', 'map_individual', 'transfer'];
        $roles = [
            'super_admin' => ['Super Admin', ['view', 'individual', 'register', 'assign', 'audit', 'export', 'finalize', 'map_individual']],
            'operator_desa' => ['Operator Desa', ['view', 'individual', 'register', 'input', 'submit', 'schedule', 'intervene', 'educate', 'export', 'assign', 'map_individual']],
            'kepala_desa' => ['Kepala Desa', ['view', 'approve', 'export', 'finalize', 'assign']],
            'admin_kecamatan' => ['Admin Kecamatan', ['view', 'export']],
            'admin_kabupaten' => ['Admin Kabupaten', ['view', 'export']],
            'kader_posyandu' => ['Kader Posyandu', ['view', 'individual', 'register', 'input', 'submit', 'correct', 'schedule', 'educate']],
            'bidan' => ['Bidan', $clinical],
            'petugas_gizi' => ['Petugas Gizi', $clinical],
            'tpps_desa' => ['TPPS Desa', ['view', 'individual', 'input', 'submit', 'correct', 'validate', 'intervene', 'schedule', 'export', 'finalize', 'audit']],
            'pendamping_keluarga' => ['Pendamping Keluarga', ['view', 'individual', 'input', 'submit', 'schedule']],
            'auditor_stunting' => ['Auditor Stunting', ['view', 'export', 'audit']],
        ];
        foreach ($roles as $code => [$label, $grants]) {
            $role = Role::firstOrNew(['code' => $code]);
            $role->fill([
                'uid' => $role->uid ?: (string) Str::ulid(),
                'name' => $label,
                'description' => $label.' untuk modul stunting.',
                'is_system' => true,
            ]);
            $role->save();
            $role->permissions()->syncWithoutDetaching(collect($grants)->map(fn ($grant) => $permissions[$grant])->all());
        }
    }
}
