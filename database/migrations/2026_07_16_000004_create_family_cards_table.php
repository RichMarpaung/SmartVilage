<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('number', 16)->unique();
            $table->foreignId('head_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->text('address');
            $table->foreignId('village_id')->constrained('villages')->restrictOnDelete();
            $table->foreignId('hamlet_id')->nullable()->constrained('hamlets')->nullOnDelete();
            $table->foreignId('neighborhood_unit_id')->nullable()->constrained('neighborhood_units')->nullOnDelete();
            $table->date('issued_date')->nullable();
            $table->string('status', 16)->default('ACTIVE')->index();
            $table->timestamps();
        });

        DB::table('residents')
            ->whereNotNull('family_card_number')
            ->where('family_card_number', '!=', '')
            ->orderBy('id')
            ->get()
            ->groupBy('family_card_number')
            ->each(function ($residents, string $number): void {
                $head = $residents->firstWhere('family_relationship', 'HEAD') ?? $residents->first();

                DB::table('family_cards')->insert([
                    'uid' => (string) Str::ulid(),
                    'number' => $number,
                    'head_resident_id' => $head->id,
                    'address' => $head->current_address,
                    'village_id' => $head->village_id,
                    'hamlet_id' => $head->hamlet_id,
                    'neighborhood_unit_id' => $head->neighborhood_unit_id,
                    'status' => 'ACTIVE',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_cards');
    }
};
