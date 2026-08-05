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
        Schema::create('village_revenue_types', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->nullable()->constrained('villages')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('category', 16);
            $table->string('billing_cycle', 16);
            $table->string('object_number_label', 64)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['village_id', 'code']);
            $table->index(['category', 'is_active']);
        });

        Schema::create('village_revenue_bills', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('revenue_type_id')->constrained('village_revenue_types')->restrictOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained('family_cards')->nullOnDelete();
            $table->string('bill_number')->unique();
            $table->string('subject_name');
            $table->string('subject_identifier', 64)->nullable();
            $table->string('object_number', 100)->nullable();
            $table->unsignedSmallInteger('tax_year');
            $table->string('period', 32)->nullable();
            $table->decimal('amount_due', 15, 2);
            $table->date('due_date');
            $table->string('status', 16)->default('UNPAID');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'tax_year', 'status']);
            $table->index(['revenue_type_id', 'due_date']);
            $table->index(['resident_id', 'family_card_id']);
        });

        Schema::create('village_revenue_payments', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 26)->unique();
            $table->foreignId('revenue_bill_id')->constrained('village_revenue_bills')->restrictOnDelete();
            $table->string('receipt_number')->unique();
            $table->date('paid_at');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 24);
            $table->string('reference_number', 100)->nullable();
            $table->string('proof_disk', 32)->nullable();
            $table->text('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['revenue_bill_id', 'paid_at']);
        });

        $now = now();
        DB::table('village_revenue_types')->insert([
            ['uid' => (string) Str::ulid(), 'village_id' => null, 'code' => 'PBB_P2', 'name' => 'PBB Perdesaan dan Perkotaan', 'category' => 'TAX', 'billing_cycle' => 'ANNUAL', 'object_number_label' => 'NOP / Nomor SPPT', 'description' => 'Pencatatan tagihan PBB-P2 berdasarkan SPPT.', 'is_system' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['uid' => (string) Str::ulid(), 'village_id' => null, 'code' => 'RETRIBUSI_KEBERSIHAN', 'name' => 'Retribusi Kebersihan', 'category' => 'LEVY', 'billing_cycle' => 'MONTHLY', 'object_number_label' => 'Nomor pelanggan', 'description' => 'Iuran pelayanan kebersihan desa.', 'is_system' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['uid' => (string) Str::ulid(), 'village_id' => null, 'code' => 'RETRIBUSI_KEAMANAN', 'name' => 'Retribusi Keamanan', 'category' => 'LEVY', 'billing_cycle' => 'MONTHLY', 'object_number_label' => 'Nomor pelanggan', 'description' => 'Iuran pelayanan keamanan lingkungan.', 'is_system' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['uid' => (string) Str::ulid(), 'village_id' => null, 'code' => 'RETRIBUSI_PASAR', 'name' => 'Retribusi Pasar Desa', 'category' => 'LEVY', 'billing_cycle' => 'MONTHLY', 'object_number_label' => 'Nomor kios / lapak', 'description' => 'Retribusi penggunaan fasilitas pasar desa.', 'is_system' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $definitions = PermissionCatalog::definitions()->only([
            'pajak_retribusi.view', 'pajak_retribusi.manage', 'pajak_retribusi.payment', 'pajak_retribusi.export',
        ]);
        foreach ($definitions as $code => $definition) {
            $permissionId = DB::table('permissions')->where('code', $code)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'uid' => (string) Str::ulid(), ...$definition, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $roleCodes = match ($code) {
                'pajak_retribusi.view', 'pajak_retribusi.export' => ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'],
                default => ['super_admin', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'],
            };
            foreach (DB::table('roles')->whereIn('code', $roleCodes)->pluck('id') as $roleId) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }

        $roleDescriptions = [
            'kepala_desa' => 'Memberi persetujuan akhir layanan dan memantau administrasi, pajak, retribusi, serta laporan desa.',
            'sekretaris_desa' => 'Mereview administrasi serta mengelola arsip, agenda, pengumuman, pajak, retribusi, dan laporan desa.',
            'kaur_tata_usaha' => 'Petugas utama surat, disposisi, arsip digital, konfirmasi OCR, retensi, agenda, pajak, retribusi, dan laporan administrasi.',
            'operator_desa' => 'Mencatat data penduduk, KK, kesehatan, layanan, tagihan, pembayaran, dan administrasi harian.',
        ];
        foreach ($roleDescriptions as $code => $description) {
            DB::table('roles')->where('code', $code)->update(['description' => $description, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('module', 'pajak_retribusi')->delete();
        Schema::dropIfExists('village_revenue_payments');
        Schema::dropIfExists('village_revenue_bills');
        Schema::dropIfExists('village_revenue_types');
    }
};
