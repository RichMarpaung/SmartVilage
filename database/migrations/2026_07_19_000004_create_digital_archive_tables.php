<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_archives', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->nullableMorphs('source');
            $table->string('archive_number');
            $table->string('title');
            $table->string('category', 64);
            $table->string('classification_code')->nullable();
            $table->text('description')->nullable();
            $table->date('document_date')->nullable();
            $table->date('retention_until')->nullable();
            $table->string('access_level', 24)->default('INTERNAL');
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->string('ocr_status', 32)->default('NOT_REQUESTED')->index();
            $table->longText('search_text')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'archive_number']);
            $table->unique(['source_type', 'source_id']);
            $table->index(['village_id', 'category', 'document_date']);
            $table->index(['village_id', 'retention_until']);
        });

        Schema::create('digital_archive_versions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('digital_archive_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('variant_type', 32)->default('ORIGINAL');
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->boolean('is_current')->default(true);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['digital_archive_id', 'version_number'], 'digital_archive_version_unique');
            $table->index(['digital_archive_id', 'is_current']);
        });

        Schema::create('village_documents', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('digital_archive_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('document_type', 64);
            $table->string('document_number')->nullable();
            $table->string('title');
            $table->date('document_date')->nullable();
            $table->string('status', 24)->default('ACTIVE');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['village_id', 'document_type']);
        });

        Schema::create('ocr_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('digital_archive_version_id')->constrained()->cascadeOnDelete();
            $table->string('engine', 32)->default('TESSERACT');
            $table->string('languages', 32)->default('ind+eng');
            $table->string('status', 32)->default('PENDING')->index();
            $table->longText('raw_text')->nullable();
            $table->longText('corrected_text')->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('metadata_suggestions')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('queued_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('archive_retention_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('digital_archive_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 32);
            $table->date('previous_retention_until')->nullable();
            $table->date('new_retention_until')->nullable();
            $table->text('reason');
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('decided_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_retention_decisions');
        Schema::dropIfExists('ocr_jobs');
        Schema::dropIfExists('village_documents');
        Schema::dropIfExists('digital_archive_versions');
        Schema::dropIfExists('digital_archives');
    }
};
