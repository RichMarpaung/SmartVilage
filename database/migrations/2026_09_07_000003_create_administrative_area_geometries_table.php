<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrative_area_geometries', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('area_level', 24);
            $table->json('geojson');
            $table->decimal('center_latitude', 10, 7);
            $table->decimal('center_longitude', 10, 7);
            $table->json('bounds');
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(true);
            $table->string('source', 24)->default('MANUAL');
            $table->text('outside_parent_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'area_level', 'is_current'], 'area_geometry_scope_index');
            $table->unique(['village_id', 'hamlet_id', 'neighborhood_unit_id', 'version'], 'area_geometry_version_unique');
        });

        foreach (PermissionCatalog::definitions()->only(['gis_wilayah.view', 'gis_wilayah.manage']) as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()]);
            $roles = $code === 'gis_wilayah.view'
                ? ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa']
                : ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'];
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(
                fn (int $roleId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]),
            );
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'gis_wilayah')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('administrative_area_geometries');
    }
};
