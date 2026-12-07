<?php

namespace Tests\Feature;

use App\Actions\ManageBirthRegistration;
use App\Livewire\BirthRegistrations;
use App\Livewire\CitizenPortal;
use App\Livewire\Dashboard;
use App\Livewire\DeathRegistrations;
use App\Livewire\MovementRegistrations;
use App\Livewire\OutgoingLetters;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CitizenPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    public function test_citizen_navigation_profile_and_service_pages_are_wired(): void
    {
        $citizen = $this->citizen();
        BirthRegistration::query()->create([
            'registration_number' => 'KLH-BERANDA-001',
            'family_card_id' => $citizen->resident->familyCard->id,
            'mother_resident_id' => $citizen->resident_id,
            'child_name' => 'Bayi di Beranda',
            'gender' => 'FEMALE',
            'birth_place' => 'Gowa',
            'birth_date' => now()->subDay(),
            'reporter_name' => $citizen->name,
            'reporter_relationship' => 'PARENT',
            'submitted_by' => $citizen->id,
        ]);
        $this->loginCitizen($citizen);

        Livewire::test(Dashboard::class)
            ->assertSet('activePage', 'dashboard')
            ->assertSee('Layanan Utama')
            ->assertSee('Pengajuan Terbaru')
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Bayi di Beranda')
            ->assertDontSee('Buat Pengajuan')
            ->assertSee('Pelayanan Publik')
            ->assertSee('Profil Saya')
            ->assertDontSee('Segera')
            ->call('showPage', 'citizen_services')
            ->assertSet('activePage', 'citizen_services')
            ->assertSee('Status Pengajuan Surat')
            ->assertSee('Buat Pengajuan Surat')
            ->call('showPage', 'citizen_births')
            ->assertSet('activePage', 'citizen_births')
            ->assertSee('Surat Kelahiran')
            ->call('showPage', 'citizen_deaths')
            ->assertSet('activePage', 'citizen_deaths')
            ->assertSee('Surat Kematian')
            ->call('showPage', 'citizen_movements')
            ->assertSet('activePage', 'citizen_movements')
            ->assertSee('Pindah Keluar')
            ->call('showPage', 'citizen_sktm')
            ->assertSet('activePage', 'citizen_sktm')
            ->assertSee('Surat Keterangan Tidak Mampu')
            ->call('showPage', 'citizen_domicile')
            ->assertSet('activePage', 'citizen_domicile')
            ->assertSee('Surat Keterangan Domisili')
            ->call('showPage', 'citizen_ktp_request')
            ->assertSet('activePage', 'citizen_ktp_request')
            ->assertSee('Surat Pengantar KTP-el')
            ->call('showPage', 'citizen_kk_request')
            ->assertSet('activePage', 'citizen_kk_request')
            ->assertSee('Surat Pengantar Kartu Keluarga')
            ->call('showPage', 'citizen_business')
            ->assertSet('activePage', 'citizen_business')
            ->assertSee('Surat Keterangan Usaha')
            ->call('showPage', 'citizen_heir')
            ->assertSet('activePage', 'citizen_heir')
            ->assertSee('Surat Keterangan Ahli Waris')
            ->call('showPage', 'citizen_marriage_intro')
            ->assertSet('activePage', 'citizen_marriage_intro')
            ->assertSee('Surat Pengantar Nikah')
            ->call('showPage', 'population_documents')
            ->assertSet('activePage', 'population_documents')
            ->call('showPage', 'citizen_status')
            ->assertSet('activePage', 'citizen_services')
            ->assertSee('Bayi di Beranda')
            ->call('showPage', 'citizen_help')
            ->assertSet('activePage', 'citizen_help')
            ->assertSee('Bantuan Layanan')
            ->call('showPage', 'citizen_profile')
            ->assertSet('activePage', 'citizen_profile')
            ->assertSee($citizen->resident->nik)
            ->assertSee($citizen->resident->family_card_number)
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Identitas Pribadi')
            ->assertSee('Alamat & Wilayah', false)
            ->assertSee('Dokumen Sipil')
            ->assertSee('Akun Portal');

        $this->get('/warga/pelayanan-publik')->assertOk()->assertSee('Status Pengajuan Surat');
        $this->get('/warga/services')->assertRedirect('/warga/pelayanan-publik');
        $this->get('/warga/status-pengajuan')->assertRedirect('/warga/pelayanan-publik');
    }

    public function test_citizen_can_submit_birth_for_own_family_and_print_after_approval(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->assertSet('birthForm.family_card_id', (string) $citizen->resident->familyCard->id)
            ->set('birthForm.mother_name', 'Ibu Bayi Warga')
            ->set('birthForm.mother_nik', '7306010202920009')
            ->set('birthForm.father_resident_id', (string) $citizen->resident_id)
            ->set('birthForm.child_name', 'Bayi Portal Warga')
            ->set('birthForm.gender', 'FEMALE')
            ->set('birthForm.birth_place', 'Gowa')
            ->set('birthForm.birth_date', now()->subDay()->format('Y-m-d'))
            ->set('birthForm.reporter_relationship', 'FATHER')
            ->set('birthForm.birth_certificate_number', 'TIDAK-BOLEH-DISIMPAN')
            ->call('save')
            ->assertHasNoErrors();

        $registration = BirthRegistration::query()->where('submitted_by', $citizen->id)->firstOrFail();
        $this->assertSame('PENDING', $registration->status);
        $this->assertNull($registration->birth_certificate_number);
        $this->assertSame($citizen->name, $registration->reporter_name);

        app(ManageBirthRegistration::class)->verify(User::query()->where('username', 'kasi_pemerintahan')->firstOrFail(), $registration, false);
        $this->get(route('birth-registrations.print', $registration->uid))->assertNotFound();
        app(ManageBirthRegistration::class)->approve(User::where('username', 'kepala_desa')->firstOrFail(), $registration->fresh());
        $this->assertPdfResponse($this->get(route('birth-registrations.print', $registration->uid)));

        Livewire::test(CitizenPortal::class, ['section' => 'status'])
            ->assertSee('Bayi Portal Warga')
            ->assertSee('Selesai');
    }

    public function test_citizen_can_submit_death_only_for_own_family(): void
    {
        $citizen = $this->citizen();
        $other = $citizen->resident->replicate();
        $other->uid = null;
        $other->nik = '7306010101800099';
        $other->family_card_id = null;
        $other->family_card_number = '7306010101800090';
        $other->full_name = 'Penduduk Keluarga Lain';
        $other->save();
        $this->loginCitizen($citizen);

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->set('residentSearch', substr($citizen->resident->nik, 0, 8))
            ->call('selectResident', $citizen->resident_id)
            ->set('deathForm.death_date', now()->format('Y-m-d'))
            ->set('deathForm.death_place', 'Rumah Kediaman')
            ->set('deathForm.death_cause', 'Sakit berdasarkan keterangan keluarga')
            ->set('deathForm.reporter_relationship', 'FAMILY')
            ->set('deathForm.death_certificate_number', 'TIDAK-BOLEH-DISIMPAN')
            ->call('save')
            ->assertHasNoErrors();

        $registration = DeathRegistration::query()->where('submitted_by', $citizen->id)->firstOrFail();
        $this->assertSame($citizen->resident_id, $registration->resident_id);
        $this->assertSame($citizen->resident->nik, $registration->reporter_nik);
        $this->assertNull($registration->death_certificate_number);

        Livewire::test(DeathRegistrations::class)
            ->call('openCreate')
            ->call('selectResident', $other->id)
            ->assertNotFound();
    }

    public function test_citizen_can_submit_departure_but_cannot_submit_arrival(): void
    {
        $citizen = $this->citizen();
        $destination = Village::query()->whereKeyNot($citizen->resident->village_id)->firstOrFail();
        $this->loginCitizen($citizen);

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'DEPARTURE')
            ->call('selectResident', $citizen->resident_id)
            ->set('destinationVillageSearch', $destination->name)
            ->call('selectDestinationVillage', $destination->id)
            ->set('movementForm.destination_address', 'Alamat Tujuan Nomor 10')
            ->set('movementForm.movement_reason', 'Pekerjaan')
            ->call('save')
            ->assertHasNoErrors();

        $registration = MovementRegistration::query()->where('submitted_by', $citizen->id)->firstOrFail();
        $this->assertSame('DEPARTURE', $registration->movement_type);
        $this->assertSame($citizen->resident->nik, $registration->reporter_nik);

        Livewire::test(MovementRegistrations::class)
            ->call('openCreate', 'ARRIVAL')
            ->assertForbidden();
    }

    public function test_citizen_can_create_sktm_letter_request(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKTM'])
            ->call('openCreate')
            ->assertSet('form.resident_id', $citizen->resident_id)
            ->set('form.purpose', 'Keringanan biaya pendidikan')
            ->set('form.economic_condition', 'Pendapatan keluarga belum mencukupi kebutuhan dasar')
            ->set('form.supporting_reference', 'Pengantar RT nomor 01')
            ->call('save')
            ->assertHasNoErrors();

        $letter = OutgoingLetter::query()->where('resident_id', $citizen->resident_id)->firstOrFail();
        $this->assertSame('DRAFT', $letter->status);
        $this->assertSame('SKTM', $letter->letter_type);

        Livewire::test(CitizenPortal::class, ['section' => 'status'])
            ->assertSee('SKTM')
            ->assertSee($citizen->resident->full_name);
    }

    public function test_citizen_orders_service_in_place_without_entering_surat_keluar_and_direct_route_shows_service_title(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        // 1. Pesan layanan baru (SKCK) langsung tampil sebagai halaman form penuh (tanpa modal)
        $portal = Livewire::test(CitizenPortal::class, ['section' => 'services'])
            ->call('openOrderModal', 'SKCK')
            ->assertSet('orderModalOpen', true)
            ->assertSet('orderServiceCode', 'SKCK')
            ->assertSet('orderResidentId', $citizen->resident_id)
            ->assertSee('Kembali ke Daftar Layanan')
            ->assertSee('Formulir Permohonan Surat')
            ->assertSee('Ajukan: Surat Pengantar SKCK')
            ->assertDontSee('Pilih Jenis Layanan Surat')
            ->set('orderPurpose', 'Persyaratan melamar kerja di instansi swasta')
            ->call('submitCitizenOrder')
            ->assertHasNoErrors()
            ->assertSet('orderModalOpen', false)
            ->assertSee('Surat Pengantar SKCK')
            ->assertSee('Lihat Detail');

        $letter = OutgoingLetter::query()
            ->where('created_by', $citizen->id)
            ->where('letter_type', 'SKCK')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('IN_PRECHECK', $letter->status);

        // 2. Detail pengajuan terbuka in-place tanpa keluar ke halaman Surat Keluar
        $portal->call('openSubmissionDetail', $letter->uid)
            ->assertSet('detailModalOpen', true)
            ->assertSee('Surat Pengantar SKCK')
            ->assertSee('Persyaratan melamar kerja di instansi swasta')
            ->call('closeSubmissionDetail')
            ->assertSet('detailModalOpen', false);

        // 3. Akses langsung route /warga/surat-skck tidak lagi menampilkan "Administrasi Desa / Surat Keluar"
        Livewire::test(OutgoingLetters::class, ['serviceType' => 'SKCK'])
            ->assertSee('Pelayanan Publik')
            ->assertSee('Surat Pengantar SKCK')
            ->assertDontSee('Administrasi Desa')
            ->assertDontSee('Belum ada surat keluar');

        // 4. Pengajuan yang belum disetujui TIDAK masuk ke buku Surat Keluar Desa
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
            'smart_village_user_name' => $operator->name,
        ]);

        Livewire::test(OutgoingLetters::class, ['serviceType' => 'GENERAL'])
            ->assertDontSee('Persyaratan melamar kerja di instansi swasta');
    }

    public function test_civil_service_links_from_catalog_open_input_form_immediately_for_citizens(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        // Katalog menampilkan tautan ?create=1 untuk Surat Kelahiran, Kematian, Pindah
        Livewire::test(CitizenPortal::class, ['section' => 'services'])
            ->assertSee('/warga/surat-kelahiran?create=1', false)
            ->assertSee('/warga/surat-kematian?create=1', false)
            ->assertSee('/warga/surat-pindah?create=1', false);

        // Mengakses ?create=1 langsung membuka halaman form penuh (tanpa modal & tanpa tabel daftar)
        Livewire::withQueryParams(['create' => '1'])
            ->test(BirthRegistrations::class)
            ->assertSet('formOpen', true)
            ->assertSet('openedFromCatalog', true)
            ->assertSee('Kembali ke Pelayanan Publik')
            ->assertSee('Surat Keterangan Kelahiran')
            ->assertDontSee('Total Pengajuan')
            ->call('closeForm')
            ->assertRedirect(\App\Support\PortalPages::url('citizen_services'));

        Livewire::withQueryParams(['create' => '1'])
            ->test(DeathRegistrations::class)
            ->assertSet('formOpen', true)
            ->assertSet('openedFromCatalog', true)
            ->assertSee('Kembali ke Pelayanan Publik')
            ->assertSee('Surat Keterangan Kematian')
            ->assertDontSee('Total Pengajuan')
            ->call('closeForm')
            ->assertRedirect(\App\Support\PortalPages::url('citizen_services'));

        Livewire::withQueryParams(['create' => '1'])
            ->test(MovementRegistrations::class)
            ->assertSet('formOpen', true)
            ->assertSet('openedFromCatalog', true)
            ->assertSee('Kembali ke Pelayanan Publik')
            ->assertSee('Pengajuan Surat Keterangan Pindah')
            ->assertDontSee('Total Pengajuan')
            ->call('closeForm')
            ->assertRedirect(\App\Support\PortalPages::url('citizen_services'));
    }

    private function citizen(): User
    {
        return User::query()->where('username', 'masyarakat')->with('resident.familyCard')->firstOrFail();
    }

    private function loginCitizen(User $citizen): void
    {
        $this->actingAs($citizen);
        session([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
            'smart_village_user_email' => $citizen->email,
        ]);
    }
}
