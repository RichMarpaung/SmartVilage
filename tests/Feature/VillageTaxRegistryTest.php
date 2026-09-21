<?php

namespace Tests\Feature;

use App\Actions\ManageVillageTaxRegistry;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectClassification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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
