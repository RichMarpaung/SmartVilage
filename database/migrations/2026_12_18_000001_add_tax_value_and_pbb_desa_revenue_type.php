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
        if (! Schema::hasColumn('village_tax_objects', 'tax_value')) {
            Schema::table('village_tax_objects', function (Blueprint $table): void {
                $table->decimal('tax_value', 15, 2)->nullable()->after('building_area_sqm');
            });
        }

        if (! DB::table('village_revenue_types')->where('code', 'PBB_DESA')->exists()) {
            $now = now();
            DB::table('village_revenue_types')->insert([
                'uid' => (string) Str::ulid(),
                'village_id' => null,
                'code' => 'PBB_DESA',
                'name' => 'PBB Desa',
                'category' => 'TAX',
                'authority_type' => 'VILLAGE_LEVY',
                'billing_cycle' => 'ANNUAL',
                'requires_object' => true,
                'object_number_label' => 'NOP / Nomor SPPT',
                'description' => 'Pencatatan tagihan Pajak Bumi dan Bangunan (PBB Desa).',
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('village_tax_objects', 'tax_value')) {
            Schema::table('village_tax_objects', function (Blueprint $table): void {
                $table->dropColumn('tax_value');
            });
        }

        DB::table('village_revenue_types')->where('code', 'PBB_DESA')->delete();
    }
};
