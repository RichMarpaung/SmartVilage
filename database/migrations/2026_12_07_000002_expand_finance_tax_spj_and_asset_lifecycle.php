<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_finance_transactions', function (Blueprint $table): void {
            $table->string('tax_type', 24)->nullable()->after('notes');
            $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_type');
            $table->string('tax_billing_code', 64)->nullable()->after('tax_amount');
            $table->date('tax_remitted_at')->nullable()->after('tax_billing_code');
            $table->string('spj_document_path', 500)->nullable()->after('tax_remitted_at');
            $table->timestamp('spj_verified_at')->nullable()->after('spj_document_path');
            $table->foreignId('spj_verified_by')->nullable()->after('spj_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('village_assets', function (Blueprint $table): void {
            $table->unsignedSmallInteger('useful_life_years')->nullable()->after('acquisition_value');
            $table->decimal('residual_value', 18, 2)->default(0)->after('useful_life_years');
            $table->string('disposal_type', 24)->nullable()->after('status');
            $table->string('disposal_document_number', 120)->nullable()->after('disposal_type');
            $table->text('disposal_reason')->nullable()->after('disposal_document_number');
            $table->date('disposed_at')->nullable()->after('disposal_reason');
        });
    }

    public function down(): void
    {
        Schema::table('village_finance_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('spj_verified_by');
            $table->dropColumn([
                'tax_type',
                'tax_amount',
                'tax_billing_code',
                'tax_remitted_at',
                'spj_document_path',
                'spj_verified_at',
            ]);
        });

        Schema::table('village_assets', function (Blueprint $table): void {
            $table->dropColumn([
                'useful_life_years',
                'residual_value',
                'disposal_type',
                'disposal_document_number',
                'disposal_reason',
                'disposed_at',
            ]);
        });
    }
};
