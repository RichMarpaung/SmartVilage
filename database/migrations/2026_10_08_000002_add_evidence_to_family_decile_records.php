<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_decile_records', function (Blueprint $table): void {
            $table->string('evidence_path', 500);
            $table->string('evidence_original_name');
            $table->string('evidence_mime', 100);
            $table->unsignedBigInteger('evidence_size');
            $table->string('evidence_checksum', 64);
        });
    }

    public function down(): void
    {
        Schema::table('family_decile_records', function (Blueprint $table): void {
            $table->dropColumn(['evidence_path', 'evidence_original_name', 'evidence_mime', 'evidence_size', 'evidence_checksum']);
        });
    }
};
