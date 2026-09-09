<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleId = DB::table('roles')->where('code', 'kasi_pemerintahan')->value('id');
        $permissionIds = DB::table('permissions')->whereIn('code', ['gis_wilayah.view', 'gis_wilayah.manage'])->pluck('id');

        if ($roleId) {
            DB::table('permission_role')
                ->where('role_id', $roleId)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('code', 'kasi_pemerintahan')->value('id');

        if (! $roleId) {
            return;
        }

        DB::table('permissions')->whereIn('code', ['gis_wilayah.view', 'gis_wilayah.manage'])->pluck('id')->each(
            fn (int $permissionId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]),
        );
    }
};
