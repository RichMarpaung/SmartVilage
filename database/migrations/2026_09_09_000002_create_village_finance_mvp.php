<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_account_codes', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('finance_account_codes')->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('type', 16);
            $table->boolean('is_postable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['type', 'is_active', 'sort_order']);
        });

        Schema::create('finance_fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('status', 16)->default('OPEN');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['village_id', 'year']);
            $table->index(['village_id', 'status']);
        });

        Schema::create('village_cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 12);
            $table->string('bank_name')->nullable();
            $table->text('account_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['village_id', 'name']);
        });

        Schema::create('village_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->unique()->constrained('finance_fiscal_years')->restrictOnDelete();
            $table->string('status', 24)->default('DRAFT')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'status']);
        });

        Schema::create('village_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_budget_id')->constrained()->restrictOnDelete();
            $table->foreignId('finance_account_code_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_budget_id', 'finance_account_code_id'], 'budget_account_unique');
        });

        Schema::create('village_finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('finance_fiscal_years')->restrictOnDelete();
            $table->foreignId('cash_account_id')->constrained('village_cash_accounts')->restrictOnDelete();
            $table->string('transaction_number', 120)->unique();
            $table->string('transaction_type', 12);
            $table->date('transaction_date');
            $table->string('status', 24)->default('DRAFT')->index();
            $table->nullableMorphs('payee');
            $table->string('payee_name_snapshot')->nullable();
            $table->text('manual_payee_reason')->nullable();
            $table->text('description');
            $table->text('notes')->nullable();
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('village_finance_transactions')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['village_id', 'fiscal_year_id', 'transaction_type', 'transaction_date'], 'finance_transaction_scope_index');
        });

        Schema::create('village_finance_transaction_lines', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_finance_transaction_id')->constrained(indexName: 'finance_transaction_line_tx_fk')->restrictOnDelete();
            $table->foreignId('village_budget_line_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['village_finance_transaction_id', 'village_budget_line_id'], 'finance_transaction_budget_unique');
        });

        Schema::create('finance_workflow_events', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('finance_fiscal_years')->restrictOnDelete();
            $table->morphs('subject');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('active_role_code', 64)->nullable();
            $table->string('event', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['village_id', 'fiscal_year_id', 'event'], 'finance_workflow_scope_index');
        });

        $this->seedAccountCodes();
        $this->seedAccess();
    }

    private function seedAccountCodes(): void
    {
        $accounts = [
            ['4.1', 'Pendapatan Asli Desa', 'RECEIPT', 10],
            ['4.2', 'Pendapatan Transfer', 'RECEIPT', 20],
            ['4.3', 'Pendapatan Lain-lain', 'RECEIPT', 30],
            ['5.1', 'Penyelenggaraan Pemerintahan Desa', 'EXPENSE', 40],
            ['5.2', 'Pelaksanaan Pembangunan Desa', 'EXPENSE', 50],
            ['5.3', 'Pembinaan Kemasyarakatan', 'EXPENSE', 60],
            ['5.4', 'Pemberdayaan Masyarakat', 'EXPENSE', 70],
            ['5.5', 'Penanggulangan Bencana, Darurat, dan Mendesak', 'EXPENSE', 80],
        ];

        foreach ($accounts as [$code, $name, $type, $sortOrder]) {
            DB::table('finance_account_codes')->insert([
                'uid' => (string) Str::ulid(), 'code' => $code, 'name' => $name,
                'type' => $type, 'is_postable' => true, 'is_active' => true,
                'sort_order' => $sortOrder, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function seedAccess(): void
    {
        $roleId = DB::table('roles')->where('code', 'kaur_keuangan')->value('id');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'uid' => (string) Str::ulid(), 'code' => 'kaur_keuangan',
                'name' => 'Kaur Keuangan', 'description' => 'Mengelola APBDes, transaksi kas, dan laporan keuangan desa.',
                'is_system' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $codes = [
            'keuangan_desa.view', 'apbdes.view', 'apbdes.manage', 'apbdes.submit', 'apbdes.approve', 'apbdes.export',
            'pendapatan_keuangan.view', 'pendapatan_keuangan.manage', 'pendapatan_keuangan.post', 'pendapatan_keuangan.export',
            'pengeluaran_keuangan.view', 'pengeluaran_keuangan.manage', 'pengeluaran_keuangan.approve', 'pengeluaran_keuangan.post', 'pengeluaran_keuangan.export',
            'kas_desa.view', 'kas_desa.manage', 'kas_desa.export',
            'laporan_keuangan.view', 'laporan_keuangan.export',
        ];
        $definitions = PermissionCatalog::definitions()->only($codes);
        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $roles = match (true) {
                str_ends_with($code, '.view'), str_ends_with($code, '.export') => ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_keuangan'],
                $code === 'apbdes.approve', $code === 'pengeluaran_keuangan.approve' => ['super_admin', 'kepala_desa'],
                default => ['super_admin', 'kaur_keuangan'],
            };
            DB::table('roles')->whereIn('code', $roles)->pluck('id')->each(
                fn (int $targetRoleId) => DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $targetRoleId]),
            );
        }
    }

    public function down(): void
    {
        $modules = ['apbdes', 'pendapatan_keuangan', 'pengeluaran_keuangan', 'kas_desa', 'laporan_keuangan'];
        $permissionIds = DB::table('permissions')->whereIn('module', $modules)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        Schema::dropIfExists('finance_workflow_events');
        Schema::dropIfExists('village_finance_transaction_lines');
        Schema::dropIfExists('village_finance_transactions');
        Schema::dropIfExists('village_budget_lines');
        Schema::dropIfExists('village_budgets');
        Schema::dropIfExists('village_cash_accounts');
        Schema::dropIfExists('finance_fiscal_years');
        Schema::dropIfExists('finance_account_codes');
    }
};
