<?php

namespace Tests\Feature;

use App\Livewire\BirthRegistrations;
use App\Livewire\Dashboard;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BirthRegistrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_birth_registration_is_a_population_submodule_with_lazy_family_card_search(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_name' => $operator->name]);

        $this->assertTrue(Schema::hasTable('birth_registrations'));

        Livewire::test(Dashboard::class)
            ->assertSee('Kelahiran')
            ->call('showPage', 'population_births')
            ->assertSet('activePage', 'population_births')
            ->assertSee('Buat Pengajuan');

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->assertDontSee($card->number)
            ->set('familyCardSearch', substr($card->number, 0, 6))
            ->assertSee($card->number)
            ->call('selectFamilyCard', $card->id)
            ->assertSet('birthForm.family_card_id', (string) $card->id);
    }

    public function test_operator_can_submit_without_child_nik_and_reviewer_can_issue_the_letter(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $head = User::query()->where('username', 'kepala_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $mother = $this->createMother($card);
        $this->actingAs($operator);

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->set('familyCardSearch', substr($card->number, 0, 6))
            ->call('selectFamilyCard', $card->id)
            ->set('birthForm.mother_resident_id', $mother->id)
            ->set('birthForm.father_resident_id', $card->head_resident_id)
            ->set('birthForm.child_name', 'Bayi Katangka')
            ->set('birthForm.gender', 'FEMALE')
            ->set('birthForm.birth_place', 'Gowa')
            ->set('birthForm.birth_date', '2026-07-16')
            ->set('birthForm.birth_time', '08:30')
            ->set('birthForm.birth_order', 1)
            ->set('birthForm.weight_grams', 3200)
            ->set('birthForm.length_cm', 49.5)
            ->set('birthForm.birth_attendant', 'Bidan Desa')
            ->set('birthForm.birth_facility', 'Puskesmas Katangka')
            ->set('birthForm.reporter_name', 'Warga Desa')
            ->set('birthForm.reporter_relationship', 'FATHER')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Bayi Katangka')
            ->assertSee('Menunggu');

        $registration = BirthRegistration::query()->where('child_name', 'Bayi Katangka')->firstOrFail();
        $this->assertSame('PENDING', $registration->status);
        $this->assertNull($registration->child_nik);

        $this->actingAs($reviewer);
        Livewire::test(BirthRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('NIK, Akta Kelahiran, dan Data Penduduk tidak dibuat otomatis')
            ->set('approvalReason', 'Memerlukan penetapan Kepala Desa karena dokumen pendukung perlu pengesahan.')
            ->call('verifyAndForward')
            ->assertHasNoErrors()
            ->assertSee('Menunggu Tanda Tangan');

        $registration->refresh();
        $this->assertSame('VERIFIED', $registration->status);
        $this->assertSame($reviewer->id, $registration->verified_by);
        $this->get(route('birth-registrations.print', $registration->uid))->assertNotFound();

        $this->actingAs($head);
        Livewire::test(BirthRegistrations::class)
            ->call('openReview', $registration->uid)
            ->assertSee('Verifikasi selesai:')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertSee('Siap dicetak');

        $registration->refresh();
        $this->assertSame('APPROVED', $registration->status);
        $this->assertSame($head->id, $registration->approved_by);
        $this->assertNull($registration->child_resident_id);
        $this->assertDatabaseMissing('residents', ['full_name' => 'Bayi Katangka']);

        $this->assertPdfResponse(
            $this->get(route('birth-registrations.print', $registration->uid)),
            "surat-keterangan-kelahiran-{$registration->uid}.pdf",
        );
    }

    public function test_operator_can_submit_with_manual_mother_when_family_card_has_no_female_member(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $this->assertFalse($card->members()->where('gender', 'FEMALE')->exists());
        $this->actingAs($operator);

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->set('familyCardSearch', substr($card->number, 0, 6))
            ->call('selectFamilyCard', $card->id)
            ->set('birthForm.mother_name', 'Ibu Di Luar KK')
            ->set('birthForm.mother_nik', '7306010202920009')
            ->set('birthForm.child_name', 'Bayi Pengajuan Manual')
            ->set('birthForm.gender', 'MALE')
            ->set('birthForm.birth_place', 'Gowa')
            ->set('birthForm.birth_date', '2026-07-16')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Bayi Pengajuan Manual');

        $this->assertDatabaseHas('birth_registrations', [
            'family_card_id' => $card->id,
            'mother_resident_id' => null,
            'mother_name' => 'Ibu Di Luar KK',
            'mother_nik' => '7306010202920009',
            'child_name' => 'Bayi Pengajuan Manual',
            'status' => 'PENDING',
        ]);
    }

    public function test_rejected_birth_can_be_corrected_and_resubmitted(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $reviewer = User::query()->where('username', 'kasi_pemerintahan')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $mother = $this->createMother($card);
        $registration = BirthRegistration::query()->create([
            'registration_number' => 'KLH-20260716-TEST01', 'family_card_id' => $card->id,
            'mother_resident_id' => $mother->id, 'father_resident_id' => $card->head_resident_id,
            'child_nik' => '7306011607260002', 'child_name' => 'Nama Belum Tepat', 'gender' => 'MALE',
            'birth_place' => 'Gowa', 'birth_date' => '2026-07-16', 'birth_order' => 2,
            'birth_type' => 'SINGLE', 'religion' => 'ISLAM', 'reporter_name' => 'Warga Desa',
            'reporter_relationship' => 'FATHER', 'status' => 'PENDING', 'submitted_by' => $operator->id,
        ]);

        $this->actingAs($reviewer);
        Livewire::test(BirthRegistrations::class)
            ->call('openReview', $registration->uid)
            ->set('reviewNote', 'Nama bayi tidak sesuai dokumen pendukung.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertSame('REJECTED', $registration->fresh()->status);
        $this->actingAs($operator);
        Livewire::test(BirthRegistrations::class)
            ->call('openEdit', $registration->uid)
            ->assertSet('birthForm.child_name', 'Nama Belum Tepat')
            ->set('birthForm.child_name', 'Nama Bayi Benar')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('birth_registrations', [
            'id' => $registration->id, 'child_name' => 'Nama Bayi Benar', 'status' => 'PENDING',
        ]);
    }

    public function test_birth_reporter_is_selected_from_residents_and_auto_fills_identity(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $card = FamilyCard::query()->firstOrFail();
        $mother = $this->createMother($card);
        $reporter = Resident::query()->whereKeyNot($mother->id)->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(BirthRegistrations::class)
            ->call('openCreate')
            ->set('familyCardSearch', substr($card->number, 0, 6))
            ->call('selectFamilyCard', $card->id)
            ->set('birthForm.mother_resident_id', $mother->id)
            ->set('birthForm.child_name', 'Bayi Sejahtera')
            ->set('birthForm.gender', 'MALE')
            ->set('birthForm.birth_place', 'Topoyo')
            ->set('birthForm.birth_date', '2026-07-16')
            ->set('reporterSearch', substr($reporter->nik, 0, 6))
            ->assertSee($reporter->full_name)
            ->call('selectReporter', $reporter->id)
            ->assertSet('birthForm.reporter_resident_id', (string) $reporter->id)
            ->assertSet('birthForm.reporter_name', $reporter->full_name)
            ->assertSet('birthForm.reporter_nik', $reporter->nik)
            ->assertSet('birthForm.reporter_source', 'RESIDENT')
            ->set('birthForm.reporter_relationship', 'FAMILY')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('birth_registrations', [
            'child_name' => 'Bayi Sejahtera',
            'reporter_resident_id' => $reporter->id,
            'reporter_name' => $reporter->full_name,
            'reporter_nik' => $reporter->nik,
            'reporter_source' => 'RESIDENT',
        ]);
    }

    private function createMother(FamilyCard $card): Resident
    {
        return Resident::query()->create([
            'nik' => '7306010202920002', 'family_card_number' => $card->number, 'full_name' => 'Ibu Bayi',
            'gender' => 'FEMALE', 'birth_place' => 'Gowa', 'birth_date' => '1992-02-02',
            'religion' => 'ISLAM', 'citizenship' => 'INDONESIAN_CITIZEN', 'marital_status' => 'MARRIED',
            'marriage_registration_status' => 'REGISTERED', 'family_relationship' => 'WIFE',
            'occupation' => 'Ibu Rumah Tangga', 'education' => 'SENIOR_HIGH', 'current_address' => $card->address,
            'village_id' => $card->village_id, 'hamlet_id' => $card->hamlet_id,
            'neighborhood_unit_id' => $card->neighborhood_unit_id, 'resident_status' => 'PERMANENT',
            'life_status' => 'ALIVE', 'verification_status' => 'VERIFIED', 'verified_at' => now(),
        ]);
    }
}
