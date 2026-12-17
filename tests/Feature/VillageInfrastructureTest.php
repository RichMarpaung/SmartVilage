<?php

namespace Tests\Feature;

use App\Livewire\VillageInfrastructureManager;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageInfrastructure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_infrastructure_routes_and_crud_work_for_village_operator(): void
    {
        $this->seed();
        $operator = $this->activate('operator_desa');

        $this->get('/prasarana/transportasi-komunikasi')
            ->assertOk()
            ->assertSee('Prasarana Transportasi &amp; Komunikasi', false);

        $this->get('/prasarana/energi-air-kebersihan')
            ->assertOk()
            ->assertSee('Prasarana Energi, Air Bersih, Irigasi &amp; Kebersihan', false);

        $this->get('/prasarana/pemerintahan-publik')
            ->assertOk()
            ->assertSee('Sarana Pemerintahan, Ibadah, Olahraga &amp; Publik', false);

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('openGroup', 'Jalan Desa', '__NONE__')
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'sub_category' => 'Jalan Desa',
                'name' => 'Jalan Rabat Dusun Testing',
                'good_qty' => 3.5,
                'damaged_qty' => 0.5,
                'unit' => 'km',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Pemerintah Desa',
            ])
            ->assertHasNoErrors()
            ->assertDispatched('infrastructure-saved')
            ->assertSee('Jalan Rabat Dusun Testing');

        $record = VillageInfrastructure::where('village_id', $operator->scope_id)
            ->where('name', 'Jalan Rabat Dusun Testing')
            ->firstOrFail();

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('openGroup', 'Jalan Desa', '__NONE__')
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'sub_category' => 'Jalan Desa',
                'name' => 'Jalan Rabat Dusun Testing Update',
                'good_qty' => 4,
                'damaged_qty' => 0,
                'unit' => 'km',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Pemerintah Desa',
            ], $record->id)
            ->assertHasNoErrors()
            ->assertDispatched('infrastructure-saved')
            ->assertSee('Jalan Rabat Dusun Testing Update');

        $village = Village::findOrFail($operator->scope_id);
        $this->get(route('village-profile.print', ['village' => $village->uid]))
            ->assertOk()
            ->assertSee('Jalan Rabat Dusun Testing Update');

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_transport'])
            ->call('openGroup', 'Jalan Desa', '__NONE__')
            ->call('deleteRecord', $record->id)
            ->assertDontSee('Jalan Rabat Dusun Testing Update');
    }

    public function test_super_admin_can_access_infrastructure_without_sql_variable_limit_error(): void
    {
        $this->seed();
        $superAdmin = User::where('username', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);
        session([
            'smart_village_role' => 'super-admin',
            'smart_village_role_code' => 'super_admin',
            'smart_village_user_id' => $superAdmin->id,
        ]);

        $this->get('/prasarana/pemerintahan-publik')
            ->assertOk()
            ->assertSee('Sarana Pemerintahan, Ibadah, Olahraga &amp; Publik', false);
    }

    public function test_public_infrastructure_stores_worship_leader_manager_and_gis_coordinates(): void
    {
        $this->seed();
        $operator = $this->activate('operator_desa');

        foreach (['Masjid Al-Ikhlas Uji', 'Masjid Nurul Huda Uji', 'Masjid Babussalam Uji'] as $mosqueName) {
            VillageInfrastructure::create([
                'village_id' => $operator->scope_id,
                'category_group' => 'public_governance',
                'sub_category' => 'Prasarana Peribadatan',
                'name' => $mosqueName,
                'facility_type' => 'Masjid',
                'religion_type' => 'Islam',
                'good_qty' => 1,
                'damaged_qty' => 0,
                'unit' => 'buah',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Swadaya Masyarakat',
                'manager_name' => 'Takmir '.$mosqueName,
                'leader_name' => 'Ust. Pengurus',
                'leader_role' => 'Ustadz / Imam Masjid',
            ]);
        }

        Livewire::test(VillageInfrastructureManager::class, ['section' => 'prodeskel_infra_public'])
            ->assertSee('Masjid')
            ->assertSee('Lihat Daftar (3)')
            ->call('openGroup', 'Prasarana Peribadatan', 'Masjid')
            ->assertSee('Masjid Al-Ikhlas Uji')
            ->assertSee('Masjid Nurul Huda Uji')
            ->call('openGroup', 'Prasarana Peribadatan', 'Gereja Kristen')
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'sub_category' => 'Prasarana Peribadatan',
                'name' => 'Gereja Bethel Uji',
                'facility_type' => 'Gereja Kristen',
                'religion_type' => 'Kristen',
                'good_qty' => 1,
                'damaged_qty' => 0,
                'unit' => 'buah',
                'availability_status' => 'ADA',
                'condition_status' => 'BAIK',
                'ownership' => 'Swadaya Masyarakat',
                'manager_name' => 'Majelis Jemaat Uji',
                'leader_name' => 'Pdt. Lukas Testing',
                'leader_role' => 'Pendeta',
                'leader_phone' => '081234567890',
                'capacity' => '200 Jemaat',
                'location_text' => 'Dusun Tobadak Induk',
                'latitude' => -2.1485123,
                'longitude' => 119.3412345,
            ])
            ->assertHasNoErrors()
            ->assertDispatched('infrastructure-saved')
            ->assertSee('Gereja Bethel Uji')
            ->assertSee('Pdt. Lukas Testing')
            ->assertSee('GIS Terpasang');

        $record = VillageInfrastructure::where('village_id', $operator->scope_id)
            ->where('name', 'Gereja Bethel Uji')
            ->firstOrFail();

        $this->assertSame('Gereja Kristen', $record->facility_type);
        $this->assertSame('Kristen', $record->religion_type);
        $this->assertSame('Majelis Jemaat Uji', $record->manager_name);
        $this->assertSame('Pdt. Lukas Testing', $record->leader_name);
        $this->assertSame('Pendeta', $record->leader_role);
        $this->assertEqualsWithDelta(-2.1485123, $record->latitude, 0.00001);
        $this->assertEqualsWithDelta(119.3412345, $record->longitude, 0.00001);

        Livewire::test(\App\Livewire\VillageUnifiedGis::class)
            ->assertOk()
            ->assertViewHas('layers', function (array $layers): bool {
                $titles = collect($layers['facilities'] ?? [])->pluck('properties.title')->all();

                return in_array('Gereja Bethel Uji', $titles, true);
            });
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $code,
            'smart_village_user_id' => $user->id,
        ]);

        return $user;
    }
}
