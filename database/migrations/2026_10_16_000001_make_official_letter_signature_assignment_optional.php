<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('official_letter_signatures', function (Blueprint $table) {
            $table->foreignId('village_official_assignment_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Existing account-based signatures have no assignment to restore.
    }
};
