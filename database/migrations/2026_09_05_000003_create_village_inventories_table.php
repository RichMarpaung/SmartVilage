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
        Schema::create('village_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('item_type');
            $table->unsignedInteger('self_funded_qty')->default(0);
            $table->unsignedInteger('government_aid_qty')->default(0);
            $table->unsignedInteger('province_aid_qty')->default(0);
            $table->unsignedInteger('regency_aid_qty')->default(0);
            $table->unsignedInteger('donation_qty')->default(0);
            $table->unsignedInteger('beginning_good_qty')->default(0);
            $table->unsignedInteger('beginning_damaged_qty')->default(0);
            $table->unsignedInteger('disposed_damaged_qty')->default(0);
            $table->unsignedInteger('disposed_sold_qty')->default(0);
            $table->unsignedInteger('disposed_donated_qty')->default(0);
            $table->date('disposed_at')->nullable();
            $table->unsignedInteger('ending_good_qty')->default(0);
            $table->unsignedInteger('ending_damaged_qty')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'item_type']);
        });

        $definitions = PermissionCatalog::definitions()->only(['inventaris_desa.view', 'inventaris_desa.manage']);
        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $roles = $code === 'inventaris_desa.view'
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
        $permissionIds = DB::table('permissions')->where('module', 'inventaris_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('village_inventories');
    }
};
