<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_number_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('letter_type', 20);
            $table->string('classification_code', 30);
            $table->string('number_format', 180);
            $table->unsignedTinyInteger('sequence_digits')->default(3);
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'letter_type']);
        });
        foreach (['birth_registrations', 'death_registrations', 'movement_registrations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('letter_number')->nullable();
                $table->unsignedSmallInteger('number_year')->nullable();
                $table->unsignedBigInteger('number_sequence')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['birth_registrations', 'death_registrations', 'movement_registrations'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['letter_number', 'number_year', 'number_sequence']));
        }
        Schema::dropIfExists('letter_number_settings');
    }
};
