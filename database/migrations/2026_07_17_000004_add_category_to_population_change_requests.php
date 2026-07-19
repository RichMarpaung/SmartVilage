<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('population_change_requests', function (Blueprint $table) {
            $table->string('category', 32)->nullable()->after('type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('population_change_requests', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
