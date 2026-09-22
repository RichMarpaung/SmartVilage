<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_land_parcels', function (Blueprint $table): void {
            $table->string('status', 24)->default('DRAFT')->after('total_area_sqm');
            $table->unsignedInteger('version')->default(1)->after('status');
        });

        foreach (['village_land_right_allocations', 'village_land_use_allocations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->index('village_land_parcel_id', $tableName === 'village_land_right_allocations' ? 'land_right_parcel_idx' : 'land_use_parcel_idx');
                $table->dropUnique($tableName === 'village_land_right_allocations' ? 'village_land_right_unique' : 'village_land_use_unique');
                $table->string('current_key', 16)->nullable()->default('CURRENT');
                $table->string('source', 24)->default('LAND_REGISTER');
                $table->timestamp('valid_from')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('end_reason')->nullable();
            });
        }
        DB::table('village_land_right_allocations')->whereNull('valid_from')->update(['valid_from' => DB::raw('created_at')]);
        DB::table('village_land_use_allocations')->whereNull('valid_from')->update(['valid_from' => DB::raw('created_at')]);
        Schema::table('village_land_right_allocations', fn (Blueprint $table) => $table->unique(['village_land_parcel_id', 'right_type', 'current_key'], 'land_right_current_unique'));
        Schema::table('village_land_use_allocations', fn (Blueprint $table) => $table->unique(['village_land_parcel_id', 'use_type', 'current_key'], 'land_use_current_unique'));

        Schema::create('village_land_parcel_events', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_land_parcel_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event', 40);
            $table->unsignedInteger('version');
            $table->json('before_payload')->nullable();
            $table->json('after_payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['village_id', 'village_land_parcel_id', 'occurred_at'], 'land_parcel_event_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_land_parcel_events');
        Schema::table('village_land_right_allocations', fn (Blueprint $table) => $table->dropUnique('land_right_current_unique'));
        Schema::table('village_land_use_allocations', fn (Blueprint $table) => $table->dropUnique('land_use_current_unique'));
        foreach (['village_land_right_allocations', 'village_land_use_allocations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('created_by');
                $table->dropConstrainedForeignId('ended_by');
                $table->dropColumn(['current_key', 'source', 'valid_from', 'ended_at', 'end_reason']);
            });
        }
        Schema::table('village_land_right_allocations', fn (Blueprint $table) => $table->unique(['village_land_parcel_id', 'right_type'], 'village_land_right_unique'));
        Schema::table('village_land_use_allocations', fn (Blueprint $table) => $table->unique(['village_land_parcel_id', 'use_type'], 'village_land_use_unique'));
        Schema::table('village_land_right_allocations', fn (Blueprint $table) => $table->dropIndex('land_right_parcel_idx'));
        Schema::table('village_land_use_allocations', fn (Blueprint $table) => $table->dropIndex('land_use_parcel_idx'));
        Schema::table('village_land_parcels', fn (Blueprint $table) => $table->dropColumn(['status', 'version']));
    }
};
