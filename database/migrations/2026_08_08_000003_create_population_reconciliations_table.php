<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('population_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('status', 32)->default('READY_TO_RECONCILE')->index();
            $table->string('external_provider')->default('DUKCAPIL_MANUAL');
            $table->string('external_reference')->nullable();
            $table->string('evidence_disk')->nullable();
            $table->string('evidence_path')->nullable();
            $table->json('proposed_payload')->nullable();
            $table->json('before_payload')->nullable();
            $table->json('after_payload')->nullable();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('prepared_at');
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->unique(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('population_reconciliations');
    }
};
