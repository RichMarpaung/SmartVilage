<?php

namespace Tests\Feature;

use App\Actions\ManageVillageLandParcel;
use App\Actions\ManageVillageLandRegistry;
use App\Actions\ManageVillageTaxRegistry;
use App\Livewire\VillageTaxWorkspace;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectClassification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VillageTaxRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_taxpayer_reuses_canonical_resident_and_rejects_duplicate_source(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $taxpayer = app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
        ]);

        $this->assertSame($resident->id, $taxpayer->resident_id);
        $this->assertNull($taxpayer->external_name);

        $this->expectException(ValidationException::class);
        app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
        ]);
    }

    public function test_external_taxpayer_requires_name_and_reason(): void
    {
        $operator = $this->activate('operator_desa');

        $this->expectException(ValidationException::class);
        app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'EXTERNAL', 'external_name' => 'Pihak luar',
        ]);
    }

    public function test_verified_taxpayer_can_own_object_and_workflow_is_historized(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $taxpayer = app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
        ]);
        $secretary = $this->activate('sekretaris_desa');
        app(ManageVillageTaxRegistry::class)->verifyTaxpayer($secretary, $taxpayer);
        $this->activate('operator_desa');
        $classification = VillageTaxObjectClassification::query()->where('code', 'LAND_BUILDING')->firstOrFail();
        $object = app(ManageVillageTaxRegistry::class)->createObject($operator, [
            'village_id' => $operator->scope_id, 'classification_id' => $classification->id,
            'taxpayer_id' => $taxpayer->id, 'ownership_role' => 'OWNER',
            'object_number' => 'OBJ-001', 'name' => 'Rumah dan pekarangan',
            'latitude' => -4.2, 'longitude' => 120.1,
        ]);
        app(ManageVillageTaxRegistry::class)->submitObject($operator, $object);
        $this->activate('sekretaris_desa');
        $verified = app(ManageVillageTaxRegistry::class)->reviewObject($secretary, $object->fresh(), 'VERIFY');

        $this->assertSame('VERIFIED', $verified->verification_status);
        $this->assertCount(3, $verified->events()->get());
        $this->assertDatabaseHas('village_tax_object_ownerships', ['tax_object_id' => $object->id, 'taxpayer_id' => $taxpayer->id, 'is_active' => true]);
    }

    public function test_cross_village_taxpayer_source_is_rejected(): void
    {
        $operator = $this->activate('operator_desa');
        $otherVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();

        $this->expectException(AuthorizationException::class);
        app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $otherVillage->id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
        ]);
    }

    public function test_contact_override_requires_reason_and_is_encrypted(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $taxpayer = app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
            'contact_phone_override' => '081234567890', 'contact_override_reason' => 'Nomor khusus urusan usaha.',
        ]);

        $this->assertSame('081234567890', $taxpayer->contact_phone_override);
        $this->assertStringNotContainsString('081234567890', (string) $taxpayer->getRawOriginal('contact_phone_override'));
    }

    public function test_tax_map_returns_detail_for_village_and_aggregate_for_regional_monitor(): void
    {
        [$object, $resident] = $this->createObjectFixture();
        $this->getJson(route('village-tax.map', ['south' => -5, 'north' => -3, 'west' => 119, 'east' => 121]))
            ->assertOk()->assertJsonPath('mode', 'detail')->assertJsonPath('features.0.properties.uid', $object->uid)
            ->assertJsonMissing(['nik' => $resident->nik]);

        $this->activate('admin_kecamatan');
        $this->getJson(route('village-tax.map'))->assertOk()->assertJsonPath('mode', 'aggregate')->assertJsonMissing(['nik' => $resident->nik]);
    }

    public function test_object_map_displays_linked_parcel_and_survey_starts_at_object_location(): void
    {
        [$object] = $this->createObjectFixture();
        $actor = auth()->user();
        $parcel = app(ManageVillageLandParcel::class)->create($actor, [
            'village_id' => $actor->scope_id, 'parcel_number' => 'GIS-TAX-01', 'owner_type' => 'STATE', 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
        $polygon = ['type' => 'Polygon', 'coordinates' => [[[120.1, -4.2], [120.101, -4.2], [120.101, -4.199], [120.1, -4.2]]]];
        app(ManageVillageLandRegistry::class)->recordGeometry($actor, $parcel, $polygon, 'GPS');

        Livewire::test(VillageTaxWorkspace::class)
            ->call('showSection', 'map')->assertSee('Peta Objek Pajak')
            ->call('showObjectMap', $object->uid)
            ->set('parcelSearch', 'GIS-TAX')->assertViewHas('parcelOptions', fn ($options) => count($options) === 1)
            ->call('linkMapParcel', (string) $parcel->id)
            ->assertViewHas('mapGeoJson', fn ($geojson) => count($geojson['features']) === 2 && $geojson['features'][1]['geometry'] === $polygon)
            ->call('openSurveyForm', $object->uid)
            ->assertSet('mapObjectUid', null)
            ->assertSet('survey.latitude', $object->latitude)
            ->assertSet('survey.longitude', $object->longitude);
        $this->assertDatabaseHas('village_tax_object_land_links', ['tax_object_id' => $object->id, 'village_land_parcel_id' => $parcel->id]);
    }

    public function test_object_map_rejects_out_of_scope_object(): void
    {
        [$object] = $this->createObjectFixture();
        $other = $object->replicate(['uid', 'object_number']);
        $other->village_id = Village::query()->whereKeyNot($object->village_id)->firstOrFail()->id;
        $other->object_number = 'OTHER-GIS';
        $other->save();

        $this->getJson(route('village-tax.map', ['south' => -90, 'north' => 90, 'west' => -180, 'east' => 180]))
            ->assertOk()->assertJsonCount(1, 'features')->assertJsonMissing(['uid' => $other->uid]);
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(VillageTaxWorkspace::class)->call('showObjectMap', $other->uid);
    }

    public function test_regional_monitor_cannot_open_object_map_or_receive_map_center(): void
    {
        [$object] = $this->createObjectFixture();
        $this->activate('admin_kecamatan');
        Livewire::test(VillageTaxWorkspace::class)->call('showSection', 'map')->assertViewHas('mapCenter', null)
            ->call('showObjectMap', $object->uid)->assertForbidden();
    }

    public function test_taxpayer_report_masks_identifier_without_identity_permission(): void
    {
        [, $resident] = $this->createObjectFixture();
        $this->activate('admin_kecamatan');
        $response = $this->get(route('village-tax.report', 'taxpayers'))->assertOk()->assertDownload('pajak-desa-taxpayers.csv');
        $content = $response->streamedContent();
        $this->assertStringNotContainsString($resident->nik, $content);
        $this->assertStringContainsString('•', $content);
    }

    /** @return array{VillageTaxObject, Resident} */
    private function createObjectFixture(): array
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $taxpayer = app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, ['village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id]);
        $secretary = $this->activate('sekretaris_desa');
        app(ManageVillageTaxRegistry::class)->verifyTaxpayer($secretary, $taxpayer);
        $this->activate('operator_desa');
        $classification = VillageTaxObjectClassification::query()->where('code', 'LAND_BUILDING')->firstOrFail();
        $object = app(ManageVillageTaxRegistry::class)->createObject($operator, [
            'village_id' => $operator->scope_id, 'classification_id' => $classification->id, 'taxpayer_id' => $taxpayer->id,
            'ownership_role' => 'OWNER', 'object_number' => 'MAP-001', 'name' => 'Objek peta', 'latitude' => -4.2, 'longitude' => 120.1,
        ]);

        return [$object, $resident];
    }

    public function test_taxpayer_status_toggle_tax_value_and_pbb_desa_type_are_supported(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $taxpayer = app(ManageVillageTaxRegistry::class)->createTaxpayer($operator, [
            'village_id' => $operator->scope_id, 'type' => 'RESIDENT', 'source_id' => $resident->id,
        ]);

        Livewire::test(VillageTaxWorkspace::class)
            ->call('showSection', 'taxpayers')
            ->assertSee('Draf')
            ->call('setTaxpayerStatus', $taxpayer->uid, 'VERIFIED')
            ->assertSee('Terverifikasi')
            ->call('setTaxpayerStatus', $taxpayer->uid, 'INACTIVE')
            ->assertSee('Tidak aktif')
            ->call('setTaxpayerStatus', $taxpayer->uid, 'VERIFIED');

        $classification = VillageTaxObjectClassification::query()->where('code', 'LAND_BUILDING')->firstOrFail();
        $object = app(ManageVillageTaxRegistry::class)->createObject($operator, [
            'village_id' => $operator->scope_id, 'classification_id' => $classification->id, 'taxpayer_id' => $taxpayer->id,
            'ownership_role' => 'OWNER', 'object_number' => 'PBB-001', 'name' => 'Tanah Rumah', 'tax_value' => 175000,
        ]);

        Livewire::test(VillageTaxWorkspace::class)
            ->call('showSection', 'objects')
            ->assertSee('Rp 175.000')
            ->call('openTaxValueForm', $object->uid)
            ->set('taxValueInput', '250000')
            ->call('saveTaxValue')
            ->assertSee('Rp 250.000');

        $pbbDesa = \App\Models\VillageRevenueType::query()->where('code', 'PBB_DESA')->firstOrFail();

        Livewire::test(\App\Livewire\VillageRevenues::class)
            ->call('openBillForm')
            ->assertSee('PBB Desa');

        $card = \App\Models\FamilyCard::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $bill = app(\App\Actions\ManageVillageRevenue::class)->createBill($operator, [
            'revenue_type_id' => $pbbDesa->id,
            'subject_type' => 'FAMILY',
            'subject_id' => $card->id,
            'object_number' => 'NOP-PBB-001',
            'tax_year' => 2026,
            'amount_due' => 250000,
            'due_date' => '2026-12-31',
        ]);

        Livewire::test(\App\Livewire\VillageRevenues::class)
            ->assertSee('Bayar')
            ->call('payBill', $bill->uid)
            ->assertSet('paymentFormOpen', true)
            ->set('payment.amount', '250000')
            ->call('savePayment')
            ->assertSee('Lunas');
    }

    public function test_workspace_exposes_revenue_types_tab_and_renders_single_hero_for_obligations(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->activate('operator_desa');

        Livewire::test(VillageTaxWorkspace::class)
            ->assertSee('Jenis Pungutan')
            ->call('showSection', 'types')
            ->assertSee('Tambah Jenis Lokal')
            ->call('showSection', 'obligations')
            ->assertSee('Kewajiban & Pembayaran')
            ->assertSee('Buat Tagihan')
            ->assertViewHas('section', 'obligations');

        $html = Livewire::test(VillageTaxWorkspace::class)
            ->call('showSection', 'obligations')
            ->html();

        $this->assertSame(1, substr_count($html, 'Catatan Internal Desa'));
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($username, ['admin_kabupaten', 'admin_kecamatan', 'super_admin'], true) ? str_replace('_', '-', $username) : 'village',
            'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
