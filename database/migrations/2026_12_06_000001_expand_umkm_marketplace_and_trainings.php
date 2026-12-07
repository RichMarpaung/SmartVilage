<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umkm_businesses', function (Blueprint $table): void {
            if (! Schema::hasColumn('umkm_businesses', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }
            if (! Schema::hasColumn('umkm_businesses', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('umkm_businesses', 'whatsapp_number')) {
                $table->string('whatsapp_number', 32)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('umkm_businesses', 'instagram_handle')) {
                $table->string('instagram_handle', 120)->nullable()->after('whatsapp_number');
            }
            if (! Schema::hasColumn('umkm_businesses', 'marketplace_url')) {
                $table->string('marketplace_url')->nullable()->after('instagram_handle');
            }
            if (! Schema::hasColumn('umkm_businesses', 'tagline')) {
                $table->string('tagline')->nullable()->after('name');
            }
            if (! Schema::hasColumn('umkm_businesses', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('marketplace_url');
            }
            if (! Schema::hasColumn('umkm_businesses', 'is_published_in_storefront')) {
                $table->boolean('is_published_in_storefront')->default(true)->after('operational_status');
            }
        });

        Schema::table('umkm_products', function (Blueprint $table): void {
            if (! Schema::hasColumn('umkm_products', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('description');
            }
            if (! Schema::hasColumn('umkm_products', 'stock_status')) {
                $table->string('stock_status', 20)->default('AVAILABLE')->after('photo_path');
            }
            if (! Schema::hasColumn('umkm_products', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('is_active');
            }
        });

        if (! Schema::hasTable('umkm_trainings')) {
            Schema::create('umkm_trainings', function (Blueprint $table): void {
                $table->id();
                $table->string('uid', 26)->unique();
                $table->foreignId('village_id')->constrained()->restrictOnDelete();
                $table->string('title');
                $table->string('category', 32)->default('DIGITAL_MARKETING');
                $table->string('organizer')->nullable();
                $table->string('instructor_name')->nullable();
                $table->string('location');
                $table->date('training_date');
                $table->string('start_time', 10)->default('08:30');
                $table->string('end_time', 10)->default('12:00');
                $table->unsignedInteger('quota')->nullable();
                $table->string('status', 20)->default('OPEN');
                $table->text('description')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['village_id', 'training_date', 'status'], 'umkm_training_scope_idx');
            });
        }

        if (! Schema::hasTable('umkm_training_participants')) {
            Schema::create('umkm_training_participants', function (Blueprint $table): void {
                $table->id();
                $table->string('uid', 26)->unique();
                $table->foreignId('umkm_training_id')->constrained()->cascadeOnDelete();
                $table->foreignId('umkm_business_id')->constrained()->cascadeOnDelete();
                $table->string('participant_name')->nullable();
                $table->string('attendance_status', 20)->default('REGISTERED');
                $table->string('certificate_number', 80)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['umkm_training_id', 'umkm_business_id'], 'umkm_training_business_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('umkm_training_participants');
        Schema::dropIfExists('umkm_trainings');

        Schema::table('umkm_products', function (Blueprint $table): void {
            foreach (['is_featured', 'stock_status', 'photo_path'] as $col) {
                if (Schema::hasColumn('umkm_products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('umkm_businesses', function (Blueprint $table): void {
            foreach (['is_published_in_storefront', 'logo_path', 'tagline', 'marketplace_url', 'instagram_handle', 'whatsapp_number', 'longitude', 'latitude'] as $col) {
                if (Schema::hasColumn('umkm_businesses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
