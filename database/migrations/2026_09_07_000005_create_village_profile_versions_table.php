<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profile_versions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 16)->default('DRAFT');
            $table->string('local_code', 64)->nullable();
            $table->text('office_address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->text('vision')->nullable();
            $table->json('missions')->nullable();
            $table->string('motto')->nullable();
            $table->date('anniversary_date')->nullable();
            $table->decimal('area_size', 14, 4)->nullable();
            $table->string('area_unit', 8)->default('KM2');
            $table->decimal('office_latitude', 10, 7)->nullable();
            $table->decimal('office_longitude', 10, 7)->nullable();
            $table->text('review_notes')->nullable();
            $table->boolean('is_current')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'version']);
            $table->index(['village_id', 'status', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_profile_versions');
    }
};
