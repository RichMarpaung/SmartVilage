<?php

namespace Tests\Feature;

use App\Actions\ManageOfficialAccess;
use App\Actions\ManageVillageProfile;
use App\Livewire\AdministrativeRegions;
use App\Livewire\Dashboard;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\OfficialAccessGrant;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageProfileVersion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageAdministrationFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_profile_is_active_immediately_and_keeps_an_audit_trail(): void
    {
        $operator = $this->activate('operator_desa');
        $profile = app(ManageVillageProfile::class)->save($operator, (int) $operator->scope_id, [
            'local_code' => 'DESA-001',
            'office_address' => 'Jalan Poros Desa',
            'vision' => 'Desa mandiri dan inklusif',
            'missions' => ['Pelayanan cepat', 'Data akurat'],
            'area_size' => 12.5,
            'area_unit' => 'KM2',
        ]);
        $this->assertDatabaseHas('village_profile_versions', ['id' => $profile->id, 'status' => 'APPROVED', 'is_current' => true]);
        $this->assertSame($profile->id, Village::findOrFail($operator->scope_id)->currentProfile?->id);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'VILLAGE_PROFILE_SAVED', 'actor_id' => $operator->id]);
    }

    public function test_old_pending_profile_can_be_saved_directly_without_a_reviewer(): void
    {
        $operator = $this->activate('operator_desa');
        $manager = app(ManageVillageProfile::class);
        $current = $manager->save($operator, (int) $operator->scope_id, ['motto' => 'Profil lama', 'area_unit' => 'KM2']);
        $pending = VillageProfileVersion::create([
            'village_id' => $operator->scope_id, 'version' => 2, 'status' => 'SUBMITTED',
            'motto' => 'Usulan lama', 'area_unit' => 'KM2', 'created_by' => $operator->id,
        ]);

        $saved = $manager->save($operator, (int) $operator->scope_id, ['motto' => 'Profil langsung aktif', 'area_unit' => 'KM2'], $pending);

        $this->assertSame($pending->id, $saved->id);
        $this->assertSame('APPROVED', $saved->status);
        $this->assertTrue($saved->is_current);
        $this->assertFalse($current->fresh()->is_current);
        $this->assertSame(1, VillageProfileVersion::where('village_id', $operator->scope_id)->where('is_current', true)->count());
    }

    public function test_region_flow_creates_rw_then_rt_and_can_be_printed(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);
        $hamlet = $village->hamlets()->firstOrFail();

        Livewire::test(AdministrativeRegions::class)
            ->call('setTab', 'rw')
            ->call('openCreate')
            ->set('form.hamlet_id', $hamlet->id)
            ->set('form.number', '99')
            ->set('form.name', 'Uji')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Wilayah berhasil ditambahkan.');

        $rw = CommunityUnit::where('hamlet_id', $hamlet->id)->where('number', '99')->firstOrFail();
        Livewire::test(AdministrativeRegions::class)
            ->call('setTab', 'rt')
            ->call('openCreate')
            ->set('form.community_unit_id', $rw->id)
            ->set('form.number', '98')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('neighborhood_units', ['community_unit_id' => $rw->id, 'hamlet_id' => $hamlet->id, 'rt' => '98', 'rw' => '99']);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $operator->id, 'action' => 'ADMINISTRATIVE_REGION_CREATED']);
        $this->get(route('administrative-regions.print', $village))->assertOk()->assertSee('WILAYAH ADMINISTRASI DESA');
    }

    public function test_address_area_rejects_a_rw_from_a_different_hamlet(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);
        $firstHamlet = $village->hamlets()->firstOrFail();
        $otherHamlet = Hamlet::create(['village_id' => $village->id, 'name' => 'Dusun Relasi Lain', 'is_active' => true]);
        $otherRw = CommunityUnit::create(['hamlet_id' => $otherHamlet->id, 'number' => '97', 'is_active' => true]);

        Livewire::test(AdministrativeRegions::class)
            ->assertDontSee('Area Alamat')
            ->assertSee('Statistik Sebaran Penduduk')
            ->call('openRegionFamilies', 'hamlet', $firstHamlet->id)
            ->assertSet('familyModalLevel', 'hamlet')
            ->call('closeRegionFamilies')
            ->assertSet('familyModalLevel', null);

        Livewire::test(AdministrativeRegions::class)
            ->call('setTab', 'areas')
            ->call('openCreate')
            ->set('form.name', 'Lingkungan Uji')
            ->set('form.hamlet_id', $firstHamlet->id)
            ->set('form.community_unit_id', $otherRw->id)
            ->call('save')
            ->assertHasErrors(['form.community_unit_id']);

        $this->assertDatabaseMissing('administrative_address_areas', ['name' => 'Lingkungan Uji']);
    }

    public function test_rt_appointment_access_is_scoped_and_revocable(): void
    {
        $operator = $this->activate('operator_desa');
        $sourceResident = Resident::where('village_id', $operator->scope_id)->whereNotNull('neighborhood_unit_id')->firstOrFail();
        $resident = $sourceResident->replicate();
        $resident->uid = null;
        $resident->nik = '7399999999999999';
        $resident->full_name = 'Ketua RT Pengujian';
        $resident->save();
        $rt = $resident->neighborhoodUnit;
        $user = User::create(['resident_id' => $resident->id, 'name' => $resident->full_name, 'email' => 'rt-scope@example.test', 'username' => 'rt_scope_test', 'password' => 'Password123!', 'is_active' => false]);
        $position = Position::where('code', 'ketua_rt')->firstOrFail();
        $assignment = VillageOfficialAssignment::create([
            'village_id' => $operator->scope_id, 'position_id' => $position->id, 'neighborhood_unit_id' => $rt->id,
            'resident_id' => $resident->id, 'source_type' => 'RESIDENT', 'official_name' => $resident->full_name,
            'position_name' => $position->name, 'appointment_type' => 'DEFINITIVE', 'appointment_decision_number' => 'SK-RT-1',
            'appointment_decision_date' => '2026-09-01', 'started_at' => '2026-09-01', 'status' => 'ACTIVE',
            'created_by' => $operator->id, 'updated_by' => $operator->id,
        ]);

        $grant = app(ManageOfficialAccess::class)->grant($operator, $assignment->load('position'));
        $this->assertSame('neighborhood_unit', $user->fresh()->scope_type);
        $this->assertSame($rt->id, (int) $user->fresh()->scope_id);
        $this->assertTrue($user->fresh()->hasRole('ketua_rt'));

        $this->actingAs($user->fresh());
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'ketua_rt', 'smart_village_user_id' => $user->id]);
        Livewire::test(Dashboard::class)->assertSee('RT '.$rt->rt.' / RW '.($rt->communityUnit?->number ?? $rt->rw));

        $this->activate('operator_desa');

        app(ManageOfficialAccess::class)->revoke($operator, $assignment);
        $this->assertNotNull(OfficialAccessGrant::findOrFail($grant->id)->revoked_at);
        $this->assertFalse($user->fresh()->hasRole('ketua_rt'));
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username]);

        return $user;
    }
}
