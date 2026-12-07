<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->index(['village_id', 'verification_status', 'life_status'], 'idx_res_village_verif_life');
            $table->index(['village_id', 'full_name'], 'idx_res_village_name');
            $table->index(['village_id', 'hamlet_id', 'neighborhood_unit_id'], 'idx_res_village_hamlet_rt');
            $table->index('family_card_number', 'idx_res_family_card_num');
        });

        Schema::table('family_cards', function (Blueprint $table) {
            $table->index(['village_id', 'status'], 'idx_fc_village_status');
            $table->index(['village_id', 'number'], 'idx_fc_village_number');
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->index(['village_id', 'urgency', 'status', 'response_due_at'], 'idx_comp_urgency_status_due');
            $table->index(['village_id', 'category_id', 'status'], 'idx_comp_village_cat_status');
        });

        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->index(['village_id', 'status'], 'idx_in_letters_village_status');
        });

        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->index(['village_id', 'status'], 'idx_out_letters_village_status');
        });

        Schema::table('social_assistance_applications', function (Blueprint $table) {
            $table->index(['social_assistance_program_id', 'status', 'created_at'], 'idx_bansos_app_prog_status_date');
        });

        Schema::table('village_finance_transactions', function (Blueprint $table) {
            $table->index(['village_id', 'status', 'transaction_date'], 'idx_fin_tx_village_status_date');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropIndex('idx_res_village_verif_life');
            $table->dropIndex('idx_res_village_name');
            $table->dropIndex('idx_res_village_hamlet_rt');
            $table->dropIndex('idx_res_family_card_num');
        });

        Schema::table('family_cards', function (Blueprint $table) {
            $table->dropIndex('idx_fc_village_status');
            $table->dropIndex('idx_fc_village_number');
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex('idx_comp_urgency_status_due');
            $table->dropIndex('idx_comp_village_cat_status');
        });

        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->dropIndex('idx_in_letters_village_status');
        });

        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->dropIndex('idx_out_letters_village_status');
        });

        Schema::table('social_assistance_applications', function (Blueprint $table) {
            $table->dropIndex('idx_bansos_app_prog_status_date');
        });

        Schema::table('village_finance_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_fin_tx_village_status_date');
        });
    }
};
