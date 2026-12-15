<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_infrastructures', function (Blueprint $table) {
            $table->foreignId('village_land_parcel_id')
                ->nullable()
                ->after('hamlet_id')
                ->constrained('village_land_parcels')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('village_infrastructures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('village_land_parcel_id');
        });
    }
};
