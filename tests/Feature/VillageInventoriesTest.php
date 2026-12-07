<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageInventories;
use App\Models\Permission;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInventory;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageInventoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_record_all_a3_columns_and_open_detail_modal(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(VillageInventories::class)
            ->call('openCreate')
            ->assertSee('Setiap kolom angka diisi dengan jumlah barang atau bangunan.')
            ->assertSee('Jumlah barang/bangunan yang dibeli atau dibiayai sendiri oleh Pemerintah Desa.')
            ->assertSee('Diisi dengan tanggal, bulan, dan tahun penghapusan.')
            ->assertSee('Diisi dengan catatan-catatan lain yang dianggap perlu.')
            ->set('form.item_type', 'Komputer Kantor')
            ->set('form.self_funded_qty', 2)
            ->set('form.government_aid_qty', 1)
            ->set('form.province_aid_qty', 2)
            ->set('form.regency_aid_qty', 3)
            ->set('form.donation_qty', 1)
            ->set('form.beginning_good_qty', 7)
            ->set('form.beginning_damaged_qty', 2)
            ->set('form.disposed_damaged_qty', 1)
            ->set('form.disposed_sold_qty', 0)
            ->set('form.disposed_donated_qty', 1)
            ->set('form.disposed_at', '2026-09-05')
            ->set('form.ending_good_qty', 6)
            ->set('form.ending_damaged_qty', 1)
            ->set('form.notes', 'Hasil inventarisasi tahunan.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Catatan Inventaris dan Kekayaan Desa berhasil ditambahkan.')
            ->assertSee('Tutup detail')
            ->assertSee('Komputer Kantor');

        $this->assertDatabaseHas('village_inventories', [
            'village_id' => $operator->scope_id,
            'item_type' => 'Komputer Kantor',
            'self_funded_qty' => 2,
            'government_aid_qty' => 1,
            'province_aid_qty' => 2,
            'regency_aid_qty' => 3,
            'donation_qty' => 1,
            'beginning_good_qty' => 7,
            'beginning_damaged_qty' => 2,
            'disposed_damaged_qty' => 1,
            'disposed_sold_qty' => 0,
            'disposed_donated_qty' => 1,
            'ending_good_qty' => 6,
            'ending_damaged_qty' => 1,
            'notes' => 'Hasil inventarisasi tahunan.',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);
        $inventory = VillageInventory::query()->sole();
        $this->assertSame('2026-09-05', $inventory->disposed_at->toDateString());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_INVENTORY_CREATED',
            'subject_type' => (new VillageInventory)->getMorphClass(),
        ]);
    }

    public function test_disposal_date_is_required_when_an_item_is_removed(): void
    {
        $this->activate('operator_desa');
        Livewire::test(VillageInventories::class)
            ->call('openCreate')
            ->set('form.item_type', 'Meja Kantor')
            ->set('form.disposed_sold_qty', 1)
            ->call('save')
            ->assertHasErrors(['form.disposed_at'])
            ->assertSee('Tanggal penghapusan wajib diisi ketika ada barang yang dihapus.');
    }

    public function test_a3_book_can_be_printed_without_column_number_row(): void
    {
        $operator = $this->activate('operator_desa');
        VillageInventory::query()->create([
            'village_id' => $operator->scope_id,
            'item_type' => 'Gedung Kantor Desa',
            'beginning_good_qty' => 1,
            'ending_good_qty' => 1,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $html = view('village-inventories.print', [
            'village' => Village::with('district.regency')->findOrFail($operator->scope_id),
            'inventories' => VillageInventory::all(),
            'head' => null,
            'secretary' => null,
        ])->render();
        $this->assertStringContainsString('BUKU INVENTARIS DAN KEKAYAAN DESA', $html);
        $this->assertStringNotContainsString('A.3', $html);
        $this->assertStringNotContainsString('class="columns"', $html);

        $response = $this->get(route('village-inventories.print'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_INVENTORY_BOOK_PRINTED',
        ]);
    }

    public function test_table_uses_population_pagination_pattern(): void
    {
        $operator = $this->activate('operator_desa');
        foreach (range(1, 13) as $number) {
            VillageInventory::query()->create([
                'village_id' => $operator->scope_id,
                'item_type' => sprintf('Barang %02d', $number),
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]);
        }

        Livewire::test(VillageInventories::class)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 12 && $table['lastPage'] === 2)
            ->assertSee('Halaman')
            ->call('nextPage')->assertSet('page', 2)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 1 && $table['from'] === 13);
    }

    public function test_permissions_menu_catalog_and_village_scope_are_enforced(): void
    {
        $this->assertDatabaseHas('permissions', ['code' => 'inventaris_desa.view', 'module' => 'inventaris_desa']);
        $this->assertDatabaseHas('permissions', ['code' => 'inventaris_desa.manage', 'module' => 'inventaris_desa']);
        $this->assertDatabaseHas('permissions', ['code' => 'keuangan_desa.view', 'module' => 'keuangan_desa']);
        foreach (['admin_kabupaten', 'admin_kecamatan', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('inventaris_desa.view'));
            $this->assertTrue($user->hasPermission('keuangan_desa.view'));
        }
        foreach (['sekretaris_desa', 'kaur_tata_usaha', 'operator_desa'] as $role) {
            $user = User::query()->where('username', $role)->firstOrFail();
            $this->activateUser($user, $role);
            $this->assertTrue($user->hasPermission('inventaris_desa.manage'));
        }

        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $this->activateUser($head, 'kepala_desa');
        $this->assertFalse($head->hasPermission('inventaris_desa.manage'));
        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Inventaris &amp; Kekayaan Desa', false)
            ->assertDontSee('administration_inventory')
            ->call('showPage', 'finance_inventory')
            ->assertSee('Buku Inventaris dan Kekayaan Desa');

        $permission = Permission::query()->where('code', 'inventaris_desa.manage')->firstOrFail();
        $this->assertSame('Inventaris & Kekayaan Desa', PermissionCatalog::module($permission->module)['label']);
        $this->assertEqualsCanonicalizing([
            'keuangan_desa.view', 'inventaris_desa.view', 'inventaris_desa.manage',
        ], PermissionCatalog::withDependencies(['inventaris_desa.manage']));

        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()
            ->detach(Permission::query()->where('code', 'inventaris_desa.view')->value('id'));
        $head->flushPermissionCache();
        Livewire::test(Dashboard::class)
            ->call('showPage', 'village_books')
            ->assertDontSee('Buku Inventaris &amp; Kekayaan Desa', false);

        $operator = $this->activate('operator_desa');
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideAuthor = User::query()->where('username', 'super_admin')->firstOrFail();
        $outside = VillageInventory::query()->create([
            'village_id' => $outsideVillage->id,
            'item_type' => 'Inventaris Desa Lain',
            'created_by' => $outsideAuthor->id,
            'updated_by' => $outsideAuthor->id,
        ]);
        $component = Livewire::test(VillageInventories::class)->assertDontSee('Inventaris Desa Lain');

        $this->expectException(ModelNotFoundException::class);
        $component->call('showDetail', $outside->uid);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->activateUser($user, $username);

        return $user;
    }

    private function activateUser(User $user, string $roleCode): void
    {
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($roleCode, ['super_admin', 'admin_kabupaten', 'admin_kecamatan'], true) ? str_replace('_', '-', $roleCode) : 'village',
            'smart_village_role_code' => $roleCode,
            'smart_village_user_name' => $user->name,
        ]);
    }
}
