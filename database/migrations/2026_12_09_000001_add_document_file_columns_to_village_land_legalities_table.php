<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_land_legalities', function (Blueprint $table): void {
            $table->string('document_file_disk', 32)->nullable()->after('digital_archive_link_id');
            $table->string('document_file_path')->nullable()->after('document_file_disk');
            $table->string('document_file_name')->nullable()->after('document_file_path');
            $table->string('document_file_mime', 120)->nullable()->after('document_file_name');
            $table->unsignedBigInteger('document_file_size')->nullable()->after('document_file_mime');
            $table->string('document_file_checksum', 64)->nullable()->after('document_file_size');
        });
    }

    public function down(): void
    {
        Schema::table('village_land_legalities', function (Blueprint $table): void {
            $table->dropColumn([
                'document_file_disk',
                'document_file_path',
                'document_file_name',
                'document_file_mime',
                'document_file_size',
                'document_file_checksum',
            ]);
        });
    }
};
