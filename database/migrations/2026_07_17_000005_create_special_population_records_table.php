<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_population_records', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('category', 24)->index();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->restrictOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained('family_cards')->restrictOnDelete();
            $table->string('classification', 32)->nullable();
            $table->string('severity', 16)->nullable();
            $table->string('source', 64)->nullable();
            $table->string('reference_number')->nullable();
            $table->date('assessed_at');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('lives_alone')->default(false);
            $table->boolean('needs_companion')->default(false);
            $table->string('companion_name')->nullable();
            $table->string('assistive_device')->nullable();
            $table->text('accessibility_needs')->nullable();
            $table->string('mobility_condition')->nullable();
            $table->boolean('needs_home_visit')->default(false);
            $table->string('emergency_contact')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('PENDING')->index();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'status', 'assessed_at']);
            $table->index(['resident_id', 'category', 'status']);
            $table->index(['family_card_id', 'category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_population_records');
    }
};
