<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_assistance_programs', function (Blueprint $table): void {
            $table->string('target_recipient_type', 16)->default('FAMILY')->after('required_special_category');
            $table->boolean('criteria_family_head_only')->default(false)->after('target_recipient_type');
            $table->unsignedSmallInteger('criteria_min_age')->nullable()->after('criteria_family_head_only');
            $table->unsignedSmallInteger('criteria_max_age')->nullable()->after('criteria_min_age');
            $table->unsignedBigInteger('criteria_max_income')->nullable()->after('criteria_max_age');
            $table->unsignedTinyInteger('criteria_max_decile')->nullable()->after('criteria_max_income');
            $table->string('criteria_gender', 10)->nullable()->after('criteria_max_decile');
            $table->boolean('criteria_disability_only')->default(false)->after('criteria_gender');
        });
    }

    public function down(): void
    {
        Schema::table('social_assistance_programs', function (Blueprint $table): void {
            $table->dropColumn([
                'target_recipient_type',
                'criteria_family_head_only',
                'criteria_min_age',
                'criteria_max_age',
                'criteria_max_income',
                'criteria_max_decile',
                'criteria_gender',
                'criteria_disability_only',
            ]);
        });
    }
};
