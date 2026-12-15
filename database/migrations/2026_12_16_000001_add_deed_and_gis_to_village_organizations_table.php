<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('village_organizations', 'deed_document_path')) {
            return;
        }

        Schema::table('village_organizations', function (Blueprint $table) {
            $table->string('deed_document_path')->nullable();
            $table->string('deed_document_name')->nullable();
            $table->string('deed_document_mime', 80)->nullable();
            $table->unsignedBigInteger('deed_document_size')->nullable();
            $table->string('office_address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('village_land_parcel_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('village_organizations', function (Blueprint $table) {
            $table->dropColumn([
                'deed_document_path',
                'deed_document_name',
                'deed_document_mime',
                'deed_document_size',
                'office_address',
                'latitude',
                'longitude',
                'village_land_parcel_id',
            ]);
        });
    }
};
