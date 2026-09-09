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
        Schema::create('village_land_parcels', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('owner_type', 32);
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->string('owner_name');
            $table->string('external_owner_reason')->nullable();
            $table->decimal('total_area_sqm', 15, 2);
            $table->text('mutation_notes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'owner_name']);
        });

        Schema::create('village_land_right_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_land_parcel_id')->constrained()->cascadeOnDelete();
            $table->string('right_type', 24);
            $table->decimal('area_sqm', 15, 2);
            $table->timestamps();
            $table->unique(['village_land_parcel_id', 'right_type'], 'village_land_right_unique');
        });

        Schema::create('village_land_use_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_land_parcel_id')->constrained()->cascadeOnDelete();
            $table->string('use_type', 32);
            $table->decimal('area_sqm', 15, 2);
            $table->timestamps();
            $table->unique(['village_land_parcel_id', 'use_type'], 'village_land_use_unique');
        });

        Schema::table('village_cash_lands', function (Blueprint $table) {
            $table->foreignId('village_land_parcel_id')->nullable()->after('village_id')->constrained()->nullOnDelete();
            $table->string('land_right_type', 24)->nullable()->after('land_class');
            $table->unique('village_land_parcel_id');
        });

        DB::table('village_cash_lands')->orderBy('id')->each(function (object $land): void {
            $villageName = DB::table('villages')->where('id', $land->village_id)->value('name');
            $parcelId = DB::table('village_land_parcels')->insertGetId([
                'uid' => (string) Str::ulid(), 'village_id' => $land->village_id,
                'owner_type' => 'VILLAGE_GOVERNMENT', 'owner_name' => 'Pemerintah Desa '.$villageName,
                'total_area_sqm' => $land->area_sqm, 'mutation_notes' => $land->mutation_notes,
                'notes' => $land->notes, 'created_by' => $land->created_by, 'updated_by' => $land->updated_by,
                'created_at' => $land->created_at, 'updated_at' => $land->updated_at,
            ]);
            DB::table('village_cash_lands')->where('id', $land->id)->update(['village_land_parcel_id' => $parcelId]);
            $uses = [
                'RICE_FIELD' => $land->rice_field_sqm, 'DRY_FIELD' => $land->dry_field_sqm,
                'PLANTATION' => $land->garden_sqm, 'LIVESTOCK_FISHERY' => $land->pond_sqm,
                'OTHER' => $land->dry_land_sqm,
            ];
            foreach ($uses as $type => $area) {
                if ((float) $area > 0) {
                    DB::table('village_land_use_allocations')->insert(['village_land_parcel_id' => $parcelId, 'use_type' => $type, 'area_sqm' => $area, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });

        foreach (PermissionCatalog::definitions()->only(['tanah_di_desa.view', 'tanah_di_desa.manage']) as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId(['uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()]);
            $roles = $code === 'tanah_di_desa.view'
                ? ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa']
                : ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'];
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(fn (int $roleId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]));
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'tanah_di_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::table('village_cash_lands', function (Blueprint $table) {
            $table->dropUnique(['village_land_parcel_id']);
            $table->dropConstrainedForeignId('village_land_parcel_id');
            $table->dropColumn('land_right_type');
        });
        Schema::dropIfExists('village_land_use_allocations');
        Schema::dropIfExists('village_land_right_allocations');
        Schema::dropIfExists('village_land_parcels');
    }
};
