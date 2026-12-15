<?php

namespace Tests\Feature;

use App\Livewire\VillageEducationManager;
use App\Livewire\VillageOrganizations;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageEducationInstitution;
use App\Models\VillageOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VillageOrganizationAndEducationTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_organizations_menu_deed_pdf_and_gis_work(): void
    {
        Storage::fake('local');
        $this->seed();
        $operator = $this->activate('operator_desa', 'village');

        $this->get('/administrasi-desa/lembaga-desa')
            ->assertOk()
            ->assertSee('Lembaga &amp; Unit Desa', false);

        $pdf = UploadedFile::fake()->create('akta-karang-taruna.pdf', 120, 'application/pdf');

        Livewire::test(VillageOrganizations::class)
            ->call('openCreate')
            ->set('form.type', 'YOUTH')
            ->set('form.name', 'Karang Taruna Uji Mandiri')
            ->set('form.legal_basis_number', 'SK-KT-09/2026')
            ->set('form.office_address', 'Balai Pemuda Tobadak')
            ->set('form.latitude', '-2.1478000')
            ->set('form.longitude', '119.3401000')
            ->set('deedDocument', $pdf)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Karang Taruna Uji Mandiri')
            ->assertSee('Akta PDF')
            ->assertSee('GIS Terpasang');

        $org = VillageOrganization::where('village_id', $operator->scope_id)
            ->where('name', 'Karang Taruna Uji Mandiri')
            ->firstOrFail();

        $this->assertNotNull($org->deed_document_path);
        Storage::disk('local')->assertExists($org->deed_document_path);

        $this->get(route('village-organizations.deed', ['uid' => $org->uid]))
            ->assertOk();
    }

    public function test_village_education_module_crud_and_profile_integration_work(): void
    {
        $this->seed();
        $operator = $this->activate('operator_desa', 'village');

        $this->get('/masyarakat/lembaga-pendidikan')
            ->assertOk()
            ->assertSee('Sarana &amp; Lembaga Pendidikan', false);

        Livewire::test(VillageEducationManager::class)
            ->call('saveForm', [
                'village_id' => $operator->scope_id,
                'category' => 'FORMAL',
                'level' => 'SD / MI',
                'name' => 'SDN Uji Harapan Tobadak',
                'npsn_or_code' => '40609999',
                'accreditation_status' => 'TERAKREDITASI_A',
                'ownership' => 'Pemerintah',
                'teacher_count' => 14,
                'student_count' => 210,
                'classroom_count' => 6,
                'condition_status' => 'BAIK',
                'address' => 'Jl. Pendidikan Uji No. 1',
                'latitude' => -2.1481,
                'longitude' => 119.3405,
                'is_active' => true,
            ])
            ->assertHasNoErrors()
            ->assertDispatched('education-saved')
            ->assertSee('SDN Uji Harapan Tobadak');

        $edu = VillageEducationInstitution::where('village_id', $operator->scope_id)
            ->where('name', 'SDN Uji Harapan Tobadak')
            ->firstOrFail();

        $village = Village::findOrFail($operator->scope_id);
        $this->get(route('village-profile.print', ['village' => $village->uid]))
            ->assertOk()
            ->assertSee('SDN Uji Harapan Tobadak');

        Livewire::test(VillageEducationManager::class)
            ->call('deleteRecord', $edu->id)
            ->assertDontSee('SDN Uji Harapan Tobadak');

        $superAdmin = $this->activate('super_admin', 'super-admin');
        $this->assertNotNull($superAdmin);
        $this->get('/masyarakat/lembaga-pendidikan')->assertOk();
    }

    private function activate(string $code, string $role): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => $role,
            'smart_village_role_code' => $code,
            'smart_village_user_id' => $user->id,
        ]);

        return $user;
    }
}
