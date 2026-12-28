<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('political_party_cadres', function (Blueprint $table): void {
            $table->string('sk_document_path', 255)->nullable()->after('kta_number');
            $table->string('sk_document_name', 255)->nullable()->after('sk_document_path');
            $table->string('sk_document_mime', 120)->nullable()->after('sk_document_name');
        });
    }

    public function down(): void
    {
        Schema::table('political_party_cadres', function (Blueprint $table): void {
            $table->dropColumn(['sk_document_path', 'sk_document_name', 'sk_document_mime']);
        });
    }
};
