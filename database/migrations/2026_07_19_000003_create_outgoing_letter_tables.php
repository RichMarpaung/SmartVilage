<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('letter_number')->nullable();
            $table->unsignedSmallInteger('number_year')->nullable();
            $table->unsignedBigInteger('number_sequence')->nullable();
            $table->date('letter_date')->nullable();
            $table->string('recipient_name');
            $table->string('recipient_institution')->nullable();
            $table->text('recipient_address')->nullable();
            $table->string('subject');
            $table->longText('body');
            $table->string('classification_code')->nullable();
            $table->string('security_level', 24)->default('NORMAL');
            $table->string('priority', 24)->default('NORMAL');
            $table->string('status', 32)->default('DRAFT')->index();
            $table->foreignId('signer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('prechecked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('prechecked_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('numbered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('numbered_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('revision_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revision_requested_at')->nullable();
            $table->text('revision_note')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'number_year', 'number_sequence']);
            $table->index(['village_id', 'letter_date']);
        });

        Schema::create('outgoing_letter_versions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('outgoing_letter_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('stage', 24)->default('DRAFT');
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['outgoing_letter_id', 'version_number'], 'outgoing_letter_version_unique');
        });

        Schema::create('letter_distributions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('outgoing_letter_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('destination');
            $table->text('notes')->nullable();
            $table->string('proof_disk', 32)->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('distributed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('distributed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_distributions');
        Schema::dropIfExists('outgoing_letter_versions');
        Schema::dropIfExists('outgoing_letters');
    }
};
