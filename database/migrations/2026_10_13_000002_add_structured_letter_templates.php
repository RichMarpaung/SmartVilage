<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_letter_settings', function (Blueprint $table) {
            $table->json('header_template')->nullable();
            $table->string('template_logo_path')->nullable();
            $table->json('letter_templates')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('village_letter_settings', fn (Blueprint $table) => $table->dropColumn(['header_template', 'template_logo_path', 'letter_templates']));
    }
};
