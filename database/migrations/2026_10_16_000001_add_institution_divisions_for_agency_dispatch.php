<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_divisions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['institution_id', 'code']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('institution_division_id')
                ->nullable()
                ->after('institution_id')
                ->constrained('institution_divisions')
                ->nullOnDelete();
        });

        Schema::table('complaint_assignments', function (Blueprint $table): void {
            $table->foreignId('institution_division_id')
                ->nullable()
                ->after('institution_id')
                ->constrained('institution_divisions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('complaint_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institution_division_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institution_division_id');
        });

        Schema::dropIfExists('institution_divisions');
    }
};
