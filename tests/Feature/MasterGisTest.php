<?php

namespace Tests\Feature;

use App\Actions\ImportRegionalAreaGeometry;
use App\Livewire\Dashboard;
use App\Livewire\MasterGis;
use App\Models\Province;
use App\Models\Regency;
use App\Models\RegionalAreaGeometry;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MasterGisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_superadmin_can_preview_and_version_an_official_region_geometry(): void
    {
        $admin = $this->activate('super_admin');
        $province = Province::firstOrFail();
        $contents = $this->collection($province->code);

        Livewire::test(Dashboard::class, ['activePage' => 'master_gis'])
            ->assertSeeLivewire(MasterGis::class);
        Livewire::test(MasterGis::class)
            ->call('openImport', $province->id)
            ->set('geojsonFile', UploadedFile::fake()->createWithContent('batas.geojson', $contents))
            ->call('previewImport')->assertHasNoErrors()->assertSee('Periksa bentuk batas pada peta')
            ->set('sourceName', 'Badan Informasi Geospasial')
            ->set('sourceUrl', 'https://data.go.id/dataset/dataset/peta-batas-administrasi-provinsi-dan-kabupaten-kota')
            ->set('sourceVersion', '2026')
            ->set('boundaryStatus', 'INDICATIVE')
            ->call('saveImport')->assertHasNoErrors();

        $first = RegionalAreaGeometry::sole();
        $this->assertSame($province->id, $first->province_id);
        $this->assertSame('PROVINCE', $first->area_level);
        $this->assertSame('INDICATIVE', $first->boundary_status);
        $this->assertTrue($first->is_current);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $admin->id, 'action' => 'REGIONAL_AREA_GEOMETRY_IMPORTED']);

        app(ImportRegionalAreaGeometry::class)->handle($admin, $province, $contents, [
            'name' => 'Badan Informasi Geospasial', 'url' => 'https://data.go.id/dataset/dataset/peta-batas-administrasi-provinsi-dan-kabupaten-kota',
            'version' => '2027', 'status' => 'DEFINITIVE',
        ]);
        $this->assertSame(2, RegionalAreaGeometry::count());
        $this->assertFalse($first->fresh()->is_current);
        $this->assertSame(2, RegionalAreaGeometry::where('is_current', true)->sole()->version);
    }

    public function test_import_rejects_a_collection_without_the_selected_region_code(): void
    {
        $admin = $this->activate('super_admin');
        $province = Province::firstOrFail();
        $this->expectException(ValidationException::class);
        app(ImportRegionalAreaGeometry::class)->handle($admin, $province, $this->collection('99999'), [
            'name' => 'BIG', 'url' => 'https://data.go.id/dataset/example', 'version' => '2026', 'status' => 'UNKNOWN',
        ]);
    }

    public function test_village_operator_can_use_village_tab_but_cannot_import_regional_boundaries(): void
    {
        $operator = $this->activate('operator_desa');
        $village = Village::findOrFail($operator->scope_id);
        Livewire::test(MasterGis::class)
            ->assertSet('tab', 'village')
            ->assertSeeLivewire('village-area-maps')
            ->call('setTab', 'province')->assertForbidden();
        $this->expectException(HttpException::class);
        app(ImportRegionalAreaGeometry::class)->handle($operator, $village->district->regency->province, $this->collection($village->district->regency->province->code), [
            'name' => 'BIG', 'url' => 'https://data.go.id/dataset/example', 'version' => '2026', 'status' => 'UNKNOWN',
        ]);
    }

    public function test_regency_admin_cannot_open_other_regency_or_import_a_boundary(): void
    {
        $admin = $this->activate('admin_kabupaten');
        $outside = Regency::create(['province_id' => Province::firstOrFail()->id, 'code' => '73.99', 'name' => 'Kabupaten Uji', 'type' => 'kabupaten']);
        Livewire::test(MasterGis::class)
            ->call('setTab', 'regency')
            ->call('openImport', $admin->scope_id)
            ->assertForbidden();
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(MasterGis::class)
            ->call('setTab', 'regency')
            ->call('showDetail', $outside->id);
    }

    private function collection(string $code): string
    {
        return json_encode(['type' => 'FeatureCollection', 'features' => [
            ['type' => 'Feature', 'properties' => ['KODE_WILAYAH' => '99998'], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[119, -5], [120, -5], [120, -4], [119, -5]]]]],
            ['type' => 'Feature', 'properties' => ['KODE_WILAYAH' => $code], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[120, -5], [121, -5], [121, -4], [120, -5]]]]],
        ]], JSON_THROW_ON_ERROR);
    }

    private function activate(string $code): User
    {
        $actor = User::where('username', $code)->firstOrFail();
        $this->actingAs($actor);
        session(['smart_village_role' => $code === 'super_admin' ? 'super-admin' : 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $actor->id]);

        return $actor;
    }
}
