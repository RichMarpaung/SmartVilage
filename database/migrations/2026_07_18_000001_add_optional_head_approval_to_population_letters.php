<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['birth_registrations', 'death_registrations', 'movement_registrations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->boolean('approval_required')->default(false)->after('status');
                $table->text('approval_reason')->nullable()->after('approval_required');
                $table->foreignId('verified_by')->nullable()->after('submitted_by')->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable()->after('verified_by');
                $table->foreignId('approved_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->index(['status', 'approval_required']);
            });
        }
    }

    public function down(): void
    {
        foreach (['birth_registrations', 'death_registrations', 'movement_registrations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['status', 'approval_required']);
                $table->dropConstrainedForeignId('verified_by');
                $table->dropConstrainedForeignId('approved_by');
                $table->dropColumn(['approval_required', 'approval_reason', 'verified_at', 'approved_at']);
            });
        }
    }
};
