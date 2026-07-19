<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('birth_registrations', function (Blueprint $table) {
            $table->foreignId('mother_resident_id')->nullable()->change();
            $table->string('mother_name')->nullable()->after('father_resident_id');
            $table->string('mother_nik', 32)->nullable()->after('mother_name');
            $table->string('father_name')->nullable()->after('mother_nik');
            $table->string('father_nik', 32)->nullable()->after('father_name');
        });

        DB::table('birth_registrations')->orderBy('id')->get()->each(function (object $registration): void {
            $mother = $registration->mother_resident_id ? DB::table('residents')->find($registration->mother_resident_id) : null;
            $father = $registration->father_resident_id ? DB::table('residents')->find($registration->father_resident_id) : null;

            DB::table('birth_registrations')->where('id', $registration->id)->update([
                'mother_name' => $mother?->full_name,
                'mother_nik' => $mother?->nik,
                'father_name' => $father?->full_name,
                'father_nik' => $father?->nik,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('birth_registrations', function (Blueprint $table) {
            $table->dropColumn(['mother_name', 'mother_nik', 'father_name', 'father_nik']);
            $table->foreignId('mother_resident_id')->nullable(false)->change();
        });
    }
};
