<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = PermissionCatalog::definitions();

        foreach (['inventaris_desa.view', 'inventaris_desa.manage'] as $code) {
            DB::table('permissions')->where('code', $code)->update([
                'name' => $definitions->get($code)['name'],
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('code', 'inventaris_desa.view')->update([
            'name' => 'Aset Desa · Lihat',
            'updated_at' => now(),
        ]);
        DB::table('permissions')->where('code', 'inventaris_desa.manage')->update([
            'name' => 'Aset Desa · Kelola',
            'updated_at' => now(),
        ]);
    }
};
