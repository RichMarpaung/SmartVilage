<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_official_assignments', function (Blueprint $table): void {
            $table->json('cv_profile')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('village_official_assignments', function (Blueprint $table): void {
            $table->dropColumn('cv_profile');
        });
    }
};
