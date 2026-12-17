<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_education_members', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 36)->unique();
            $table->foreignId('institution_id')->constrained('village_education_institutions')->cascadeOnDelete();
            $table->string('member_type', 20); // TEACHER, STUDENT
            $table->string('source_type', 20)->default('RESIDENT'); // RESIDENT, MANUAL
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('manual_name', 160)->nullable();
            $table->string('manual_nik', 32)->nullable();
            $table->string('manual_gender', 16)->nullable();
            $table->string('manual_reason', 255)->nullable();
            $table->string('role_or_class', 100)->nullable();
            $table->string('nip_or_nisn', 40)->nullable();
            $table->string('employment_or_status', 60)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['institution_id', 'member_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_education_members');
    }
};
