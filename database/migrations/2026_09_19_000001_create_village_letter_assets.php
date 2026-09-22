<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_letter_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('letterhead_path')->nullable();
            $table->unsignedSmallInteger('letterhead_height_mm')->default(35);
            $table->string('signature_alignment', 10)->default('right');
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('official_letter_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('village_official_assignment_id')->unique()->constrained(indexName: 'official_letter_signature_assignment_fk')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('image_path');
            $table->unsignedSmallInteger('size_mm')->default(25);
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'user_id']);
        });
        Schema::create('letter_presentations', function (Blueprint $table) {
            $table->id();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->json('payload');
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_presentations');
        Schema::dropIfExists('official_letter_signatures');
        Schema::dropIfExists('village_letter_settings');
    }
};
