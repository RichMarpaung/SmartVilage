<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_prodeskel_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->json('payload');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['village_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_prodeskel_entries');
    }
};
