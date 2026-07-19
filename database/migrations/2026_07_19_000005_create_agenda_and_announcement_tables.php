<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_agendas', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('DRAFT')->index();
            $table->text('outcome')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'starts_at']);
        });

        Schema::create('agenda_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_agenda_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('remind_at')->index();
            $table->string('channel', 24)->default('DATABASE');
            $table->string('status', 24)->default('PENDING')->index();
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->unique(['village_agenda_id', 'recipient_user_id', 'remind_at', 'channel'], 'agenda_reminder_unique');
        });

        Schema::create('village_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->string('audience', 32)->default('INTERNAL');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 32)->default('DRAFT')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('retracted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('retracted_at')->nullable();
            $table->text('retraction_reason')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'status', 'starts_at', 'ends_at'], 'announcement_visibility_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_announcements');
        Schema::dropIfExists('agenda_reminders');
        Schema::dropIfExists('village_agendas');
    }
};
