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
        Schema::create('bumdes', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('village_organization_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('registration_number')->nullable();
            $table->string('legal_basis_number')->nullable();
            $table->date('established_at')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('status', 16)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bumdes_units', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('business_type', 64);
            $table->foreignId('manager_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['bumdes_id', 'code']);
        });

        Schema::create('bumdes_parties', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->string('type', 16);
            $table->nullableMorphs('reference');
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('manual_reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['bumdes_id', 'type', 'is_active']);
        });

        Schema::create('bumdes_products', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->foreignId('bumdes_unit_id')->constrained('bumdes_units')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('type', 16)->default('GOODS');
            $table->string('category')->nullable();
            $table->string('unit', 32);
            $table->decimal('purchase_price', 18, 2)->default(0);
            $table->decimal('selling_price', 18, 2)->default(0);
            $table->decimal('minimum_stock', 18, 3)->default(0);
            $table->decimal('current_stock', 18, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['bumdes_id', 'code']);
            $table->index(['bumdes_unit_id', 'type', 'is_active']);
        });

        Schema::create('bumdes_cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->foreignId('bumdes_unit_id')->nullable()->constrained('bumdes_units')->restrictOnDelete();
            $table->string('name');
            $table->string('type', 12);
            $table->string('bank_name')->nullable();
            $table->text('account_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['bumdes_id', 'name']);
        });

        Schema::create('bumdes_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bumdes_id')->constrained('bumdes')->cascadeOnDelete();
            $table->string('type', 16);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['bumdes_id', 'type', 'year']);
        });

        Schema::create('bumdes_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->foreignId('bumdes_unit_id')->nullable()->constrained('bumdes_units')->restrictOnDelete();
            $table->foreignId('bumdes_party_id')->nullable()->constrained('bumdes_parties')->restrictOnDelete();
            $table->foreignId('bumdes_cash_account_id')->nullable()->constrained('bumdes_cash_accounts')->restrictOnDelete();
            $table->string('number', 80)->unique();
            $table->string('type', 16);
            $table->date('transaction_date');
            $table->date('due_date')->nullable();
            $table->string('status', 16)->default('DRAFT');
            $table->text('description');
            $table->decimal('total_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('bumdes_transactions')->restrictOnDelete();
            $table->foreignId('settlement_of_id')->nullable()->constrained('bumdes_transactions')->restrictOnDelete();
            $table->string('village_integration_type', 16)->nullable();
            $table->string('village_reference_number')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['bumdes_id', 'type', 'status', 'transaction_date']);
        });

        Schema::create('bumdes_transaction_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bumdes_transaction_id')->constrained('bumdes_transactions')->cascadeOnDelete();
            $table->foreignId('bumdes_product_id')->nullable()->constrained('bumdes_products')->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 18, 3)->default(1);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('cost_amount', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('bumdes_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->foreignId('bumdes_product_id')->constrained('bumdes_products')->restrictOnDelete();
            $table->foreignId('bumdes_transaction_id')->nullable()->constrained('bumdes_transactions')->restrictOnDelete();
            $table->string('type', 16);
            $table->decimal('quantity', 18, 3);
            $table->decimal('balance_after', 18, 3);
            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['bumdes_product_id', 'movement_date']);
        });

        Schema::create('bumdes_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bumdes_transaction_id')->constrained('bumdes_transactions')->cascadeOnDelete();
            $table->string('account_code', 32);
            $table->string('account_name');
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();
            $table->index(['account_code', 'bumdes_transaction_id']);
        });

        Schema::create('bumdes_assets', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('bumdes_id')->constrained('bumdes')->restrictOnDelete();
            $table->foreignId('bumdes_unit_id')->nullable()->constrained('bumdes_units')->restrictOnDelete();
            // Kept as an optional integration reference so this module does not
            // depend on the separate Register Aset Desa migration being installed.
            $table->unsignedBigInteger('village_asset_id')->nullable()->index();
            $table->string('code', 64);
            $table->string('name');
            $table->string('ownership', 16)->default('BUMDES');
            $table->date('acquired_at')->nullable();
            $table->decimal('acquisition_value', 18, 2)->default(0);
            $table->string('location')->nullable();
            $table->string('condition', 16)->default('GOOD');
            $table->string('person_in_charge')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['bumdes_id', 'code']);
        });

        $this->seedAccess();
    }

    private function seedAccess(): void
    {
        $roles = [
            'direktur_bumdes' => ['Direktur BUM Desa', 'Mengelola dan menyetujui kegiatan usaha BUM Desa.'],
            'sekretaris_bumdes' => ['Sekretaris BUM Desa', 'Mengelola profil, unit, pengurus, dan administrasi usaha.'],
            'bendahara_bumdes' => ['Bendahara BUM Desa', 'Mengelola kas, transaksi, jurnal, dan laporan BUM Desa.'],
            'manajer_unit_bumdes' => ['Manajer Unit BUM Desa', 'Mengelola produk, persediaan, pembelian, dan penjualan unit usaha.'],
            'kasir_bumdes' => ['Kasir BUM Desa', 'Mencatat penjualan dan penerimaan pembayaran.'],
            'pengawas_bumdes' => ['Pengawas BUM Desa', 'Memantau laporan dan audit BUM Desa.'],
        ];
        foreach ($roles as $code => [$name, $description]) {
            $roleId = DB::table('roles')->where('code', $code)->value('id');
            $values = ['name' => $name, 'description' => $description, 'is_system' => true, 'updated_at' => now()];
            $roleId
                ? DB::table('roles')->where('id', $roleId)->update($values)
                : DB::table('roles')->insert(['uid' => (string) Str::ulid(), 'code' => $code, ...$values, 'created_at' => now()]);
        }

        $definitions = PermissionCatalog::definitions()->filter(fn (array $definition) => $definition['module'] === 'bumdes');
        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            $values = [...$definition, 'updated_at' => now()];
            $permissionId
                ? DB::table('permissions')->where('id', $permissionId)->update($values)
                : DB::table('permissions')->insert(['uid' => (string) Str::ulid(), 'code' => $code, ...$values, 'created_at' => now()]);
        }
        $access = [
            'super_admin' => $definitions->keys()->all(),
            'admin_kabupaten' => ['bumdes.view', 'bumdes.audit', 'bumdes.export'],
            'admin_kecamatan' => ['bumdes.view', 'bumdes.audit', 'bumdes.export'],
            'kepala_desa' => ['bumdes.view', 'bumdes.approve', 'bumdes.audit', 'bumdes.export'],
            'sekretaris_desa' => ['bumdes.view'], 'kaur_keuangan' => ['bumdes.view'], 'operator_desa' => ['bumdes.view'],
            'direktur_bumdes' => $definitions->keys()->all(),
            'sekretaris_bumdes' => ['bumdes.view', 'bumdes.manage', 'bumdes.operate'],
            'bendahara_bumdes' => ['bumdes.view', 'bumdes.finance', 'bumdes.audit', 'bumdes.export'],
            'manajer_unit_bumdes' => ['bumdes.view', 'bumdes.operate'],
            'kasir_bumdes' => ['bumdes.view', 'bumdes.operate'],
            'pengawas_bumdes' => ['bumdes.view', 'bumdes.audit', 'bumdes.export'],
        ];
        foreach ($access as $roleCode => $permissionCodes) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            if (! $roleId) {
                continue;
            }
            foreach ($permissionCodes as $permissionCode) {
                $permissionId = DB::table('permissions')->where('code', $permissionCode)->value('id');
                if ($permissionId) {
                    DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'bumdes')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('bumdes_assets');
        Schema::dropIfExists('bumdes_journal_lines');
        Schema::dropIfExists('bumdes_stock_movements');
        Schema::dropIfExists('bumdes_transaction_lines');
        Schema::dropIfExists('bumdes_transactions');
        Schema::dropIfExists('bumdes_sequences');
        Schema::dropIfExists('bumdes_cash_accounts');
        Schema::dropIfExists('bumdes_products');
        Schema::dropIfExists('bumdes_parties');
        Schema::dropIfExists('bumdes_units');
        Schema::dropIfExists('bumdes');
    }
};
