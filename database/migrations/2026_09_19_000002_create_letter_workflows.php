<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_workflow_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('letter_type', 20);
            $table->json('verifier_position_ids');
            $table->foreignId('signer_position_id')->constrained('positions')->restrictOnDelete();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'letter_type']);
        });
        Schema::create('letter_workflow_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('letter_type', 20);
            $table->unsignedBigInteger('source_id');
            $table->json('steps');
            $table->json('history');
            $table->unsignedSmallInteger('current_step')->default(0);
            $table->string('state', 20)->default('VERIFYING');
            $table->timestamp('signed_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->unique(['letter_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_workflow_runs');
        Schema::dropIfExists('letter_workflow_settings');
    }
};
