<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tourism_destinations', function (Blueprint $table): void {
            $table->string('tagline', 255)->nullable()->after('name');
            $table->unsignedInteger('ticket_price')->default(0)->after('operating_hours');
            $table->string('ticket_note', 255)->nullable()->after('ticket_price');
            $table->string('manager_name', 120)->nullable()->after('ticket_note');
            $table->string('whatsapp_number', 32)->nullable()->after('manager_name');
            $table->string('instagram_handle', 100)->nullable()->after('whatsapp_number');
            $table->boolean('is_published')->default(true)->after('operational_status');
            $table->boolean('is_featured')->default(false)->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('tourism_destinations', function (Blueprint $table): void {
            $table->dropColumn([
                'tagline',
                'ticket_price',
                'ticket_note',
                'manager_name',
                'whatsapp_number',
                'instagram_handle',
                'is_published',
                'is_featured',
            ]);
        });
    }
};
