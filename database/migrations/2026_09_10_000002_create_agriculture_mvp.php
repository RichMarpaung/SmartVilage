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
        Schema::create('agriculture_farmers', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('resident_id')->constrained()->restrictOnDelete();
            $table->string('farming_status', 24);
            $table->unsignedSmallInteger('experience_years')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'resident_id']);
        });
        Schema::create('agriculture_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->foreignId('chair_farmer_id')->nullable()->constrained('agriculture_farmers')->nullOnDelete();
            $table->string('legal_basis_number')->nullable();
            $table->date('established_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
        });
        Schema::create('agriculture_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agriculture_group_id')->constrained('agriculture_groups')->cascadeOnDelete();
            $table->foreignId('agriculture_farmer_id')->constrained('agriculture_farmers')->restrictOnDelete();
            $table->string('role', 24)->default('MEMBER');
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['agriculture_group_id', 'agriculture_farmer_id'], 'agri_group_member_unique');
        });
        Schema::create('agriculture_commodities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('category', 24);
            $table->string('harvest_unit', 16)->default('kg');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('agriculture_lands', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_land_parcel_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('owner_farmer_id')->nullable()->constrained('agriculture_farmers')->nullOnDelete();
            $table->foreignId('operator_farmer_id')->constrained('agriculture_farmers')->restrictOnDelete();
            $table->foreignId('agriculture_group_id')->nullable()->constrained('agriculture_groups')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->decimal('area_sqm', 14, 2);
            $table->string('tenure_status', 24);
            $table->string('soil_type')->nullable();
            $table->string('irrigation_type', 24)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
        });
        Schema::create('agriculture_seasons', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('year');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('status', 16)->default('PLANNED');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'name', 'year']);
        });
        Schema::create('agriculture_cultivations', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('agriculture_land_id')->constrained('agriculture_lands')->restrictOnDelete();
            $table->foreignId('agriculture_commodity_id')->constrained('agriculture_commodities')->restrictOnDelete();
            $table->foreignId('agriculture_season_id')->constrained('agriculture_seasons')->restrictOnDelete();
            $table->date('planting_date');
            $table->decimal('planted_area_sqm', 14, 2);
            $table->date('estimated_harvest_date')->nullable();
            $table->string('status', 16)->default('PLANTED');
            $table->date('harvest_date')->nullable();
            $table->decimal('harvest_quantity', 16, 3)->nullable();
            $table->string('quality_grade', 24)->nullable();
            $table->decimal('selling_price', 16, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['agriculture_land_id', 'agriculture_commodity_id', 'agriculture_season_id'], 'agri_cultivation_base_unique');
        });
        Schema::create('agriculture_assistance_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 24);
            $table->string('period', 64);
            $table->date('opens_at');
            $table->date('closes_at');
            $table->text('eligibility_notes')->nullable();
            $table->string('status', 16)->default('OPEN');
            $table->timestamps();
        });
        Schema::create('agriculture_assistance_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('agriculture_assistance_program_id')->constrained('agriculture_assistance_programs', indexName: 'agri_assistance_app_program_fk')->restrictOnDelete();
            $table->foreignId('agriculture_farmer_id')->nullable()->constrained('agriculture_farmers', indexName: 'agri_assistance_app_farmer_fk')->restrictOnDelete();
            $table->foreignId('agriculture_group_id')->nullable()->constrained('agriculture_groups')->restrictOnDelete();
            $table->decimal('requested_quantity', 14, 3);
            $table->string('unit', 24);
            $table->text('proposal_notes')->nullable();
            $table->string('status', 16)->default('SUBMITTED');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->decimal('distributed_quantity', 14, 3)->nullable();
            $table->date('distributed_at')->nullable();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'status']);
        });

        foreach ([['PADI', 'Padi', 'FOOD', 'kg'], ['JAGUNG', 'Jagung', 'FOOD', 'kg'], ['KEDELAI', 'Kedelai', 'FOOD', 'kg'], ['CABAI', 'Cabai', 'HORTICULTURE', 'kg'], ['BAWANG', 'Bawang Merah', 'HORTICULTURE', 'kg']] as [$code, $name, $category, $unit]) {
            DB::table('agriculture_commodities')->insert(['uid' => (string) Str::ulid(), 'code' => $code, 'name' => $name, 'category' => $category, 'harvest_unit' => $unit, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->seedAccess();
    }

    private function seedAccess(): void
    {
        foreach ([
            'penyuluh_pertanian' => ['Penyuluh Pertanian Lapangan', 'Mengelola data teknis pertanian dan memverifikasi pengajuan bantuan.'],
            'ketua_kelompok_tani' => ['Ketua Kelompok Tani', 'Melihat data kelompok dan mengajukan bantuan pertanian.'],
        ] as $code => [$name, $description]) {
            DB::table('roles')->updateOrInsert(['code' => $code], ['uid' => DB::table('roles')->where('code', $code)->value('uid') ?: (string) Str::ulid(), 'name' => $name, 'description' => $description, 'is_system' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $definitions = PermissionCatalog::definitions()->filter(fn (array $item) => $item['module'] === 'pertanian');
        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->updateOrInsert(['code' => $code], ['uid' => DB::table('permissions')->where('code', $code)->value('uid') ?: (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()]);
        }
        $access = [
            'super_admin' => $definitions->keys()->all(),
            'admin_kabupaten' => ['pertanian.view', 'pertanian.export'], 'admin_kecamatan' => ['pertanian.view', 'pertanian.export'],
            'kepala_desa' => ['pertanian.view', 'pertanian.approve', 'pertanian.export'],
            'sekretaris_desa' => ['pertanian.view', 'pertanian.verify', 'pertanian.export'],
            'operator_desa' => ['pertanian.view', 'pertanian.manage', 'pertanian.submit', 'pertanian.distribute', 'pertanian.export'],
            'penyuluh_pertanian' => ['pertanian.view', 'pertanian.manage', 'pertanian.verify', 'pertanian.export'],
            'ketua_kelompok_tani' => ['pertanian.view', 'pertanian.submit'],
        ];
        foreach ($access as $role => $codes) {
            $roleId = DB::table('roles')->where('code', $role)->value('id');
            foreach ($codes as $code) {
                if ($roleId && ($permissionId = DB::table('permissions')->where('code', $code)->value('id'))) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'pertanian')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        foreach (['agriculture_assistance_applications', 'agriculture_assistance_programs', 'agriculture_cultivations', 'agriculture_seasons', 'agriculture_lands', 'agriculture_commodities', 'agriculture_group_members', 'agriculture_groups', 'agriculture_farmers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
