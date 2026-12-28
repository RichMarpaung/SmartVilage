<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_education_institutions', function (Blueprint $table): void {
            $table->string('supporting_document_path', 255)->nullable()->after('notes');
            $table->string('supporting_document_name', 255)->nullable()->after('supporting_document_path');
            $table->string('supporting_document_mime', 80)->nullable()->after('supporting_document_name');
        });
    }

    public function down(): void
    {
        Schema::table('village_education_institutions', function (Blueprint $table): void {
            $table->dropColumn([
                'supporting_document_path',
                'supporting_document_name',
                'supporting_document_mime',
            ]);
        });
    }
};
