<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageAssets;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAsset;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_create_location_and_register_assets_with_automatic_numbers(): void
    {
        $operator = $this->activate('operator_desa');
        $category = AssetCategory::query()->where('code', 'KIB-B')->firstOrFail();

        Livewire::test(VillageAssets::class)
            ->call('openLocationForm')
            ->set('locationForm.code', 'KANTOR-01')
            ->set('locationForm.name', 'Kantor Desa · Ruang Pelayanan')
            ->call('saveLocation')
            ->assertHasNoErrors()
            ->assertSee('Lokasi aset berhasil ditambahkan.');

        $location = AssetLocation::query()->sole();
        $component = Livewire::test(VillageAssets::class);
        foreach (['Laptop Pelayanan', 'Printer Pelayanan'] as $name) {
            $component->call('openCreate')
                ->set('form.asset_category_id', $category->id)
                ->set('form.asset_location_id', $location->id)
                ->set('form.name', $name)
                ->set('form.acquired_at', '2026-09-09')
                ->set('form.acquisition_source', 'PURCHASE')
                ->set('form.acquisition_value', '12500000')
                ->call('save')->assertHasNoErrors();
        }

        $numbers = VillageAsset::query()->orderBy('id')->pluck('inventory_number');
        $villageCode = Village::query()->whereKey($operator->scope_id)->value('code');
        $this->assertSame('AS-'.$villageCode.'-KIB-B-2026-00001', $numbers[0]);
        $this->assertSame('AS-'.$villageCode.'-KIB-B-2026-00002', $numbers[1]);
        $this->assertDatabaseCount('asset_histories', 2);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $operator->id, 'action' => 'VILLAGE_ASSET_CREATED']);
    }

    public function test_asset_update_records_business_history_and_preserves_inventory_number(): void
    {
        $operator = $this->activate('operator_desa');
        $category = AssetCategory::query()->firstOrFail();
        $location = AssetLocation::query()->create(['village_id' => $operator->scope_id, 'code' => 'GDG', 'name' => 'Gudang', 'is_active' => true, 'created_by' => $operator->id]);

        $component = Livewire::test(VillageAssets::class)->call('openCreate')
            ->set('form.asset_category_id', $category->id)->set('form.asset_location_id', $location->id)
            ->set('form.name', 'Peralatan Uji')->set('form.acquired_at', '2026-01-10')
            ->set('form.acquisition_value', 1000)->call('save')->assertHasNoErrors();
        $asset = VillageAsset::query()->sole();
        $number = $asset->inventory_number;

        $component->call('openEdit', $asset->uid)->set('form.condition', 'LIGHT_DAMAGE')->call('save')->assertHasNoErrors();

        $this->assertSame($number, $asset->fresh()->inventory_number);
        $this->assertSame('LIGHT_DAMAGE', $asset->fresh()->condition);
        $this->assertDatabaseCount('asset_histories', 2);
        $this->assertDatabaseHas('asset_histories', ['village_asset_id' => $asset->id, 'event' => 'UPDATED']);
    }

    public function test_responsible_person_uses_a_village_account_without_an_official_assignment(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();
        $location = AssetLocation::create(['village_id' => $operator->scope_id, 'code' => 'KTR', 'name' => 'Kantor Desa', 'is_active' => true, 'created_by' => $operator->id]);

        Livewire::test(VillageAssets::class)
            ->call('openCreate')
            ->set('officialSearch', 'Kepala Desa')
            ->assertSee($head->name)
            ->call('selectOfficial', $head->id)
            ->set('form.asset_category_id', AssetCategory::firstOrFail()->id)
            ->set('form.asset_location_id', $location->id)
            ->set('form.name', 'Aset Akun Desa')
            ->set('form.acquired_at', '2026-09-01')
            ->set('form.acquisition_value', 1000)
            ->call('save')
            ->assertHasNoErrors();

        $asset = VillageAsset::firstOrFail();
        $this->assertSame($head->id, $asset->responsible_user_id);
        $this->assertNull($asset->responsible_official_assignment_id);

        Livewire::test(VillageAssets::class)->call('openCreate')
            ->call('selectOfficial', User::where('username', 'super_admin')->firstOrFail()->id)
            ->assertNotFound();
    }

    public function test_location_must_belong_to_the_same_village(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideUser = User::query()->where('username', 'super_admin')->firstOrFail();
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideLocation = AssetLocation::query()->create(['village_id' => $outsideVillage->id, 'code' => 'LUAR', 'name' => 'Lokasi Luar', 'is_active' => true, 'created_by' => $outsideUser->id]);

        Livewire::test(VillageAssets::class)->call('openCreate')
            ->set('form.asset_category_id', AssetCategory::query()->value('id'))
            ->set('form.asset_location_id', $outsideLocation->id)->set('form.name', 'Aset Tidak Sah')
            ->set('form.acquired_at', '2026-01-10')->set('form.acquisition_value', 1000)->call('save')
            ->assertNotFound();
    }

    public function test_authorized_roles_see_menu_and_can_print_the_register(): void
    {
        $operator = $this->activate('operator_desa');
        $this->assertTrue($operator->hasPermission('aset_desa.view'));
        $this->assertTrue($operator->hasPermission('aset_desa.manage'));
        $this->assertTrue($operator->hasPermission('aset_desa.export'));

        Livewire::test(Dashboard::class)->assertSee('Register Aset Desa')->call('showPage', 'finance_assets')->assertSee('Catat setiap unit aset');
        $this->get(route('village-assets.print'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'VILLAGE_ASSET_REGISTER_PRINTED', 'village_id' => $operator->scope_id]);
    }

    public function test_asset_depreciation_qr_label_and_disposal_workflow_work(): void
    {
        $operator = $this->activate('operator_desa');
        $location = AssetLocation::create(['village_id' => $operator->scope_id, 'code' => 'GDG', 'name' => 'Gudang Desa', 'is_active' => true, 'created_by' => $operator->id]);

        $asset = app(\App\Actions\ManageVillageAsset::class)->create($operator, [
            'village_id' => $operator->scope_id,
            'asset_category_id' => AssetCategory::firstOrFail()->id,
            'asset_location_id' => $location->id,
            'name' => 'Laptop Pelayanan Desa',
            'acquired_at' => now()->subYears(2)->toDateString(),
            'acquisition_source' => 'PURCHASE',
            'acquisition_value' => 10000000,
            'useful_life_years' => 5,
            'residual_value' => 0,
            'ownership_status' => 'VILLAGE_OWNED',
            'condition' => 'GOOD',
            'status' => 'ACTIVE',
        ]);

        $dep = $asset->depreciationSummary();
        $this->assertTrue($dep['has_depreciation']);
        $this->assertSame(2000000.0, $dep['annual_depreciation']);
        $this->assertSame(4000000.0, $dep['accumulated_depreciation']);
        $this->assertSame(6000000.0, $dep['book_value']);

        $this->get(route('village-assets.label', $asset->uid))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Livewire::test(VillageAssets::class)
            ->call('openDisposal', $asset->uid)
            ->set('disposalForm.disposal_method', 'WRITE_OFF')
            ->set('disposalForm.disposed_at', now()->toDateString())
            ->set('disposalForm.disposal_notes', 'BA-01/ASET/2026 Rusak berat')
            ->call('saveDisposal')
            ->assertHasNoErrors();

        $this->assertSame('WRITTEN_OFF', $asset->fresh()->status);
        $this->assertDatabaseHas('asset_histories', ['village_asset_id' => $asset->id, 'event' => 'DISPOSED']);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
