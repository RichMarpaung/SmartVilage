<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->foreignId('family_card_id')->nullable()->after('family_card_number')->constrained('family_cards')->nullOnDelete();
            $table->string('nickname')->nullable()->after('full_name');
            $table->string('literacy_code', 16)->nullable()->after('education');
            $table->text('notes')->nullable()->after('life_status');
            $table->index(['village_id', 'family_card_id']);
        });

        DB::table('residents')->orderBy('id')->eachById(function (object $resident): void {
            if (! $resident->family_card_number) {
                return;
            }

            $cardId = DB::table('family_cards')
                ->where('number', $resident->family_card_number)
                ->where('village_id', $resident->village_id)
                ->value('id');
            if ($cardId) {
                DB::table('residents')->where('id', $resident->id)->update(['family_card_id' => $cardId]);
            }
        });

        Schema::table('resident_documents', function (Blueprint $table): void {
            $table->foreignId('issued_regency_id')->nullable()->after('issued_on')->constrained('regencies')->nullOnDelete();
            $table->string('issued_place_manual')->nullable()->after('issued_regency_id');
            $table->string('issued_place_manual_reason')->nullable()->after('issued_place_manual');
        });

        Schema::table('birth_registrations', function (Blueprint $table): void {
            $table->string('citizenship', 32)->default('INDONESIAN_CITIZEN')->after('gender');
        });

        Schema::table('movement_registrations', function (Blueprint $table): void {
            $table->string('nickname')->nullable()->after('full_name');
            $table->string('citizenship', 32)->default('INDONESIAN_CITIZEN')->after('gender');
            $table->string('family_relationship', 32)->default('OTHER')->after('citizenship');
            $table->foreignId('local_hamlet_id')->nullable()->after('destination_village_id')->constrained('hamlets')->nullOnDelete();
            $table->foreignId('local_neighborhood_unit_id')->nullable()->after('local_hamlet_id')->constrained('neighborhood_units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movement_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('local_neighborhood_unit_id');
            $table->dropConstrainedForeignId('local_hamlet_id');
            $table->dropColumn(['nickname', 'citizenship', 'family_relationship']);
        });
        Schema::table('birth_registrations', fn (Blueprint $table) => $table->dropColumn('citizenship'));
        Schema::table('resident_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('issued_regency_id');
            $table->dropColumn(['issued_place_manual', 'issued_place_manual_reason']);
        });
        Schema::table('residents', function (Blueprint $table): void {
            $table->dropIndex(['village_id', 'family_card_id']);
            $table->dropConstrainedForeignId('family_card_id');
            $table->dropColumn(['nickname', 'literacy_code', 'notes']);
        });
    }
};
