<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_infrastructures', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 36)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->string('category_group', 40)->index();
            $table->string('sub_category', 80)->index();
            $table->string('name', 160);
            $table->decimal('good_qty', 12, 2)->default(0);
            $table->decimal('damaged_qty', 12, 2)->default(0);
            $table->string('unit', 30)->default('unit');
            $table->string('availability_status', 20)->default('ADA');
            $table->string('condition_status', 25)->default('BAIK');
            $table->string('ownership', 60)->nullable();
            $table->foreignId('hamlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location_text', 180)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'category_group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_infrastructures');
    }
};
