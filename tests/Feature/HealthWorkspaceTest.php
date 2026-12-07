<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\HealthWorkspace;
use App\Models\Institution;
use App\Models\PuskesmasVisit;
use App\Models\Resident;
use App\Models\ResidentDiseaseRecord;
use App\Models\ResidentHealthMeasurement;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StuntingPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HealthWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(StuntingPermissionSeeder::class);
    }

    public function test_standalone_kesehatan_menu_replaces_stunting_dropdown_and_opens_unified_workspace(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $healthMenu = $menus->firstWhere('key', 'health');
        $this->assertNotNull($healthMenu);
        $this->assertSame('Kesehatan', $healthMenu['label']);
        $this->assertSame('Masyarakat', $healthMenu['section']);
        $this->assertArrayHasKey('children', $healthMenu);
        $this->assertNull($menus->firstWhere('key', 'stunting'));

        $childKeys = collect($healthMenu['children'])->pluck('key')->all();
        $this->assertSame(['health_overview', 'health_programs', 'health_diseases', 'health_stunting'], $childKeys);

        $this->get('/kesehatan')
            ->assertOk()
            ->assertSee('Ringkasan Kesehatan')
            ->assertSee('Kasus Penyakit Aktif')
            ->assertSee('Stunting');

        $this->get('/kesehatan/imunisasi')->assertOk()->assertSee('Jadwal Imunisasi');
        $this->get('/kesehatan/penyakit')->assertOk()->assertSee('Penyakit Masyarakat');
        $this->get('/kesehatan/puskesmas')->assertOk()->assertSee('Layanan Puskesmas');
        $this->get('/kesehatan/pengukuran')->assertOk()->assertSee('Pemeriksaan');
        $this->get('/kesehatan/stunting')->assertOk()->assertSee('Pemantauan Khusus Anak Stunting');
    }

    public function test_operator_can_record_community_disease_and_sync_to_resident_population_data(): void
    {
        $operator = $this->activate('operator_desa', 'village');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->firstOrFail();

        $puskesmas = Institution::query()->create([
            'code' => 'PKM-UJI',
            'name' => 'Puskesmas Uji Desa',
            'type' => 'HEALTH_FACILITY',
            'is_active' => true,
        ]);

        Livewire::test(HealthWorkspace::class, ['section' => 'health_diseases'])
            ->call('openCreateDisease')
            ->call('selectResident', $resident->id)
            ->call('selectFacility', $puskesmas->id)
            ->set('diseaseForm.disease_category', 'OUTBREAK')
            ->set('diseaseForm.disease_name', 'Demam Berdarah Dengue (DBD)')
            ->set('diseaseForm.icd_code', 'A91')
            ->set('diseaseForm.severity', 'SEVERE')
            ->set('diseaseForm.status', 'ACTIVE')
            ->set('diseaseForm.is_contagious', true)
            ->set('diseaseForm.is_outbreak_alert', true)
            ->set('diseaseForm.symptoms', 'Demam tinggi mendadak 3 hari.')
            ->call('saveDisease')
            ->assertHasNoErrors()
            ->assertSet('diseaseFormOpen', false)
            ->assertSee('Demam Berdarah Dengue (DBD)');

        $record = ResidentDiseaseRecord::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('OUTBREAK', $record->disease_category);
        $this->assertSame($puskesmas->id, $record->institution_id);
        $this->assertTrue($record->is_outbreak_alert);

        $resident->refresh();
        $this->assertStringContainsString('Demam Berdarah Dengue (DBD)', (string) $resident->chronic_disease);
        $this->assertSame('Puskesmas Uji Desa', $resident->healthcare_facility);

        // Update status menjadi Sembuh -> riwayat aktif di penduduk ikut dibersihkan
        Livewire::test(HealthWorkspace::class, ['section' => 'health_diseases'])
            ->call('openEditDisease', $record->uid)
            ->set('diseaseForm.status', 'RECOVERED')
            ->call('saveDisease')
            ->assertHasNoErrors();

        $this->assertSame('RECOVERED', $record->fresh()->status);
        $this->assertNull($resident->fresh()->chronic_disease);
    }

    public function test_operator_can_record_puskesmas_visit_and_general_health_measurement(): void
    {
        $operator = $this->activate('operator_desa', 'village');
        $resident = Resident::query()
            ->where('village_id', $operator->scope_id)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('birth_date')
            ->firstOrFail();
        $resident->update(['bpjs_status' => null, 'healthcare_facility' => null]);

        Livewire::test(HealthWorkspace::class, ['section' => 'health_puskesmas'])
            ->call('openCreateVisit')
            ->call('selectResident', $resident->id)
            ->set('visitForm.facility_manual', true)
            ->set('visitForm.facility_name', 'Puskesmas Topoyo')
            ->set('visitForm.service_unit', 'POLI_UMUM')
            ->set('visitForm.funding_type', 'BPJS_PBI')
            ->set('visitForm.blood_pressure', '130/80')
            ->set('visitForm.body_temperature_c', '37.2')
            ->set('visitForm.complaint', 'Batuk dan demam sejak 2 hari lalu.')
            ->set('visitForm.diagnosis', 'ISPA Ringan')
            ->set('visitForm.referral_status', 'REFERRED_HOSPITAL')
            ->set('visitForm.referral_target', 'RSUD Mamuju Tengah')
            ->call('saveVisit')
            ->assertHasNoErrors()
            ->assertSet('visitFormOpen', false)
            ->assertSee('Puskesmas Topoyo')
            ->assertSee('ISPA Ringan');

        $visit = PuskesmasVisit::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('REFERRED_HOSPITAL', $visit->referral_status);
        $this->assertSame('Puskesmas Topoyo', $resident->fresh()->healthcare_facility);
        $this->assertSame('PBI', $resident->fresh()->bpjs_status);

        // Catat pengukuran BB/TB umum melalui tab Pemeriksaan & Pengukuran
        Livewire::test(HealthWorkspace::class, ['section' => 'health_measurements'])
            ->call('openCreateMeasurement')
            ->call('selectResident', $resident->id)
            ->set('measurementForm.measured_at', today()->toDateString())
            ->set('measurementForm.height_cm', '165.0')
            ->set('measurementForm.weight_kg', '60.0')
            ->set('measurementForm.notes', 'Kondisi stabil di Posbindu.')
            ->call('saveMeasurement')
            ->assertHasNoErrors()
            ->assertSet('measurementFormOpen', false);

        $this->assertDatabaseHas('resident_health_measurements', [
            'resident_id' => $resident->id,
            'height_cm' => '165.0',
            'weight_kg' => '60.0',
        ]);
        $this->assertGreaterThanOrEqual(1, ResidentHealthMeasurement::query()->where('resident_id', $resident->id)->count());
    }

    public function test_health_workspace_enforces_village_scope_and_blocks_citizens(): void
    {
        $operator = $this->activate('operator_desa', 'village');
        $outsideVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();
        $outsideResident = Resident::query()->where('village_id', $outsideVillage->id)->where('life_status', 'ALIVE')->first();

        if ($outsideResident) {
            ResidentDiseaseRecord::query()->create([
                'village_id' => $outsideVillage->id,
                'resident_id' => $outsideResident->id,
                'facility_name' => 'Puskesmas Luar',
                'facility_source' => 'MANUAL',
                'disease_category' => 'CHRONIC',
                'disease_name' => 'Penyakit Desa Lain',
                'severity' => 'MILD',
                'status' => 'ACTIVE',
                'diagnosed_at' => today()->toDateString(),
                'created_by' => $operator->id,
            ]);

            Livewire::test(HealthWorkspace::class, ['section' => 'health_diseases'])
                ->assertDontSee('Penyakit Desa Lain');
        }

        $citizen = User::query()
            ->whereHas('roles', fn ($q) => $q->where('code', 'masyarakat'))
            ->firstOrFail();
        $this->actingAs($citizen);
        session([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
        ]);

        Livewire::test(HealthWorkspace::class)->assertForbidden();
    }

    private function activate(string $username, string $portalRole): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => $portalRole,
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
