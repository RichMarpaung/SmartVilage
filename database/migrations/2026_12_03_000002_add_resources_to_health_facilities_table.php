<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_facilities', function (Blueprint $table): void {
            $table->unsignedSmallInteger('ambulance_count')->default(0)->after('bpjs_partner');
            $table->unsignedSmallInteger('bed_count')->default(0)->after('ambulance_count');
            $table->unsignedSmallInteger('doctor_count')->default(0)->after('bed_count');
            $table->unsignedSmallInteger('midwife_count')->default(0)->after('doctor_count');
            $table->unsignedSmallInteger('nurse_count')->default(0)->after('midwife_count');
            $table->boolean('has_inpatient')->default(false)->after('nurse_count');
            $table->boolean('has_maternity')->default(false)->after('has_inpatient');
            $table->boolean('has_lab')->default(false)->after('has_maternity');
            $table->boolean('has_pharmacy')->default(false)->after('has_lab');
            $table->json('available_services')->nullable()->after('has_pharmacy');
        });
    }

    public function down(): void
    {
        Schema::table('health_facilities', function (Blueprint $table): void {
            $table->dropColumn([
                'ambulance_count',
                'bed_count',
                'doctor_count',
                'midwife_count',
                'nurse_count',
                'has_inpatient',
                'has_maternity',
                'has_lab',
                'has_pharmacy',
                'available_services',
            ]);
        });
    }
};
