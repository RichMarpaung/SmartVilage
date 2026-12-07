<?php

namespace Tests\Feature;

use App\Actions\ManageBumdesTransaction;
use App\Livewire\BumdesWorkspace;
use App\Livewire\Dashboard;
use App\Models\Bumdes;
use App\Models\BumdesCashAccount;
use App\Models\BumdesParty;
use App\Models\BumdesProduct;
use App\Models\BumdesUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BumdesMvpTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    private Village $village;

    private Bumdes $bumdes;

    private BumdesUnit $unit;

    private BumdesCashAccount $cash;

    private BumdesParty $customer;

    private BumdesParty $supplier;

    private BumdesProduct $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->village = Village::query()->firstOrFail();
        $this->director = User::query()->create([
            'name' => 'Direktur BUM Desa Uji', 'email' => 'direktur-bumdes@example.test', 'username' => 'direktur_bumdes_uji',
            'password' => 'Password123!', 'scope_type' => 'village', 'scope_id' => $this->village->id, 'is_active' => true,
        ]);
        $this->director->roles()->attach(Role::query()->where('code', 'direktur_bumdes')->value('id'));
        $this->activate($this->director, 'direktur_bumdes');
        $this->bumdes = Bumdes::query()->create(['village_id' => $this->village->id, 'name' => 'BUM Desa Sejahtera', 'status' => 'ACTIVE']);
        $this->unit = BumdesUnit::query()->create(['bumdes_id' => $this->bumdes->id, 'code' => 'TOKO', 'name' => 'Toko Desa', 'business_type' => 'PERDAGANGAN', 'is_active' => true]);
        $this->cash = BumdesCashAccount::query()->create(['bumdes_id' => $this->bumdes->id, 'name' => 'Kas Utama', 'type' => 'CASH', 'is_active' => true]);
        $this->customer = BumdesParty::query()->create(['bumdes_id' => $this->bumdes->id, 'type' => 'CUSTOMER', 'name' => 'Pelanggan Uji', 'manual_reason' => 'Data uji', 'is_active' => true]);
        $this->supplier = BumdesParty::query()->create(['bumdes_id' => $this->bumdes->id, 'type' => 'SUPPLIER', 'name' => 'Supplier Uji', 'manual_reason' => 'Data uji', 'is_active' => true]);
        $this->product = BumdesProduct::query()->create(['bumdes_id' => $this->bumdes->id, 'bumdes_unit_id' => $this->unit->id, 'code' => 'BRG-001', 'name' => 'Beras Desa', 'type' => 'GOODS', 'unit' => 'kg', 'purchase_price' => 6000, 'selling_price' => 10000, 'minimum_stock' => 2, 'current_stock' => 10, 'is_active' => true]);
    }

    public function test_bumdes_roles_menu_and_profile_screen_are_available(): void
    {
        $this->assertDatabaseHas('permissions', ['code' => 'bumdes.finance']);
        Livewire::test(Dashboard::class)->assertSee('BUM Desa')->call('showPage', 'bumdes_profile')->assertSet('activePage', 'bumdes_profile');
        Livewire::test(BumdesWorkspace::class, ['section' => 'bumdes_profile'])
            ->assertSee('BUM Desa Sejahtera')->assertSee('Toko Desa')->assertSee('Profil & Unit Usaha')
            ->call('openProfile')->set('form.registration_number', 'REG-BUM-001')->set('form.legal_basis_number', 'PERDES-01/2026')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('bumdes', ['id' => $this->bumdes->id, 'registration_number' => 'REG-BUM-001']);
        $this->assertDatabaseHas('village_organizations', ['village_id' => $this->village->id, 'type' => 'BUMDES', 'legal_basis_number' => 'PERDES-01/2026']);
        $this->assertPdfResponse($this->get(route('bumdes.report.print', ['village_id' => $this->village->id, 'year' => 2026])));
    }

    public function test_sale_posts_stock_and_balanced_automatic_journal(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $sale = $manager->create($this->director, $this->bumdes, $this->transactionData('SALE', $this->customer->id, 10000), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 3, 'unit_price' => 10000],
        ]);
        $manager->post($this->director, $sale);

        $this->assertSame('7.000', $this->product->fresh()->current_stock);
        $this->assertDatabaseHas('bumdes_stock_movements', ['bumdes_transaction_id' => $sale->id, 'type' => 'SALE', 'balance_after' => 7]);
        $this->assertEquals(48000, (float) $sale->journalLines()->sum('debit'));
        $this->assertEquals(48000, (float) $sale->journalLines()->sum('credit'));
        $this->assertSame('POSTED', $sale->fresh()->status);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'BUMDES_TRANSACTION_POSTED', 'village_id' => $this->village->id]);
    }

    public function test_credit_sale_can_be_paid_in_installments(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $sale = $manager->create($this->director, $this->bumdes, $this->transactionData('SALE', $this->customer->id, 0), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 10000],
        ]);
        $manager->post($this->director, $sale);
        $manager->recordPayment($this->director, $sale->fresh(), $this->cash, 7500, '2026-09-10');
        $this->assertSame('PARTIAL', $sale->fresh()->status);
        $manager->recordPayment($this->director, $sale->fresh(), $this->cash, 12500, '2026-09-10');
        $this->assertSame('PAID', $sale->fresh()->status);
        $this->assertSame('20000.00', $sale->fresh()->paid_amount);
        $this->assertDatabaseCount('bumdes_transactions', 3);
    }

    public function test_purchase_adds_stock_and_records_payable(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $purchase = $manager->create($this->director, $this->bumdes, $this->transactionData('PURCHASE', $this->supplier->id, 0), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 6500],
        ]);
        $manager->post($this->director, $purchase);
        $this->assertSame('15.000', $this->product->fresh()->current_stock);
        $this->assertDatabaseHas('bumdes_journal_lines', ['bumdes_transaction_id' => $purchase->id, 'account_code' => '2.1', 'credit' => 32500]);
    }

    public function test_posted_sale_is_corrected_with_reversal_without_deletion(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $sale = $manager->create($this->director, $this->bumdes, $this->transactionData('SALE', $this->customer->id, 10000), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10000],
        ]);
        $manager->post($this->director, $sale);
        $reversal = $manager->reverse($this->director, $sale->fresh(), 'Salah memilih pelanggan');

        $this->assertSame('REVERSED', $sale->fresh()->status);
        $this->assertSame('REVERSAL', $reversal->status);
        $this->assertSame('10.000', $this->product->fresh()->current_stock);
        $this->assertDatabaseCount('bumdes_transactions', 2);
        $this->assertEquals((float) $reversal->journalLines()->sum('debit'), (float) $reversal->journalLines()->sum('credit'));
    }

    public function test_negative_stock_and_cross_village_access_are_rejected(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $sale = $manager->create($this->director, $this->bumdes, $this->transactionData('SALE', $this->customer->id, 0), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 11, 'unit_price' => 10000],
        ]);
        try {
            $manager->post($this->director, $sale);
            $this->fail('Stok negatif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('stock', $exception->errors());
        }

        $outside = Village::query()->whereKeyNot($this->village->id)->firstOrFail();
        $outsideBumdes = Bumdes::query()->create(['village_id' => $outside->id, 'name' => 'BUM Desa Luar', 'status' => 'ACTIVE']);
        $this->expectException(HttpException::class);
        $manager->create($this->director, $outsideBumdes, ['type' => 'CAPITAL', 'transaction_date' => '2026-09-10', 'description' => 'Modal', 'amount' => 1000, 'bumdes_cash_account_id' => null]);
    }

    public function test_csv_export_stock_card_and_public_bumdes_showcase_work(): void
    {
        $manager = app(ManageBumdesTransaction::class);
        $sale = $manager->create($this->director, $this->bumdes, $this->transactionData('SALE', $this->customer->id, 10000), [
            ['bumdes_product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10000],
        ]);
        $manager->post($this->director, $sale);

        $this->get(route('bumdes.report.download', ['village_id' => $this->village->id, 'year' => (int) now()->year]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        Livewire::test(BumdesWorkspace::class, ['section' => 'bumdes_inventory'])
            ->call('showStockCard', $this->product->uid)
            ->assertSee('Kartu Stok Produk')
            ->assertSee('Beras Desa');

        auth()->logout();
        session()->flush();

        $this->get(route('bumdes.showcase'))
            ->assertOk()
            ->assertSee('Beras Desa')
            ->assertSee('BUM Desa Sejahtera');
    }

    private function transactionData(string $type, int $partyId, float $paid): array
    {
        return ['type' => $type, 'bumdes_unit_id' => $this->unit->id, 'bumdes_party_id' => $partyId, 'bumdes_cash_account_id' => $paid > 0 ? $this->cash->id : null, 'transaction_date' => '2026-09-10', 'due_date' => '2026-10-10', 'description' => 'Transaksi uji', 'paid_amount' => $paid, 'notes' => null];
    }

    private function activate(User $user, string $role): void
    {
        $this->actingAs($user);
        $user->useActiveRole($role);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $role, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);
    }
}
