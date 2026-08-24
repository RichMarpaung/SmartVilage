<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('stay_status', 32)->nullable()->after('resident_status');
            $table->date('residing_since')->nullable()->after('stay_status');
            $table->string('contact_phone', 32)->nullable()->after('residing_since');
            $table->string('contact_email')->nullable()->after('contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('residents', fn (Blueprint $table) => $table->dropColumn(['stay_status', 'residing_since', 'contact_phone', 'contact_email']));
    }
};
