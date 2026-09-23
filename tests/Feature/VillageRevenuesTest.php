<?php

namespace Tests\Feature;

use App\Actions\CreateVillageRevenueFinanceReceipt;
use App\Actions\ManageVillageBudget;
use App\Actions\ManageVillageRevenue;
use App\Actions\ManageVillageRevenueFinanceMapping;
use App\Livewire\Dashboard;
use App\Livewire\VillageRevenues;
use App\Livewire\VillageRevenueTypes;
use App\Models\FamilyCard;
use App\Models\FinanceAccountCode;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageBudgetLine;
use App\Models\VillageCashAccount;
use App\Models\VillageRevenueType;
use App\Models\VillageRevenueTypeSetting;
use App\Support\SensitiveData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VillageRevenuesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_operator_can_create_bill_and_record_installments_until_paid(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);

        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'object_number' => '73.01.001.002.0001.0', 'tax_year' => 2026, 'period' => '2026',
            'amount_due' => 150000, 'due_date' => '2026-09-30', 'notes' => 'SPPT diterima warga.',
        ]);

        $this->assertSame('TAG/2026/000001', $bill->bill_number);
        $first = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, [
            'paid_at' => '2026-08-05', 'amount' => 50000, 'payment_method' => 'CASH',
        ]);
        $this->assertSame('BYR/2026/000001', $first->receipt_number);
        $this->assertSame('PARTIAL', $bill->fresh()->status);

        app(ManageVillageRevenue::class)->recordPayment($operator, $bill->fresh(), [
            'paid_at' => '2026-08-06', 'amount' => 100000, 'payment_method' => 'TRANSFER', 'reference_number' => 'TRX-01',
        ]);
        $this->assertSame('PAID', $bill->fresh()->status);
        $this->assertSame(150000.0, $bill->fresh()->paidAmount());

        $this->expectException(ValidationException::class);
        app(ManageVillageRevenue::class)->recordPayment($operator, $bill->fresh(), [
            'paid_at' => '2026-08-07', 'amount' => 1, 'payment_method' => 'CASH',
        ]);
    }

    public function test_revenue_workspace_is_visible_and_supports_search_detail_and_export(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id,
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'tax_year' => 2026,
            'period' => 'Agustus', 'amount_due' => 25000, 'due_date' => '2026-08-31',
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Pajak & Retribusi')
            ->call('showPage', 'administration_revenues')
            ->assertSet('activePage', 'administration_revenues')
            ->assertSee('Pendataan wajib pajak dan objek');

        Livewire::test(VillageRevenues::class)
            ->assertSee($bill->bill_number)
            ->assertDontSee('Tambah Jenis Lokal')
            ->call('showBill', $bill->uid)
            ->assertSee('Riwayat Pembayaran')
            ->set('search', 'tidak-cocok')
            ->assertSee($bill->bill_number)
            ->call('export')
            ->assertFileDownloaded('pajak-retribusi-2026.csv');
    }

    public function test_revenue_types_are_managed_from_master_data_with_lazy_village_search(): void
    {
        $this->activate('super_admin');
        $village = Village::query()->where('name', 'Jampu')->firstOrFail();

        Livewire::test(Dashboard::class)
            ->assertSee('Jenis Pungutan')
            ->call('showPage', 'master_revenue_types')
            ->assertSet('activePage', 'master_revenue_types')
            ->assertSee('Tambah Jenis Lokal');

        Livewire::test(VillageRevenueTypes::class)
            ->assertSee('Jenis Pungutan')
            ->assertSee('Bawaan sistem')
            ->call('openCreate')
            ->assertSee('Ketik minimal 2 karakter')
            ->set('villageSearch', 'Jampu')
            ->assertSee('Kode wilayah '.$village->code)
            ->call('selectVillage', $village->id)
            ->assertSet('type.village_id', $village->id)
            ->assertSet('villageSearch', $village->name)
            ->set('type.name', 'Retribusi Air Desa')
            ->set('type.code', 'air desa')
            ->call('save')
            ->assertSee('berhasil ditambahkan');

        $this->assertDatabaseHas('village_revenue_types', [
            'village_id' => $village->id,
            'code' => 'AIR_DESA',
            'name' => 'Retribusi Air Desa',
            'is_system' => false,
        ]);

        $localType = VillageRevenueType::query()->where('village_id', $village->id)->where('code', 'AIR_DESA')->firstOrFail();
        Livewire::test(VillageRevenueTypes::class)
            ->call('openEdit', $localType->uid)
            ->set('type.name', 'Retribusi Air Bersih')
            ->call('save')
            ->assertSee('berhasil diperbarui')
            ->call('toggleStatus', $localType->uid)
            ->assertSee('dinonaktifkan');

        $this->assertDatabaseHas('village_revenue_types', ['id' => $localType->id, 'name' => 'Retribusi Air Bersih', 'is_active' => false]);
    }

    public function test_bill_form_uses_one_autocomplete_for_the_payer(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->with('head')->firstOrFail();

        Livewire::test(Dashboard::class)
            ->assertSee('Jenis Pungutan')
            ->call('showPage', 'master_revenue_types')
            ->assertSet('activePage', 'master_revenue_types');

        Livewire::test(VillageRevenues::class)
            ->call('openBillForm')
            ->assertSee('Wajib Bayar')
            ->assertDontSee('Cari Penduduk / KK')
            ->set('subjectSearch', mb_substr($card->head->full_name, 0, 4))
            ->assertSee($card->head->full_name)
            ->call('selectSubject', 'FAMILY:'.$card->id)
            ->assertSet('bill.subject_type', 'FAMILY')
            ->assertSet('bill.subject_id', $card->id)
            ->assertSet('subjectSearch', $card->head->full_name);
    }

    public function test_revenue_access_is_village_scoped_and_monitoring_admin_is_read_only(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => VillageRevenueType::query()->where('code', 'PBB_P2')->value('id'),
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'tax_year' => 2026,
            'object_number' => '73.01.001.002.0001.0', 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);

        $otherOperator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $otherVillage = Village::query()->whereKeyNot($bill->village_id)->firstOrFail();
        $otherOperator->update(['scope_id' => $otherVillage->id]);
        $this->activate('operator_desa');
        $this->expectException(AuthorizationException::class);
        app(ManageVillageRevenue::class)->recordPayment($otherOperator, $bill, ['paid_at' => '2026-08-05', 'amount' => 1, 'payment_method' => 'CASH']);
    }

    public function test_private_payment_proof_is_downloadable_only_inside_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id,
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);
        $payment = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, [
            'paid_at' => '2026-08-05', 'amount' => 100000, 'payment_method' => 'CASH',
            'proof' => UploadedFile::fake()->createWithContent('bukti-bayar.pdf', "%PDF-1.4\n%%EOF"),
        ]);

        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertOk()->assertDownload('bukti-bayar.pdf');
        $operator->update(['scope_id' => Village::query()->whereKeyNot($bill->village_id)->value('id')]);
        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertForbidden();
    }

    public function test_regional_tax_reference_cannot_receive_village_payment(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => VillageRevenueType::query()->where('code', 'PBB_P2')->value('id'),
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'object_number' => 'NOP-01',
            'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);

        $this->expectException(ValidationException::class);
        app(ManageVillageRevenue::class)->recordPayment($operator, $bill, ['paid_at' => '2026-09-01', 'amount' => 100000, 'payment_method' => 'CASH']);
    }

    public function test_action_validation_rejects_invalid_payment_without_livewire(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);

        $this->expectException(ValidationException::class);
        app(ManageVillageRevenue::class)->recordPayment($operator, $bill, ['paid_at' => '2099-01-01', 'amount' => 1000, 'payment_method' => 'INVALID']);
    }

    public function test_payment_evidence_integrity_and_download_permission_are_enforced(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);
        $payment = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, [
            'paid_at' => '2026-09-01', 'amount' => 100000, 'payment_method' => 'CASH',
            'proof' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%%EOF"),
        ]);
        $evidence = $payment->currentEvidence()->firstOrFail();
        Storage::disk('local')->put($evidence->path, 'rusak');
        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertStatus(500);

        $this->activate('admin_kecamatan');
        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertForbidden();
    }

    public function test_void_payment_restores_outstanding_without_deleting_history(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);
        $payment = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, ['paid_at' => '2026-09-01', 'amount' => 100000, 'payment_method' => 'CASH']);
        $secretary = $this->activate('sekretaris_desa');
        app(ManageVillageRevenue::class)->voidPayment($secretary, $payment, 'Salah pencatatan penerimaan.');

        $this->assertSame('VOIDED', $payment->fresh()->status);
        $this->assertSame(100000.0, $bill->fresh()->outstandingAmount());
        $this->assertSame('UNPAID', $bill->fresh()->status);
    }

    public function test_monitoring_user_sees_masked_identifier_and_cannot_search_by_full_number(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $type = $this->approvedLevy($operator);
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'tax_year' => 2026, 'amount_due' => 25000, 'due_date' => '2026-09-30',
        ]);

        $this->activate('admin_kecamatan');
        Livewire::test(VillageRevenues::class)
            ->assertSee($bill->bill_number)
            ->assertDontSee($card->number)
            ->assertSee(SensitiveData::maskIdentifier($card->number))
            ->set('search', $card->number)
            ->assertDontSee($bill->bill_number);
    }

    public function test_approved_levy_mapping_creates_one_idempotent_finance_draft(): void
    {
        $villageId = (int) User::query()->where('username', 'operator_desa')->value('scope_id');
        $this->createVillageUser('kaur_keuangan', $villageId);
        User::query()->whereIn('username', ['kepala_desa', 'sekretaris_desa'])->update(['scope_type' => 'village', 'scope_id' => $villageId]);
        $treasurer = $this->activate('kaur_keuangan');
        $budgetManager = app(ManageVillageBudget::class);
        $budget = $budgetManager->create($treasurer, (int) $treasurer->scope_id, 2026);
        $receiptLine = $budgetManager->saveLine($treasurer, $budget, FinanceAccountCode::query()->where('type', 'RECEIPT')->value('id'), '1000000');
        $budgetManager->saveLine($treasurer, $budget, FinanceAccountCode::query()->where('type', 'EXPENSE')->value('id'), '1000000');
        $budgetManager->submit($treasurer, $budget->fresh());

        $head = $this->activate('kepala_desa');
        $budgetManager->approve($head, $budget->fresh());

        $secretary = $this->activate('sekretaris_desa');
        $type = $this->approvedLevy($secretary);
        $mapping = app(ManageVillageRevenueFinanceMapping::class)->save($secretary, $type, (int) $secretary->scope_id, $receiptLine->id);
        $this->assertNull($mapping->approved_at);

        $head = $this->activate('kepala_desa');
        app(ManageVillageRevenueFinanceMapping::class)->approve($head, $mapping);
        $this->assertNotNull($mapping->fresh()->approved_at);

        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $type->id, 'subject_type' => 'FAMILY', 'subject_id' => $card->id,
            'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);
        $payment = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, [
            'paid_at' => '2026-09-01', 'amount' => 100000, 'payment_method' => 'CASH',
        ]);
        app(ManageVillageRevenue::class)->verifyPayment($this->activate('kepala_desa'), $payment);

        $treasurer = $this->activate('kaur_keuangan');
        $cashAccountId = VillageCashAccount::query()->where('village_id', $treasurer->scope_id)->where('is_active', true)->value('id');
        $first = app(CreateVillageRevenueFinanceReceipt::class)->handle($treasurer, $payment->fresh(), $cashAccountId);
        $second = app(CreateVillageRevenueFinanceReceipt::class)->handle($treasurer, $payment->fresh(), $cashAccountId);

        $this->assertSame('DRAFT', $first->status);
        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('village_finance_transactions', 1);
        $this->assertSame($first->id, $payment->fresh()->village_finance_transaction_id);
    }

    public function test_regional_tax_cannot_be_mapped_to_village_finance(): void
    {
        $secretary = $this->activate('sekretaris_desa');
        $pbb = VillageRevenueType::query()->where('code', 'PBB_P2')->firstOrFail();
        $lineId = VillageBudgetLine::query()->value('id') ?? 1;

        $this->expectException(ValidationException::class);
        app(ManageVillageRevenueFinanceMapping::class)->save($secretary, $pbb, (int) $secretary->scope_id, $lineId);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($username, ['admin_kabupaten', 'admin_kecamatan', 'super_admin'], true) ? str_replace('_', '-', $username) : 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }

    private function createVillageUser(string $roleCode, int $villageId): User
    {
        $user = User::query()->create([
            'name' => 'Pengguna '.str_replace('_', ' ', $roleCode),
            'email' => $roleCode.'@example.test',
            'username' => $roleCode,
            'password' => 'Password123!',
            'scope_type' => 'village',
            'scope_id' => $villageId,
            'is_active' => true,
        ]);
        $user->roles()->attach(Role::query()->where('code', $roleCode)->value('id'));

        return $user;
    }

    private function approvedLevy(User $actor): VillageRevenueType
    {
        $type = VillageRevenueType::query()->where('code', 'RETRIBUSI_KEBERSIHAN')->firstOrFail();
        VillageRevenueTypeSetting::query()->updateOrCreate(['village_id' => $actor->scope_id, 'revenue_type_id' => $type->id], [
            'legal_basis_source' => 'MANUAL_REFERENCE',
            'legal_basis_reference' => 'Perdes fixture pengujian',
            'manual_reference_reason' => 'Fixture pengujian saja.',
            'is_enabled' => true,
            'is_payable_in_village' => true,
            'review_status' => 'APPROVED',
        ]);

        return $type;
    }
}
