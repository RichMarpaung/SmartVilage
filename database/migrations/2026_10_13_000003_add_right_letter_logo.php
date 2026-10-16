<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_letter_settings', fn (Blueprint $table) => $table->string('template_right_logo_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('village_letter_settings', fn (Blueprint $table) => $table->dropColumn('template_right_logo_path'));
    }
};
