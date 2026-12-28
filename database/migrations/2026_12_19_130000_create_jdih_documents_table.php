<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jdih_documents', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('village_id')->nullable()->constrained()->nullOnDelete();
            $table->string('document_type', 100)->index();
            $table->string('title');
            $table->string('regulation_number', 120)->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->string('main_entry_heading')->nullable();
            $table->string('subject')->nullable();
            $table->string('stipulated_place', 120)->nullable();
            $table->date('stipulated_at')->nullable();
            $table->date('promulgated_at')->nullable();
            $table->date('effective_at')->nullable();
            $table->string('source', 150)->nullable();
            $table->string('language', 80)->default('Indonesia');
            $table->string('legal_field', 150)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('status', 40)->default('BERLAKU')->index();
            $table->text('abstract')->nullable();
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->string('document_mime', 120)->nullable();
            $table->unsignedBigInteger('document_size')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jdih_documents');
    }
};
