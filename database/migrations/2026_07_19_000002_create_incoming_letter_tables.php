<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['village_id', 'type', 'year']);
        });

        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('agenda_number')->nullable();
            $table->unsignedSmallInteger('agenda_year')->nullable();
            $table->unsignedBigInteger('agenda_sequence')->nullable();
            $table->string('letter_number');
            $table->string('sender_name');
            $table->string('sender_institution')->nullable();
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('subject');
            $table->text('summary')->nullable();
            $table->string('classification_code')->nullable();
            $table->string('security_level', 24)->default('NORMAL');
            $table->string('priority', 24)->default('NORMAL');
            $table->string('status', 32)->default('RECEIVED')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registered_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'agenda_year', 'agenda_sequence']);
            $table->index(['village_id', 'received_date']);
            $table->index(['village_id', 'letter_number']);
        });

        Schema::create('incoming_letter_attachments', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('incoming_letter_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('letter_dispositions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('incoming_letter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('letter_dispositions')->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->text('instruction');
            $table->date('due_date')->nullable();
            $table->string('priority', 24)->default('NORMAL');
            $table->string('status', 24)->default('PENDING')->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->timestamps();
            $table->index(['to_user_id', 'status']);
        });

        Schema::create('disposition_events', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('letter_disposition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->text('notes')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('disposition_events');
        Schema::dropIfExists('letter_dispositions');
        Schema::dropIfExists('incoming_letter_attachments');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('letter_number_sequences');
    }
};
