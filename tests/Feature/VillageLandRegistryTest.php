<?php

namespace Tests\Feature;

use App\Actions\AttachVillageLandSurveyMedia;
use App\Actions\ManageVillageLandParcel;
use App\Actions\ManageVillageLandRegistry;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\VillageAsset;
use App\Models\VillageLandParcel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VillageLandRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_parcel_workflow_is_maker_checker_and_verified_record_is_not_directly_editable(): void
    {
        $operator = $this->activate('sekretaris_desa');
        $parcel = $this->parcel($operator);
        $this->assertSame(1, $parcel->identifiers()->where('type', 'PARCEL_NUMBER')->count());
        $registry = app(ManageVillageLandRegistry::class);
        $registry->submit($operator, $parcel);

        try {
            $registry->review($operator, $parcel->fresh(), 'VERIFY');
            $this->fail('Pengaju seharusnya tidak dapat memverifikasi sendiri.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $head = $this->activate('kepala_desa');
        $verified = $registry->review($head, $parcel->fresh(), 'VERIFY');
        $this->assertSame('VERIFIED', $verified->status);

        $this->activate('sekretaris_desa');
        $this->expectException(ValidationException::class);
        app(ManageVillageLandParcel::class)->update($operator, $verified, [
            'village_id' => $operator->scope_id, 'owner_type' => 'STATE', 'total_area_sqm' => 100, 'expected_version' => $verified->version,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
    }

    public function test_ownership_and_occupancy_changes_preserve_history(): void
    {
        $operator = $this->activate('operator_desa');
        $parcel = $this->parcel($operator);
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $registry = app(ManageVillageLandRegistry::class);

        $registry->replaceOwnership($operator, $parcel, [[
            'owner_type' => 'RESIDENT', 'owner_id' => $resident->id, 'role' => 'OWNER', 'share_basis_points' => 10000,
        ]], 'Koreksi berdasarkan dokumen desa.');
        $registry->replaceOccupancy($operator, $parcel->fresh(), [[
            'occupant_type' => 'EXTERNAL', 'occupant_name' => 'Penggarap Tercatat', 'external_reason' => 'Belum menjadi penduduk desa', 'tenure_type' => 'CULTIVATED',
        ]], 'Pencatatan penggarap lapangan.');

        $this->assertSame(2, $parcel->ownershipHistory()->count());
        $this->assertSame(1, $parcel->ownerships()->count());
        $this->assertSame($resident->id, $parcel->ownerships()->first()->resident_id);
        $this->assertSame('CULTIVATED', $parcel->occupancies()->first()->tenure_type);
    }

    public function test_geometry_is_versioned_calculated_server_side_and_overlap_is_flagged(): void
    {
        $operator = $this->activate('operator_desa');
        $first = $this->parcel($operator);
        $second = $this->parcel($operator, 'P-002');
        $registry = app(ManageVillageLandRegistry::class);
        $polygon = ['type' => 'Polygon', 'coordinates' => [[[119.40, -5.10], [119.401, -5.10], [119.401, -5.099], [119.40, -5.10]]]];

        $geometry = $registry->recordGeometry($operator, $first, $polygon, 'GPS', 3);
        $this->assertGreaterThan(0, (float) $geometry->calculated_area_sqm);
        $this->assertSame('CLEAR', $geometry->overlap_status);
        $overlap = $registry->recordGeometry($operator, $second, $polygon, 'GPS', 3);
        $this->assertSame('NEEDS_REVIEW', $overlap->overlap_status);

        $replacement = ['type' => 'Polygon', 'coordinates' => [[[119.42, -5.10], [119.421, -5.10], [119.421, -5.099], [119.42, -5.10]]]];
        $registry->recordGeometry($operator, $first, $replacement, 'MANUAL');
        $this->assertSame(2, $first->geometries()->count());
        $this->assertSame(1, $first->geometries()->where('is_current', true)->count());
    }

    public function test_surveyor_requires_active_assignment_and_survey_review_is_maker_checker(): void
    {
        $operator = $this->activate('operator_desa');
        $parcel = $this->parcel($operator);
        $surveyor = User::factory()->create(['username' => 'surveyor-test', 'scope_type' => 'village', 'scope_id' => $operator->scope_id, 'is_active' => true]);
        $surveyor->roles()->attach(Role::query()->where('code', 'petugas_survei_persil')->firstOrFail());
        $registry = app(ManageVillageLandRegistry::class);

        $this->activateUser($surveyor, 'petugas_survei_persil');
        try {
            $registry->createSurvey($surveyor, $parcel, ['surveyed_at' => now(), 'method' => 'GPS']);
            $this->fail('Survei tanpa assignment harus ditolak.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $secretary = $this->activate('sekretaris_desa');
        $assignment = $registry->assignSurveyor($secretary, (int) $operator->scope_id, ['user_id' => $surveyor->id, 'starts_on' => today()]);
        $this->activateUser($surveyor, 'petugas_survei_persil');
        $survey = $registry->createSurvey($surveyor, $parcel, ['assignment_id' => $assignment->id, 'surveyed_at' => now(), 'method' => 'GPS']);
        $registry->submitSurvey($surveyor, $survey);

        $head = $this->activate('kepala_desa');
        $reviewed = $registry->reviewSurvey($head, $survey->fresh(), 'VERIFY');
        $this->assertSame('VERIFIED', $reviewed->status);
    }

    public function test_legality_dispute_and_asset_links_use_internal_versioned_workflows(): void
    {
        $operator = $this->activate('operator_desa');
        $parcel = $this->parcel($operator);
        $registry = app(ManageVillageLandRegistry::class);
        $legality = $registry->addLegality($operator, $parcel, ['right_type' => 'HM', 'document_type' => 'LETTER_C', 'document_number' => 'LC-001']);

        $head = $this->activate('kepala_desa');
        $this->assertSame('VERIFIED_INTERNAL', $registry->reviewLegality($head, $legality, 'VERIFY')->status);

        $this->activate('operator_desa');
        $dispute = $registry->openDispute($operator, $parcel, ['type' => 'BOUNDARY', 'summary' => 'Batas bidang memerlukan klarifikasi bersama.', 'started_on' => today()]);
        $this->assertSame('DISPUTED', $parcel->fresh()->issue_status);
        $registry->closeDispute($operator, $dispute, 'Klarifikasi dan berita acara internal telah disepakati.');
        $this->assertSame('CLEAR', $parcel->fresh()->issue_status);

        $asset = $this->asset($operator, 'KIB-A');
        $link = $registry->linkAsset($operator, $parcel, $asset);
        $registry->unlinkAsset($operator, $link, 'Rekonsiliasi ulang nomor inventaris.');
        $this->assertDatabaseHas('village_land_asset_links', ['id' => $link->id, 'current_key' => null]);

        $this->expectException(ValidationException::class);
        $registry->linkAsset($operator, $parcel, $this->asset($operator, 'KIB-B'));
    }

    public function test_map_report_and_citizen_portal_do_not_expose_owner_identity(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $parcel = app(ManageVillageLandParcel::class)->create($operator, [
            'village_id' => $operator->scope_id, 'owner_type' => 'INDIVIDUAL', 'selected_resident_id' => $resident->id, 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
        app(ManageVillageLandRegistry::class)->recordGeometry($operator, $parcel, ['type' => 'Polygon', 'coordinates' => [[[119.4, -5.1], [119.401, -5.1], [119.401, -5.099], [119.4, -5.1]]]], 'GPS');

        $map = $this->getJson(route('village-lands.map', ['south' => -6, 'north' => -4, 'west' => 118, 'east' => 121]))->assertOk();
        $map->assertJsonMissing(['owner_name' => $resident->full_name]);
        $this->get(route('village-lands.report'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $citizen = User::query()->where('resident_id', $resident->id)->firstOrFail();
        $citizen->roles()->syncWithoutDetaching(Role::query()->where('code', 'masyarakat')->firstOrFail());
        $this->activateUser($citizen, 'masyarakat');
        $this->getJson(route('citizen.land-parcels'))->assertOk()->assertJsonPath('data.0.uid', $parcel->uid)->assertJsonMissing(['owner_name' => $resident->full_name]);
    }

    public function test_survey_media_is_private_normalized_checksummed_and_audited(): void
    {
        Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $parcel = $this->parcel($operator);
        $survey = app(ManageVillageLandRegistry::class)->createSurvey($operator, $parcel, ['surveyed_at' => now(), 'method' => 'GPS']);
        $medium = app(AttachVillageLandSurveyMedia::class)->handle($operator, $survey, UploadedFile::fake()->image('lapangan.png', 300, 200), 'SURVEY_PHOTO');

        $this->assertSame('image/webp', $medium->mime_type);
        Storage::disk('local')->assertExists($medium->path);
        $download = $this->get(route('village-lands.survey-media.show', $medium->uid))->assertOk();
        $this->assertStringContainsString('no-store', (string) $download->headers->get('cache-control'));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'VILLAGE_LAND_SURVEY_MEDIA_DOWNLOADED']);

        Storage::disk('local')->put($medium->path, 'corrupted');
        $this->get(route('village-lands.survey-media.show', $medium->uid))->assertStatus(500);
    }

    private function parcel(User $actor, ?string $number = null): VillageLandParcel
    {
        return app(ManageVillageLandParcel::class)->create($actor, [
            'village_id' => $actor->scope_id, 'parcel_number' => $number, 'owner_type' => 'STATE', 'total_area_sqm' => 100,
        ], [['right_type' => 'HM', 'area_sqm' => 100]], [['use_type' => 'HOUSING', 'area_sqm' => 100]]);
    }

    private function asset(User $actor, string $categoryCode): VillageAsset
    {
        $location = AssetLocation::query()->firstOrCreate(
            ['village_id' => $actor->scope_id, 'code' => 'TEST'],
            ['name' => 'Lokasi Test', 'is_active' => true, 'created_by' => $actor->id],
        );

        return VillageAsset::query()->create([
            'village_id' => $actor->scope_id, 'asset_category_id' => AssetCategory::query()->where('code', $categoryCode)->value('id'),
            'asset_location_id' => $location->id, 'inventory_number' => $categoryCode.'-'.fake()->unique()->numerify('#####'), 'name' => 'Aset Test',
            'acquired_at' => today(), 'acquisition_source' => 'PURCHASE', 'acquisition_value' => 1000000, 'ownership_status' => 'VILLAGE_OWNED',
            'condition' => 'GOOD', 'status' => 'ACTIVE', 'created_by' => $actor->id,
        ]);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->activateUser($user, $username);

        return $user;
    }

    private function activateUser(User $user, string $role): void
    {
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $role, 'smart_village_user_name' => $user->name]);
    }
}
