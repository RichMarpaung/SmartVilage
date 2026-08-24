<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_card_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('family_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('accuracy_meters')->nullable();
            $table->string('source', 24)->default('MANUAL');
            $table->string('privacy_consent_reference');
            $table->text('notes')->nullable();
            $table->boolean('is_current')->default(true)->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['village_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_card_locations');
    }
};
