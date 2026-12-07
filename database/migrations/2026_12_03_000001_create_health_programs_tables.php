<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 36)->unique();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained('hamlets')->nullOnDelete();
            $table->foreignId('health_facility_id')->nullable()->constrained('health_facilities')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->string('title', 180);
            $table->string('category', 40)->default('IMMUNIZATION');
            $table->string('target_group', 40)->default('ALL');
            $table->string('vaccine_or_service', 160)->nullable();
            $table->string('location_name', 180);
            $table->string('location_address', 255)->nullable();
            $table->date('event_date');
            $table->string('start_time', 10)->default('08:00');
            $table->string('end_time', 10)->default('12:00');
            $table->unsignedInteger('quota')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('officer_in_charge', 120)->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->string('status', 24)->default('OPEN');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->unsignedInteger('notified_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['district_id', 'event_date']);
            $table->index(['village_id', 'event_date']);
            $table->index(['status', 'event_date']);
        });

        Schema::create('health_program_registrations', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 36)->unique();
            $table->foreignId('health_program_id')->constrained('health_programs')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->foreignId('registered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('queue_number');
            $table->string('ticket_code', 32)->unique();
            $table->string('status', 24)->default('REGISTERED');
            $table->text('citizen_notes')->nullable();
            $table->text('officer_notes')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['health_program_id', 'resident_id'], 'health_prog_reg_unique');
            $table->index(['health_program_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_program_registrations');
        Schema::dropIfExists('health_programs');
    }
};
