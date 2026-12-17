<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_infrastructures', function (Blueprint $table): void {
            $table->string('facility_type', 80)->nullable()->after('name');
            $table->string('religion_type', 40)->nullable()->after('facility_type');
            $table->string('manager_name', 140)->nullable()->after('ownership');
            $table->string('leader_name', 140)->nullable()->after('manager_name');
            $table->string('leader_role', 80)->nullable()->after('leader_name');
            $table->string('leader_phone', 40)->nullable()->after('leader_role');
            $table->string('capacity', 80)->nullable()->after('leader_phone');
            $table->decimal('latitude', 10, 7)->nullable()->after('location_text');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('village_infrastructures', function (Blueprint $table): void {
            $table->dropColumn([
                'facility_type',
                'religion_type',
                'manager_name',
                'leader_name',
                'leader_role',
                'leader_phone',
                'capacity',
                'latitude',
                'longitude',
            ]);
        });
    }
};
