<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('death_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('registration_number')->unique();
            $table->foreignId('resident_id')->unique()->constrained('residents')->restrictOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->nullOnDelete();
            $table->date('death_date');
            $table->time('death_time')->nullable();
            $table->string('death_place');
            $table->string('cause_category', 24);
            $table->text('death_cause');
            $table->string('certifier_name')->nullable();
            $table->string('medical_certificate_number')->nullable();
            $table->string('reporter_name');
            $table->string('reporter_nik', 32)->nullable();
            $table->string('reporter_relationship', 32);
            $table->string('death_certificate_number')->nullable();
            $table->date('death_certificate_date')->nullable();
            $table->string('status', 16)->default('PENDING')->index();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['death_date', 'cause_category']);
            $table->index(['family_card_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('death_registrations');
    }
};
