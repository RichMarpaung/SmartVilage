<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hamlets', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });

        Schema::create('community_units', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('hamlet_id')->constrained()->restrictOnDelete();
            $table->string('number', 8);
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['hamlet_id', 'number']);
        });

        Schema::table('neighborhood_units', function (Blueprint $table) {
            $column = $table->foreignId('community_unit_id')->nullable()->after('hamlet_id');
            if (DB::getDriverName() !== 'sqlite') {
                $column->constrained()->restrictOnDelete();
            }
            $table->boolean('is_active')->default(true)->after('rw');
        });

        DB::table('neighborhood_units')->select('hamlet_id', 'rw')->distinct()->orderBy('hamlet_id')->each(function ($row): void {
            $id = DB::table('community_units')->insertGetId([
                'uid' => (string) Str::ulid(), 'hamlet_id' => $row->hamlet_id, 'number' => $row->rw,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('neighborhood_units')->where('hamlet_id', $row->hamlet_id)->where('rw', $row->rw)->update(['community_unit_id' => $id]);
        });

        Schema::create('administrative_address_areas', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('community_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 24);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['village_id', 'type', 'is_active']);
        });

        Schema::table('administrative_area_geometries', function (Blueprint $table) {
            $community = $table->foreignId('community_unit_id')->nullable()->after('hamlet_id');
            $address = $table->foreignId('administrative_address_area_id')->nullable()->after('neighborhood_unit_id');
            if (DB::getDriverName() !== 'sqlite') {
                $community->constrained()->restrictOnDelete();
                $address->constrained(indexName: 'area_geometry_address_area_fk')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('administrative_area_geometries', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->dropColumn(['administrative_address_area_id', 'community_unit_id']);
            } else {
                $table->dropConstrainedForeignId('administrative_address_area_id');
                $table->dropConstrainedForeignId('community_unit_id');
            }
        });
        Schema::dropIfExists('administrative_address_areas');
        Schema::table('neighborhood_units', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->dropColumn(['community_unit_id', 'is_active']);
            } else {
                $table->dropConstrainedForeignId('community_unit_id');
                $table->dropColumn('is_active');
            }
        });
        Schema::dropIfExists('community_units');
        Schema::table('hamlets', fn (Blueprint $table) => $table->dropColumn('is_active'));
    }
};
