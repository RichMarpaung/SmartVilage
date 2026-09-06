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
        Schema::create('village_head_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('decision_number', 120);
            $table->date('decision_at');
            $table->string('title');
            $table->text('summary');
            $table->string('reported_number', 120)->nullable();
            $table->date('reported_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'decision_at']);
            $table->unique(['village_id', 'decision_number', 'decision_at'], 'village_head_decision_register_unique');
        });

        $definitions = PermissionCatalog::definitions()->only([
            'keputusan_kepala_desa.view', 'keputusan_kepala_desa.manage',
        ]);

        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(),
                    ...$definition,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $roles = $code === 'keputusan_kepala_desa.view'
                ? ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa']
                : ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'];

            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(
                fn (int $roleId) => DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]),
            );
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'keputusan_kepala_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('village_head_decisions');
    }
};
