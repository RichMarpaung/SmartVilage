<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('birth_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('registration_number')->unique();
            $table->foreignId('family_card_id')->constrained()->restrictOnDelete();
            $table->foreignId('child_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('mother_resident_id')->constrained('residents')->restrictOnDelete();
            $table->foreignId('father_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('child_nik', 32)->nullable()->unique();
            $table->string('child_name');
            $table->string('gender', 16);
            $table->string('birth_place');
            $table->date('birth_date');
            $table->time('birth_time')->nullable();
            $table->unsignedTinyInteger('birth_order')->default(1);
            $table->string('birth_type', 24)->default('SINGLE');
            $table->unsignedSmallInteger('weight_grams')->nullable();
            $table->decimal('length_cm', 5, 2)->nullable();
            $table->string('birth_attendant')->nullable();
            $table->string('birth_facility')->nullable();
            $table->string('religion', 32)->default('ISLAM');
            $table->string('reporter_name');
            $table->string('reporter_relationship', 32);
            $table->string('birth_certificate_number')->nullable();
            $table->date('birth_certificate_date')->nullable();
            $table->string('status', 16)->default('PENDING')->index();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['family_card_id', 'status']);
            $table->index(['birth_date', 'gender']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('birth_registrations');
    }
};
