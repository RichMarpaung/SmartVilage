<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'ketua_rt' => ['Ketua RT', 'Akses operasional terbatas pada wilayah RT yang dipimpin.'],
            'ketua_rw' => ['Ketua RW', 'Akses operasional terbatas pada wilayah RW yang dipimpin.'],
        ] as $code => [$name, $description]) {
            DB::table('roles')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('roles')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name, 'description' => $description, 'is_system' => true,
                'created_at' => DB::table('roles')->where('code', $code)->value('created_at') ?: now(), 'updated_at' => now(),
            ]);
        }

        $definitions = PermissionCatalog::definitions()->only([
            'profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.approve', 'profil_desa.export',
            'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export',
            'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage',
        ]);

        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('permissions')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                ...$definition, 'created_at' => DB::table('permissions')->where('code', $code)->value('created_at') ?: now(), 'updated_at' => now(),
            ]);
        }

        $maps = [
            'super_admin' => array_keys($definitions->all()),
            'admin_kabupaten' => ['profil_desa.view', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'admin_kecamatan' => ['profil_desa.view', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'kepala_desa' => ['profil_desa.view', 'profil_desa.approve', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'lembaga_desa.view'],
            'sekretaris_desa' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'kaur_tata_usaha' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'operator_desa' => ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'],
            'kasi_pemerintahan' => ['profil_desa.view'],
            'ketua_rw' => ['profil_desa.view', 'wilayah_administrasi.view', 'pemerintah_desa.view'],
            'ketua_rt' => ['profil_desa.view', 'wilayah_administrasi.view', 'pemerintah_desa.view'],
        ];
        foreach ($maps as $roleCode => $codes) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            foreach ($codes as $code) {
                $permissionId = DB::table('permissions')->where('code', $code)->value('id');
                if ($roleId && $permissionId) {
                    DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
            }
        }
    }

    public function down(): void
    {
        $codes = ['profil_desa.view', 'profil_desa.manage', 'profil_desa.submit', 'profil_desa.approve', 'profil_desa.export', 'wilayah_administrasi.view', 'wilayah_administrasi.manage', 'wilayah_administrasi.export', 'pemerintah_desa.view', 'pemerintah_desa.manage', 'lembaga_desa.view', 'lembaga_desa.manage'];
        $ids = DB::table('permissions')->whereIn('code', $codes)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        DB::table('roles')->whereIn('code', ['ketua_rt', 'ketua_rw'])->delete();
    }
};
