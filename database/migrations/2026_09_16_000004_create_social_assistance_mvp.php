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
        Schema::create('social_assistance_programs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('category', 32);
            $table->string('source_level', 24);
            $table->string('source_name')->nullable();
            $table->string('benefit_type', 16);
            $table->string('distribution_unit', 32);
            $table->decimal('default_benefit_value', 18, 2)->nullable();
            $table->unsignedInteger('recipient_quota')->nullable();
            $table->string('period_label', 64);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->date('application_opens_at');
            $table->date('application_closes_at');
            $table->text('eligibility_notes')->nullable();
            $table->boolean('requires_musdes')->default(false);
            $table->string('required_special_category', 24)->nullable();
            $table->string('status', 16)->default('DRAFT');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'status', 'starts_at']);
        });

        Schema::create('social_assistance_applications', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('social_assistance_program_id')->constrained(indexName: 'social_assistance_app_program_fk')->restrictOnDelete();
            $table->foreignId('family_card_id')->constrained()->restrictOnDelete();
            $table->string('recipient_type', 16);
            $table->foreignId('resident_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('recipient_key', 64);
            $table->string('active_recipient_key', 64)->nullable();
            $table->foreignId('family_socioeconomic_profile_id')->nullable()->constrained(indexName: 'social_assistance_app_profile_fk')->restrictOnDelete();
            $table->foreignId('special_population_record_id')->nullable()->constrained(indexName: 'social_assistance_app_special_fk')->restrictOnDelete();
            $table->string('source', 32);
            $table->text('eligibility_notes')->nullable();
            $table->text('proposal_notes')->nullable();
            $table->decimal('requested_value', 18, 2);
            $table->decimal('approved_value', 18, 2)->nullable();
            $table->string('status', 32)->default('DRAFT');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->string('decision_method', 24)->nullable();
            $table->string('decision_reference')->nullable();
            $table->date('decision_date')->nullable();
            $table->string('decision_document_disk', 32)->nullable();
            $table->string('decision_document_path', 500)->nullable();
            $table->string('decision_document_original_name')->nullable();
            $table->string('decision_document_mime', 100)->nullable();
            $table->unsignedBigInteger('decision_document_size')->nullable();
            $table->string('decision_document_checksum', 64)->nullable();
            $table->longText('identity_snapshot')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['social_assistance_program_id', 'active_recipient_key'], 'social_assistance_active_recipient_unique');
            $table->index(['social_assistance_program_id', 'status'], 'social_assistance_application_status_idx');
            $table->index(['family_card_id', 'resident_id'], 'social_assistance_recipient_idx');
        });

        Schema::create('social_assistance_application_events', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('social_assistance_application_id')->constrained(indexName: 'social_assistance_event_app_fk')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('action', 64);
            $table->text('notes')->nullable();
            $table->longText('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['social_assistance_application_id', 'occurred_at'], 'social_assistance_event_timeline_idx');
        });

        Schema::create('social_assistance_distributions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('social_assistance_application_id')->constrained(indexName: 'social_assistance_distribution_app_fk')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence_number');
            $table->date('scheduled_for')->nullable();
            $table->date('distributed_at');
            $table->decimal('value', 18, 2);
            $table->string('method', 24);
            $table->string('location')->nullable();
            $table->foreignId('received_by_resident_id')->constrained('residents')->restrictOnDelete();
            $table->string('receipt_number', 100);
            $table->string('evidence_disk', 32)->default('local');
            $table->string('evidence_path', 500);
            $table->string('evidence_original_name');
            $table->string('evidence_mime', 100);
            $table->unsignedBigInteger('evidence_size');
            $table->string('evidence_checksum', 64);
            $table->text('notes')->nullable();
            $table->foreignId('distributed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->unique(['social_assistance_application_id', 'sequence_number'], 'social_assistance_distribution_sequence_unique');
            $table->index(['distributed_at', 'voided_at']);
        });

        $this->seedAccess();
    }

    private function seedAccess(): void
    {
        $definitions = PermissionCatalog::definitions()->filter(fn (array $definition): bool => $definition['module'] === 'bansos');

        foreach ($definitions as $code => $definition) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $code],
                ['uid' => DB::table('permissions')->where('code', $code)->value('uid') ?: (string) Str::ulid(), ...$definition, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $access = [
            'super_admin' => $definitions->keys()->all(),
            'admin_kabupaten' => ['bansos.view', 'bansos.audit', 'bansos.export'],
            'admin_kecamatan' => ['bansos.view', 'bansos.export'],
            'kepala_desa' => ['bansos.view', 'bansos.approve', 'bansos.audit', 'bansos.export'],
            'sekretaris_desa' => ['bansos.view', 'bansos.verify', 'bansos.audit', 'bansos.export'],
            'operator_desa' => ['bansos.view', 'bansos.manage', 'bansos.submit', 'bansos.distribute', 'bansos.export'],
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
        Schema::dropIfExists('social_assistance_distributions');
        Schema::dropIfExists('social_assistance_application_events');
        Schema::dropIfExists('social_assistance_applications');
        Schema::dropIfExists('social_assistance_programs');
    }
};
