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
        Schema::table('village_agendas', function (Blueprint $table): void {
            $table->string('agenda_type', 32)->default('OTHER')->after('village_id');
            $table->foreignId('district_id')->nullable()->after('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('regency_id')->nullable()->after('district_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->nullable()->change();
            $table->index(['district_id', 'status', 'starts_at'], 'agenda_district_schedule_index');
            $table->index(['regency_id', 'status', 'starts_at'], 'agenda_regency_schedule_index');
            $table->index(['agenda_type', 'status', 'starts_at'], 'agenda_type_schedule_index');
        });

        Schema::table('user_activity_logs', function (Blueprint $table): void {
            $table->foreignId('district_id')->nullable()->after('village_id')->constrained()->nullOnDelete();
            $table->foreignId('regency_id')->nullable()->after('district_id')->constrained()->nullOnDelete();
            $table->index(['district_id', 'occurred_at'], 'activity_district_time_index');
            $table->index(['regency_id', 'occurred_at'], 'activity_regency_time_index');
        });

        DB::table('village_agendas')->whereNull('agenda_type')->update(['agenda_type' => 'OTHER']);

        $roleMap = [
            'agenda_desa.view' => ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'],
            'agenda_desa.manage_district' => ['super_admin', 'admin_kecamatan'],
            'agenda_desa.manage_regency' => ['super_admin', 'admin_kabupaten'],
        ];
        foreach ($roleMap as $code => $roles) {
            $definition = PermissionCatalog::definitions()->get($code);
            $permissionId = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(
                fn (int $roleId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]),
            );
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->whereIn('code', ['agenda_desa.manage_district', 'agenda_desa.manage_regency'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        Schema::table('user_activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_district_time_index');
            $table->dropIndex('activity_regency_time_index');
            $table->dropConstrainedForeignId('district_id');
            $table->dropConstrainedForeignId('regency_id');
        });

        DB::table('village_agendas')->whereNull('village_id')->delete();

        Schema::table('village_agendas', function (Blueprint $table): void {
            $table->dropIndex('agenda_district_schedule_index');
            $table->dropIndex('agenda_regency_schedule_index');
            $table->dropIndex('agenda_type_schedule_index');
            $table->dropConstrainedForeignId('district_id');
            $table->dropConstrainedForeignId('regency_id');
            $table->dropColumn('agenda_type');
            $table->foreignId('village_id')->nullable(false)->change();
        });
    }
};
