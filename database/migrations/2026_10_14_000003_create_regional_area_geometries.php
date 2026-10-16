<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regional_area_geometries', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('area_level', 16);
            $table->foreignId('province_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('regency_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('geojson');
            $table->json('bounds');
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(true);
            $table->string('source_name', 120);
            $table->string('source_url', 2048);
            $table->string('source_version', 120);
            $table->string('boundary_status', 16)->default('UNKNOWN');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['area_level', 'province_id', 'regency_id', 'district_id', 'is_current'], 'regional_geometry_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regional_area_geometries');
    }
};
