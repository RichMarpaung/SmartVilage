<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $codes = [
            'buku_agenda.view', 'buku_agenda.export',
            'buku_ekspedisi.view', 'buku_ekspedisi.export',
            'buku_lembaran_berita.view', 'buku_lembaran_berita.export',
        ];
        $roles = ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'];

        foreach (PermissionCatalog::definitions()->only($codes) as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(fn (int $roleId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId])
            );
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('module', ['buku_agenda', 'buku_ekspedisi', 'buku_lembaran_berita'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
