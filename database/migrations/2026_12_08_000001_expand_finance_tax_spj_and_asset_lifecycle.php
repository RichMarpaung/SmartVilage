<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_finance_transactions', function (Blueprint $table): void {
            if (! Schema::hasColumn('village_finance_transactions', 'tax_type')) {
                $table->string('tax_type', 24)->nullable()->after('notes');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'tax_amount')) {
                $table->decimal('tax_amount', 16, 2)->default(0)->after('tax_type');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'tax_billing_code')) {
                $table->string('tax_billing_code', 64)->nullable()->after('tax_amount');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'tax_ntpn')) {
                $table->string('tax_ntpn', 64)->nullable()->after('tax_billing_code');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'tax_paid_at')) {
                $table->date('tax_paid_at')->nullable()->after('tax_ntpn');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'spj_document_path')) {
                $table->string('spj_document_path', 500)->nullable()->after('tax_paid_at');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'spj_verified_at')) {
                $table->timestamp('spj_verified_at')->nullable()->after('spj_document_path');
            }
            if (! Schema::hasColumn('village_finance_transactions', 'spj_verified_by')) {
                $table->foreignId('spj_verified_by')->nullable()->after('spj_verified_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('village_assets', function (Blueprint $table): void {
            if (! Schema::hasColumn('village_assets', 'useful_life_years')) {
                $table->unsignedSmallInteger('useful_life_years')->nullable()->after('acquisition_value');
            }
            if (! Schema::hasColumn('village_assets', 'residual_value')) {
                $table->decimal('residual_value', 16, 2)->default(0)->after('useful_life_years');
            }
            if (! Schema::hasColumn('village_assets', 'disposed_at')) {
                $table->date('disposed_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('village_assets', 'disposal_method')) {
                $table->string('disposal_method', 32)->nullable()->after('disposed_at');
            }
            if (! Schema::hasColumn('village_assets', 'disposal_notes')) {
                $table->text('disposal_notes')->nullable()->after('disposal_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('village_assets', function (Blueprint $table): void {
            $cols = array_filter(
                ['useful_life_years', 'residual_value', 'disposed_at', 'disposal_method', 'disposal_notes'],
                fn (string $c): bool => Schema::hasColumn('village_assets', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('village_finance_transactions', function (Blueprint $table): void {
            if (Schema::hasColumn('village_finance_transactions', 'spj_verified_by')) {
                $table->dropConstrainedForeignId('spj_verified_by');
            }
            $cols = array_filter(
                ['tax_type', 'tax_amount', 'tax_billing_code', 'tax_ntpn', 'tax_paid_at', 'spj_document_path', 'spj_verified_at'],
                fn (string $c): bool => Schema::hasColumn('village_finance_transactions', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
