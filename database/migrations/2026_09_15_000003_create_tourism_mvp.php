<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tourism_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('tourism_destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('tourism_category_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('operating_hours')->nullable();
            $table->json('facilities')->nullable();
            $table->enum('operational_status', ['ACTIVE', 'TEMPORARILY_CLOSED', 'INACTIVE'])->default('ACTIVE');
            $table->text('duplicate_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['village_id', 'code']);
            $table->index(['village_id', 'operational_status', 'deleted_at'], 'tourism_destination_scope_idx');
        });
        Schema::create('tourism_attractions', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tourism_destination_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->enum('type', ['CULTURE', 'ART', 'CRAFT', 'AGRICULTURE', 'FISHERY', 'EDUCATION', 'OTHER']);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['tourism_destination_id', 'code']);
        });
        Schema::create('tourism_destination_media', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tourism_destination_id')->constrained()->restrictOnDelete();
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('size_bytes');
            $table->text('caption')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['disk', 'path']);
            $table->index(['tourism_destination_id', 'deleted_at'], 'tourism_destination_media_idx');
        });
        Schema::create('tourism_daily_visits', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('tourism_destination_id')->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->unsignedInteger('domestic_count')->default(0);
            $table->unsignedInteger('international_count')->default(0);
            $table->unsignedInteger('unclassified_count')->default(0);
            $table->enum('status', ['RECORDED', 'CANCELLED'])->default('RECORDED');
            $table->enum('source_type', ['GUEST_BOOK', 'MANUAL_COUNTER', 'OTHER']);
            $table->string('source_note', 500);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('lock_version')->default(1);
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['tourism_destination_id', 'visit_date']);
            $table->index(['visit_date', 'status']);
        });

        $this->createIntegrityTriggers();
    }

    private function createIntegrityTriggers(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }
        foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $suffix => $operation) {
            DB::unprepared("CREATE TRIGGER tourism_destination_values_{$suffix} BEFORE {$operation} ON tourism_destinations WHEN NEW.latitude < -90 OR NEW.latitude > 90 OR NEW.longitude < -180 OR NEW.longitude > 180 OR NEW.operational_status NOT IN ('ACTIVE','TEMPORARILY_CLOSED','INACTIVE') BEGIN SELECT RAISE(ABORT, 'Data destinasi tidak valid'); END");
            DB::unprepared("CREATE TRIGGER tourism_visit_values_{$suffix} BEFORE {$operation} ON tourism_daily_visits WHEN NEW.domestic_count < 0 OR NEW.international_count < 0 OR NEW.unclassified_count < 0 OR NEW.lock_version < 1 OR NEW.status NOT IN ('RECORDED','CANCELLED') OR (NEW.status = 'CANCELLED' AND (NEW.cancellation_reason IS NULL OR NEW.cancelled_by IS NULL OR NEW.cancelled_at IS NULL)) OR (NEW.status = 'RECORDED' AND (NEW.cancellation_reason IS NOT NULL OR NEW.cancelled_by IS NOT NULL OR NEW.cancelled_at IS NOT NULL)) BEGIN SELECT RAISE(ABORT, 'Data kunjungan tidak valid'); END");
        }
    }

    public function down(): void
    {
        foreach (['tourism_destination_values_insert', 'tourism_destination_values_update', 'tourism_visit_values_insert', 'tourism_visit_values_update'] as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
        Schema::dropIfExists('tourism_daily_visits');
        Schema::dropIfExists('tourism_destination_media');
        Schema::dropIfExists('tourism_attractions');
        Schema::dropIfExists('tourism_destinations');
        Schema::dropIfExists('tourism_categories');
    }
};
