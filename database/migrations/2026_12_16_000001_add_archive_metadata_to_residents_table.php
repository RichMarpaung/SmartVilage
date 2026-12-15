<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->string('archive_reason', 40)->nullable()->after('archived_by');
            $table->text('archive_note')->nullable()->after('archive_reason');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->dropColumn(['archive_reason', 'archive_note']);
        });
    }
};
