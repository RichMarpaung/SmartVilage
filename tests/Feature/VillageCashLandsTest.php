<?php

namespace Tests\Feature;

use App\Actions\ManageVillageCashLand;
use App\Livewire\Dashboard;
use App\Livewire\VillageCashLands;
use App\Models\Hamlet;
use App\Models\Permission;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandParcel;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VillageCashLandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_record_all_book_columns_using_bounded_choices(): void
    {
        $operator = $this->activate('operator_desa');
        $hamlet = Hamlet::query()->where('village_id', $operator->scope_id)->firstOrFail();

        Livewire::test(VillageCashLands::class)
            ->call('openCreate')
            ->assertSee('Asal Tanah Kas Desa')
            ->assertSee('Totalnya harus sama dengan luas keseluruhan.')
            ->set('form.origin_type', 'PURCHASE')
            ->set('form.document_type', 'CERTIFICATE')
            ->set('form.document_number', 'SHM-TKD-001')
            ->set('form.area_sqm', 1000)
            ->set('form.land_class', 'SI')
            ->set('form.village_purchase_sqm', 1000)
            ->set('form.acquired_at', '2026-09-01')
            ->set('form.rice_field_sqm', 600)
            ->set('form.garden_sqm', 400)
            ->set('form.boundary_marked_sqm', 750)
            ->set('form.boundary_unmarked_sqm', 250)
            ->set('form.name_board_present_sqm', 1000)
            ->set('form.hamlet_id', $hamlet->id)
            ->set('form.location_detail', 'Blok Persawahan Utara')
            ->set('form.land_use', 'AGRICULTURE')
            ->set('form.mutation_notes', 'Belum pernah dimutasi.')
            ->set('form.notes', 'Dikelola Pemerintah Desa.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Data Tanah Kas Desa berhasil ditambahkan.')
            ->assertSee('Tutup detail');

        $this->assertDatabaseHas('village_cash_lands', [
            'village_id' => $operator->scope_id, 'origin_type' => 'PURCHASE',
            'document_type' => 'CERTIFICATE', 'document_number' => 'SHM-TKD-001',
            'area_sqm' => 1000, 'hamlet_id' => $hamlet->id, 'land_use' => 'AGRICULTURE',
        ]);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $operator->id, 'action' => 'VILLAGE_CASH_LAND_CREATED']);
    }

    public function test_each_area_breakdown_must_equal_total_land_area(): void
    {
        $this->activate('operator_desa');
        Livewire::test(VillageCashLands::class)
            ->call('openCreate')
            ->set('form.document_number', 'PERSIL-9')
            ->set('form.area_sqm', 100)
            ->set('form.village_purchase_sqm', 90)
            ->set('form.rice_field_sqm', 100)
            ->set('form.boundary_marked_sqm', 100)
            ->set('form.name_board_present_sqm', 100)
            ->set('form.acquired_at', '2026-09-01')
            ->set('form.location_detail', 'Lokasi Uji')
            ->call('save')
            ->assertHasErrors(['form.village_purchase_sqm'])
            ->assertSee('Total pembagian Perolehan tanah harus sama dengan luas tanah keseluruhan.');
    }

    public function test_table_pagination_detail_and_scope_follow_project_pattern(): void
    {
        $operator = $this->activate('operator_desa');
        foreach (range(1, 13) as $number) {
            $this->createLand($operator, sprintf('DOC-%02d', $number), 'Lokasi '.sprintf('%02d', $number));
        }

        Livewire::test(VillageCashLands::class)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 12 && $table['lastPage'] === 2)
            ->assertSee('Halaman')
            ->call('nextPage')->assertSet('page', 2)
            ->assertViewHas('table', fn (array $table) => $table['rows']->count() === 1);

        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outside = $this->createLand($operator, 'OUTSIDE', 'Tanah Desa Lain', $outsideVillage->id);
        $component = Livewire::test(VillageCashLands::class)->assertDontSee('Tanah Desa Lain');
        $this->expectException(ModelNotFoundException::class);
        $component->call('showDetail', $outside->uid);
    }

    public function test_print_permission_menu_and_catalog_are_connected(): void
    {
        $operator = $this->activate('operator_desa');
        $this->createLand($operator, 'LETTER-C-10', 'Tanah Pasar');

        Livewire::test(Dashboard::class)
            ->assertSee('Keuangan Desa')
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Tanah Kas Desa')
            ->call('showPage', 'finance_village_land')->assertSee('Cetak Buku');

        $this->assertDatabaseHas('permissions', ['code' => 'tanah_kas_desa.view', 'module' => 'tanah_kas_desa']);
        $this->assertEqualsCanonicalizing(['keuangan_desa.view', 'tanah_kas_desa.view', 'tanah_kas_desa.manage'], PermissionCatalog::withDependencies(['tanah_kas_desa.manage']));
        $response = $this->get(route('village-cash-lands.print'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = view('village-cash-lands.print', ['village' => Village::findOrFail($operator->scope_id), 'lands' => VillageCashLand::with('hamlet')->get(), 'head' => null, 'secretary' => null])->render();
        $this->assertStringContainsString('BUKU TANAH KAS DESA', $html);
        $this->assertStringNotContainsString('A.5', $html);
    }

    public function test_head_can_view_but_cannot_manage_cash_land(): void
    {
        $head = $this->activate('kepala_desa');
        $this->assertTrue($head->hasPermission('tanah_kas_desa.view'));
        $this->assertFalse($head->hasPermission('tanah_kas_desa.manage'));
        Livewire::test(VillageCashLands::class)->assertDontSee('Tambah Tanah');

        $permission = Permission::query()->where('code', 'tanah_kas_desa.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission->id);
        Livewire::test(Dashboard::class)->assertDontSee('Tanah Kas Desa');
    }

    public function test_cash_land_action_validates_breakdowns_without_livewire(): void
    {
        $operator = $this->activate('operator_desa');
        $payload = $this->validPayload($operator, 'ACTION-INVALID');
        $payload['village_purchase_sqm'] = 90;

        $this->expectException(ValidationException::class);
        app(ManageVillageCashLand::class)->create($operator, $payload);
    }

    public function test_cash_land_update_versions_parcel_allocations(): void
    {
        $operator = $this->activate('operator_desa');
        $manager = app(ManageVillageCashLand::class);
        $land = $manager->create($operator, $this->validPayload($operator, 'ACTION-HISTORY'));
        $payload = $this->validPayload($operator, 'ACTION-HISTORY');
        $payload['expected_parcel_version'] = 1;
        $payload['land_right_type'] = 'HP';
        $manager->update($operator, $land, $payload);

        $parcel = VillageLandParcel::query()->findOrFail($land->village_land_parcel_id);
        $this->assertSame(2, $parcel->version);
        $this->assertSame(2, $parcel->rightHistory()->count());
        $this->assertSame(2, $parcel->useHistory()->count());
        $this->assertSame(2, $parcel->events()->count());
        $this->assertDatabaseHas('village_land_right_allocations', [
            'village_land_parcel_id' => $parcel->id, 'right_type' => 'HM', 'current_key' => null,
        ]);
        $this->assertDatabaseHas('village_land_right_allocations', [
            'village_land_parcel_id' => $parcel->id, 'right_type' => 'HP', 'current_key' => 'CURRENT',
        ]);
    }

    private function createLand(User $actor, string $number, string $location, ?int $villageId = null): VillageCashLand
    {
        return VillageCashLand::query()->create([
            'village_id' => $villageId ?? $actor->scope_id, 'origin_type' => 'ORIGINAL',
            'document_type' => 'LETTER_C', 'document_number' => $number, 'area_sqm' => 100,
            'village_purchase_sqm' => 100, 'acquired_at' => '2026-09-01', 'rice_field_sqm' => 100,
            'boundary_marked_sqm' => 100, 'name_board_present_sqm' => 100,
            'location_detail' => $location, 'land_use' => 'AGRICULTURE',
            'created_by' => $actor->id, 'updated_by' => $actor->id,
        ]);
    }

    private function validPayload(User $actor, string $number): array
    {
        return [
            'village_id' => $actor->scope_id, 'origin_type' => 'ORIGINAL', 'origin_detail' => null,
            'document_type' => 'LETTER_C', 'document_number' => $number, 'area_sqm' => 100,
            'land_class' => null, 'land_right_type' => 'HM', 'village_purchase_sqm' => 100,
            'government_aid_sqm' => 0, 'province_aid_sqm' => 0, 'regency_aid_sqm' => 0,
            'other_acquisition_sqm' => 0, 'acquired_at' => '2026-09-01', 'rice_field_sqm' => 100,
            'dry_field_sqm' => 0, 'garden_sqm' => 0, 'pond_sqm' => 0, 'dry_land_sqm' => 0,
            'boundary_marked_sqm' => 100, 'boundary_unmarked_sqm' => 0,
            'name_board_present_sqm' => 100, 'name_board_absent_sqm' => 0, 'hamlet_id' => null,
            'location_detail' => 'Lokasi action test', 'land_use' => 'AGRICULTURE', 'land_use_other' => null,
            'mutation_notes' => null, 'notes' => null,
        ];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
