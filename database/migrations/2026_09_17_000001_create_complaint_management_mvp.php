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
        Schema::create('complaint_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('village_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 48);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('default_priority', 16)->default('NORMAL');
            $table->unsignedSmallInteger('verification_sla_hours')->default(24);
            $table->unsignedSmallInteger('resolution_sla_hours')->default(120);
            $table->boolean('requires_location')->default(false);
            $table->boolean('requires_resolution_evidence')->default(false);
            $table->string('default_target_module', 24)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
        });

        Schema::create('complaint_number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['village_id', 'year']);
        });

        Schema::create('complaints', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('ticket_number', 64)->nullable()->unique();
            $table->foreignId('reporter_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('reporter_resident_id')->nullable()->constrained('residents')->restrictOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submission_channel', 16)->default('PORTAL');
            $table->string('type', 24);
            $table->foreignId('complaint_category_id')->constrained()->restrictOnDelete();
            $table->string('priority', 16)->default('NORMAL');
            $table->string('confidentiality', 16)->default('NORMAL');
            $table->string('title');
            $table->longText('description');
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->text('location_text')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('verification_sla_hours');
            $table->unsignedSmallInteger('resolution_sla_hours');
            $table->timestamp('received_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verification_due_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('sla_paused_at')->nullable();
            $table->unsignedInteger('sla_paused_seconds')->default(0);
            $table->text('sla_breach_reason')->nullable();
            $table->string('status', 24)->default('DRAFT');
            $table->unsignedBigInteger('current_assignment_id')->nullable();
            $table->text('public_resolution_summary')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'status', 'submitted_at']);
            $table->index(['reporter_user_id', 'status']);
        });

        Schema::create('complaint_assignments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('complaint_assignments')->nullOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('village_official_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->text('instruction');
            $table->string('priority', 16)->default('NORMAL');
            $table->timestamp('due_at');
            $table->string('status', 16)->default('PENDING');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->timestamps();
            $table->index(['to_user_id', 'status', 'due_at']);
        });

        Schema::table('complaints', fn (Blueprint $table) => $table->foreign('current_assignment_id')->references('id')->on('complaint_assignments')->nullOnDelete());

        Schema::create('complaint_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->foreignId('complaint_assignment_id')->constrained()->restrictOnDelete();
            $table->string('action_type', 24);
            $table->timestamp('occurred_at');
            $table->text('public_summary');
            $table->longText('internal_notes')->nullable();
            $table->string('result_status', 24);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('complaint_events', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('action', 64);
            $table->longText('notes')->nullable();
            $table->longText('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['complaint_id', 'occurred_at']);
        });

        Schema::create('complaint_attachments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->foreignId('follow_up_id')->nullable()->constrained('complaint_follow_ups')->restrictOnDelete();
            $table->string('kind', 24);
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->string('visibility', 24)->default('REPORTER');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inactive_at')->nullable();
            $table->timestamps();
        });

        Schema::create('complaint_ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('complaint_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('reporter_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->text('improvement_suggestion')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });

        Schema::create('complaint_referrals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->string('target_module', 24);
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('requested_at');
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('REQUESTED');
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->text('reason');
            $table->text('result_summary')->nullable();
            $table->timestamps();
            $table->index(['target_module', 'status']);
        });

        $this->createLinkTable('complaint_social_assistance_links', 'social_assistance_application_id', 'social_assistance_applications');
        $this->createLinkTable('complaint_stunting_links', 'stunting_enrollment_id', 'stunting_enrollments');
        $this->createLinkTable('complaint_umkm_links', 'umkm_business_id', 'umkm_businesses');
        $this->createLinkTable('complaint_agriculture_links', 'agriculture_assistance_application_id', 'agriculture_assistance_applications');
        $this->createLinkTable('complaint_fishery_links', 'fishery_assistance_application_id', 'fishery_assistance_applications');
        $this->createLinkTable('complaint_tourism_links', 'tourism_destination_id', 'tourism_destinations');

        $this->seedReferenceData();
        $this->seedAccess();
    }

    private function createLinkTable(string $tableName, string $targetColumn, string $targetTable): void
    {
        Schema::create($tableName, function (Blueprint $table) use ($tableName, $targetColumn, $targetTable): void {
            $table->id();
            $table->foreignId('complaint_referral_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId($targetColumn)->constrained($targetTable, indexName: $tableName.'_target_fk')->restrictOnDelete();
            $table->foreignId('linked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('linked_at');
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->timestamps();
        });
    }

    private function seedReferenceData(): void
    {
        $modules = ['BANTUAN_SOSIAL' => 'BANSOS', 'POSYANDU' => 'STUNTING', 'STUNTING' => 'STUNTING', 'PERTANIAN' => 'AGRICULTURE', 'PERIKANAN' => 'FISHERY', 'UMKM' => 'UMKM', 'PARIWISATA' => 'TOURISM'];
        foreach (['INFRASTRUKTUR', 'PELAYANAN_PUBLIK', 'ADMINISTRASI_DESA', 'BANTUAN_SOSIAL', 'POSYANDU', 'STUNTING', 'PERTANIAN', 'PERIKANAN', 'LINGKUNGAN', 'SAMPAH', 'AIR_BERSIH', 'KEAMANAN', 'PENDIDIKAN', 'UMKM', 'PARIWISATA', 'LAINNYA'] as $code) {
            DB::table('complaint_categories')->insert([
                'uid' => (string) Str::ulid(), 'village_id' => null, 'code' => $code,
                'name' => str($code)->replace('_', ' ')->title(), 'default_priority' => 'NORMAL',
                'verification_sla_hours' => 24, 'resolution_sla_hours' => 120,
                'requires_location' => in_array($code, ['INFRASTRUKTUR', 'LINGKUNGAN', 'SAMPAH', 'AIR_BERSIH'], true),
                'requires_resolution_evidence' => false, 'default_target_module' => $modules[$code] ?? null,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function seedAccess(): void
    {
        $download = PermissionCatalog::definitions()->get('bansos.download');
        DB::table('permissions')->updateOrInsert(['code' => 'bansos.download'], ['uid' => (string) Str::ulid(), ...$download, 'created_at' => now(), 'updated_at' => now()]);
        $downloadId = DB::table('permissions')->where('code', 'bansos.download')->value('id');
        foreach (['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'operator_desa'] as $roleCode) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            if ($roleId && $downloadId) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $downloadId, 'role_id' => $roleId]);
            }
        }

        $definitions = PermissionCatalog::definitions()->filter(fn (array $definition): bool => $definition['module'] === 'pengaduan');
        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->updateOrInsert(['code' => $code], ['uid' => (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()]);
        }

        $all = $definitions->keys()->all();
        $access = [
            'super_admin' => $all,
            'admin_kabupaten' => ['pengaduan.view', 'pengaduan.audit', 'pengaduan.export'],
            'admin_kecamatan' => ['pengaduan.view', 'pengaduan.audit', 'pengaduan.export'],
            'kepala_desa' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.assign', 'pengaduan.close', 'pengaduan.link', 'pengaduan.download', 'pengaduan.audit', 'pengaduan.export'],
            'sekretaris_desa' => $all,
            'operator_desa' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.assign', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.link', 'pengaduan.download', 'pengaduan.audit', 'pengaduan.export'],
            'petugas_loket' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.download'],
            'operator_pelayanan' => ['pengaduan.view', 'pengaduan.view_identity', 'pengaduan.register', 'pengaduan.verify', 'pengaduan.assign', 'pengaduan.follow_up', 'pengaduan.resolve', 'pengaduan.link', 'pengaduan.download'],
            'ketua_rw' => ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.download'],
            'ketua_rt' => ['pengaduan.view', 'pengaduan.follow_up', 'pengaduan.download'],
            'masyarakat' => ['pengaduan.view', 'pengaduan.submit', 'pengaduan.download', 'pengaduan.rate'],
        ];
        foreach ($access as $roleCode => $codes) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            foreach ($codes as $code) {
                $permissionId = DB::table('permissions')->where('code', $code)->value('id');
                if ($roleId && $permissionId) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['complaint_tourism_links', 'complaint_fishery_links', 'complaint_agriculture_links', 'complaint_umkm_links', 'complaint_stunting_links', 'complaint_social_assistance_links'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('complaints', fn (Blueprint $table) => $table->dropForeign(['current_assignment_id']));
        foreach (['complaint_referrals', 'complaint_ratings', 'complaint_attachments', 'complaint_events', 'complaint_follow_ups', 'complaint_assignments', 'complaints', 'complaint_number_sequences', 'complaint_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
