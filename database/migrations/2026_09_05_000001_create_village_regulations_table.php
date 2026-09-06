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
        Schema::create('village_regulations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('regulation_type', 40);
            $table->string('regulation_number', 120);
            $table->date('stipulated_at');
            $table->string('title');
            $table->text('summary');
            $table->date('agreement_at')->nullable();
            $table->string('reported_number', 120)->nullable();
            $table->date('reported_at')->nullable();
            $table->string('village_gazette_number', 120)->nullable();
            $table->date('village_gazette_promulgated_at')->nullable();
            $table->string('village_news_number', 120)->nullable();
            $table->date('village_news_promulgated_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'stipulated_at']);
            $table->index(['village_id', 'regulation_type']);
            $table->unique(
                ['village_id', 'regulation_type', 'regulation_number', 'stipulated_at'],
                'village_regulation_register_unique',
            );
        });

        $definitions = PermissionCatalog::definitions()->only([
            'peraturan_desa.view', 'peraturan_desa.manage',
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

            $roles = $code === 'peraturan_desa.view'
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
        $permissionIds = DB::table('permissions')->where('module', 'peraturan_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('village_regulations');
    }
};
