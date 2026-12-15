<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_education_institutions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 36)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30)->index(); // FORMAL, KEAGAMAAN, NON_FORMAL
            $table->string('level', 60)->index();
            $table->string('name', 160);
            $table->string('npsn_or_code', 40)->nullable();
            $table->string('accreditation_status', 40)->default('TERDAFTAR');
            $table->string('ownership', 50)->default('Pemerintah');
            $table->unsignedInteger('teacher_count')->default(0);
            $table->unsignedInteger('student_count')->default(0);
            $table->unsignedInteger('classroom_count')->default(0);
            $table->string('condition_status', 30)->default('BAIK');
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address', 220)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_education_institutions');
    }
};
