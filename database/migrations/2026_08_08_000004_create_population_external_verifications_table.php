<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('population_external_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->morphs('subject');
            $table->string('verification_type')->default('IDENTITY');
            $table->string('provider')->default('DUKCAPIL_MANUAL');
            $table->string('status', 24)->index();
            $table->string('external_reference')->nullable();
            $table->string('evidence_disk')->nullable();
            $table->string('evidence_path')->nullable();
            $table->json('snapshot');
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->index(['subject_type', 'subject_id', 'verified_at'], 'external_verification_subject_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('population_external_verifications');
    }
};
