<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tourism_destinations', function (Blueprint $table): void {
            $table->string('cover_photo_path', 255)->nullable()->after('description');
            $table->string('cover_photo_mime', 120)->nullable()->after('cover_photo_path');
        });

        Schema::create('tourism_facilities', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->foreignId('tourism_destination_id')->constrained('tourism_destinations')->cascadeOnDelete();
            $table->string('category', 40)->default('OTHER');
            $table->string('name', 150);
            $table->string('distance_info', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('document_path', 255)->nullable();
            $table->string('document_name', 255)->nullable();
            $table->string('document_mime', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tourism_destination_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tourism_facilities');

        Schema::table('tourism_destinations', function (Blueprint $table): void {
            $table->dropColumn(['cover_photo_path', 'cover_photo_mime']);
        });
    }
};
