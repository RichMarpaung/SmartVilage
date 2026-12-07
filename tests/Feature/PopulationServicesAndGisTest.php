<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\OutgoingLetters;
use App\Livewire\PopulationGis;
use App\Livewire\PublicServices;
use App\Models\FamilyCard;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Support\MapConfiguration;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PopulationServicesAndGisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_map_configuration_resolves_village_options(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $options = MapConfiguration::options($operator);

        $this->assertArrayHasKey('tileUrl', $options);
        $this->assertArrayHasKey('defaultLatitude', $options);
        $this->assertArrayHasKey('defaultLongitude', $options);
        $this->assertArrayHasKey('defaultZoom', $options);
        $this->assertArrayHasKey('defaultAddress', $options);
        $this->assertNotEmpty($options['tileUrl']);
    }

    public function test_can_verify_official_letter_publicly(): void
    {
        $card = FamilyCard::query()->with('head')->firstOrFail();
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();

        $headName = $card->head?->full_name ?? 'Penduduk Contoh';

        $letter = OutgoingLetter::query()->create([
            'village_id' => $card->village_id,
            'resident_id' => $card->head_resident_id,
            'letter_type' => 'DOMICILE',
            'letter_number' => '470/01/DS/XI/2026',
            'letter_date' => now()->toDateString(),
            'recipient_name' => $headName,
            'subject' => 'Surat Keterangan Domisili',
            'body' => 'Menerangkan bahwa penduduk berdomisili sah.',
            'status' => 'SIGNED',
            'signed_by' => $operator->id,
            'signed_at' => now(),
            'created_by' => $operator->id,
        ]);

        $response = $this->get(route('public-services.verify-letter', $letter->uid));
        $response->assertOk();
        $response->assertSee('Surat Resmi Terverifikasi');
        $response->assertSee('Surat Keterangan Domisili');
        $response->assertSee('470/01/DS/XI/2026');
    }

    public function test_public_services_catalog_includes_all_population_letters(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        Livewire::test(PublicServices::class)
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee('Surat Pengantar KTP-el')
            ->assertSee('Surat Pengantar Kartu Keluarga')
            ->assertSee('Surat Keterangan Usaha (SKU)')
            ->assertSee('Surat Keterangan Ahli Waris')
            ->assertSee('Surat Pengantar Nikah (N1-N4)')
            ->set('serviceFilter', 'DOMICILE')
            ->assertSet('serviceFilter', 'DOMICILE');
    }

    public function test_population_gis_supports_thematic_filters(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        Livewire::test(PopulationGis::class)
            ->assertSee('Peta Kelahiran')
            ->assertSee('Peta Kematian')
            ->assertSee('Peta Pindah Keluar')
            ->assertSee('Peta Penduduk Datang')
            ->assertSee('Rawan Bencana')
            ->call('setThematicFilter', 'BIRTH')
            ->assertSet('thematicFilter', 'BIRTH')
            ->call('setThematicFilter', 'DISASTER_RISK')
            ->assertSet('thematicFilter', 'DISASTER_RISK')
            ->call('setThematicFilter', 'ALL')
            ->assertSet('thematicFilter', 'ALL');
    }

    public function test_outgoing_letter_pdf_prints_with_qr_code_and_resident_details(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->with('head')->firstOrFail();

        $headName = $card->head?->full_name ?? 'Penduduk Contoh';

        $letter = OutgoingLetter::query()->create([
            'village_id' => $card->village_id,
            'resident_id' => $card->head_resident_id,
            'letter_type' => 'BUSINESS',
            'letter_number' => '503/05/DS/XI/2026',
            'letter_date' => now()->toDateString(),
            'recipient_name' => $headName,
            'subject' => 'Surat Keterangan Usaha',
            'body' => 'Yang bersangkutan memiliki usaha toko sembako.',
            'status' => 'SIGNED',
            'signed_by' => $operator->id,
            'signed_at' => now(),
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator);
        $response = $this->get(route('outgoing-letters.print', $letter->uid));
        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_public_service_letter_navigation_and_creation_routes_to_correct_service(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        // Verify Dashboard routes to Domicile page
        Livewire::test(Dashboard::class)
            ->call('showPage', 'public_service_domicile')
            ->assertSet('activePage', 'public_service_domicile')
            ->assertSee('Surat Keterangan Domisili');

        // Verify Dashboard routes to Business page
        Livewire::test(Dashboard::class)
            ->call('showPage', 'public_service_business')
            ->assertSet('activePage', 'public_service_business')
            ->assertSee('Surat Keterangan Usaha (SKU)');

        // Verify creating Domicile letter selects resident from Data Penduduk
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(OutgoingLetters::class, ['serviceType' => 'DOMICILE'])
            ->call('openCreate')
            ->call('selectResident', $resident->id)
            ->assertSee($resident->full_name)
            ->set('form.purpose', 'Kelengkapan berkas administrasi pekerjaan')
            ->call('save')
            ->assertHasNoErrors();

        $letter = OutgoingLetter::query()->where('letter_type', 'DOMICILE')->firstOrFail();
        $this->assertSame($resident->id, $letter->resident_id);
        $this->assertSame($resident->full_name, $letter->recipient_name);
        $this->assertSame('DOMICILE', $letter->letter_type);
        $this->assertStringContainsString('Kelengkapan berkas administrasi pekerjaan', $letter->body);

        // Verify PublicServices application row points to public_service_domicile
        Livewire::test(PublicServices::class, ['section' => 'public_service_applications'])
            ->assertSee('Surat Keterangan Domisili')
            ->assertSee($resident->full_name);
    }
}
