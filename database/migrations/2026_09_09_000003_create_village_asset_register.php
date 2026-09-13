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
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('code', 24)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('asset_locations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'is_active', 'name']);
        });

        Schema::create('asset_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_category_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['village_id', 'asset_category_id', 'year'], 'asset_number_sequence_unique');
        });

        Schema::create('village_assets', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('responsible_official_assignment_id')->nullable()->constrained('village_official_assignments')->nullOnDelete();
            $table->foreignId('village_finance_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('inventory_number', 120);
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->date('acquired_at');
            $table->string('acquisition_source', 32);
            $table->string('acquisition_source_detail')->nullable();
            $table->decimal('acquisition_value', 18, 2);
            $table->string('ownership_status', 32)->default('VILLAGE_OWNED');
            $table->string('condition', 24)->default('GOOD');
            $table->string('status', 24)->default('ACTIVE');
            $table->text('specification')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'inventory_number']);
            $table->index(['village_id', 'asset_category_id', 'condition', 'status'], 'asset_register_filter_index');
            $table->index(['village_id', 'asset_location_id']);
        });

        Schema::create('asset_histories', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event', 32);
            $table->json('before_payload')->nullable();
            $table->json('after_payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['village_id', 'village_asset_id']);
        });

        $now = now();
        foreach ([
            ['KIB-A', 'Tanah', 10],
            ['KIB-B', 'Peralatan dan Mesin', 20],
            ['KIB-C', 'Gedung dan Bangunan', 30],
            ['KIB-D', 'Jalan, Irigasi, dan Jaringan', 40],
            ['KIB-E', 'Aset Tetap Lainnya', 50],
            ['KIB-F', 'Konstruksi dalam Pengerjaan', 60],
        ] as [$code, $name, $sort]) {
            DB::table('asset_categories')->insert([
                'uid' => (string) Str::ulid(), 'code' => $code, 'name' => $name,
                'sort_order' => $sort, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (PermissionCatalog::definitions()->only(['aset_desa.view', 'aset_desa.manage', 'aset_desa.export']) as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId([
                'uid' => (string) Str::ulid(), ...$definition, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $roles = $code === 'aset_desa.manage'
                ? ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'operator_desa']
                : ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'operator_desa'];
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(fn (int $roleId) => DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $permissionId, 'role_id' => $roleId,
            ]));
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'aset_desa')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('asset_histories');
        Schema::dropIfExists('village_assets');
        Schema::dropIfExists('asset_number_sequences');
        Schema::dropIfExists('asset_locations');
        Schema::dropIfExists('asset_categories');
    }
};
