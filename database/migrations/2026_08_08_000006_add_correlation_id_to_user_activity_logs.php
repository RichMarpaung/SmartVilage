<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_activity_logs', function (Blueprint $table): void {
            $table->string('correlation_id', 100)->nullable()->after('active_role_code')->index();
        });
    }

    public function down(): void
    {
        Schema::table('user_activity_logs', function (Blueprint $table): void {
            $table->dropColumn('correlation_id');
        });
    }
};
