<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stunting_staff_assignments', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('village_organizations')->restrictOnDelete();
            $t->string('role_code');
            $t->date('starts_at');
            $t->date('ends_at')->nullable();
            $t->string('reference');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['user_id', 'role_code', 'village_id']);
        });
        Schema::create('stunting_subjects', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->string('kind');
            $t->foreignId('resident_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('birth_registration_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('mother_id')->nullable()->constrained('residents')->restrictOnDelete();
            $t->foreignId('father_id')->nullable()->constrained('residents')->restrictOnDelete();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('stunting_enrollments', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('subject_id')->constrained('stunting_subjects')->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('family_card_id')->constrained()->restrictOnDelete();
            $t->foreignId('posyandu_id')->constrained('village_organizations')->restrictOnDelete();
            $t->date('starts_at');
            $t->date('birth_date_snapshot');
            $t->string('gender_snapshot');
            $t->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $t->date('ends_at')->nullable();
            $t->string('closure_reason')->nullable();
            $t->date('expected_delivery_at')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['village_id', 'starts_at', 'ends_at']);
        });
        Schema::create('stunting_sessions', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('posyandu_id')->constrained('village_organizations')->restrictOnDelete();
            $t->date('service_date');
            $t->string('status')->default('OPEN');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['posyandu_id', 'service_date']);
        });
        Schema::create('stunting_interventions', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->uuid('submission_token')->unique();
            $t->foreignId('enrollment_id')->constrained('stunting_enrollments')->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->string('category');
            $t->string('service_code');
            $t->date('starts_at');
            $t->date('due_at');
            $t->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('budget_line_id')->nullable()->constrained('village_budget_lines')->restrictOnDelete();
            $t->text('plan');
            $t->text('source_reference')->nullable();
            $t->string('status')->default('PLANNED');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('stunting_education_materials', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->string('category');
            $t->text('content');
            $t->string('source_url', 1000);
            $t->string('status')->default('DRAFT');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('stunting_records', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->uuid('submission_token')->unique();
            $t->foreignId('enrollment_id')->constrained('stunting_enrollments')->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('session_id')->nullable()->constrained('stunting_sessions')->restrictOnDelete();
            $t->foreignId('intervention_id')->nullable()->constrained('stunting_interventions')->restrictOnDelete();
            $t->foreignId('ddk_profile_id')->nullable()->constrained('family_socioeconomic_profiles')->restrictOnDelete();
            $t->foreignId('education_material_id')->nullable()->constrained('stunting_education_materials')->restrictOnDelete();
            $t->foreignId('finance_transaction_id')->nullable()->constrained('village_finance_transactions')->restrictOnDelete();
            $t->foreignId('legacy_measurement_id')->nullable()->unique()->constrained('resident_health_measurements')->restrictOnDelete();
            $t->foreignId('supersedes_id')->nullable()->unique()->constrained('stunting_records')->restrictOnDelete();
            $t->foreignId('measurement_record_id')->nullable()->constrained('stunting_records')->restrictOnDelete();
            $t->string('kind');
            $t->date('recorded_at');
            $t->longText('payload');
            $t->string('status')->default('DRAFT');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->index(['village_id', 'kind', 'recorded_at', 'status'], 'stunting_records_reporting');
        });
        Schema::create('stunting_visits', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->uuid('submission_token')->unique();
            $t->foreignId('enrollment_id')->constrained('stunting_enrollments')->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('agenda_id')->nullable()->unique()->constrained('village_agendas')->restrictOnDelete();
            $t->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $t->string('role_code');
            $t->string('kind');
            $t->timestamp('scheduled_at');
            $t->timestamp('remind_at');
            $t->timestamp('reminded_at')->nullable();
            $t->string('status')->default('SCHEDULED');
            $t->foreignId('result_record_id')->nullable()->constrained('stunting_records')->restrictOnDelete();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('stunting_report_snapshots', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->json('access_scope');
            $t->json('filters');
            $t->longText('payload');
            $t->foreignId('supersedes_id')->nullable()->constrained('stunting_report_snapshots')->restrictOnDelete();
            $t->text('revision_reason')->nullable();
            $t->timestamps();
        });
        Schema::create('stunting_attachments', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('record_id')->constrained('stunting_records')->restrictOnDelete();
            $t->string('path')->unique();
            $t->string('mime_type');
            $t->unsignedInteger('size');
            $t->string('sha256', 64);
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('stunting_history_transfers', function (Blueprint $t) {
            $t->id();
            $t->ulid('uid')->unique();
            $t->foreignId('source_enrollment_id')->constrained('stunting_enrollments')->restrictOnDelete();
            $t->foreignId('destination_enrollment_id')->constrained('stunting_enrollments')->restrictOnDelete();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->text('consent_reference');
            $t->string('status')->default('REQUESTED');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->unique(['source_enrollment_id', 'destination_enrollment_id'], 'stunting_transfer_pair');
        });
    }

    public function down(): void
    {
        foreach (['stunting_history_transfers', 'stunting_attachments', 'stunting_report_snapshots', 'stunting_visits', 'stunting_records', 'stunting_education_materials', 'stunting_interventions', 'stunting_sessions', 'stunting_enrollments', 'stunting_subjects', 'stunting_staff_assignments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
