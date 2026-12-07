<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\OutOfSchoolChildren;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OutOfSchoolChildrenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sidebar_includes_out_of_school_children_menu_under_society_section(): void
    {
        $this->activate('operator_desa', 'village');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $atsMenu = $menus->firstWhere('key', 'ats');
        $this->assertNotNull($atsMenu);
        $this->assertSame('Anak Tidak Sekolah', $atsMenu['label']);
        $this->assertSame('Masyarakat', $atsMenu['section']);
        // Menu berdiri sendiri tanpa dropdown children di sidebar
        $this->assertArrayNotHasKey('children', $atsMenu);

        // Membuka halaman ATS secara langsung dan memuat sub-tab
        $component->call('showPage', 'ats')
            ->assertSet('activePage', 'ats')
            ->assertSee('Ringkasan & Deteksi Radar')
            ->assertSee('Data ATS')
            ->assertSee('Anak Bersekolah')
            ->assertSee('Tindak Lanjut & Rekapitulasi');
    }

    public function test_age_radar_detects_eight_year_old_without_recorded_education_and_allows_recording_ats(): void
    {
        $this->activate('operator_desa', 'village');

        $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
        $hamlet = Hamlet::query()->where('village_id', $village->id)->firstOrFail();
        $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->firstOrFail();

        $child = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101189901',
            'family_card_number' => '7312020101900000',
            'full_name' => 'Rizky Anak Delapan Tahun',
            'photo_path' => 'population/seed/7312020101189901.png',
            'gender' => 'MALE',
            'birth_place' => 'Soppeng',
            'birth_date' => today()->subYears(8)->subMonths(1)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Belum/Tidak Bekerja',
            'education' => 'NONE',
            'current_address' => $hamlet->name,
            'village_id' => $village->id,
            'hamlet_id' => $hamlet->id,
            'neighborhood_unit_id' => $rt->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Ayah Rizky',
            'mother_name' => 'Ibu Rizky',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_dashboard'])
            ->assertSee('Rizky Anak Delapan Tahun')
            ->assertSee('8 Tahun')
            ->assertSee('Perkiraan Kelas 3 SD')
            ->assertSee(route('residents.photo', $child->uid))
            ->call('openCreate', $child->id)
            ->assertSet('formOpen', true)
            ->assertSet('form.resident_id', (string) $child->id)
            ->assertSet('form.education_level', 'SD')
            ->assertSee(route('residents.photo', $child->uid))
            ->set('form.category', 'NEVER_SCHOOLED')
            ->set('form.reason', 'ECONOMIC')
            ->set('form.reason_notes', 'Belum pernah masuk SD hingga umur 8 tahun.')
            ->set('form.follow_up_status', 'HOME_VISIT')
            ->set('form.follow_up_plan', 'RETURN_FORMAL')
            ->set('form.target_institution_name', 'SD Negeri 12 Jampu')
            ->call('save')
            ->assertSet('formOpen', false);

        $this->assertDatabaseHas('out_of_school_children', [
            'resident_id' => $child->id,
            'village_id' => $village->id,
            'category' => 'NEVER_SCHOOLED',
            'education_level' => 'SD',
            'follow_up_status' => 'HOME_VISIT',
        ]);
    }

    public function test_operator_can_record_smp_dropout_and_sync_active_school_status(): void
    {
        $this->activate('operator_desa', 'village');

        $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
        $hamlet = Hamlet::query()->where('village_id', $village->id)->firstOrFail();
        $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->firstOrFail();

        $teen = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101129902',
            'family_card_number' => '7312020101900000',
            'full_name' => 'Andi Putus SMP',
            'gender' => 'MALE',
            'birth_place' => 'Soppeng',
            'birth_date' => today()->subYears(14)->subMonths(2)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Belum/Tidak Bekerja',
            'education' => 'ELEMENTARY',
            'current_address' => $hamlet->name,
            'village_id' => $village->id,
            'hamlet_id' => $hamlet->id,
            'neighborhood_unit_id' => $rt->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Bapak Andi',
            'mother_name' => 'Ibu Andi',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_records'])
            ->call('openCreate', $teen->id)
            ->set('form.category', 'DROPPED_OUT')
            ->set('form.education_level', 'SMP')
            ->set('form.last_grade', 'Kelas 2 SMP / Kelas 8 (Tidak Tamat)')
            ->set('form.last_school_name', 'SMPN 1 Liliraja')
            ->set('form.dropout_year', '2025')
            ->set('form.reason', 'WORKING')
            ->set('form.follow_up_status', 'REFERRED_PKBM')
            ->set('form.follow_up_plan', 'PKBM_PAKET_B')
            ->call('save')
            ->assertSee('Andi Putus SMP')
            ->assertSee('Kelas 2 SMP / Kelas 8 (Tidak Tamat)');

        $record = OutOfSchoolChild::query()->where('resident_id', $teen->id)->firstOrFail();

        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_followups'])
            ->call('openFollowUpModal', $record->uid)
            ->set('followUpForm.mark_active_school', true)
            ->set('followUpForm.resident_education_target', 'JUNIOR_HIGH')
            ->set('followUpForm.follow_up_notes', 'Kembali aktif belajar dan lulus kesetaraan.')
            ->call('saveFollowUp');

        $this->assertSame('ACTIVE_SCHOOL', $record->fresh()->category);
        $this->assertSame('RESOLVED', $record->fresh()->follow_up_status);
        $this->assertSame('JUNIOR_HIGH', $teen->fresh()->education);
        $this->assertSame('SEDANG_SEKOLAH', $teen->fresh()->education_status);
    }

    public function test_promoting_education_level_in_ats_automatically_updates_resident_population_data(): void
    {
        $this->activate('operator_desa', 'village');

        $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
        $hamlet = Hamlet::query()->where('village_id', $village->id)->firstOrFail();
        $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->firstOrFail();

        $student = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101119988',
            'family_card_number' => '7312020101900000',
            'full_name' => 'Aisyah Naik Tingkat',
            'gender' => 'FEMALE',
            'birth_place' => 'Mamuju Tengah',
            'birth_date' => today()->subYears(13)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Pelajar/Mahasiswa',
            'education' => 'ELEMENTARY',
            'education_status' => 'SEDANG_SEKOLAH',
            'school_name' => 'SD Negeri 1 Topoyo',
            'current_address' => $hamlet->name,
            'village_id' => $village->id,
            'hamlet_id' => $hamlet->id,
            'neighborhood_unit_id' => $rt->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        // 1. Naik tingkat dari SD ke SMP (Aktif Bersekolah) melalui form ATS — sinkron otomatis tanpa centang manual
        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_records'])
            ->call('openCreate', $student->id)
            ->assertSet('form.sync_resident_education', true)
            ->set('form.category', 'ACTIVE_SCHOOL')
            ->set('form.education_level', 'SMP')
            ->assertSet('form.resident_education_target', 'JUNIOR_HIGH')
            ->set('form.last_school_name', 'SMP Negeri 1 Topoyo')
            ->call('save')
            ->assertSet('formOpen', false);

        $student->refresh();
        $this->assertSame('JUNIOR_HIGH', $student->education);
        $this->assertSame('SEDANG_SEKOLAH', $student->education_status);
        $this->assertSame('SMP Negeri 1 Topoyo', $student->school_name);

        // 2. Naik tingkat lagi dari SMP ke SMA/SMK melalui modal Tindak Lanjut
        $record = OutOfSchoolChild::query()->where('resident_id', $student->id)->firstOrFail();

        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_followups'])
            ->call('openFollowUpModal', $record->uid)
            ->set('followUpForm.education_level', 'SMA_SMK')
            ->set('followUpForm.mark_active_school', true)
            ->assertSet('followUpForm.resident_education_target', 'SENIOR_HIGH')
            ->set('followUpForm.target_institution_name', 'SMA Negeri 1 Topoyo')
            ->call('saveFollowUp')
            ->assertSet('followUpModalOpen', false);

        $student->refresh();
        $record->refresh();
        $this->assertSame('SMA_SMK', $record->education_level);
        $this->assertSame('SENIOR_HIGH', $student->education);
        $this->assertSame('SEDANG_SEKOLAH', $student->education_status);
        $this->assertSame('SMA Negeri 1 Topoyo', $student->school_name);
    }

    public function test_sub_tabs_switch_correctly_in_ats_workspace(): void
    {
        $this->activate('operator_desa', 'village');

        Livewire::test(OutOfSchoolChildren::class)
            ->assertSet('section', 'ats_dashboard')
            ->assertSee('Ringkasan & Deteksi Radar')
            ->call('switchSection', 'ats_records')
            ->assertSet('section', 'ats_records')
            ->assertSee('Data Anak Tidak Sekolah')
            ->call('switchSection', 'ats_schooling')
            ->assertSet('section', 'ats_schooling')
            ->assertSee('Data Anak Usia Sekolah & Bersekolah')
            ->call('switchSection', 'ats_followups')
            ->assertSet('section', 'ats_followups')
            ->assertSee('Tindak Lanjut & Rekapitulasi');
    }

    public function test_school_children_tab_displays_school_age_residents_and_supports_filtering_and_detail(): void
    {
        $this->activate('operator_desa', 'village');

        $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();
        $hamlet = Hamlet::query()->where('village_id', $village->id)->firstOrFail();
        $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->firstOrFail();

        $student = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101119999',
            'family_card_number' => '7312020101900000',
            'full_name' => 'Fadhil Anak Bersekolah',
            'gender' => 'MALE',
            'birth_place' => 'Mamuju Tengah',
            'birth_date' => today()->subYears(10)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Pelajar/Mahasiswa',
            'education' => 'ELEMENTARY',
            'school_name' => 'SD Negeri 1 Topoyo',
            'current_address' => $hamlet->name,
            'village_id' => $village->id,
            'hamlet_id' => $hamlet->id,
            'neighborhood_unit_id' => $rt->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'father_name' => 'Bapak Fadhil',
            'mother_name' => 'Ibu Fadhil',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_schooling'])
            ->assertSet('section', 'ats_schooling')
            ->assertSee('Data Anak Usia Sekolah & Bersekolah')
            ->assertSee('Fadhil Anak Bersekolah')
            ->assertSee('10 Tahun')
            ->assertSee('SD Negeri 1 Topoyo')
            ->set('search', 'Fadhil')
            ->assertSee('Fadhil Anak Bersekolah')
            ->set('search', 'NamaTidakMungkinAda123')
            ->assertDontSee('Fadhil Anak Bersekolah')
            ->assertSee('Tidak ada anak usia sekolah yang sesuai filter')
            ->set('search', '')
            ->assertSee('Fadhil Anak Bersekolah')
            ->call('openDetail', null, $student->id)
            ->assertSet('detailResidentId', $student->id)
            ->assertSee('Fadhil Anak Bersekolah')
            ->call('closeDetail')
            ->assertSet('detailResidentId', null);
    }

    public function test_tiered_scope_strictly_enforces_village_district_and_regency_boundaries(): void
    {
        $operator = $this->activate('operator_desa', 'village');
        $villageA = Village::query()->findOrFail($operator->scope_id);
        $hamletA = Hamlet::query()->where('village_id', $villageA->id)->firstOrFail();
        $rtA = NeighborhoodUnit::query()->where('hamlet_id', $hamletA->id)->firstOrFail();

        // 1. Anak di Desa Operator (Desa A)
        $childA = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101111111',
            'family_card_number' => '7312020101900001',
            'full_name' => 'Anak Desa Topoyo Asli',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => today()->subYears(11)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Pelajar/Mahasiswa',
            'education' => 'ELEMENTARY',
            'current_address' => $hamletA->name,
            'village_id' => $villageA->id,
            'hamlet_id' => $hamletA->id,
            'neighborhood_unit_id' => $rtA->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        // 2. Anak di Desa Lain tapi Masih 1 Kecamatan (Desa B)
        $villageB = Village::query()
            ->where('district_id', $villageA->district_id)
            ->where('id', '!=', $villageA->id)
            ->first();

        if (! $villageB) {
            $villageB = Village::query()->create([
                'district_id' => $villageA->district_id,
                'code' => '73.12.02.2099',
                'name' => 'Desa Tetangga Sekecamatan',
                'is_active' => true,
            ]);
        }

        $childB = Resident::query()->create([
            'uid' => (string) Str::ulid(),
            'nik' => '7312020101222222',
            'family_card_number' => '7312020101900002',
            'full_name' => 'Anak Desa B Sekecamatan',
            'gender' => 'FEMALE',
            'birth_place' => 'Mamuju Tengah',
            'birth_date' => today()->subYears(12)->format('Y-m-d'),
            'religion' => 'ISLAM',
            'citizenship' => 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'occupation' => 'Pelajar/Mahasiswa',
            'education' => 'ELEMENTARY',
            'current_address' => 'Dusun Desa B',
            'village_id' => $villageB->id,
            'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'source_type' => 'MANUAL',
        ]);

        // 3. Anak di Kecamatan Lain tapi Masih 1 Kabupaten (Desa C)
        $villageC = Village::query()
            ->whereHas('district', fn ($d) => $d->where('regency_id', $villageA->district->regency_id)->where('id', '!=', $villageA->district_id))
            ->first();

        if ($villageC) {
            $childC = Resident::query()->create([
                'uid' => (string) Str::ulid(),
                'nik' => '7312020101333333',
                'family_card_number' => '7312020101900003',
                'full_name' => 'Anak Kecamatan Luar',
                'gender' => 'MALE',
                'birth_place' => 'Mamuju Tengah',
                'birth_date' => today()->subYears(13)->format('Y-m-d'),
                'religion' => 'ISLAM',
                'citizenship' => 'INDONESIAN_CITIZEN',
                'marital_status' => 'SINGLE',
                'family_relationship' => 'CHILD',
                'occupation' => 'Pelajar/Mahasiswa',
                'education' => 'JUNIOR_HIGH',
                'current_address' => 'Dusun Luar',
                'village_id' => $villageC->id,
                'resident_status' => 'PERMANENT',
                'life_status' => 'ALIVE',
                'verification_status' => 'VERIFIED',
                'verified_at' => now(),
                'source_type' => 'MANUAL',
            ]);
        }

        // UJI TINGKAT 1: Operator Desa (Hanya boleh melihat Desa Topoyo)
        $this->activate('operator_desa', 'village');
        Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_schooling'])
            ->assertSee('Anak Desa Topoyo Asli')
            ->assertDontSee('Anak Desa B Sekecamatan')
            ->assertViewHas('isMultiVillage', false);

        // UJI TINGKAT 2: Admin Kecamatan (Melihat Desa A dan Desa B, TIDAK boleh melihat Desa C di luar kecamatan)
        $districtAdmin = User::query()->where('username', 'admin_kecamatan')->first();
        if ($districtAdmin) {
            $districtAdmin->update(['scope_id' => $villageA->district_id]);
            $this->activate('admin_kecamatan', 'district');

            Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_schooling'])
                ->assertSee('Anak Desa Topoyo Asli')
                ->assertSee('Anak Desa B Sekecamatan')
                ->assertDontSee('Anak Kecamatan Luar')
                ->assertViewHas('isMultiVillage', true)
                ->set('villageFilter', (string) $villageA->id)
                ->assertSee('Anak Desa Topoyo Asli')
                ->assertDontSee('Anak Desa B Sekecamatan');
        }

        // UJI TINGKAT 3: Admin Kabupaten (Melihat seluruh desa di kabupaten)
        $regencyAdmin = User::query()->where('username', 'admin_kabupaten')->first();
        if ($regencyAdmin) {
            $regencyAdmin->update(['scope_id' => $villageA->district->regency_id]);
            $this->activate('admin_kabupaten', 'regency');

            $kabTest = Livewire::test(OutOfSchoolChildren::class, ['section' => 'ats_schooling'])
                ->assertSee('Anak Desa Topoyo Asli')
                ->assertSee('Anak Desa B Sekecamatan')
                ->assertViewHas('isMultiVillage', true);

            if (isset($childC)) {
                $kabTest->assertSee('Anak Kecamatan Luar');
            }
        }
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
