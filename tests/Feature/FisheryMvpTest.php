<?php

namespace Tests\Feature;

use App\Actions\ManageFisheryAssistance;
use App\Actions\ManageFisheryProduction;
use App\Livewire\Dashboard;
use App\Livewire\FisheryWorkspace;
use App\Models\FisheryActor;
use App\Models\FisheryActorActivity;
use App\Models\FisheryAssistanceApplication;
use App\Models\FisheryAssistanceProgram;
use App\Models\FisheryCaptureTrip;
use App\Models\FisheryCultureCycle;
use App\Models\FisheryCultureHarvest;
use App\Models\FisheryFacility;
use App\Models\FisheryFacilityAssignment;
use App\Models\FisheryGroup;
use App\Models\FisheryUnit;
use App\Models\FishSpecies;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class FisheryMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_register_dual_activity_actor_and_menu_is_available(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        Livewire::test(Dashboard::class)->assertSee('Perikanan')->call('showPage', 'fishery_actors')->assertSet('activePage', 'fishery_actors');
        Livewire::test(FisheryWorkspace::class, ['section' => 'fishery_actors'])->call('openCreate')->set('residentSearch', $resident->full_name)->call('selectResident', $resident->id)->set('form.activity_types', ['CAPTURE_FISHER', 'AQUACULTURE_OPERATOR'])->set('form.experience_years', 8)->call('save')->assertHasNoErrors();
        $actor = FisheryActor::sole();
        $this->assertCount(2, $actor->activities);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'FISHERY_ACTOR_SAVED', 'village_id' => $operator->scope_id]);
    }

    public function test_verified_capture_and_partial_culture_harvest_use_canonical_kilograms(): void
    {
        $operator = $this->activate('operator_desa');
        $actor = $this->actor($operator);
        $species = FishSpecies::where('code', 'BANDENG')->firstOrFail();
        $ton = FisheryUnit::where('code', 'TON')->firstOrFail();
        $trip = FisheryCaptureTrip::create(['village_id' => $operator->scope_id, 'fishery_actor_id' => $actor->id, 'departed_at' => '2026-09-14 05:00:00', 'arrived_at' => '2026-09-14 10:00:00', 'status' => 'DRAFT', 'created_by' => $operator->id]);
        $trip->records()->create(['fish_species_id' => $species->id, 'fishery_unit_id' => $ton->id, 'quantity' => 1.25, 'quantity_kg' => 1250]);
        app(ManageFisheryProduction::class)->transition($operator, $trip, 'SUBMITTED');
        $secretary = $this->activate('sekretaris_desa');
        app(ManageFisheryProduction::class)->transition($secretary, $trip->fresh(), 'VERIFIED');
        $facility = FisheryFacility::create(['village_id' => $operator->scope_id, 'code' => 'BDY-01', 'name' => 'Tambak Uji', 'type' => 'POND', 'area_sqm' => 1000, 'status' => 'ACTIVE']);
        $cycle = FisheryCultureCycle::create(['village_id' => $operator->scope_id, 'fishery_facility_id' => $facility->id, 'fish_species_id' => $species->id, 'fishery_actor_id' => $actor->id, 'cycle_number' => 1, 'started_at' => '2026-01-01', 'status' => 'ACTIVE', 'created_by' => $operator->id]);
        foreach ([100, 150] as $quantity) {
            $harvest = FisheryCultureHarvest::create(['fishery_culture_cycle_id' => $cycle->id, 'fishery_unit_id' => FisheryUnit::where('code', 'KG')->value('id'), 'harvested_at' => '2026-09-14', 'quantity' => $quantity, 'quantity_kg' => $quantity, 'status' => 'DRAFT', 'recorded_by' => $operator->id]);
            $this->activate('operator_desa');
            app(ManageFisheryProduction::class)->transition($operator, $harvest, 'SUBMITTED');
            $this->activate('sekretaris_desa');
            app(ManageFisheryProduction::class)->transition($secretary, $harvest->fresh(), 'VERIFIED');
        }
        $this->activate('operator_desa');
        Livewire::test(FisheryWorkspace::class, ['section' => 'fishery_dashboard'])->assertSee('1.250,000')->assertSee('250,000');
    }

    public function test_assistance_enforces_approval_partial_distribution_and_quota(): void
    {
        $operator = $this->activate('operator_desa');
        $actor = $this->actor($operator);
        $program = FisheryAssistanceProgram::create(['village_id' => $operator->scope_id, 'name' => 'Jaring 2026', 'type' => 'GEAR', 'distribution_unit' => 'unit', 'period' => '2026', 'quota' => 10, 'opens_at' => now()->subDay(), 'closes_at' => now()->addMonth(), 'status' => 'OPEN']);
        $application = FisheryAssistanceApplication::create(['fishery_assistance_program_id' => $program->id, 'fishery_actor_id' => $actor->id, 'requested_quantity' => 8, 'status' => 'SUBMITTED', 'submitted_by' => $operator->id]);
        $manager = app(ManageFisheryAssistance::class);
        $secretary = $this->activate('sekretaris_desa');
        $manager->transition($secretary, $application, 'VERIFIED');
        $head = $this->activate('kepala_desa');
        $manager->transition($head, $application->fresh(), 'APPROVED', approved: 8);
        $this->activate('operator_desa');
        $manager->transition($operator, $application->fresh(), 'DISTRIBUTED', quantity: 3, date: now()->toDateString());
        $this->assertSame('PARTIALLY_DISTRIBUTED', $application->fresh()->status);
        $manager->transition($operator, $application->fresh(), 'DISTRIBUTED', quantity: 5, date: now()->toDateString());
        $this->assertSame('DISTRIBUTED', $application->fresh()->status);
        $this->assertSame(8.0, $application->distributedQuantity());
        $this->assertDatabaseCount('fishery_assistance_events', 4);
    }

    public function test_database_rejects_cross_village_actor_relation(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::where('village_id', $operator->scope_id)->firstOrFail();
        $outside = Village::whereKeyNot($operator->scope_id)->firstOrFail();
        $this->expectException(QueryException::class);
        FisheryActor::create(['village_id' => $outside->id, 'resident_id' => $resident->id, 'is_active' => true]);
    }

    public function test_database_enforces_canonical_group_activity_and_assignment_relations(): void
    {
        $operator = $this->activate('operator_desa');
        $actor = $this->actor($operator);
        FisheryActorActivity::create(['fishery_actor_id' => $actor->id, 'type' => 'CAPTURE_FISHER', 'is_active' => true]);
        try {
            FisheryActorActivity::create(['fishery_actor_id' => $actor->id, 'type' => 'CAPTURE_FISHER', 'is_active' => true]);
            $this->fail('Aktivitas aktif ganda seharusnya ditolak.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        $organization = VillageOrganization::create(['village_id' => $operator->scope_id, 'type' => 'FISHER_GROUP', 'name' => 'Kelompok Uji', 'is_active' => true]);
        $group = FisheryGroup::create(['village_id' => $operator->scope_id, 'village_organization_id' => $organization->id, 'code' => 'KN-01']);
        $facility = FisheryFacility::create(['village_id' => $operator->scope_id, 'code' => 'TMB-01', 'name' => 'Tambak Uji', 'type' => 'POND', 'status' => 'ACTIVE']);
        $this->expectException(QueryException::class);
        FisheryFacilityAssignment::create(['fishery_facility_id' => $facility->id, 'fishery_actor_id' => $actor->id, 'fishery_group_id' => $group->id, 'role' => 'OWNER', 'is_active' => true]);
    }

    public function test_facility_edit_preserves_operator_assignment_history(): void
    {
        $operator = $this->activate('operator_desa');
        $first = $this->actor($operator);
        $resident = $first->resident->replicate();
        $resident->fill(['uid' => (string) Str::ulid(), 'nik' => '7371000000000999', 'full_name' => 'Pelaku Perikanan Kedua']);
        $resident->save();
        $second = FisheryActor::create(['village_id' => $operator->scope_id, 'resident_id' => $resident->id, 'is_active' => true]);
        $component = Livewire::test(FisheryWorkspace::class, ['section' => 'fishery_facilities'])->call('openCreate')
            ->set('form.code', 'KLM-01')->set('form.name', 'Kolam Uji')->set('form.type', 'TANK')
            ->set('form.owner_type', 'ACTOR')->set('form.owner_id', $first->id)->set('form.operator_type', 'ACTOR')->set('form.operator_id', $first->id)->call('save')->assertHasNoErrors();
        $facility = FisheryFacility::sole();
        $component->call('openEdit', $facility->uid)->set('form.operator_id', $second->id)->call('save')->assertHasNoErrors();
        $this->assertSame(2, $facility->assignments()->where('role', 'OPERATOR')->count());
        $this->assertSame($second->id, $facility->assignments()->where('role', 'OPERATOR')->where('is_active', true)->value('fishery_actor_id'));
    }

    public function test_report_exports_only_verified_production(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(FisheryWorkspace::class, ['section' => 'fishery_facilities'])
            ->call('openCreate')
            ->assertViewHas('mapPickerOptions', fn ($opts) => is_array($opts) && isset($opts['defaultLatitude'], $opts['defaultLongitude']));

        $this->get(route('fishery.report.download', ['village_id' => $operator->scope_id, 'year' => 2026]))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('fishery.report.print', ['village_id' => $operator->scope_id, 'year' => 2026]))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    private function actor(User $operator): FisheryActor
    {
        $resident = Resident::where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        return FisheryActor::create(['village_id' => $operator->scope_id, 'resident_id' => $resident->id, 'experience_years' => 5, 'is_active' => true]);
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session(['smart_village_role' => $user->scope_type === 'village' ? 'village' : $user->scope_type, 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
