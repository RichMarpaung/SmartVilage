<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_cards', function (Blueprint $table) {
            $table->date('registered_at')->nullable()->after('issued_date');
            $table->string('surveyor_name', 100)->nullable()->after('registered_at');
            $table->string('verification_status', 20)->default('VERIFIED')->index()->after('surveyor_name');
            $table->timestamp('verified_at')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->string('contact_phone', 25)->nullable()->after('verified_by');
            $table->string('contact_email', 100)->nullable()->after('contact_phone');
            $table->string('npwp_number', 30)->nullable()->after('contact_email');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_income')->nullable()->after('occupation');
            $table->string('employment_status', 32)->nullable()->after('monthly_income');
            $table->string('education_status', 32)->nullable()->after('education');
            $table->string('school_name', 150)->nullable()->after('education_status');
            $table->string('school_grade', 50)->nullable()->after('school_name');
            $table->string('student_nisn', 20)->nullable()->after('school_grade');
            $table->boolean('has_scholarship')->default(false)->after('student_nisn');
            $table->string('scholarship_type', 100)->nullable()->after('has_scholarship');
            $table->string('bpjs_number', 30)->nullable()->after('scholarship_type');
            $table->string('bpjs_status', 20)->nullable()->after('bpjs_number');
            $table->string('chronic_disease', 255)->nullable()->after('bpjs_status');
            $table->string('healthcare_facility', 150)->nullable()->after('chronic_disease');
            $table->string('npwp_number', 30)->nullable()->after('healthcare_facility');
        });

        Schema::table('family_socioeconomic_profiles', function (Blueprint $table) {
            $table->string('house_type', 50)->nullable()->after('dwelling_status');
            $table->decimal('building_area_sqm', 8, 2)->nullable()->after('house_type');
            $table->decimal('land_area_sqm', 8, 2)->nullable()->after('building_area_sqm');
            $table->unsignedTinyInteger('room_count')->nullable()->after('land_area_sqm');
            $table->unsignedTinyInteger('occupant_count')->nullable()->after('room_count');
            $table->string('latrine_type', 50)->nullable()->after('sanitation');
            $table->string('electricity_power_va', 30)->nullable()->after('electricity_source');
            $table->boolean('has_internet')->default(false)->after('electricity_power_va');
            $table->string('waste_disposal_type', 50)->nullable()->after('cooking_fuel');
            $table->string('drainage_condition', 50)->nullable()->after('waste_disposal_type');
            $table->string('flood_risk', 50)->nullable()->after('drainage_condition');
            $table->string('landslide_risk', 50)->nullable()->after('flood_risk');
            $table->boolean('has_house_asset')->default(false)->after('landslide_risk');
            $table->boolean('has_land_asset')->default(false)->after('has_house_asset');
            $table->boolean('has_vehicle_asset')->default(false)->after('has_land_asset');
            $table->boolean('has_business_asset')->default(false)->after('has_vehicle_asset');
            $table->unsignedTinyInteger('business_count')->default(0)->after('has_business_asset');
            $table->boolean('has_bank_account')->default(false)->after('business_count');
            $table->boolean('has_npwp')->default(false)->after('has_bank_account');
            $table->string('welfare_category', 50)->nullable()->after('has_npwp');
        });

        Schema::create('family_planning_records', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('family_card_id')->constrained('family_cards')->cascadeOnDelete();
            $table->boolean('is_pus')->default(false);
            $table->boolean('is_acceptor')->default(false);
            $table->string('contraceptive_type', 50)->nullable();
            $table->date('service_date')->nullable();
            $table->string('service_place', 100)->nullable();
            $table->unsignedTinyInteger('living_children_count')->default(0);
            $table->unsignedTinyInteger('deceased_children_count')->default(0);
            $table->unsignedTinyInteger('first_marriage_age')->nullable();
            $table->text('notes')->nullable();
            $table->date('assessed_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['family_card_id', 'assessed_at']);
        });

        Schema::create('family_resilience_records', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('family_card_id')->constrained('family_cards')->cascadeOnDelete();
            $table->string('welfare_category', 50)->default('SEJAHTERA_I');
            $table->boolean('joins_bkb')->default(false);
            $table->boolean('joins_bkr')->default(false);
            $table->boolean('joins_bkl')->default(false);
            $table->boolean('joins_uppka')->default(false);
            $table->boolean('joins_pik_r')->default(false);
            $table->string('economic_resilience_status', 50)->nullable();
            $table->string('social_resilience_status', 50)->nullable();
            $table->string('psychological_resilience_status', 50)->nullable();
            $table->string('environmental_resilience_status', 50)->nullable();
            $table->text('resilience_notes')->nullable();
            $table->date('assessed_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['family_card_id', 'assessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_resilience_records');
        Schema::dropIfExists('family_planning_records');

        Schema::table('family_socioeconomic_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'house_type', 'building_area_sqm', 'land_area_sqm', 'room_count', 'occupant_count',
                'latrine_type', 'electricity_power_va', 'has_internet', 'waste_disposal_type',
                'drainage_condition', 'flood_risk', 'landslide_risk', 'has_house_asset', 'has_land_asset',
                'has_vehicle_asset', 'has_business_asset', 'business_count', 'has_bank_account',
                'has_npwp', 'welfare_category',
            ]);
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_income', 'employment_status', 'education_status', 'school_name',
                'school_grade', 'student_nisn', 'has_scholarship', 'scholarship_type',
                'bpjs_number', 'bpjs_status', 'chronic_disease', 'healthcare_facility', 'npwp_number',
            ]);
        });

        Schema::table('family_cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'registered_at', 'surveyor_name', 'verification_status', 'verified_at',
                'contact_phone', 'contact_email', 'npwp_number',
            ]);
        });
    }
};
