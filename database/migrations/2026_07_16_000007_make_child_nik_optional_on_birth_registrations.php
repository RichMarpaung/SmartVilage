<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('birth_registrations', function (Blueprint $table) {
            $table->string('child_nik', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('birth_registrations', function (Blueprint $table) {
            $table->string('child_nik', 32)->nullable(false)->change();
        });
    }
};
