<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')
            ->whereNull('uid')
            ->orderBy('id')
            ->eachById(function (object $role): void {
                DB::table('roles')
                    ->where('id', $role->id)
                    ->whereNull('uid')
                    ->update(['uid' => (string) Str::ulid()]);
            });
    }

    public function down(): void
    {
        // UID adalah identitas publik permanen dan tidak boleh dikosongkan kembali.
    }
};
