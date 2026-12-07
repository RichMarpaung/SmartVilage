<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\HealthFacilitiesMap;
use App\Livewire\MappingWorkspace;
use App\Livewire\VillageUnifiedGis;
use App\Models\FamilyCard;
use App\Models\FamilyCardLocation;
use App\Models\HealthFacility;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MappingAndHealthFacilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_mapping_modules_are_consolidated_into_single_pemetaan_menu(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $mappingMenu = $menus->firstWhere('key', 'mapping');
        $this->assertNotNull($mappingMenu);
        $this->assertSame('Pemetaan & GIS', $mappingMenu['label']);
        $this->assertSame('Wilayah & Sistem', $mappingMenu['section']);
        $this->assertArrayNotHasKey('children', $mappingMenu);

        // Tidak ada lagi menu pemetaan terpisah di sidebar
        $this->assertNull($menus->firstWhere('key', 'gis_desa'));
        $childKeys = $menus->flatMap(fn (array $m) => $m['children'] ?? [])->pluck('key')->all();
        $this->assertNotContains('population_gis', $childKeys);
        $this->assertNotContains('master_gis', $childKeys);

        $this->get('/pemetaan')
            ->assertOk()
            ->assertSee('Pemetaan &amp; GIS', false)
            ->assertSee('WebGIS Tematik Desa')
            ->assertSee('Pemetaan Alamat KK')
            ->assertSee('Faskes &amp; Puskesmas', false)
            ->assertSee('Peta Wilayah')
            ->assertSee('Master GIS Batas');

        $this->get('/pemetaan?tab=map_health')
            ->assertOk()
            ->assertSee('Pemetaan &amp; Penitikan Fasilitas Kesehatan', false);
    }

    public function test_operator_can_pin_health_facility_coordinates_and_it_appears_on_webgis(): void
    {
        $operator = $this->activate('operator_desa', 'village');

        Livewire::test(HealthFacilitiesMap::class)
            ->call('openCreate')
            ->set('form.village_id', (string) $operator->scope_id)
            ->set('form.name', 'Puskesmas Uji Topoyo')
            ->set('form.facility_type', 'PUSKESMAS')
            ->set('form.address', 'Jl. Kesehatan No. 1')
            ->set('form.phone', '08123456789')
            ->set('form.operating_hours', '24 Jam')
            ->set('form.has_igd', true)
            ->set('form.bpjs_partner', true)
            ->set('form.ambulance_count', 3)
            ->set('form.bed_count', 16)
            ->set('form.doctor_count', 4)
            ->set('form.midwife_count', 6)
            ->set('form.nurse_count', 10)
            ->set('form.has_inpatient', true)
            ->set('form.has_maternity', true)
            ->set('form.has_lab', true)
            ->set('form.has_pharmacy', true)
            ->set('form.available_services', ['POLI_UMUM', 'IMUNISASI', 'GIZI_STUNTING'])
            ->set('form.latitude', '-2.0558123')
            ->set('form.longitude', '119.2941456')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formOpen', false)
            ->assertSee('Puskesmas Uji Topoyo');

        $facility = HealthFacility::query()->where('name', 'Puskesmas Uji Topoyo')->firstOrFail();
        $this->assertSame((int) $operator->scope_id, (int) $facility->village_id);
        $this->assertTrue($facility->has_igd);
        $this->assertTrue($facility->hasCoordinates());
        $this->assertSame(3, $facility->ambulance_count);
        $this->assertSame(16, $facility->bed_count);
        $this->assertSame(4, $facility->doctor_count);
        $this->assertSame(6, $facility->midwife_count);
        $this->assertSame(10, $facility->nurse_count);
        $this->assertTrue($facility->has_inpatient);
        $this->assertTrue($facility->has_maternity);
        $this->assertTrue($facility->has_lab);
        $this->assertTrue($facility->has_pharmacy);
        $this->assertSame(['POLI_UMUM', 'IMUNISASI', 'GIZI_STUNTING'], $facility->available_services);
        $this->assertStringContainsString('3 Ambulans', $facility->resourceSummary());
        $this->assertStringContainsString('16 Tempat Tidur', $facility->resourceSummary());

        // Titik faskes & titik KK otomatis muncul di WebGIS Tematik Desa
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->with('head')->first();
        if ($card) {
            FamilyCardLocation::query()->create([
                'village_id' => $card->village_id,
                'family_card_id' => $card->id,
                'latitude' => '-2.0550000',
                'longitude' => '119.2950000',
                'is_current' => true,
                'recorded_by' => $operator->id,
                'recorded_at' => now(),
            ]);
        }

        $gisTest = Livewire::test(VillageUnifiedGis::class, ['selectedVillageId' => $operator->scope_id])
            ->assertSee('Puskesmas Uji Topoyo');

        if ($card?->head?->full_name) {
            $gisTest->assertSee($card->head->full_name);
        }

        // Edit koordinat
        Livewire::test(HealthFacilitiesMap::class)
            ->call('openEdit', $facility->uid)
            ->set('form.name', 'Puskesmas Uji Topoyo Utama')
            ->set('form.latitude', '-2.0560000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Puskesmas Uji Topoyo Utama', $facility->fresh()->name);

        // Hapus titik
        Livewire::test(HealthFacilitiesMap::class)
            ->call('deleteFacility', $facility->uid);

        $this->assertSoftDeleted('health_facilities', ['id' => $facility->id]);
    }

    public function test_health_facility_scope_hides_other_villages_and_blocks_citizens(): void
    {
        $operator = $this->activate('operator_desa', 'village');
        $otherVillage = Village::query()->whereKeyNot($operator->scope_id)->firstOrFail();

        HealthFacility::query()->create([
            'village_id' => $otherVillage->id,
            'name' => 'Puskesmas Desa Sebelah',
            'facility_type' => 'PUSKESMAS',
            'latitude' => '-2.1000000',
            'longitude' => '119.3000000',
            'created_by' => $operator->id,
        ]);

        Livewire::test(HealthFacilitiesMap::class)
            ->assertDontSee('Puskesmas Desa Sebelah');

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

        Livewire::test(MappingWorkspace::class)->assertForbidden();
        Livewire::test(HealthFacilitiesMap::class)->assertForbidden();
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
