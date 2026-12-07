<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('out_of_school_children', function (Blueprint $table): void {
            $table->id();
            $table->string('uid')->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 32)->index();
            $table->string('education_level', 24)->index();
            $table->string('last_grade', 80)->nullable();
            $table->string('last_school_name', 160)->nullable();
            $table->unsignedSmallInteger('dropout_year')->nullable();
            $table->string('reason', 40)->nullable()->index();
            $table->text('reason_notes')->nullable();
            $table->string('follow_up_status', 32)->default('IDENTIFIED')->index();
            $table->string('follow_up_plan', 40)->nullable();
            $table->string('target_institution_name', 160)->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->date('assessed_at')->nullable();
            $table->timestamp('followed_up_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'category', 'education_level'], 'ats_village_category_level_idx');
            $table->index(['village_id', 'follow_up_status'], 'ats_village_followup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('out_of_school_children');
    }
};
