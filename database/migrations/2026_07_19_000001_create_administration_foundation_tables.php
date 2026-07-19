<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_activity_logs', function (Blueprint $table) {
            $table->nullableMorphs('subject');
            $table->foreignId('village_id')->nullable()->constrained()->nullOnDelete();
            $table->string('active_role_code')->nullable()->index();
        });

        Schema::create('official_delegations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delegator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delegate_id')->constrained('users')->restrictOnDelete();
            $table->string('delegated_role_code');
            $table->json('permissions');
            $table->text('reason');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'delegated_role_code', 'starts_at', 'ends_at'], 'official_delegations_scope_period_index');
            $table->index(['delegate_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_delegations');

        Schema::table('user_activity_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('village_id');
            $table->dropColumn('active_role_code');
            $table->dropMorphs('subject');
        });
    }
};
