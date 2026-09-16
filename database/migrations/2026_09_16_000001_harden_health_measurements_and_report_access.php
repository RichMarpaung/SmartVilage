<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_exports', function (Blueprint $table): void {
            $table->json('access_scope')->nullable();
        });
        Schema::table('resident_health_measurements', function (Blueprint $table): void {
            $table->foreignId('access_village_id')->nullable()->constrained('villages')->restrictOnDelete();
            $table->uuid('submission_token')->nullable()->unique();
            $table->foreignId('supersedes_id')->nullable()->unique()->constrained('resident_health_measurements')->restrictOnDelete();
            $table->text('correction_reason')->nullable();
            $table->dropForeign(['resident_id']);
            $table->foreign('resident_id')->references('id')->on('residents')->restrictOnDelete();
        });

        // Freeze the current access boundary, not the historical place of care.
        DB::table('resident_health_measurements')->update([
            'access_village_id' => DB::raw('(SELECT village_id FROM residents WHERE residents.id = resident_health_measurements.resident_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('report_exports', fn (Blueprint $table) => $table->dropColumn('access_scope'));
        Schema::table('resident_health_measurements', function (Blueprint $table): void {
            $table->dropForeign(['access_village_id']);
            $table->dropForeign(['supersedes_id']);
            $table->dropForeign(['resident_id']);
            $table->dropUnique(['submission_token']);
            $table->dropUnique(['supersedes_id']);
            $table->dropColumn(['access_village_id', 'submission_token', 'supersedes_id', 'correction_reason']);
            $table->foreign('resident_id')->references('id')->on('residents')->cascadeOnDelete();
        });
    }
};
