<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = PermissionCatalog::definitions();

        foreach (['keuangan_desa.view', 'inventaris_desa.view', 'inventaris_desa.manage'] as $code) {
            $definition = $definitions->get($code);
            $existing = DB::table('permissions')->where('code', $code)->first();

            if ($existing) {
                DB::table('permissions')->where('id', $existing->id)->update([
                    ...$definition,
                    'updated_at' => now(),
                ]);

                continue;
            }

            DB::table('permissions')->insert([
                'uid' => (string) Str::ulid(),
                ...$definition,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $financePermissionId = DB::table('permissions')->where('code', 'keuangan_desa.view')->value('id');
        $inventoryPermissionId = DB::table('permissions')->where('code', 'inventaris_desa.view')->value('id');

        DB::table('permission_role')
            ->where('permission_id', $inventoryPermissionId)
            ->pluck('role_id')
            ->each(fn (int $roleId) => DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $financePermissionId,
                'role_id' => $roleId,
            ]));
    }

    public function down(): void
    {
        $financePermissionId = DB::table('permissions')->where('code', 'keuangan_desa.view')->value('id');

        if ($financePermissionId) {
            DB::table('permission_role')->where('permission_id', $financePermissionId)->delete();
            DB::table('permissions')->where('id', $financePermissionId)->delete();
        }

        DB::table('permissions')->where('code', 'inventaris_desa.view')->update([
            'name' => 'Inventaris & Kekayaan Desa · Lihat',
            'updated_at' => now(),
        ]);
        DB::table('permissions')->where('code', 'inventaris_desa.manage')->update([
            'name' => 'Inventaris & Kekayaan Desa · Kelola',
            'updated_at' => now(),
        ]);
    }
};
