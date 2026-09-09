<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageCashLands;
use App\Livewire\VillageLands;
use App\Models\Permission;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageLandParcel;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        Livewire::test(VillageLands::class)->assertSee('Tanah Kas Desa')->call('showDetail', $parcel->uid)->assertSee('Terhubung dengan Tanah Kas Desa.');
    }

    public function test_print_menu_permissions_and_dependency_are_connected(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(Dashboard::class)->assertSee('Buku Tanah di Desa')->call('showPage', 'administration_village_lands')->assertSee('Cetak Buku');
        $this->assertEqualsCanonicalizing(['administrasi_desa.view', 'tanah_di_desa.view', 'tanah_di_desa.manage'], PermissionCatalog::withDependencies(['tanah_di_desa.manage']));
        $this->get(route('village-lands.print'))->assertOk()->assertHeader('content-type', 'application/pdf');

        $head = $this->activate('kepala_desa');
        $this->assertTrue($head->hasPermission('tanah_di_desa.view'));
        $this->assertFalse($head->hasPermission('tanah_di_desa.manage'));
        $permission = Permission::where('code', 'tanah_di_desa.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission);
        Livewire::test(Dashboard::class)->assertDontSee('Buku Tanah di Desa');
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
