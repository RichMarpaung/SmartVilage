<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_organizations', function (Blueprint $table): void {
            $table->string('logo_path', 255)->nullable()->after('name');
            $table->string('logo_mime', 80)->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('village_organizations', function (Blueprint $table): void {
            $table->dropColumn(['logo_path', 'logo_mime']);
        });
    }
};
