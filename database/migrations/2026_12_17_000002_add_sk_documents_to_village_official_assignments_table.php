<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_official_assignments', function (Blueprint $table): void {
            $table->string('appointment_document_path')->nullable()->after('appointment_decision_date');
            $table->string('dismissal_document_path')->nullable()->after('dismissal_decision_date');
        });
    }

    public function down(): void
    {
        Schema::table('village_official_assignments', function (Blueprint $table): void {
            $table->dropColumn(['appointment_document_path', 'dismissal_document_path']);
        });
    }
};
