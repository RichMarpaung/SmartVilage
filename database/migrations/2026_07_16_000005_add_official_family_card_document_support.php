<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_cards', function (Blueprint $table) {
            $table->string('postal_code', 10)->nullable()->after('address');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->string('marriage_registration_status', 32)->default('UNKNOWN')->after('marital_status');
        });

        Schema::create('family_card_documents', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('family_card_id')->constrained()->cascadeOnDelete();
            $table->date('issued_date');
            $table->string('reference_number')->nullable();
            $table->string('issuer_name');
            $table->string('issuer_nip', 32)->nullable();
            $table->string('pdf_path');
            $table->string('sha256', 64);
            $table->string('source_type', 32)->default('MANUAL_UPLOAD');
            $table->string('verification_status', 16)->default('PENDING')->index();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['family_card_id', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_card_documents');

        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn('marriage_registration_status');
        });

        Schema::table('family_cards', function (Blueprint $table) {
            $table->dropColumn('postal_code');
        });
    }
};
