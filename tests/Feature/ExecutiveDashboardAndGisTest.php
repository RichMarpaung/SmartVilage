<?php

namespace Tests\Feature;

use App\Livewire\CitizenPortal;
use App\Livewire\Dashboard;
use App\Livewire\DeathRegistrations;
use App\Livewire\ExecutiveSummary;
use App\Livewire\VillageUnifiedGis;
use App\Models\AgricultureLand;
use App\Models\BusinessCategory;
use App\Models\FisheryFacility;
use App\Models\Resident;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExecutiveDashboardAndGisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    private function operator(): User
    {
        return User::where('username', 'operator_desa')->firstOrFail();
    }

    private function citizen(): User
    {
        return User::where('username', 'masyarakat')->firstOrFail();
    }

    public function test_executive_summary_renders_with_apbdes_5_bidang_ews_and_sdgs(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $component = Livewire::test(ExecutiveSummary::class);
        $component->assertStatus(200);

        // Verify Overview contains APBDes Bidang, EWS, and SDGs keys
        $overview = $component->viewData('overview');
        $this->assertArrayHasKey('kpis', $overview);
        $this->assertArrayHasKey('finance', $overview);
        $this->assertArrayHasKey('ews', $overview);
        $this->assertArrayHasKey('sdgs', $overview);

        // Verify finance contains 5 bidang Permendagri 20/2018
        $bidang = $overview['finance']['bidang'];
        $this->assertCount(5, $bidang);
        $this->assertEquals('Bidang Penyelenggaraan Pemerintahan', $bidang[0]['label']);
        $this->assertEquals('Bidang Pelaksanaan Pembangunan Desa', $bidang[1]['label']);
        $this->assertEquals('Bidang Pembinaan Kemasyarakatan', $bidang[2]['label']);
        $this->assertEquals('Bidang Pemberdayaan Masyarakat', $bidang[3]['label']);
        $this->assertEquals('Bidang Penanggulangan Bencana & Mendesak', $bidang[4]['label']);

        // Verify tabs navigation
        $component->call('setTab', 'ews')
            ->assertSet('activeTab', 'ews')
            ->assertSee('Daftar Peringatan Dini Wilayah');

        $component->call('setTab', 'sdgs')
            ->assertSet('activeTab', 'sdgs')
            ->assertSee('Pencapaian SDGs Desa Terpadu');

        $component->call('setTab', 'spatial')
            ->assertSet('activeTab', 'spatial');
    }

    public function test_executive_pdf_print_route_returns_pdf(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $response = $this->get(route('executive-summary.print'));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_village_unified_gis_renders_and_compiles_layers(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $villageId = (int) $operator->scope_id;
        $resident = Resident::query()->where('village_id', $villageId)->firstOrFail();
        $category = BusinessCategory::query()->first() ?? BusinessCategory::query()->create([
            'code' => 'KULINER-GIS',
            'name' => 'Kuliner',
            'is_active' => true,
        ]);

        UmkmBusiness::query()->create([
            'village_id' => $villageId,
            'business_category_id' => $category->id,
            'code' => 'UMKM-GIS-01',
            'name' => 'Kedai Kopi GIS',
            'owner_resident_id' => $resident->id,
            'scale' => 'MICRO',
            'address' => 'Jl. Poros Desa No. 1',
            'operational_status' => 'ACTIVE',
            'verification_status' => 'APPROVED',
            'latitude' => -2.0310,
            'longitude' => 119.2890,
            'created_by' => $operator->id,
        ]);

        AgricultureLand::query()->create([
            'village_id' => $villageId,
            'code' => 'TANI-GIS-01',
            'name' => 'Sawah Irigasi GIS',
            'area_sqm' => 15000,
            'soil_type' => 'Aluvial',
            'irrigation_type' => 'Teknis',
            'latitude' => -2.0320,
            'longitude' => 119.2900,
        ]);

        FisheryFacility::query()->create([
            'village_id' => $villageId,
            'code' => 'IKAN-GIS-01',
            'name' => 'Tambak Udang GIS',
            'type' => 'BRACKISH_POND',
            'area_sqm' => 3500,
            'capacity' => 800,
            'latitude' => -2.0330,
            'longitude' => 119.2910,
            'status' => 'ACTIVE',
        ]);

        $component = Livewire::test(VillageUnifiedGis::class);
        $component->assertStatus(200);

        $layers = $component->viewData('layers');
        $this->assertArrayHasKey('boundaries', $layers);
        $this->assertArrayHasKey('parcels', $layers);
        $this->assertArrayHasKey('tax', $layers);
        $this->assertArrayHasKey('umkm', $layers);
        $this->assertArrayHasKey('agriculture', $layers);
        $this->assertArrayHasKey('fishery', $layers);
        $this->assertArrayHasKey('tourism', $layers);
        $this->assertArrayHasKey('health', $layers);
        $this->assertArrayHasKey('complaints', $layers);
        $this->assertArrayHasKey('facilities', $layers);

        $this->assertContains('Kedai Kopi GIS', collect($layers['umkm'])->pluck('properties.title')->all());
        $this->assertNotContains('Kedai Kopi GIS', collect($layers['agriculture'])->pluck('properties.title')->all());
        $this->assertNotContains('Kedai Kopi GIS', collect($layers['fishery'])->pluck('properties.title')->all());

        $this->assertContains('Sawah Irigasi GIS', collect($layers['agriculture'])->pluck('properties.title')->all());
        $this->assertNotContains('Sawah Irigasi GIS', collect($layers['umkm'])->pluck('properties.title')->all());

        $this->assertContains('Tambak Udang GIS', collect($layers['fishery'])->pluck('properties.title')->all());
        $this->assertNotContains('Tambak Udang GIS', collect($layers['umkm'])->pluck('properties.title')->all());

        $stats = $component->viewData('stats');
        $this->assertArrayHasKey('total_parcels', $stats);
        $this->assertArrayHasKey('tax_objects', $stats);
        $this->assertArrayHasKey('umkm_count', $stats);
    }

    public function test_death_registration_reporter_is_selected_from_residents(): void
    {
        $operator = $this->operator();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        $resident = Resident::where('life_status', 'ALIVE')->firstOrFail();
        $village = $resident->village;
        $deceased = Resident::where('village_id', $village->id)->where('id', '!=', $resident->id)->first()
            ?: Resident::create([
                'nik' => '7604010101800099',
                'family_card_number' => $resident->family_card_number,
                'full_name' => 'Warga Almarhum Uji',
                'gender' => 'MALE',
                'birth_date' => '1980-01-01',
                'birth_place' => 'Topoyo',
                'religion' => 'ISLAM',
                'marital_status' => 'MARRIED',
                'family_relationship' => 'HEAD',
                'village_id' => $village->id,
                'current_address' => 'Jl. Poros Topoyo Dusun 01',
                'life_status' => 'ALIVE',
            ]);

        $component = Livewire::test(DeathRegistrations::class);
        $component->call('openCreate');

        // Check that reporter is not hardcoded to operator text
        $component->set('deathForm.resident_id', (string) $deceased->id);
        $component->call('selectReporter', $resident->id);

        $component->assertSet('deathForm.reporter_resident_id', (string) $resident->id);
        $component->assertSet('deathForm.reporter_name', $resident->full_name);
        $component->assertSet('deathForm.reporter_nik', $resident->nik);
        $component->assertSet('deathForm.reporter_source', 'RESIDENT');
    }

    public function test_citizen_portal_and_dashboard_display_all_public_service_letters(): void
    {
        $citizen = $this->citizen();
        $this->actingAs($citizen);
        session([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
            'smart_village_user_email' => $citizen->email,
        ]);

        $portal = Livewire::test(CitizenPortal::class, ['section' => 'apply']);
        $portal->assertStatus(200);
        $portal->assertSee('Surat Kelahiran');
        $portal->assertSee('Surat Kematian');
        $portal->assertSee('Surat Pindah Keluar');
        $portal->assertSee('Surat Keterangan Tidak Mampu (SKTM)');
        $portal->assertSee('Surat Keterangan Domisili');
        $portal->assertSee('Surat Pengantar KTP-el');
        $portal->assertSee('Surat Pengantar Kartu Keluarga');
        $portal->assertSee('Surat Keterangan Usaha (SKU)');
        $portal->assertSee('Surat Keterangan Ahli Waris');
        $portal->assertSee('Surat Pengantar Nikah (N1-N4)');

        // Verify Dashboard citizen menu has all services
        $dashboard = Livewire::test(Dashboard::class);
        $dashboard->assertStatus(200);
        $menus = $dashboard->get('config')['menus'];
        $serviceMenu = collect($menus)->firstWhere('key', 'citizen_services');
        $this->assertNotNull($serviceMenu);
        $childKeys = collect($serviceMenu['children'])->pluck('key')->all();

        $this->assertContains('citizen_births', $childKeys);
        $this->assertContains('citizen_deaths', $childKeys);
        $this->assertContains('citizen_movements', $childKeys);
        $this->assertContains('citizen_sktm', $childKeys);
        $this->assertContains('citizen_domicile', $childKeys);
        $this->assertContains('citizen_ktp_request', $childKeys);
        $this->assertContains('citizen_kk_request', $childKeys);
        $this->assertContains('citizen_business', $childKeys);
        $this->assertContains('citizen_heir', $childKeys);
        $this->assertContains('citizen_marriage_intro', $childKeys);
        $this->assertContains('population_documents', $childKeys);
    }
}
