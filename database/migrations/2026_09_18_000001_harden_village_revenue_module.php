<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_revenue_types', function (Blueprint $table): void {
            $table->string('authority_type', 32)->default('OTHER_INTERNAL')->after('category')->index();
            $table->boolean('requires_object')->default(false)->after('billing_cycle');
            $table->boolean('requires_survey')->default(false)->after('requires_object');
            $table->boolean('requires_photo')->default(false)->after('requires_survey');
            $table->unsignedSmallInteger('default_due_days')->nullable()->after('requires_photo');
        });

        DB::table('village_revenue_types')->where('code', 'PBB_P2')->update([
            'authority_type' => 'REGIONAL_TAX_REFERENCE',
            'requires_object' => true,
        ]);
        DB::table('village_revenue_types')->where('category', 'LEVY')->update([
            'authority_type' => 'VILLAGE_LEVY',
        ]);

        Schema::create('village_revenue_type_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('revenue_type_id')->constrained('village_revenue_types')->restrictOnDelete();
            $table->string('legal_basis_source', 24)->nullable();
            $table->foreignId('village_regulation_id')->nullable()->constrained('village_regulations')->restrictOnDelete();
            $table->string('legal_basis_reference')->nullable();
            $table->text('manual_reference_reason')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_payable_in_village')->default(false);
            $table->string('review_status', 24)->default('NEEDS_REVIEW');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deactivated_at')->nullable();
            $table->text('deactivation_reason')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'revenue_type_id'], 'revenue_type_village_setting_unique');
            $table->index(['village_id', 'is_enabled', 'review_status'], 'revenue_type_setting_scope_index');
        });
        $this->backfillTypeSettings();

        Schema::table('village_revenue_bills', function (Blueprint $table): void {
            $table->timestamp('published_at')->nullable()->after('due_date');
            $table->foreignId('published_by')->nullable()->after('published_at')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1)->after('status');
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });
        DB::table('village_revenue_bills')->whereNot('status', 'CANCELLED')->update(['published_at' => DB::raw('created_at')]);

        Schema::table('village_revenue_payments', function (Blueprint $table): void {
            $table->string('status', 16)->default('RECORDED')->after('notes')->index();
            $table->foreignId('verified_by')->nullable()->after('received_by')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->foreignId('voided_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('voided_by');
            $table->text('void_reason')->nullable()->after('voided_at');
            $table->foreignId('village_finance_transaction_id')->nullable()->after('void_reason')->constrained('village_finance_transactions')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1)->after('village_finance_transaction_id');
        });

        Schema::create('village_revenue_payment_evidences', function (Blueprint $table): void {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_revenue_payment_id')->constrained('village_revenue_payments', indexName: 'revenue_payment_evidence_payment_fk')->restrictOnDelete();
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->boolean('is_current')->default(true);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('inactive_at')->nullable();
            $table->timestamps();
            $table->index(['village_revenue_payment_id', 'is_current'], 'revenue_payment_evidence_current_index');
        });

        $this->backfillEvidence();
    }

    private function backfillEvidence(): void
    {
        DB::table('village_revenue_payments')
            ->whereNotNull('proof_disk')
            ->whereNotNull('proof_path')
            ->orderBy('id')
            ->each(function (object $payment): void {
                $disk = (string) $payment->proof_disk;
                $path = (string) $payment->proof_path;
                if (! Storage::disk($disk)->exists($path)) {
                    return;
                }

                $content = Storage::disk($disk)->get($path);
                DB::table('village_revenue_payment_evidences')->insert([
                    'uid' => (string) Str::ulid(),
                    'village_revenue_payment_id' => $payment->id,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $payment->proof_original_name ?: basename($path),
                    'mime_type' => Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream',
                    'size_bytes' => strlen($content),
                    'checksum' => hash('sha256', $content),
                    'is_current' => true,
                    'uploaded_by' => $payment->received_by,
                    'created_at' => $payment->created_at,
                    'updated_at' => $payment->updated_at,
                ]);
            });
    }

    private function backfillTypeSettings(): void
    {
        $now = now();
        $villages = DB::table('village_revenue_bills')->distinct()->pluck('village_id')
            ->merge(DB::table('village_revenue_types')->whereNotNull('village_id')->pluck('village_id'))
            ->unique()->values();
        $types = DB::table('village_revenue_types')->get();

        foreach ($villages as $villageId) {
            foreach ($types as $type) {
                if ($type->village_id !== null && (int) $type->village_id !== (int) $villageId) {
                    continue;
                }
                $regional = $type->authority_type === 'REGIONAL_TAX_REFERENCE';
                DB::table('village_revenue_type_settings')->insert([
                    'uid' => (string) Str::ulid(),
                    'village_id' => $villageId,
                    'revenue_type_id' => $type->id,
                    'legal_basis_source' => $regional ? 'MANUAL_REFERENCE' : null,
                    'legal_basis_reference' => $regional ? 'Referensi internal pajak daerah' : null,
                    'manual_reference_reason' => $regional ? 'Pemantauan internal; bukan dasar pemungutan oleh desa.' : null,
                    'is_enabled' => $regional,
                    'is_payable_in_village' => false,
                    'review_status' => $regional ? 'APPROVED' : 'NEEDS_REVIEW',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('village_revenue_payment_evidences');
        Schema::table('village_revenue_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('village_finance_transaction_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['status', 'verified_at', 'voided_at', 'void_reason', 'version']);
        });
        Schema::table('village_revenue_bills', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('published_by');
            $table->dropColumn(['published_at', 'version']);
        });
        Schema::dropIfExists('village_revenue_type_settings');
        Schema::table('village_revenue_types', function (Blueprint $table): void {
            $table->dropColumn(['authority_type', 'requires_object', 'requires_survey', 'requires_photo', 'default_due_days']);
        });
    }
};
