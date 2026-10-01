<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_routing_rules', function (Blueprint $table): void {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('complaint_category_id')->constrained()->restrictOnDelete();
            $table->string('urgency', 16)->default('NORMAL');
            $table->unsignedInteger('response_sla_minutes');
            $table->unsignedInteger('resolution_sla_minutes');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'complaint_category_id', 'urgency'], 'complaint_route_category_urgency_unique');
        });
        Schema::create('complaint_routing_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('complaint_routing_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['complaint_routing_rule_id', 'user_id'], 'complaint_route_user_unique');
        });
        Schema::table('complaints', function (Blueprint $table): void {
            $table->string('urgency', 16)->default('NORMAL')->index();
            $table->unsignedInteger('response_sla_minutes')->nullable();
            $table->unsignedInteger('resolution_sla_minutes')->nullable();
            $table->timestamp('response_due_at')->nullable();
        });
        Schema::table('complaint_assignments', function (Blueprint $table): void {
            $table->foreignId('institution_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('response_due_at')->nullable();
        });
        foreach (['KEBAKARAN' => 'Kebakaran', 'KECELAKAAN' => 'Kecelakaan'] as $code => $name) {
            if (! DB::table('complaint_categories')->whereNull('village_id')->where('code', $code)->exists()) {
                DB::table('complaint_categories')->insert([
                    'uid' => (string) Str::ulid(), 'code' => $code, 'name' => $name,
                    'description' => 'Tujuan penerima dan SLA darurat perlu diatur sesuai tupoksi wilayah.',
                    'default_priority' => 'URGENT', 'verification_sla_hours' => 1, 'resolution_sla_hours' => 2,
                    'requires_location' => true, 'requires_resolution_evidence' => false, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('complaint_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn('response_due_at');
        });
        Schema::table('complaints', function (Blueprint $table): void {
            $table->dropIndex(['urgency']);
            $table->dropColumn(['urgency', 'response_sla_minutes', 'resolution_sla_minutes', 'response_due_at']);
        });
        Schema::dropIfExists('complaint_routing_recipients');
        Schema::dropIfExists('complaint_routing_rules');
    }
};
