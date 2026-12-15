<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_register_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('book_code', 48);
            $table->unsignedSmallInteger('fiscal_year')->default(2026);
            $table->string('entry_number', 120)->nullable();
            $table->date('entry_date')->nullable();
            $table->string('title');
            $table->string('subject_name')->nullable();
            $table->string('location_text')->nullable();
            $table->decimal('amount', 16, 2)->nullable();
            $table->string('status', 32)->default('ACTIVE');
            $table->json('extra')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'book_code', 'fiscal_year'], 'vre_village_book_year_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_register_entries');
    }
};
