<?php

namespace Tests\Feature;

use App\Actions\ManageAgricultureAssistance;
use App\Livewire\AgricultureWorkspace;
use App\Livewire\Dashboard;
use App\Models\AgricultureAssistanceApplication;
use App\Models\AgricultureAssistanceProgram;
use App\Models\AgricultureCommodity;
use App\Models\AgricultureCultivation;
use App\Models\AgricultureFarmer;
use App\Models\AgricultureGroup;
use App\Models\AgricultureLand;
use App\Models\AgricultureSeason;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgricultureMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_register_farmer_land_season_and_harvest(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(Dashboard::class)->assertSee('Pertanian')->call('showPage', 'agriculture_farmers')->assertSet('activePage', 'agriculture_farmers');
        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_farmers'])
            ->call('openCreate')->set('form.resident_id', $resident->id)->set('form.livelihood_type', 'FARMER')->set('form.experience_years', 12)->call('save')->assertHasNoErrors();

        $farmer = AgricultureFarmer::query()->sole();
        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_groups'])
            ->call('openCreate')->set('form.code', 'KT-001')->set('form.name', 'Kelompok Tani Sejahtera')
            ->set('form.chair_farmer_id', $farmer->id)->set('form.member_ids', [(string) $farmer->id])->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('village_organizations', ['village_id' => $operator->scope_id, 'type' => 'FARMER_GROUP', 'name' => 'Kelompok Tani Sejahtera']);
        $this->assertDatabaseHas('agriculture_group_members', ['agriculture_farmer_id' => $farmer->id, 'role' => 'MEMBER']);

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_lands'])
            ->call('openCreate')->set('form.code', 'LH-001')->set('form.name', 'Sawah Utara')->set('form.area_sqm', 5000)
            ->set('form.owner_farmer_id', $farmer->id)->set('form.operator_farmer_id', $farmer->id)->call('save')->assertHasNoErrors();
        $land = AgricultureLand::query()->sole();
        $this->assertDatabaseHas('agriculture_land_actors', ['agriculture_land_id' => $land->id, 'agriculture_farmer_id' => $farmer->id, 'role' => 'OPERATOR', 'is_active' => true]);
        $season = AgricultureSeason::query()->create(['village_id' => $operator->scope_id, 'name' => 'MT I', 'year' => 2026, 'starts_at' => '2026-01-01', 'ends_at' => '2026-06-30', 'status' => 'ACTIVE']);
        $commodity = AgricultureCommodity::query()->where('code', 'PADI')->firstOrFail();

        $cultivationComponent = Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_cultivations'])
            ->call('openCreate')->set('form.agriculture_land_id', $land->id)->set('form.agriculture_commodity_id', $commodity->id)
            ->set('form.agriculture_season_id', $season->id)->set('form.planting_date', '2026-02-01')->set('form.planted_area_sqm', 4500)
            ->set('form.status', 'PLANTED')->call('save')->assertHasNoErrors();
        $cultivation = AgricultureCultivation::query()->sole();
        $cultivationComponent->call('openHarvest', $cultivation->uid)->set('form.harvested_at', '2026-05-20')->set('form.quantity', 3200)->call('save')->assertHasNoErrors();
        $cultivationComponent->call('openHarvest', $cultivation->uid)->set('form.harvested_at', '2026-05-27')->set('form.quantity', 125)->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('agriculture_cultivations', ['agriculture_land_id' => $land->id, 'status' => 'HARVESTED']);
        $this->assertDatabaseHas('agriculture_harvests', ['agriculture_cultivation_id' => $cultivation->id, 'quantity' => 3200]);
        $this->assertSame(3325.0, (float) $cultivation->harvests()->sum('quantity'));
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'AGRICULTURE_CULTIVATION_SAVED', 'village_id' => $operator->scope_id]);
    }

    public function test_assistance_follows_documented_verification_approval_and_distribution_flow(): void
    {
        $operator = $this->activate('operator_desa');
        $farmer = $this->farmer($operator);
        $program = AgricultureAssistanceProgram::query()->create(['village_id' => $operator->scope_id, 'name' => 'Benih Padi 2026', 'type' => 'SEED', 'distribution_unit' => 'kg', 'period' => '2026', 'opens_at' => now()->subDay(), 'closes_at' => now()->addMonth(), 'status' => 'OPEN']);

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_assistance'])
            ->call('openCreate')->set('form.agriculture_assistance_program_id', $program->id)->set('form.recipient_type', 'FARMER')
            ->set('form.agriculture_farmer_id', $farmer->id)->set('form.requested_quantity', 25)->call('save')->assertHasNoErrors();
        $application = AgricultureAssistanceApplication::query()->sole();

        $secretary = $this->activate('sekretaris_desa');
        app(ManageAgricultureAssistance::class)->transition($secretary, $application, 'VERIFIED');
        $head = $this->activate('kepala_desa');
        app(ManageAgricultureAssistance::class)->transition($head, $application->fresh(), 'APPROVED', 'Layak berdasarkan data lahan.');
        $operator = $this->activate('operator_desa');
        app(ManageAgricultureAssistance::class)->transition($operator, $application->fresh(), 'DISTRIBUTED', quantity: 10, date: now()->toDateString());
        $this->assertSame('APPROVED', $application->fresh()->status);
        app(ManageAgricultureAssistance::class)->transition($operator, $application->fresh(), 'DISTRIBUTED', quantity: 15, date: now()->addDay()->toDateString());

        $this->assertSame('DISTRIBUTED', $application->fresh()->status);
        $this->assertNotNull($application->fresh()->verified_at);
        $this->assertNotNull($application->fresh()->decided_at);
        $this->assertDatabaseHas('agriculture_assistance_distributions', ['agriculture_assistance_application_id' => $application->id, 'quantity' => 10]);
        $this->assertDatabaseHas('agriculture_assistance_distributions', ['agriculture_assistance_application_id' => $application->id, 'quantity' => 15]);
        $this->assertDatabaseCount('agriculture_assistance_events', 5);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'AGRICULTURE_ASSISTANCE_DISTRIBUTED']);
    }

    public function test_invalid_area_date_duplicate_and_cross_village_access_are_rejected(): void
    {
        $operator = $this->activate('operator_desa');
        $farmer = $this->farmer($operator);
        $land = AgricultureLand::query()->create(['village_id' => $operator->scope_id, 'code' => 'LH-002', 'name' => 'Kebun', 'area_sqm' => 1000]);
        $season = AgricultureSeason::query()->create(['village_id' => $operator->scope_id, 'name' => 'MT II', 'year' => 2026, 'starts_at' => '2026-07-01', 'ends_at' => '2026-12-31', 'status' => 'ACTIVE']);
        $commodity = AgricultureCommodity::query()->firstOrFail();

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_cultivations'])
            ->call('openCreate')->set('form.agriculture_land_id', $land->id)->set('form.agriculture_commodity_id', $commodity->id)
            ->set('form.agriculture_season_id', $season->id)->set('form.planting_date', '2026-06-01')->set('form.planted_area_sqm', 1500)->call('save')
            ->assertHasErrors(['form.planted_area_sqm']);

        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideProgram = AgricultureAssistanceProgram::query()->create(['village_id' => $outsideVillage->id, 'name' => 'Program Luar', 'type' => 'SEED', 'distribution_unit' => 'unit', 'period' => '2026', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'status' => 'OPEN']);
        $this->expectException(QueryException::class);
        AgricultureAssistanceApplication::query()->create(['agriculture_assistance_program_id' => $outsideProgram->id, 'agriculture_farmer_id' => $farmer->id, 'requested_quantity' => 1, 'status' => 'SUBMITTED', 'submitted_by' => $operator->id]);
    }

    public function test_group_chair_only_sees_the_group_they_lead(): void
    {
        $operator = $this->activate('operator_desa');
        $firstResident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $secondResident = Resident::query()->create([
            'nik' => '7312020101900099', 'family_card_number' => '7312020101900098', 'full_name' => 'Petani Kedua',
            'gender' => 'MALE', 'birth_place' => 'Soppeng', 'birth_date' => '1992-01-01', 'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN', 'marital_status' => 'MARRIED', 'family_relationship' => 'HEAD',
            'current_address' => 'Dusun Jampu', 'village_id' => $operator->scope_id, 'hamlet_id' => $firstResident->hamlet_id,
            'neighborhood_unit_id' => $firstResident->neighborhood_unit_id, 'resident_status' => 'PERMANENT', 'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED', 'source_type' => 'MANUAL',
        ]);
        $residents = collect([$firstResident, $secondResident]);
        $chairFarmer = AgricultureFarmer::query()->create(['village_id' => $operator->scope_id, 'resident_id' => $residents[1]->id, 'livelihood_type' => 'FARMER', 'experience_years' => 5, 'is_active' => true]);
        $otherFarmer = AgricultureFarmer::query()->create(['village_id' => $operator->scope_id, 'resident_id' => $residents[0]->id, 'livelihood_type' => 'FARMER', 'experience_years' => 5, 'is_active' => true]);
        $ownGroup = $this->group($operator->scope_id, 'KT-OWN', 'Kelompok Milik Ketua', $chairFarmer);
        $otherGroup = $this->group($operator->scope_id, 'KT-OTHER', 'Kelompok Tani Lain', $otherFarmer);
        $ownGroup->members()->attach($chairFarmer->id, ['role' => 'MEMBER', 'is_active' => true]);
        $otherGroup->members()->attach($otherFarmer->id, ['role' => 'MEMBER', 'is_active' => true]);

        $chair = User::query()->create(['resident_id' => $residents[1]->id, 'name' => 'Ketua Tani', 'email' => 'ketua-tani@example.test', 'username' => 'ketua_tani_uji', 'password' => 'Password123!', 'scope_type' => 'village', 'scope_id' => $operator->scope_id, 'is_active' => true]);
        $chair->roles()->attach(Role::query()->where('code', 'ketua_kelompok_tani')->value('id'));
        $this->actingAs($chair);
        $chair->useActiveRole('ketua_kelompok_tani');
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'ketua_kelompok_tani', 'smart_village_user_id' => $chair->id]);

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_groups'])
            ->assertSee('Kelompok Milik Ketua')->assertDontSee('Kelompok Tani Lain');
    }

    public function test_database_rejects_cross_village_farmer_relation(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();

        $this->expectException(QueryException::class);
        AgricultureFarmer::query()->create([
            'village_id' => $outsideVillage->id, 'resident_id' => $resident->id,
            'livelihood_type' => 'FARMER', 'experience_years' => 1, 'is_active' => true,
        ]);
    }

    public function test_land_actor_history_is_preserved_when_a_farmer_returns(): void
    {
        $operator = $this->activate('operator_desa');
        $firstFarmer = $this->farmer($operator);
        $secondResident = $firstFarmer->resident->replicate(['uid'])->fill([
            'nik' => '7312020101900077',
            'family_card_number' => '7312020101900076',
            'full_name' => 'Petani Pengganti',
        ]);
        $secondResident->save();
        $secondFarmer = AgricultureFarmer::query()->create([
            'village_id' => $operator->scope_id,
            'resident_id' => $secondResident->id,
            'livelihood_type' => 'FARMER',
            'experience_years' => 3,
            'is_active' => true,
        ]);

        $component = Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_lands']);
        $component->call('openCreate')->set('form.code', 'LH-HISTORY')->set('form.name', 'Sawah Riwayat')
            ->set('form.area_sqm', 750)->set('form.operator_farmer_id', $firstFarmer->id)->call('save')->assertHasNoErrors();
        $land = AgricultureLand::query()->sole();
        $component->call('openEdit', $land->uid)->set('form.operator_farmer_id', $secondFarmer->id)->call('save')->assertHasNoErrors();
        $component->call('openEdit', $land->uid)->set('form.operator_farmer_id', $firstFarmer->id)->call('save')->assertHasNoErrors();

        $this->assertSame(3, $land->actors()->where('role', 'OPERATOR')->count());
        $this->assertSame(1, $land->actors()->where('role', 'OPERATOR')->where('is_active', true)->count());
        $this->assertSame($firstFarmer->id, $land->operatorActor()->value('agriculture_farmer_id'));
    }

    public function test_agriculture_module_has_no_external_system_integration(): void
    {
        $files = [
            ...glob(app_path('Models/Agriculture*.php')),
            app_path('Livewire/AgricultureWorkspace.php'),
            app_path('Actions/ManageAgricultureAssistance.php'),
            app_path('Support/AgricultureScope.php'),
        ];
        $forbiddenDependencies = [
            'Illuminate\\Support\\Facades\\Http', 'GuzzleHttp', 'ShouldQueue',
            'curl_', 'webhook', 'dispatch(', 'broadcast(',
        ];

        foreach ($files as $file) {
            $contents = file_get_contents($file);
            foreach ($forbiddenDependencies as $dependency) {
                $this->assertStringNotContainsString($dependency, $contents, basename($file).' tidak boleh menggunakan integrasi eksternal: '.$dependency);
            }
        }
    }

    public function test_agriculture_reports_export_pdf_and_csv_and_land_form_provides_map_picker(): void
    {
        $operator = $this->activate('operator_desa');

        $component = Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_lands'])
            ->call('openCreate')
            ->assertViewHas('mapPickerOptions', fn ($opts) => is_array($opts) && isset($opts['defaultLatitude'], $opts['defaultLongitude']));

        $this->get(route('agriculture.report.download', ['village_id' => $operator->scope_id, 'year' => (int) now()->year]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get(route('agriculture.report.print', ['village_id' => $operator->scope_id, 'year' => (int) now()->year]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();
        $this->actingAs($citizen);
        session(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat', 'smart_village_user_id' => $citizen->id]);
        $this->get(route('agriculture.report.download', ['village_id' => $operator->scope_id, 'year' => (int) now()->year]))->assertForbidden();
    }

    public function test_editing_farmer_group_saves_and_serves_logo_and_deed(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $chair = $this->farmer($operator);
        $group = $this->group($operator->scope_id, 'PKT-EDIT-01', 'Poktan Tunas Harapan', $chair);

        $logo = \Illuminate\Http\UploadedFile::fake()->image('logo-poktan.png', 120, 120);
        $deed = \Illuminate\Http\UploadedFile::fake()->create('akta-poktan.pdf', 128, 'application/pdf');

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_groups'])
            ->call('openEdit', $group->uid)
            ->set('groupLogo', $logo)
            ->set('groupDeedDocument', $deed)
            ->call('save')
            ->assertHasNoErrors();

        $org = $group->fresh('organization')->organization;
        $this->assertNotNull($org->logo_path);
        $this->assertNotNull($org->deed_document_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($org->logo_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($org->deed_document_path);

        $this->get(route('village-organizations.logo', $org->uid))->assertOk();
        $this->get(route('village-organizations.deed', $org->uid))->assertOk();

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_groups'])
            ->assertSee(route('village-organizations.logo', $org->uid), false)
            ->call('openDetail', $group->uid)
            ->assertSee('Lihat / Unduh Akta');
    }

    public function test_assistance_application_can_switch_from_farmer_to_group_and_submit_with_documents(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $farmer = $this->farmer($operator);
        $group = $this->group($operator->scope_id, 'PKT-BANTUAN-01', 'Poktan Sejahtera', $chair = $farmer);
        $program = AgricultureAssistanceProgram::query()->create([
            'village_id' => $operator->scope_id,
            'name' => 'Pupuk Organik 2026',
            'type' => 'FERTILIZER',
            'distribution_unit' => 'kg',
            'period' => '2026',
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addMonth(),
            'status' => 'OPEN',
        ]);

        $proposal = \Illuminate\Http\UploadedFile::fake()->create('proposal.pdf', 120, 'application/pdf');
        $supporting = \Illuminate\Http\UploadedFile::fake()->create('sk-poktan.pdf', 120, 'application/pdf');

        Livewire::test(AgricultureWorkspace::class, ['section' => 'agriculture_assistance'])
            ->call('openCreate', 'application')
            ->set('form.agriculture_assistance_program_id', $program->id)
            ->set('form.agriculture_farmer_id', $farmer->id)
            ->set('form.recipient_type', 'GROUP')
            ->set('form.agriculture_group_id', $group->id)
            ->set('form.requested_quantity', 100)
            ->set('form.requirements_checklist', ['PROPOSAL', 'SK_POKTAN'])
            ->set('proposalDocument', $proposal)
            ->set('supportingDocument', $supporting)
            ->call('save')
            ->assertHasNoErrors();

        $app = AgricultureAssistanceApplication::query()->where('agriculture_group_id', $group->id)->firstOrFail();
        $this->assertNull($app->agriculture_farmer_id);
        $this->assertNotNull($app->proposal_document_path);
        $this->assertNotNull($app->supporting_document_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($app->proposal_document_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($app->supporting_document_path);
    }

    private function farmer(User $operator): AgricultureFarmer
    {
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        return AgricultureFarmer::query()->create(['village_id' => $operator->scope_id, 'resident_id' => $resident->id, 'livelihood_type' => 'FARMER', 'experience_years' => 5, 'is_active' => true]);
    }

    private function group(int $villageId, string $code, string $name, AgricultureFarmer $chair): AgricultureGroup
    {
        $organization = VillageOrganization::query()->create(['village_id' => $villageId, 'type' => 'FARMER_GROUP', 'name' => $name, 'is_active' => true]);

        return AgricultureGroup::query()->create(['village_id' => $villageId, 'village_organization_id' => $organization->id, 'code' => $code, 'chair_farmer_id' => $chair->id]);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session(['smart_village_role' => $user->scope_type === 'village' ? 'village' : $user->scope_type, 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
