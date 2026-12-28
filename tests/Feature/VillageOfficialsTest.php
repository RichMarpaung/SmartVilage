<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\VillageOfficials;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VillageOfficialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_operator_can_select_resident_and_create_active_official_assignment(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $position = Position::query()->where('code', 'kasi_pelayanan')->firstOrFail();

        Livewire::test(VillageOfficials::class, ['mode' => 'organization'])
            ->call('openCreate')
            ->set('residentSearch', mb_substr($resident->full_name, 0, 3))
            ->assertSee($resident->full_name)
            ->call('selectResident', $resident->id)
            ->set('form.position_id', $position->id)
            ->set('form.appointment_type', 'PLT')
            ->set('form.appointment_decision_number', '141/12/SK/2026')
            ->set('form.appointment_decision_date', '2026-09-01')
            ->set('form.started_at', '2026-09-02')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Data aparat Pemerintah Desa berhasil ditambahkan.')
            ->assertSee('Pelaksana Tugas (Plt.)')
            ->assertSee('Tutup detail');

        $this->assertDatabaseHas('village_official_assignments', [
            'village_id' => $operator->scope_id,
            'resident_id' => $resident->id,
            'position_id' => $position->id,
            'official_name' => $resident->full_name,
            'position_name' => 'Kasi Pelayanan',
            'appointment_type' => 'PLT',
            'status' => 'ACTIVE',
        ]);
        $this->assertDatabaseHas('user_activity_logs', [
            'actor_id' => $operator->id,
            'action' => 'VILLAGE_OFFICIAL_ASSIGNMENT_CREATED',
        ]);
    }

    public function test_external_official_requires_manual_entry_reason(): void
    {
        $this->activate('operator_desa');
        $position = Position::query()->where('code', 'kepala_desa')->firstOrFail();

        Livewire::test(VillageOfficials::class)
            ->call('openCreate')
            ->set('form.source_type', 'EXTERNAL')
            ->set('form.position_id', $position->id)
            ->set('form.official_name', 'Penjabat dari Kecamatan')
            ->set('form.appointment_type', 'PJ')
            ->set('form.appointment_decision_number', '800/1/2026')
            ->set('form.appointment_decision_date', '2026-09-01')
            ->set('form.started_at', '2026-09-01')
            ->call('save')
            ->assertHasErrors(['form.external_reason'])
            ->set('form.external_reason', 'Ditugaskan oleh pemerintah kabupaten dan tidak terdaftar sebagai penduduk desa.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('village_official_assignments', [
            'resident_id' => null,
            'source_type' => 'EXTERNAL',
            'appointment_type' => 'PJ',
        ]);
    }

    public function test_single_holder_position_cannot_have_two_active_officials(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $position = Position::query()->where('code', 'sekretaris_desa')->firstOrFail();

        foreach (range(0, 1) as $index) {
            $component = Livewire::test(VillageOfficials::class)
                ->call('openCreate')
                ->call('selectResident', $resident->id)
                ->set('form.position_id', $position->id)
                ->set('form.appointment_decision_number', 'SK-'.($index + 1))
                ->set('form.appointment_decision_date', '2026-09-01')
                ->set('form.started_at', '2026-09-01')
                ->call('save');
        }

        $component->assertHasErrors(['form.position_id']);
        $this->assertSame(1, VillageOfficialAssignment::query()->where('position_id', $position->id)->count());
    }

    public function test_ending_assignment_preserves_account_structure_and_register_history(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $position = Position::query()->where('code', 'kaur_keuangan')->firstOrFail();
        $assignment = $this->createAssignment($operator, $resident, $position);

        Livewire::test(VillageOfficials::class, ['mode' => 'organization'])
            ->assertSee(User::where('username', 'kepala_desa')->firstOrFail()->name)
            ->assertDontSee($resident->full_name);

        Livewire::test(VillageOfficials::class, ['mode' => 'register'])
            ->call('openEdit', $assignment->uid)
            ->set('form.dismissal_decision_number', 'SK-BERHENTI/1/2026')
            ->set('form.dismissal_decision_date', '2026-09-05')
            ->set('form.ended_at', '2026-09-05')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Berakhir');

        Livewire::test(VillageOfficials::class, ['mode' => 'organization'])
            ->assertSee(User::where('username', 'kepala_desa')->firstOrFail()->name)
            ->assertDontSee($resident->full_name);
        Livewire::test(VillageOfficials::class, ['mode' => 'register'])->assertSee($resident->full_name);
    }

    public function test_book_print_menu_permissions_and_dependencies_are_available(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->where('life_status', 'ALIVE')->firstOrFail();
        $assignment = $this->createAssignment($operator, $resident, Position::query()->where('code', 'kepala_desa')->firstOrFail());

        Livewire::test(Dashboard::class)
            ->assertSee('Struktur Organisasi')
            ->assertSee('Aparat Pemerintah Desa')
            ->call('showPage', 'administration_organization')
            ->assertSee(User::where('username', 'kepala_desa')->firstOrFail()->name)
            ->call('showPage', 'administration_officials')
            ->assertSee('Cetak Buku')
            ->assertSee('Tambah Catatan SK')
            ->assertDontSee("@livewire('village-officials'");

        $this->assertEqualsCanonicalizing([
            'administrasi_desa.view', 'aparatur_pemerintah_desa.view', 'aparatur_pemerintah_desa.manage',
        ], PermissionCatalog::withDependencies(['aparatur_pemerintah_desa.manage']));
        $this->assertDatabaseHas('permissions', ['code' => 'aparatur_pemerintah_desa.view']);

        $response = $this->get(route('village-officials.print'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $html = view('village-officials.print', [
            'village' => Village::findOrFail($operator->scope_id),
            'officials' => VillageOfficialAssignment::all(),
            'head' => $assignment,
            'secretary' => null,
        ])->render();
        $this->assertStringContainsString('BUKU APARAT PEMERINTAH DESA', $html);
        $this->assertStringNotContainsString('A.4', $html);
    }

    public function test_view_permission_does_not_grant_manage_permission(): void
    {
        $head = $this->activate('kepala_desa');
        $this->assertTrue($head->hasPermission('aparatur_pemerintah_desa.view'));
        $this->assertFalse($head->hasPermission('aparatur_pemerintah_desa.manage'));
        Livewire::test(VillageOfficials::class)->assertDontSee('Tambah Pejabat');

        $permission = Permission::query()->where('code', 'aparatur_pemerintah_desa.view')->firstOrFail();
        $head->roles()->where('code', 'kepala_desa')->firstOrFail()->permissions()->detach($permission->id);
        $head = User::query()->find($head->id);
        auth()->setUser($head);
        Livewire::test(Dashboard::class)->assertDontSee('Struktur Organisasi');
    }

    public function test_official_photo_upload_and_bpd_hierarchy_chart(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $operator = $this->activate('operator_desa');
        $ketuaPos = Position::query()->where('code', 'ketua_bpd')->firstOrFail();
        $wakilPos = Position::query()->where('code', 'wakil_ketua_bpd')->firstOrFail();
        $anggotaPos = Position::query()->where('code', 'anggota_bpd')->firstOrFail();

        $photo = \Illuminate\Http\UploadedFile::fake()->image('ketua-bpd.jpg', 200, 200);

        Livewire::test(VillageOfficials::class, ['mode' => 'register', 'scopeTab' => 'bpd'])
            ->call('openCreate')
            ->set('form.source_type', 'EXTERNAL')
            ->set('form.position_id', $ketuaPos->id)
            ->set('form.official_name', 'H. Ketua BPD Uji')
            ->set('form.gender', 'MALE')
            ->set('form.external_reason', 'Pengurus BPD Desa')
            ->set('form.appointment_decision_number', 'SK/BPD/01/2026')
            ->set('form.appointment_decision_date', '2026-01-10')
            ->set('form.started_at', '2026-01-10')
            ->set('photo', $photo)
            ->call('save')
            ->assertHasNoErrors();

        $ketua = VillageOfficialAssignment::query()->where('official_name', 'H. Ketua BPD Uji')->firstOrFail();
        $this->assertNotNull($ketua->photo_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($ketua->photo_path);

        $this->get(route('village-officials.photo', $ketua->uid))->assertOk();

        $wakil = $this->createAssignment($operator, Resident::query()->where('village_id', $operator->scope_id)->firstOrFail(), $wakilPos);
        $wakil->update(['official_name' => 'Wakil Ketua BPD Uji']);

        $anggota = $this->createAssignment($operator, Resident::query()->where('village_id', $operator->scope_id)->firstOrFail(), $anggotaPos);
        $anggota->update(['official_name' => 'Anggota BPD Uji']);

        Livewire::test(VillageOfficials::class, ['mode' => 'bpd_structure', 'scopeTab' => 'bpd'])
            ->assertSee('Bagan Hirarki BPD')
            ->assertSeeInOrder([
                'H. Ketua BPD Uji',
                'Wakil Ketua BPD Uji',
                'Anggota BPD Uji',
            ]);

        Livewire::test(VillageOfficials::class, ['mode' => 'register', 'scopeTab' => 'bpd'])
            ->assertDontSee('Bagan Hirarki BPD')
            ->assertSee('Registrasi Anggota BPD')
            ->assertSee('H. Ketua BPD Uji');
    }

    public function test_official_and_bpd_can_upload_and_view_sk_documents(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $this->activate('operator_desa');
        $kasiPos = Position::query()->where('code', 'kasi_kesejahteraan')->firstOrFail();
        $appointmentPdf = \Illuminate\Http\UploadedFile::fake()->create('sk-pengangkatan.pdf', 200, 'application/pdf');
        $dismissalPdf = \Illuminate\Http\UploadedFile::fake()->create('sk-pemberhentian.pdf', 150, 'application/pdf');

        Livewire::test(VillageOfficials::class, ['mode' => 'register', 'scopeTab' => 'officials'])
            ->call('openCreate')
            ->set('form.source_type', 'EXTERNAL')
            ->set('form.position_id', $kasiPos->id)
            ->set('form.official_name', 'Pejabat Dengan SK PDF')
            ->set('form.gender', 'FEMALE')
            ->set('form.external_reason', 'Penugasan Kecamatan')
            ->set('form.appointment_decision_number', 'SK/PDF/01/2026')
            ->set('form.appointment_decision_date', '2026-01-15')
            ->set('form.started_at', '2026-01-15')
            ->set('form.dismissal_decision_number', 'SK/HENTI/01/2026')
            ->set('form.dismissal_decision_date', '2026-12-01')
            ->set('form.ended_at', '2026-12-01')
            ->set('appointmentDocument', $appointmentPdf)
            ->set('dismissalDocument', $dismissalPdf)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Lihat / Unduh SK Pengangkatan')
            ->assertSee('Lihat / Unduh SK Pemberhentian');

        $assignment = VillageOfficialAssignment::query()->where('official_name', 'Pejabat Dengan SK PDF')->firstOrFail();
        $this->assertNotNull($assignment->appointment_document_path);
        $this->assertNotNull($assignment->dismissal_document_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($assignment->appointment_document_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($assignment->dismissal_document_path);

        $this->get(route('village-officials.sk-document', ['uid' => $assignment->uid, 'type' => 'appointment']))->assertOk();
        $this->get(route('village-officials.sk-document', ['uid' => $assignment->uid, 'type' => 'dismissal']))->assertOk();
    }

    public function test_official_can_manage_career_history_and_print_cv_pdf(): void
    {
        $operator = $this->activate('operator_desa');
        $resident = Resident::query()->where('village_id', $operator->scope_id)->firstOrFail();
        $position = Position::query()->where('code', 'sekretaris_desa')->firstOrFail();
        $assignment = $this->createAssignment($operator, $resident, $position);

        Livewire::test(VillageOfficials::class, ['mode' => 'register', 'scopeTab' => 'officials'])
            ->call('showDetail', $assignment->uid)
            ->call('openCvForm')
            ->set('cvForm.phone', '081234567899')
            ->set('cvForm.email', 'aparat@tobadak.desa.id')
            ->set('cvForm.domicile_address', 'Dusun Tobadak Induk')
            ->set('cvForm.career_history', [
                ['period' => '2018 - 2023', 'role_institution' => 'Kepala Dusun Salubiro - Pemerintah Desa Tobadak'],
            ])
            ->set('cvForm.education_history', [
                ['period' => '2010 - 2014', 'institution' => 'S1 Ilmu Pemerintahan - Universitas Tadulako'],
            ])
            ->set('cvForm.organization_history', [
                ['period' => '2019 - 2022', 'role_organization' => 'Ketua Karang Taruna Tobadak'],
            ])
            ->set('cvForm.trainings', 'Diklat Siskeudes & Tata Kelola Desa')
            ->set('cvForm.skills', 'Administrasi Pemerintahan & Keuangan Desa')
            ->call('saveCvProfile')
            ->assertHasNoErrors()
            ->assertSee('Kepala Dusun Salubiro - Pemerintah Desa Tobadak')
            ->assertSee('Lihat / Cetak CV (PDF)');

        $assignment->refresh();
        $this->assertSame('2018 - 2023', $assignment->cv_profile['career_history'][0]['period'] ?? null);

        $org = \App\Models\VillageOrganization::create([
            'village_id' => $operator->scope_id,
            'type' => 'LPM',
            'name' => 'LPM Uji CV',
            'is_active' => true,
        ]);
        VillageOfficialAssignment::create([
            'village_id' => $operator->scope_id,
            'village_organization_id' => $org->id,
            'position_id' => $position->id,
            'resident_id' => $resident->id,
            'source_type' => 'RESIDENT',
            'official_name' => $resident->full_name,
            'position_name' => 'Ketua LPM',
            'appointment_type' => 'DEFINITIVE',
            'appointment_decision_number' => 'SK/LPM/2026',
            'appointment_decision_date' => '2026-01-01',
            'started_at' => '2026-01-01',
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $this->assertPdfResponse(
            $this->get(route('village-officials.cv', ['uid' => $assignment->uid])),
            'cv-aparatur-'.str($assignment->official_name)->slug().'.pdf'
        );
    }

    public function test_bpd_submenu_and_separated_tabs(): void
    {
        $this->activate('operator_desa');

        $this->get('/administrasi-desa/bpd')
            ->assertOk()
            ->assertSee('Badan Permusyawaratan Desa (BPD)')
            ->assertSee('Struktur BPD')
            ->assertSee('Registrasi Anggota BPD');

        Livewire::test(\App\Livewire\VillageBpd::class)
            ->assertSet('tab', 'structure')
            ->assertSee('Bagan Hirarki BPD')
            ->call('setTab', 'register')
            ->assertSet('tab', 'register')
            ->assertSee('Tambah Catatan SK')
            ->assertDontSee('Bagan Hirarki BPD');

        Livewire::test(\App\Livewire\VillageGovernment::class)
            ->assertSee('Struktur Organisasi')
            ->assertSee('Register Aparat & SK')
            ->assertSee('Riwayat Jabatan')
            ->assertDontSee('Lembaga & Unit Desa');
    }

    private function createAssignment(User $actor, Resident $resident, Position $position): VillageOfficialAssignment
    {
        return VillageOfficialAssignment::query()->create([
            'village_id' => $actor->scope_id,
            'position_id' => $position->id,
            'resident_id' => $resident->id,
            'source_type' => 'RESIDENT',
            'official_name' => $resident->full_name,
            'position_name' => $position->name,
            'gender' => $resident->gender,
            'birth_place' => $resident->birth_place,
            'birth_date' => $resident->birth_date,
            'religion' => $resident->religion,
            'last_education' => $resident->education,
            'appointment_type' => 'DEFINITIVE',
            'appointment_decision_number' => 'SK/TEST/2026',
            'appointment_decision_date' => '2026-09-01',
            'started_at' => '2026-09-01',
            'status' => 'ACTIVE',
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => in_array($username, ['super_admin', 'admin_kabupaten', 'admin_kecamatan'], true) ? str_replace('_', '-', $username) : 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
