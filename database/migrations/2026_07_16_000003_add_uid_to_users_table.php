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
        Schema::table('users', function (Blueprint $table) {
            $table->string('uid', 26)->nullable()->unique()->after('id');
        });

        DB::table('users')->whereNull('uid')->orderBy('id')->eachById(
            fn ($user) => DB::table('users')->where('id', $user->id)->update([
                'uid' => (string) Str::ulid(),
            ]),
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['uid']);
            $table->dropColumn('uid');
        });
    }
};
