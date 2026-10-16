<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_decile_records', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('family_card_id')->constrained()->restrictOnDelete();
            $table->string('value_type', 16);
            $table->unsignedTinyInteger('decile')->nullable();
            $table->string('source_type', 24);
            $table->string('source_name', 150);
            $table->string('source_period', 64);
            $table->string('reference_number', 150);
            $table->date('source_date');
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('PENDING');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['family_card_id', 'status', 'source_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_decile_records');
    }
};
