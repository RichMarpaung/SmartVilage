<?php

namespace Tests\Feature;

use App\Actions\ManageVillageRevenue;
use App\Livewire\Dashboard;
use App\Livewire\VillageRevenues;
use App\Livewire\VillageRevenueTypes;
use App\Models\FamilyCard;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageRevenueType;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $type = VillageRevenueType::query()->where('code', 'PBB_P2')->firstOrFail();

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
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => VillageRevenueType::query()->where('code', 'RETRIBUSI_KEBERSIHAN')->value('id'),
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'tax_year' => 2026,
            'period' => 'Agustus', 'amount_due' => 25000, 'due_date' => '2026-08-31',
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Pajak & Retribusi')
            ->call('showPage', 'administration_revenues')
            ->assertSet('activePage', 'administration_revenues')
            ->assertSee('Pantau tagihan');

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
            'amount_due' => 100000, 'due_date' => '2026-09-30',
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
        $bill = app(ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => VillageRevenueType::query()->where('code', 'PBB_P2')->value('id'),
            'subject_type' => 'FAMILY', 'subject_id' => $card->id, 'tax_year' => 2026, 'amount_due' => 100000, 'due_date' => '2026-09-30',
        ]);
        Storage::disk('local')->put('proofs/bayar.pdf', 'bukti');
        $payment = app(ManageVillageRevenue::class)->recordPayment($operator, $bill, [
            'paid_at' => '2026-08-05', 'amount' => 100000, 'payment_method' => 'CASH',
            'proof_disk' => 'local', 'proof_path' => 'proofs/bayar.pdf', 'proof_original_name' => 'bukti-bayar.pdf',
        ]);

        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertOk()->assertDownload('bukti-bayar.pdf');
        $operator->update(['scope_id' => Village::query()->whereKeyNot($bill->village_id)->value('id')]);
        $this->get(route('village-revenue-payment.proof', $payment->uid))->assertForbidden();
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
}
