<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_socioeconomic_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('family_card_id')->constrained('family_cards')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->date('assessed_at');
            $table->date('valid_until')->nullable();
            $table->string('source', 100);
            $table->string('enumerator_name')->nullable();
            $table->unsignedSmallInteger('family_size');
            $table->unsignedBigInteger('monthly_income')->nullable();
            $table->unsignedBigInteger('monthly_expense')->nullable();
            $table->string('dwelling_status', 32);
            $table->string('floor_material', 64)->nullable();
            $table->string('wall_material', 64)->nullable();
            $table->string('roof_material', 64)->nullable();
            $table->string('drinking_water_source', 64);
            $table->string('sanitation', 64);
            $table->string('electricity_source', 64);
            $table->string('cooking_fuel', 64)->nullable();
            $table->text('asset_notes')->nullable();
            $table->text('social_assistance_notes')->nullable();
            $table->text('health_notes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['family_card_id', 'version']);
            $table->index(['family_card_id', 'assessed_at']);
        });

        Schema::table('special_population_records', function (Blueprint $table) {
            $table->foreignId('family_socioeconomic_profile_id')
                ->nullable()
                ->after('family_card_id')
                ->constrained('family_socioeconomic_profiles', indexName: 'special_population_profile_fk')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('special_population_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('family_socioeconomic_profile_id');
        });

        Schema::dropIfExists('family_socioeconomic_profiles');
    }
};
