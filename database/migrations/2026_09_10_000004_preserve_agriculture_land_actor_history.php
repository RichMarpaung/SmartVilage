<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agriculture_land_actors', function (Blueprint $table): void {
            $table->dropUnique('agri_land_actor_unique');
            $table->index(['agriculture_land_id', 'agriculture_farmer_id', 'role'], 'agri_land_actor_history_idx');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('CREATE UNIQUE INDEX agri_land_actor_one_active_role ON agriculture_land_actors (agriculture_land_id, role) WHERE is_active = 1');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP INDEX IF EXISTS agri_land_actor_one_active_role');
        }

        Schema::table('agriculture_land_actors', function (Blueprint $table): void {
            $table->dropIndex('agri_land_actor_history_idx');
            $table->unique(['agriculture_land_id', 'agriculture_farmer_id', 'role'], 'agri_land_actor_unique');
        });
    }
};
