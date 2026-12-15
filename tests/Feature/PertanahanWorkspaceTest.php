<?php

namespace Tests\Feature;

use App\Livewire\CitizenLandPortal;
use App\Livewire\Dashboard;
use App\Livewire\PertanahanWorkspace;
use App\Livewire\VillageCashLands;
use App\Livewire\VillageLands;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageCashLand;
use App\Models\VillageLandParcel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PertanahanWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pertanahan_desa_has_dedicated_sidebar_menu_and_workspace_tabs(): void
    {
        $user = $this->activate('operator_desa', 'village');

        $menus = collect(Livewire::test(Dashboard::class)->get('config')['menus']);
        $menu = $menus->firstWhere('key', 'pertanahan_desa');

        $this->assertNotNull($menu);
        $this->assertSame('Pertanahan Desa', $menu['label']);

        $this->get('/pertanahan-desa')
            ->assertOk()
            ->assertSee('Register Persil &amp; Peta GIS Pertanahan', false);

        $village = Village::query()->findOrFail($user->scope_id);

        VillageLandParcel::query()->create([
            'village_id' => $village->id,
            'parcel_number' => 'PERSIL-PEM-001',
            'owner_type' => 'VILLAGE_GOVERNMENT',
            'owner_name' => 'Pemerintah Desa '.$village->name,
            'total_area_sqm' => 1500,
            'status' => 'VERIFIED',
            'certification_status' => 'CERTIFIED',
            'issue_status' => 'NONE',
            'created_by' => $user->id,
        ]);

        VillageLandParcel::query()->create([
            'village_id' => $village->id,
            'parcel_number' => 'PERSIL-WRG-001',
            'owner_type' => 'INDIVIDUAL',
            'owner_name' => 'Warga Uji Persil',
            'total_area_sqm' => 500,
            'status' => 'DRAFT',
            'certification_status' => 'UNREGISTERED',
            'issue_status' => 'NONE',
            'created_by' => $user->id,
        ]);

        Livewire::test(PertanahanWorkspace::class)
            ->assertSet('activeTab', 'register')
            ->call('switchTab', 'gis')
            ->assertSet('activeTab', 'gis')
            ->assertSet('mapScope', 'GOVERNMENT')
            ->assertSee('PERSIL-PEM-001')
            ->assertDontSee('PERSIL-WRG-001')
            ->call('setMapScope', 'ALL')
            ->assertSee('PERSIL-PEM-001')
            ->assertSee('PERSIL-WRG-001')
            ->call('switchTab', 'workflow')
            ->assertSee('Alur Utama Pendataan Persil')
            ->assertSee('3 Status Terpisah pada Kartu Persil');

        Livewire::test(VillageLands::class)
            ->set('ownerFilter', 'GOVERNMENT')
            ->assertSee('PERSIL-PEM-001')
            ->assertDontSee('PERSIL-WRG-001')
            ->set('ownerFilter', 'CITIZEN')
            ->assertSee('PERSIL-WRG-001')
            ->assertDontSee('PERSIL-PEM-001');
    }

    public function test_cash_land_can_be_sourced_from_existing_parcel_and_external_owner_can_attach_ownership_proof(): void
    {
        Storage::fake('local');
        $user = $this->activate('operator_desa', 'village');
        $village = Village::query()->findOrFail($user->scope_id);

        // 1. Pemilik orang luar desa (input manual) + lampiran dokumen bukti kepemilikan tanah
        $pdf = UploadedFile::fake()->createWithContent('sertifikat-luar.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        Livewire::test(VillageLands::class)
            ->call('openCreate')
            ->set('form.parcel_number', 'PERSIL-LUAR-001')
            ->set('form.owner_type', 'EXTERNAL')
            ->set('form.owner_name', 'H. Rahman (Warga Luar Desa)')
            ->set('form.external_owner_reason', 'Berdomisili di Kabupaten Mamuju')
            ->set('form.location_text', 'Dusun Barat')
            ->set('form.total_area_sqm', 800)
            ->set('rightAllocations', [['right_type' => 'HM', 'area_sqm' => 800]])
            ->set('useAllocations', [['use_type' => 'PLANTATION', 'area_sqm' => 800]])
            ->set('ownershipProof.document_type', 'SHM')
            ->set('ownershipProof.document_number', 'SHM-LUAR-7788')
            ->set('ownershipProof.notes', 'Sertifikat asli diperlihatkan')
            ->set('ownershipProofFile', $pdf)
            ->call('save')
            ->assertHasNoErrors();

        $externalParcel = VillageLandParcel::query()->where('parcel_number', 'PERSIL-LUAR-001')->with('legalities')->firstOrFail();
        $this->assertSame('EXTERNAL', $externalParcel->owner_type);
        $this->assertSame('H. Rahman (Warga Luar Desa)', $externalParcel->owner_name);
        $legality = $externalParcel->legalities->first();
        $this->assertNotNull($legality);
        $this->assertNotNull($legality->document_file_path);
        Storage::disk('local')->assertExists($legality->document_file_path);

        $this->get(route('village-lands.legality-document.show', $legality->uid))->assertOk();

        // 2. Buku Tanah Kas Desa diambil dari Persil Tanah di Desa yang sudah ada
        $govParcel = VillageLandParcel::query()->create([
            'village_id' => $village->id,
            'parcel_number' => 'PERSIL-DESA-009',
            'owner_type' => 'VILLAGE_GOVERNMENT',
            'owner_name' => 'Pemerintah Desa '.$village->name,
            'location_text' => 'Blok Kantor Desa',
            'total_area_sqm' => 1200,
            'status' => 'DRAFT',
            'version' => 1,
            'created_by' => $user->id,
        ]);
        $govParcel->rightHistory()->create([
            'village_id' => $village->id, 'right_type' => 'HP', 'area_sqm' => 1200,
            'current_key' => 'CURRENT', 'valid_from' => now(), 'created_by' => $user->id,
        ]);
        $govParcel->useHistory()->create([
            'village_id' => $village->id, 'use_type' => 'RICE_FIELD', 'area_sqm' => 1200,
            'current_key' => 'CURRENT', 'valid_from' => now(), 'created_by' => $user->id,
        ]);

        Livewire::test(VillageCashLands::class)
            ->call('openCreate')
            ->set('form.village_land_parcel_id', $govParcel->id)
            ->assertSet('form.area_sqm', '1200.00')
            ->assertSet('form.location_detail', 'Blok Kantor Desa')
            ->assertSet('form.rice_field_sqm', 1200.0)
            ->set('form.document_number', 'TKD-009/2026')
            ->set('form.acquired_at', '2026-01-10')
            ->call('save')
            ->assertHasNoErrors();

        $cashLand = VillageCashLand::query()->where('document_number', 'TKD-009/2026')->firstOrFail();
        $this->assertSame($govParcel->id, $cashLand->village_land_parcel_id);
        $this->assertSame(1, VillageLandParcel::query()->where('parcel_number', 'PERSIL-DESA-009')->count());
    }

    public function test_citizen_can_view_village_and_resident_land_parcels_with_owner_names(): void
    {
        $citizen = $this->activate('masyarakat', 'citizen');
        $villageId = $citizen->resident?->village_id ?? $citizen->scope_id ?? Village::query()->value('id');

        $govParcel = VillageLandParcel::query()->create([
            'village_id' => $villageId,
            'parcel_number' => 'WRG-PEM-01',
            'owner_type' => 'VILLAGE_GOVERNMENT',
            'owner_name' => 'Pemerintah Desa Uji',
            'location_text' => 'Kantor Desa Uji',
            'total_area_sqm' => 2000,
            'status' => 'VERIFIED',
            'created_by' => $citizen->id,
        ]);

        VillageLandParcel::query()->create([
            'village_id' => $villageId,
            'parcel_number' => 'WRG-ORG-01',
            'owner_type' => 'INDIVIDUAL',
            'owner_name' => 'Budi Pemilik Tanah',
            'location_text' => 'Dusun Selatan',
            'total_area_sqm' => 650,
            'status' => 'VERIFIED',
            'created_by' => $citizen->id,
        ]);

        $menus = collect(Livewire::test(Dashboard::class)->get('config')['menus']);
        $this->assertNotNull($menus->firstWhere('key', 'citizen_land_parcels'));

        $this->get('/warga/pertanahan')
            ->assertOk()
            ->assertSee('Pemerintah Desa Uji')
            ->assertSee('Budi Pemilik Tanah');

        Livewire::test(CitizenLandPortal::class)
            ->assertSee('Pemerintah Desa Uji')
            ->assertSee('Budi Pemilik Tanah')
            ->set('ownerFilter', 'GOVERNMENT')
            ->assertSee('Pemerintah Desa Uji')
            ->assertDontSee('Budi Pemilik Tanah')
            ->set('ownerFilter', 'CITIZEN')
            ->assertSee('Budi Pemilik Tanah')
            ->assertDontSee('Pemerintah Desa Uji')
            ->set('ownerFilter', 'ALL')
            ->call('showDetail', $govParcel->uid)
            ->assertSee('Kantor Desa Uji');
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
