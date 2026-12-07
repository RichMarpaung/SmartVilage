<?php

namespace Tests\Feature;

use App\Actions\RecordAdministrativeAreaGeometry;
use App\Livewire\Dashboard;
use App\Livewire\VillageAreaMaps;
use App\Models\AdministrativeAreaGeometry;
use App\Models\Hamlet;
use App\Models\Permission;
use App\Models\User;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class VillageAreaMapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_records_versioned_village_boundary_with_audit(): void
    {
        $operator = $this->activate('operator_desa');

        Livewire::test(VillageAreaMaps::class)
            ->assertSee('Wilayah & Peta Desa')
            ->assertSee('OpenStreetMap')
            ->call('openEditor', 'VILLAGE:'.$operator->scope_id)
            ->set('geometryGeoJson', json_encode($this->polygon(119.40, -5.20, 119.50, -5.10), JSON_THROW_ON_ERROR))
            ->set('geometryNotes', 'Batas hasil musyawarah desa.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('tersimpan sebagai versi 1');

        Livewire::test(VillageAreaMaps::class)
            ->call('openEditor', 'VILLAGE:'.$operator->scope_id)
            ->set('geometryGeoJson', json_encode($this->polygon(119.39, -5.21, 119.51, -5.09), JSON_THROW_ON_ERROR))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, AdministrativeAreaGeometry::query()->where('village_id', $operator->scope_id)->count());
        $this->assertSame(1, AdministrativeAreaGeometry::query()->where('village_id', $operator->scope_id)->where('is_current', true)->count());
        $this->assertDatabaseHas('administrative_area_geometries', ['village_id' => $operator->scope_id, 'version' => 2, 'is_current' => true]);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $operator->id, 'action' => 'ADMINISTRATIVE_AREA_GEOMETRY_RECORDED']);
    }

    public function test_child_boundary_outside_parent_requires_an_explicit_reason(): void
    {
        $operator = $this->activate('operator_desa');
        $hamlet = Hamlet::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $recorder = app(RecordAdministrativeAreaGeometry::class);
        $recorder->handle($operator, [
            'village_id' => $operator->scope_id,
            'area_level' => 'VILLAGE',
            'area_id' => $operator->scope_id,
            'geojson' => $this->polygon(119.40, -5.20, 119.50, -5.10),
        ]);

        try {
            $recorder->handle($operator, [
                'village_id' => $operator->scope_id,
                'area_level' => 'HAMLET',
                'area_id' => $hamlet->id,
                'geojson' => $this->polygon(119.49, -5.12, 119.55, -5.08),
            ]);
            $this->fail('Validasi batas induk seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('outsideParentReason', $exception->errors());
        }

        $record = $recorder->handle($operator, [
            'village_id' => $operator->scope_id,
            'area_level' => 'HAMLET',
            'area_id' => $hamlet->id,
            'geojson' => $this->polygon(119.49, -5.12, 119.55, -5.08),
            'outside_parent_reason' => 'Batas administratif masih menunggu penegasan bersama desa tetangga.',
        ]);

        $this->assertSame('Batas administratif masih menunggu penegasan bersama desa tetangga.', $record->outside_parent_reason);
    }

    public function test_menu_roles_permissions_and_dependencies_are_connected(): void
    {
        $operator = $this->activate('operator_desa');
        $this->assertTrue($operator->hasPermission('gis_wilayah.view'));
        $this->assertTrue($operator->hasPermission('gis_wilayah.manage'));
        Livewire::test(Dashboard::class)
            ->assertSee('Wilayah & Peta Desa')
            ->call('showPage', 'administration_area_maps')
            ->assertSee('Wilayah & Peta Desa');

        $this->assertEqualsCanonicalizing([
            'administrasi_desa.view', 'gis_wilayah.view', 'gis_wilayah.manage',
        ], PermissionCatalog::withDependencies(['gis_wilayah.manage']));

        $head = $this->activate('kepala_desa');
        $this->assertTrue($head->hasPermission('gis_wilayah.view'));
        $this->assertFalse($head->hasPermission('gis_wilayah.manage'));
        Livewire::test(VillageAreaMaps::class)->assertSee('Detail')->assertDontSee('Gambar Batas');

        $permission = Permission::query()->where('code', 'gis_wilayah.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission);
        $head = User::query()->find($head->id);
        auth()->setUser($head);
        Livewire::test(Dashboard::class)->assertDontSee('Wilayah & Peta Desa');
    }

    public function test_role_without_permission_cannot_open_or_write_area_map(): void
    {
        $petugas = $this->activate('petugas_loket');
        Livewire::actingAs($petugas)->test(VillageAreaMaps::class)->assertForbidden();

        $this->expectException(HttpException::class);
        app(RecordAdministrativeAreaGeometry::class)->handle($petugas, [
            'village_id' => $petugas->scope_id,
            'area_level' => 'VILLAGE',
            'area_id' => $petugas->scope_id,
            'geojson' => $this->polygon(119.40, -5.20, 119.50, -5.10),
        ]);
    }

    public function test_editor_provides_parent_boundary_as_visual_guide_when_editing_hamlet(): void
    {
        $operator = $this->activate('operator_desa');
        $hamlet = Hamlet::query()->where('village_id', $operator->scope_id)->firstOrFail();

        $recorder = app(RecordAdministrativeAreaGeometry::class);
        $recorder->handle($operator, [
            'village_id' => $operator->scope_id,
            'area_level' => 'VILLAGE',
            'area_id' => $operator->scope_id,
            'geojson' => $this->polygon(119.40, -5.20, 119.50, -5.10),
        ]);

        Livewire::test(VillageAreaMaps::class)
            ->call('openEditor', 'HAMLET:'.$hamlet->id)
            ->assertSet('editorOpen', true)
            ->assertSee('Batas Induk')
            ->assertSee('Panduan Batas');
    }

    private function polygon(float $west, float $south, float $east, float $north): array
    {
        return ['type' => 'Polygon', 'coordinates' => [[
            [$west, $south], [$east, $south], [$east, $north], [$west, $north], [$west, $south],
        ]]];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
