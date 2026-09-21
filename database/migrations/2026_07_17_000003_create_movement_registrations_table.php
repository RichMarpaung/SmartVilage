<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movement_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('registration_number')->unique();
            $table->string('movement_type', 16)->index();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('nik', 32);
            $table->string('family_card_number', 32)->nullable();
            $table->string('full_name');
            $table->string('gender', 16);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->foreignId('origin_village_id')->constrained('villages')->restrictOnDelete();
            $table->foreignId('destination_village_id')->constrained('villages')->restrictOnDelete();
            $table->text('origin_address');
            $table->text('destination_address');
            $table->date('movement_date');
            $table->string('movement_reason');
            $table->string('movement_classification', 24)->default('INDIVIDUAL');
            $table->unsignedSmallInteger('family_members_count')->default(1);
            $table->string('reporter_name');
            $table->string('reporter_nik', 32)->nullable();
            $table->string('reporter_relationship', 32);
            $table->string('status', 16)->default('PENDING')->index();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['nik', 'status']);
            $table->index(['origin_village_id', 'destination_village_id'], 'move_reg_origin_destination_idx');
            $table->index(['movement_date', 'movement_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_registrations');
    }
};
