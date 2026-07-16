<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = [
        'provinces',
        'regencies',
        'districts',
        'villages',
        'hamlets',
        'neighborhood_units',
        'positions',
        'institutions',
        'system_references',
        'roles',
        'permissions',
        'masyarakat',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'uid')) {
                Schema::table($table, function (Blueprint $table): void {
                    $table->string('uid', 26)->nullable()->unique()->after('id');
                });
            }

            DB::table($table)
                ->whereNull('uid')
                ->orderBy('id')
                ->select('id')
                ->chunkById(1000, function ($records) use ($table): void {
                    foreach ($records as $record) {
                        DB::table($table)
                            ->where('id', $record->id)
                            ->update(['uid' => (string) Str::ulid()]);
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            if (Schema::hasColumn($table, 'uid')) {
                Schema::table($table, function (Blueprint $table): void {
                    $table->dropColumn('uid');
                });
            }
        }
    }
};
