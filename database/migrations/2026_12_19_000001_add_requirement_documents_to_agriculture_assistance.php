<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agriculture_assistance_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('agriculture_assistance_applications', 'proposal_document_path')) {
                $table->string('proposal_document_path')->nullable()->after('proposal_notes');
                $table->string('proposal_document_name')->nullable()->after('proposal_document_path');
                $table->string('supporting_document_path')->nullable()->after('proposal_document_name');
                $table->string('supporting_document_name')->nullable()->after('supporting_document_path');
                $table->json('requirements_checklist')->nullable()->after('supporting_document_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('agriculture_assistance_applications', function (Blueprint $table): void {
            $cols = array_values(array_filter([
                'proposal_document_path',
                'proposal_document_name',
                'supporting_document_path',
                'supporting_document_name',
                'requirements_checklist',
            ], fn (string $col) => Schema::hasColumn('agriculture_assistance_applications', $col)));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
