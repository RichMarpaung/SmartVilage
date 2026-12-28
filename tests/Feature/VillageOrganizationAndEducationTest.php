<?php

namespace Tests\Feature;

use App\Livewire\VillageEducationManager;
use App\Livewire\VillageOrganizations;
use App\Models\Resident;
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
        $logo = UploadedFile::fake()->image('logo-kt.png', 120, 120);

        Livewire::test(VillageOrganizations::class)
            ->call('openCreate')
            ->set('form.type', 'YOUTH')
            ->set('form.name', 'Karang Taruna Uji Mandiri')
            ->set('form.legal_basis_number', 'SK-KT-09/2026')
            ->set('form.office_address', 'Balai Pemuda Tobadak')
            ->set('form.latitude', '-2.1478000')
            ->set('form.longitude', '119.3401000')
            ->set('deedDocument', $pdf)
            ->set('logoFile', $logo)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Karang Taruna Uji Mandiri')
            ->assertSee('Akta PDF')
            ->assertSee('GIS Terpasang')
            ->assertSee('Cetak Rekapitulasi');

        $org = VillageOrganization::where('village_id', $operator->scope_id)
            ->where('name', 'Karang Taruna Uji Mandiri')
            ->firstOrFail();

        $this->assertNotNull($org->deed_document_path);
        $this->assertNotNull($org->logo_path);
        Storage::disk('local')->assertExists($org->deed_document_path);
        Storage::disk('local')->assertExists($org->logo_path);

        $this->get(route('village-organizations.logo', ['uid' => $org->uid]))->assertOk();
        $this->assertPdfResponse(
            $this->get(route('village-organizations.print', ['uid' => $org->uid])),
            'profil-lembaga-karang-taruna-uji-mandiri.pdf'
        );

        $memberSk = UploadedFile::fake()->create('sk-ketua-kt.pdf', 100, 'application/pdf');
        Livewire::test(VillageOrganizations::class)
            ->call('showDetail', $org->uid)
            ->set('memberForm.source_type', 'MANUAL')
            ->set('memberForm.official_name', 'Ketua Uji KT')
            ->set('memberForm.position_name', 'Ketua')
            ->set('memberDocument', $memberSk)
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertSee('Lihat SK / Dokumen');
        $village = Village::findOrFail($operator->scope_id);
        $this->assertPdfResponse(
            $this->get(route('village-organizations.print-all', ['village_id' => $operator->scope_id])),
            'rekapitulasi-lembaga-'.str($village->name)->slug().'.pdf'
        );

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

        $eduDoc = UploadedFile::fake()->create('sk-izin-sdn.pdf', 90, 'application/pdf');

        Livewire::test(VillageEducationManager::class)
            ->set('supportingDocument', $eduDoc)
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
            ->assertSee('SDN Uji Harapan Tobadak')
            ->assertSee('Lihat Daftar (1)')
            ->call('openGroup', 'FORMAL', 'SD / MI')
            ->assertSee('Daftar SD / MI')
            ->assertSee('SDN Uji Harapan Tobadak')
            ->call('closeGroup')
            ->assertSee('Lihat Daftar (1)');

        $edu = VillageEducationInstitution::where('village_id', $operator->scope_id)
            ->where('name', 'SDN Uji Harapan Tobadak')
            ->firstOrFail();

        $this->assertSame(0, $edu->teacher_count);
        $this->assertSame(0, $edu->student_count);

        $this->assertNotNull($edu->supporting_document_path);
        $this->get(route('village-education.document', ['uid' => $edu->uid]))->assertOk();

        $resident = Resident::where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();

        Livewire::test(VillageEducationManager::class)
            ->call('openMembers', $edu->id, 'TEACHER')
            ->set('memberSourceType', 'RESIDENT')
            ->call('selectResident', $resident->id)
            ->set('memberRoleOrClass', 'Guru Kelas V')
            ->set('memberEmploymentOrStatus', 'PPPK')
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertSee($resident->full_name)
            ->assertSee('Penduduk Mateng')
            ->set('memberSourceType', 'MANUAL')
            ->set('memberManualName', 'Guru Luar Daerah Uji')
            ->set('memberManualGender', 'FEMALE')
            ->set('memberManualReason', 'Domisili luar Kabupaten Mamuju Tengah')
            ->set('memberRoleOrClass', 'Guru PJOK')
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertSee('Guru Luar Daerah Uji')
            ->assertSee('Input Manual')
            ->call('switchMemberTab', 'STUDENT')
            ->set('memberSourceType', 'RESIDENT')
            ->call('selectResident', $resident->id)
            ->set('memberRoleOrClass', 'Kelas VI A')
            ->call('addMember')
            ->assertHasNoErrors()
            ->assertSee('Kelas VI A');

        $this->assertDatabaseHas('village_education_members', [
            'institution_id' => $edu->id,
            'member_type' => 'TEACHER',
            'source_type' => 'RESIDENT',
            'resident_id' => $resident->id,
        ]);
        $this->assertDatabaseHas('village_education_members', [
            'institution_id' => $edu->id,
            'member_type' => 'TEACHER',
            'source_type' => 'MANUAL',
            'manual_name' => 'Guru Luar Daerah Uji',
        ]);
        $this->assertDatabaseHas('village_education_members', [
            'institution_id' => $edu->id,
            'member_type' => 'STUDENT',
            'resident_id' => $resident->id,
        ]);

        $edu->refresh();
        $this->assertSame(2, $edu->teacher_count);
        $this->assertSame(1, $edu->student_count);

        $studentMember = \App\Models\VillageEducationMember::where('institution_id', $edu->id)
            ->where('member_type', 'STUDENT')
            ->firstOrFail();

        Livewire::test(VillageEducationManager::class)
            ->call('deleteMember', $studentMember->id);

        $edu->refresh();
        $this->assertSame(2, $edu->teacher_count);
        $this->assertSame(0, $edu->student_count);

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
