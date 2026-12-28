<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('political_parties', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('abbreviation', 40)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('chairperson_name', 150)->nullable();
            $table->string('secretariat_address', 255)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'status']);
        });

        Schema::create('political_party_cadres', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('political_party_id')->constrained('political_parties')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->boolean('is_manual_entry')->default(false);
            $table->string('manual_name', 150)->nullable();
            $table->string('manual_nik', 32)->nullable();
            $table->string('manual_reason', 255)->nullable();
            $table->string('role', 40)->default('KADER');
            $table->string('kta_number', 80)->nullable();
            $table->date('joined_at')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['political_party_id', 'status']);
            $table->index(['village_id', 'role']);
        });

        Schema::create('customary_leaders', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->boolean('is_manual_entry')->default(false);
            $table->string('manual_name', 150)->nullable();
            $table->string('manual_nik', 32)->nullable();
            $table->string('manual_reason', 255)->nullable();
            $table->string('customary_institution', 150);
            $table->string('position', 40)->default('KETUA_ADAT');
            $table->string('custom_position', 120)->nullable();
            $table->string('decree_number', 100)->nullable();
            $table->date('appointed_at')->nullable();
            $table->date('term_end_at')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'position', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customary_leaders');
        Schema::dropIfExists('political_party_cadres');
        Schema::dropIfExists('political_parties');
    }
};
