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
        Schema::create('business_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('business_categories')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('umkm_businesses', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_resident_id')->constrained('residents')->restrictOnDelete();
            $table->foreignId('business_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->string('business_type', 16)->default('GOODS');
            $table->unsignedSmallInteger('established_year')->nullable();
            $table->string('scale', 16);
            $table->text('address');
            $table->string('operating_hours')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('operational_status', 16)->default('ACTIVE');
            $table->string('verification_status', 24)->default('DRAFT');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'verification_status', 'operational_status'], 'umkm_business_scope_status_idx');
            $table->index(['owner_resident_id', 'verification_status']);
        });

        Schema::create('umkm_business_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('umkm_business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['umkm_business_id', 'occurred_at']);
        });

        Schema::create('umkm_business_scale_histories', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('umkm_business_id')->constrained()->cascadeOnDelete();
            $table->string('scale', 16);
            $table->date('effective_on');
            $table->text('basis');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['umkm_business_id', 'effective_on'], 'umkm_scale_history_unique');
        });

        Schema::create('umkm_legalities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('umkm_business_id')->constrained()->restrictOnDelete();
            $table->foreignId('digital_archive_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 24);
            $table->string('document_number')->nullable();
            $table->string('normalized_number_hash', 64)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('status', 16)->default('RECORDED');
            $table->string('verification_method', 16)->default('MANUAL');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['type', 'normalized_number_hash'], 'umkm_legality_number_unique');
            $table->index(['umkm_business_id', 'type', 'status']);
        });

        Schema::create('umkm_products', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('umkm_business_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_category_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->string('type', 16)->default('GOODS');
            $table->string('unit', 24);
            $table->decimal('price', 18, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['umkm_business_id', 'code']);
            $table->index(['product_category_id', 'is_active']);
        });

        Schema::create('umkm_monthly_metrics', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('umkm_business_id')->constrained()->restrictOnDelete();
            $table->date('period_month');
            $table->decimal('turnover', 18, 2)->default(0);
            $table->decimal('expenses', 18, 2)->default(0);
            $table->decimal('online_sales', 18, 2)->default(0);
            $table->decimal('offline_sales', 18, 2)->default(0);
            $table->unsignedInteger('employee_count')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['umkm_business_id', 'period_month']);
            $table->index('period_month');
        });

        $this->seedAccess();
    }

    private function seedAccess(): void
    {
        foreach ([
            'pendamping_umkm' => ['Pendamping UMKM', 'Mendampingi, memverifikasi, dan memantau perkembangan UMKM.'],
            'pelaku_umkm' => ['Pelaku UMKM', 'Mengelola dan mengajukan data usaha milik sendiri.'],
            'dinas_umkm' => ['Dinas Koperasi dan UMKM', 'Memantau data UMKM sesuai cakupan kabupaten.'],
            'auditor_umkm' => ['Auditor UMKM', 'Membaca laporan dan audit UMKM sesuai cakupan.'],
        ] as $code => [$name, $description]) {
            DB::table('roles')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('roles')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                'name' => $name, 'description' => $description, 'is_system' => true,
                'created_at' => DB::table('roles')->where('code', $code)->value('created_at') ?: now(), 'updated_at' => now(),
            ]);
        }

        $definitions = PermissionCatalog::definitions()->filter(fn (array $item) => $item['module'] === 'umkm');
        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->updateOrInsert(['code' => $code], [
                'uid' => DB::table('permissions')->where('code', $code)->value('uid') ?: (string) Str::ulid(),
                ...$definition, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $access = [
            'super_admin' => $definitions->keys()->all(),
            'admin_kabupaten' => ['umkm.view', 'umkm.audit', 'umkm.export'],
            'admin_kecamatan' => ['umkm.view', 'umkm.audit', 'umkm.export'],
            'kepala_desa' => ['umkm.view', 'umkm.approve', 'umkm.audit', 'umkm.export'],
            'sekretaris_desa' => ['umkm.view', 'umkm.verify', 'umkm.audit', 'umkm.export'],
            'operator_desa' => ['umkm.view', 'umkm.manage', 'umkm.submit', 'umkm.export'],
            'direktur_bumdes' => ['umkm.view', 'umkm.export'],
            'pendamping_umkm' => ['umkm.view', 'umkm.manage', 'umkm.verify', 'umkm.export'],
            'pelaku_umkm' => ['umkm.view', 'umkm.manage', 'umkm.submit'],
            'dinas_umkm' => ['umkm.view', 'umkm.audit', 'umkm.export'],
            'auditor_umkm' => ['umkm.view', 'umkm.audit', 'umkm.export'],
        ];
        foreach ($access as $roleCode => $permissionCodes) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            foreach ($permissionCodes as $permissionCode) {
                $permissionId = DB::table('permissions')->where('code', $permissionCode)->value('id');
                if ($roleId && $permissionId) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'umkm')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        foreach (['umkm_monthly_metrics', 'umkm_products', 'umkm_legalities', 'umkm_business_scale_histories', 'umkm_business_events', 'umkm_businesses', 'product_categories', 'business_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
