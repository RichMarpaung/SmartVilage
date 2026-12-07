<?php

namespace Tests\Feature;

use App\Actions\ManageVillageLandParcel;
use App\Livewire\Dashboard;
use App\Livewire\VillageCashLands;
use App\Livewire\VillageLands;
use App\Models\Permission;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageLandParcel;
use App\Support\PermissionCatalog;
use App\Support\SensitiveData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VillageLandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_selects_resident_and_records_allocations_without_free_text_types(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(VillageLands::class)->call('openCreate')
            ->set('residentSearch', mb_substr($resident->full_name, 0, 3))->assertSee($resident->full_name)
            ->call('selectResident', $resident->id)
            ->set('form.total_area_sqm', 100)
            ->set('rightAllocations.0.right_type', 'HM')->call('fillRightRemainder', 0)
            ->set('useAllocations.0.use_type', 'RICE_FIELD')->set('useAllocations.0.area_sqm', 60)
            ->call('addUseAllocation')->set('useAllocations.1.use_type', 'VACANT')->call('fillUseRemainder', 1)
            ->call('save')->assertHasNoErrors()->assertSee('Data bidang tanah berhasil ditambahkan.');

        $parcel = VillageLandParcel::with(['rights', 'uses'])->firstOrFail();
        $this->assertSame($resident->id, $parcel->resident_id);
        $this->assertSame($resident->full_name, $parcel->owner_name);
        $this->assertCount(1, $parcel->rights);
        $this->assertCount(2, $parcel->uses);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'VILLAGE_LAND_CREATED']);
    }

    public function test_allocation_totals_must_equal_parcel_area(): void
    {
        $this->activate('operator_desa');
        Livewire::test(VillageLands::class)->call('openCreate')->set('form.owner_type', 'STATE')->set('form.total_area_sqm', 100)
            ->set('rightAllocations.0.area_sqm', 90)->set('useAllocations.0.area_sqm', 100)->call('save')
            ->assertHasErrors(['rightAllocations'])->assertSee('Total status hak harus sama dengan luas tanah.');
    }

    public function test_cash_land_automatically_appears_and_is_edited_from_cash_land_menu(): void
    {
        $this->activate('operator_desa');
        Livewire::test(VillageCashLands::class)->call('openCreate')->set('form.document_number', 'TKD-RELASI')->set('form.area_sqm', 100)
            ->set('form.village_purchase_sqm', 100)->set('form.acquired_at', '2026-09-07')->set('form.rice_field_sqm', 100)
            ->set('form.boundary_marked_sqm', 100)->set('form.name_board_present_sqm', 100)->set('form.location_detail', 'Blok A')->call('save')->assertHasNoErrors();

        $parcel = VillageLandParcel::with(['cashLand', 'rights', 'uses'])->firstOrFail();
        $this->assertNotNull($parcel->cashLand);
        $this->assertSame('VILLAGE_GOVERNMENT', $parcel->owner_type);
        $this->assertSame('HM', $parcel->rights->first()->right_type);
        Livewire::test(VillageLands::class)
            ->assertSee('Tanah Kas Desa')
            ->call('showDetail', $parcel->uid)
            ->assertSee('Terhubung dengan Tanah Kas Desa.')
            ->call('closeDetail')
            ->assertSet('detailUid', null)
            ->assertHasNoErrors();
    }

    public function test_print_menu_permissions_and_dependency_are_connected(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(Dashboard::class)
            ->assertSee('Buku Desa')
            ->call('showPage', 'village_books')
            ->assertSee('Buku Tanah di Desa')
            ->call('showPage', 'administration_village_lands')
            ->assertSee('Cetak Buku');
        $this->assertEqualsCanonicalizing(['administrasi_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.manage'], PermissionCatalog::withDependencies(['tanah_di_desa.manage']));
        $this->get(route('village-lands.print'))->assertOk()->assertHeader('content-type', 'application/pdf');

        $head = $this->activate('kepala_desa');
        $this->assertTrue($head->hasPermission('tanah_di_desa.view'));
        $this->assertFalse($head->hasPermission('tanah_di_desa.manage'));
        $permission = Permission::where('code', 'tanah_di_desa.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission);
        $head->flushPermissionCache();
        Livewire::test(Dashboard::class)
            ->call('showPage', 'village_books')
            ->assertDontSee('Buku Tanah di Desa');
    }

    public function test_action_rejects_inconsistent_allocations_without_livewire(): void
    {
        $operator = $this->activate('operator_desa');

        $this->expectException(ValidationException::class);
        app(ManageVillageLandParcel::class)->create($operator, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 90]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
    }

    public function test_update_preserves_allocation_history_and_rejects_stale_version(): void
    {
        $operator = $this->activate('operator_desa');
        $manager = app(ManageVillageLandParcel::class);
        $parcel = $manager->create($operator, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);

        $updated = $manager->update($operator, $parcel, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
            'expected_version' => 1,
        ], [['right_type' => 'HP', 'area_sqm' => 100]], [['use_type' => 'OFFICE', 'area_sqm' => 100]]);

        $this->assertSame(2, $updated->version);
        $this->assertSame(2, $updated->rightHistory()->count());
        $this->assertSame(2, $updated->useHistory()->count());
        $this->assertSame(1, $updated->rightHistory()->whereNotNull('ended_at')->count());
        $this->assertSame(2, $updated->events()->count());

        $this->expectException(ValidationException::class);
        $manager->update($operator, $updated, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
            'expected_version' => 1,
        ], [['right_type' => 'HP', 'area_sqm' => 100]], [['use_type' => 'OFFICE', 'area_sqm' => 100]]);
    }

    public function test_resident_identity_is_masked_and_not_searchable_without_permission(): void
    {
        $operator = $this->activate('operator_desa');
        $permission = Permission::query()->where('code', 'tanah_di_desa.view_identity')->firstOrFail();
        $operator->roles()->where('code', 'operator_desa')->firstOrFail()->permissions()->detach($permission);
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(VillageLands::class)->call('openCreate')
            ->set('residentSearch', mb_substr($resident->full_name, 0, 3))
            ->assertSee(SensitiveData::maskIdentifier($resident->nik))
            ->assertDontSee($resident->nik)
            ->set('residentSearch', $resident->nik)
            ->assertDontSee($resident->full_name);
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
