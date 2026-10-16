<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('village_assets', function (Blueprint $table) {
                $table->unsignedBigInteger('responsible_user_id')->nullable();
            });

            return;
        }

        Schema::table('village_assets', function (Blueprint $table) {
            $table->foreignId('responsible_user_id')->nullable()->after('responsible_official_assignment_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('village_assets', function (Blueprint $table) {
                $table->dropColumn('responsible_user_id');
            });

            return;
        }

        Schema::table('village_assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_user_id');
        });
    }
};
