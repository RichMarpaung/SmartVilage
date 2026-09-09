<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $roleActions = [
            'super_admin' => ['view', 'manage', 'finalize', 'export'],
            'admin_kabupaten' => ['view', 'export'],
            'admin_kecamatan' => ['view', 'export'],
            'kepala_desa' => ['view', 'export'],
            'sekretaris_desa' => ['view', 'manage', 'finalize', 'export'],
            'kasi_pemerintahan' => ['view', 'manage', 'export'],
            'operator_desa' => ['view', 'manage', 'export'],
        ];

        foreach (PermissionCatalog::definitions()->where('module', 'administrasi_penduduk') as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId([
                'uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($roleActions as $roleCode => $actions) {
                if (! in_array($definition['action'], $actions, true)) {
                    continue;
                }
                $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
                if ($roleId) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->where('module', 'administrasi_penduduk')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
