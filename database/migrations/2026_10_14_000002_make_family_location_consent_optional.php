<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_card_locations', fn (Blueprint $table) => $table->string('privacy_consent_reference')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('family_card_locations')->whereNull('privacy_consent_reference')->update(['privacy_consent_reference' => '']);
        Schema::table('family_card_locations', fn (Blueprint $table) => $table->string('privacy_consent_reference')->nullable(false)->change());
    }
};
