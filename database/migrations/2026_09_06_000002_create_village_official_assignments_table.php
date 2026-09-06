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
        Schema::table('positions', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('description')->constrained('positions')->nullOnDelete();
            $table->string('organization_group', 32)->default('VILLAGE_GOVERNMENT')->after('parent_id');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('organization_group');
            $table->boolean('allows_multiple_holders')->default(false)->after('sort_order');
        });

        $positions = [
            ['kepala_desa', 'Kepala Desa', null, 'VILLAGE_GOVERNMENT', 10, false],
            ['sekretaris_desa', 'Sekretaris Desa', 'kepala_desa', 'VILLAGE_GOVERNMENT', 20, false],
            ['kaur_tata_usaha', 'Kaur Tata Usaha dan Umum', 'sekretaris_desa', 'VILLAGE_GOVERNMENT', 30, false],
            ['kaur_keuangan', 'Kaur Keuangan', 'sekretaris_desa', 'VILLAGE_GOVERNMENT', 31, false],
            ['kaur_perencanaan', 'Kaur Perencanaan', 'sekretaris_desa', 'VILLAGE_GOVERNMENT', 32, false],
            ['kasi_pemerintahan', 'Kasi Pemerintahan', 'kepala_desa', 'VILLAGE_GOVERNMENT', 40, false],
            ['kasi_kesejahteraan', 'Kasi Kesejahteraan', 'kepala_desa', 'VILLAGE_GOVERNMENT', 41, false],
            ['kasi_pelayanan', 'Kasi Pelayanan', 'kepala_desa', 'VILLAGE_GOVERNMENT', 42, false],
            ['kepala_dusun', 'Kepala Dusun', 'kepala_desa', 'VILLAGE_GOVERNMENT', 50, true],
            ['ketua_bpd', 'Ketua BPD', null, 'BPD', 60, false],
            ['wakil_ketua_bpd', 'Wakil Ketua BPD', 'ketua_bpd', 'BPD', 61, false],
            ['sekretaris_bpd', 'Sekretaris BPD', 'ketua_bpd', 'BPD', 62, false],
            ['anggota_bpd', 'Anggota BPD', 'ketua_bpd', 'BPD', 63, true],
            ['operator_desa', 'Operator Desa', null, 'OPERATIONAL', 90, false],
        ];

        foreach ($positions as [$code, $name, $parentCode, $group, $sortOrder, $multiple]) {
            DB::table('positions')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('positions')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name,
                'organization_group' => $group,
                'sort_order' => $sortOrder,
                'allows_multiple_holders' => $multiple,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => DB::table('positions')->where('code', $code)->value('created_at') ?: now(),
            ]);
        }

        foreach ($positions as [$code, , $parentCode]) {
            DB::table('positions')->where('code', $code)->update([
                'parent_id' => $parentCode ? DB::table('positions')->where('code', $parentCode)->value('id') : null,
            ]);
        }

        Schema::create('village_official_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_type', 16)->default('RESIDENT');
            $table->string('official_name');
            $table->string('position_name');
            $table->string('niap', 80)->nullable();
            $table->string('nip', 32)->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion', 64)->nullable();
            $table->string('rank_grade', 32)->nullable();
            $table->string('last_education', 120)->nullable();
            $table->string('appointment_type', 16)->default('DEFINITIVE');
            $table->string('appointment_decision_number', 120);
            $table->date('appointment_decision_date');
            $table->date('started_at');
            $table->string('dismissal_decision_number', 120)->nullable();
            $table->date('dismissal_decision_date')->nullable();
            $table->date('ended_at')->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->text('external_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'status']);
            $table->index(['village_id', 'position_id', 'started_at'], 'village_official_position_start_index');
        });

        $definitions = PermissionCatalog::definitions()->only([
            'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
        ]);

        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $roles = $code === 'aparatur_pemerintah_desa.view'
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
        $permissionIds = DB::table('permissions')->where('module', 'aparatur_pemerintah_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('village_official_assignments');
        Schema::table('positions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['organization_group', 'sort_order', 'allows_multiple_holders']);
        });
    }
};
