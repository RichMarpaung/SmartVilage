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
        Schema::create('village_cash_lands', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('origin_type', 32);
            $table->string('origin_detail')->nullable();
            $table->string('document_type', 24);
            $table->string('document_number', 120);
            $table->decimal('area_sqm', 15, 2);
            $table->string('land_class', 40)->nullable();
            $table->decimal('village_purchase_sqm', 15, 2)->default(0);
            $table->decimal('government_aid_sqm', 15, 2)->default(0);
            $table->decimal('province_aid_sqm', 15, 2)->default(0);
            $table->decimal('regency_aid_sqm', 15, 2)->default(0);
            $table->decimal('other_acquisition_sqm', 15, 2)->default(0);
            $table->date('acquired_at');
            $table->decimal('rice_field_sqm', 15, 2)->default(0);
            $table->decimal('dry_field_sqm', 15, 2)->default(0);
            $table->decimal('garden_sqm', 15, 2)->default(0);
            $table->decimal('pond_sqm', 15, 2)->default(0);
            $table->decimal('dry_land_sqm', 15, 2)->default(0);
            $table->decimal('boundary_marked_sqm', 15, 2)->default(0);
            $table->decimal('boundary_unmarked_sqm', 15, 2)->default(0);
            $table->decimal('name_board_present_sqm', 15, 2)->default(0);
            $table->decimal('name_board_absent_sqm', 15, 2)->default(0);
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location_detail')->nullable();
            $table->string('land_use', 40);
            $table->string('land_use_other')->nullable();
            $table->text('mutation_notes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'document_number']);
            $table->index(['village_id', 'hamlet_id']);
        });

        $definitions = PermissionCatalog::definitions()->only(['tanah_kas_desa.view', 'tanah_kas_desa.manage']);
        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $roles = $code === 'tanah_kas_desa.view'
                ? ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa']
                : ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'];
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(
                fn (int $roleId) => DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId, 'role_id' => $roleId,
                ]),
            );
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'tanah_kas_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('village_cash_lands');
    }
};
