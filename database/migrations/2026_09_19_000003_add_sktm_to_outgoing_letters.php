<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->string('letter_type', 32)->default('GENERAL')->index();
            $table->foreignId('resident_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('sktm_details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resident_id');
            $table->dropColumn(['letter_type', 'sktm_details']);
        });
    }
};
