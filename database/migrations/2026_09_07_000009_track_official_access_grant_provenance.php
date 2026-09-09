<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('official_access_grants', fn (Blueprint $table) => $table->boolean('role_attached_by_grant')->default(false)->after('scope_id'));
    }

    public function down(): void
    {
        Schema::table('official_access_grants', fn (Blueprint $table) => $table->dropColumn('role_attached_by_grant'));
    }
};
