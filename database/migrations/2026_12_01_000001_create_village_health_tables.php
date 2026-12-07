<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_disease_records', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->string('facility_name', 160)->nullable();
            $table->string('facility_source', 20)->default('REFERENCE');
            $table->string('disease_category', 32)->default('INFECTIOUS');
            $table->string('disease_name', 120);
            $table->string('icd_code', 20)->nullable();
            $table->string('severity', 20)->default('MODERATE');
            $table->string('status', 24)->default('ACTIVE');
            $table->date('diagnosed_at');
            $table->date('recovered_at')->nullable();
            $table->boolean('is_contagious')->default(false);
            $table->boolean('is_outbreak_alert')->default(false);
            $table->text('symptoms')->nullable();
            $table->text('treatment_notes')->nullable();
            $table->boolean('sync_to_resident')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'status']);
            $table->index(['village_id', 'disease_category']);
            $table->index(['resident_id', 'diagnosed_at']);
        });

        Schema::create('puskesmas_visits', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->string('facility_name', 160)->nullable();
            $table->string('facility_source', 20)->default('REFERENCE');
            $table->date('visit_date');
            $table->string('service_unit', 32)->default('POLI_UMUM');
            $table->string('funding_type', 24)->default('BPJS_PBI');
            $table->text('complaint');
            $table->string('diagnosis', 255)->nullable();
            $table->text('treatment')->nullable();
            $table->string('blood_pressure', 20)->nullable();
            $table->decimal('body_temperature_c', 4, 1)->nullable();
            $table->string('referral_status', 24)->default('NONE');
            $table->string('referral_target', 160)->nullable();
            $table->text('referral_notes')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('officer_name', 120)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'visit_date']);
            $table->index(['village_id', 'service_unit']);
            $table->index(['village_id', 'referral_status']);
            $table->index(['resident_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puskesmas_visits');
        Schema::dropIfExists('resident_disease_records');
    }
};
