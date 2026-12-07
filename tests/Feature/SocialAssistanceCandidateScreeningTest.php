<?php

namespace Tests\Feature;

use App\Actions\ManageSocialAssistanceProgram;
use App\Livewire\SocialAssistanceWorkspace;
use App\Models\FamilyCard;
use App\Models\FamilyDecileRecord;
use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SocialAssistanceCandidateScreeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_program_can_be_created_with_eligibility_criteria(): void
    {
        $operator = $this->activate('operator_desa');

        $action = app(ManageSocialAssistanceProgram::class);
        $program = $action->save($operator, [
            'village_id' => $operator->scope_id,
            'code' => 'BLT-LANSIA-2026',
            'name' => 'Bantuan Lansia Kurang Mampu',
            'category' => 'BLT_DD',
            'source_level' => 'VILLAGE',
            'source_name' => 'Dana Desa 2026',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'Bulan',
            'default_benefit_value' => 300000,
            'recipient_quota' => 50,
            'period_label' => 'Tahun 2026',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'application_opens_at' => '2026-01-01',
            'application_closes_at' => '2026-12-31',
            'requires_musdes' => false,
            'status' => 'OPEN',
            'target_recipient_type' => 'FAMILY',
            'criteria_family_head_only' => true,
            'criteria_min_age' => 60,
            'criteria_max_age' => 90,
            'criteria_max_income' => 1500000,
            'criteria_max_decile' => 3,
            'criteria_gender' => null,
            'criteria_disability_only' => false,
            'eligibility_notes' => 'Khusus lansia miskin',
        ]);

        $this->assertDatabaseHas('social_assistance_programs', [
            'id' => $program->id,
            'code' => 'BLT-LANSIA-2026',
            'target_recipient_type' => 'FAMILY',
            'criteria_family_head_only' => 1,
            'criteria_min_age' => 60,
            'criteria_max_age' => 90,
            'criteria_max_income' => 1500000,
            'criteria_max_decile' => 3,
        ]);
    }

    public function test_automated_screening_filters_and_enrolls_candidates(): void
    {
        $operator = $this->activate('operator_desa');
        $villageId = $operator->scope_id;

        // Create a targeted program for poor elderly family heads
        $program = SocialAssistanceProgram::create([
            'village_id' => $villageId,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
            'code' => 'BLT-LANSIA-TOP',
            'name' => 'BLT Lansia Miskin',
            'category' => 'BLT_DD',
            'source_level' => 'VILLAGE',
            'source_name' => 'APBDes',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'Bulan',
            'default_benefit_value' => 300000,
            'recipient_quota' => 10,
            'period_label' => '2026',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'application_opens_at' => '2026-01-01',
            'application_closes_at' => '2026-12-31',
            'requires_musdes' => false,
            'status' => 'OPEN',
            'target_recipient_type' => 'FAMILY',
            'criteria_family_head_only' => true,
            'criteria_min_age' => 60,
            'criteria_max_age' => 90,
            'criteria_max_income' => 1000000,
            'criteria_max_decile' => 3,
        ]);

        // Create Family A: Qualifies (Head age 65, income 500k, decile 1)
        $cardA = FamilyCard::create([
            'village_id' => $villageId,
            'number' => '7604010101260001',
            'address' => 'Jl. Mawar No. 1',
            'status' => 'ACTIVE',
        ]);
        $headA = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $cardA->id,
            'family_card_number' => $cardA->number,
            'nik' => '7604010101610001',
            'full_name' => 'Kakek Ahmad (Lolos)',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(65)->format('Y-m-d'),
            'family_relationship' => 'HEAD',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'current_address' => 'Jl. Mawar No. 1',
            'monthly_income' => 500000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);
        $cardA->update(['head_resident_id' => $headA->id]);
        $decileEvidence = [
            'value_type' => 'DECILE',
            'source_type' => 'P3KE',
            'source_name' => 'Kemenko PMK',
            'source_period' => '2026',
            'reference_number' => 'REF-001',
            'source_date' => today(),
            'recorded_by' => $operator->id,
            'status' => 'VERIFIED',
            'evidence_path' => 'decile/evidence.pdf',
            'evidence_original_name' => 'evidence.pdf',
            'evidence_mime' => 'application/pdf',
            'evidence_size' => 1024,
            'evidence_checksum' => str_repeat('a', 64),
        ];

        FamilyDecileRecord::create(array_merge($decileEvidence, [
            'family_card_id' => $cardA->id,
            'decile' => 1,
        ]));

        // Create Family B: Disqualified because head is too young (Head age 40)
        $cardB = FamilyCard::create([
            'village_id' => $villageId,
            'number' => '7604010101260002',
            'address' => 'Jl. Melati No. 2',
            'status' => 'ACTIVE',
        ]);
        $headB = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $cardB->id,
            'family_card_number' => $cardB->number,
            'nik' => '7604010101860002',
            'full_name' => 'Bapak Budi (Terlalu Muda)',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(40)->format('Y-m-d'),
            'family_relationship' => 'HEAD',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'current_address' => 'Jl. Melati No. 2',
            'monthly_income' => 600000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);
        $cardB->update(['head_resident_id' => $headB->id]);
        FamilyDecileRecord::create(array_merge($decileEvidence, [
            'family_card_id' => $cardB->id,
            'decile' => 2,
        ]));

        // Create Family C: Disqualified because income is too high (Head age 70, income 3M)
        $cardC = FamilyCard::create([
            'village_id' => $villageId,
            'number' => '7604010101260003',
            'address' => 'Jl. Kenanga No. 3',
            'status' => 'ACTIVE',
        ]);
        $headC = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $cardC->id,
            'family_card_number' => $cardC->number,
            'nik' => '7604010101560003',
            'full_name' => 'Kakek Cipto (Mampu)',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(70)->format('Y-m-d'),
            'family_relationship' => 'HEAD',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'current_address' => 'Jl. Kenanga No. 3',
            'monthly_income' => 3000000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);
        $cardC->update(['head_resident_id' => $headC->id]);
        FamilyDecileRecord::create(array_merge($decileEvidence, [
            'family_card_id' => $cardC->id,
            'decile' => 1,
        ]));

        // Run Livewire component test
        $candidateKeyA = 'F:' . $cardA->id;

        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->assertOk()
            ->call('openCandidateScreening', $program->uid)
            ->assertSet('screeningOpen', true)
            ->assertSet('screeningProgramUid', $program->uid)
            ->assertSee('Kakek Ahmad (Lolos)')
            ->assertDontSee('Bapak Budi (Terlalu Muda)')
            ->assertDontSee('Kakek Cipto (Mampu)')
            // Select candidate A
            ->call('toggleCandidateSelection', $candidateKeyA)
            ->assertSet('selectedCandidateKeys', [$candidateKeyA])
            // Enroll selected
            ->call('enrollSelectedCandidates')
            ->assertSet('screeningOpen', false)
            ->assertHasNoErrors();

        // Verify draft application was created
        $this->assertDatabaseHas('social_assistance_applications', [
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $cardA->id,
            'recipient_type' => 'FAMILY',
            'status' => 'DRAFT',
            'source' => 'VILLAGE_DATA',
        ]);

        // If we open screening again for the same program, candidate A should no longer appear (anti-duplication)
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('openCandidateScreening', $program->uid)
            ->assertDontSee('Kakek Ahmad (Lolos)');
    }

    public function test_screening_supports_sorting_and_individual_target(): void
    {
        $operator = $this->activate('operator_desa');
        $villageId = $operator->scope_id;

        // Create Individual targeted program (Disability & Low Income)
        $program = SocialAssistanceProgram::create([
            'village_id' => $villageId,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
            'code' => 'BANSOS-DISABILITAS-2026',
            'name' => 'Bansos Asistensi Disabilitas',
            'category' => 'SPECIAL',
            'source_level' => 'VILLAGE',
            'source_name' => 'APBDes',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'Bulan',
            'default_benefit_value' => 400000,
            'recipient_quota' => 20,
            'period_label' => '2026',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'application_opens_at' => '2026-01-01',
            'application_closes_at' => '2026-12-31',
            'requires_musdes' => false,
            'status' => 'OPEN',
            'target_recipient_type' => 'INDIVIDUAL',
            'criteria_family_head_only' => false,
            'criteria_disability_only' => true,
            'criteria_max_income' => 2000000,
        ]);

        $card = FamilyCard::create([
            'village_id' => $villageId,
            'number' => '7604010101269999',
            'address' => 'Jl. Anggrek No. 10',
            'status' => 'ACTIVE',
        ]);

        // Candidate 1: Disability, income 200k, age 30
        $res1 = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $card->id,
            'family_card_number' => $card->number,
            'nik' => '7604010101960001',
            'full_name' => 'Rahmat Disabilitas Termiskin',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(30)->format('Y-m-d'),
            'family_relationship' => 'CHILD',
            'religion' => 'ISLAM',
            'marital_status' => 'SINGLE',
            'current_address' => 'Jl. Anggrek No. 10',
            'has_disability' => true,
            'disability_description' => 'Fisik',
            'monthly_income' => 200000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        // Candidate 2: Disability, income 1.5M, age 50
        $res2 = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $card->id,
            'family_card_number' => $card->number,
            'nik' => '7604010101760002',
            'full_name' => 'Siti Disabilitas Sedang',
            'gender' => 'FEMALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(50)->format('Y-m-d'),
            'family_relationship' => 'SPOUSE',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'current_address' => 'Jl. Anggrek No. 10',
            'has_disability' => true,
            'disability_description' => 'Penglihatan',
            'monthly_income' => 1500000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        // Candidate 3: No disability (disqualified)
        $res3 = Resident::create([
            'village_id' => $villageId,
            'family_card_id' => $card->id,
            'family_card_number' => $card->number,
            'nik' => '7604010101860003',
            'full_name' => 'Joni Tanpa Disabilitas',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => now()->subYears(40)->format('Y-m-d'),
            'family_relationship' => 'HEAD',
            'religion' => 'ISLAM',
            'marital_status' => 'MARRIED',
            'current_address' => 'Jl. Anggrek No. 10',
            'has_disability' => false,
            'disability_description' => null,
            'monthly_income' => 500000,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
        ]);

        $test = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('openCandidateScreening', (string) $program->uid);

        $test->assertSee('Rahmat Disabilitas Termiskin')
            ->assertSee('Siti Disabilitas Sedang')
            ->assertDontSee('Joni Tanpa Disabilitas');

        // Test sorting: default income_asc -> Rahmat (200k) should be before Siti (1.5M)
        $candidates = $test->instance()->getScreenedCandidates();
        $this->assertEquals('R:'.$res1->id, $candidates->first()['key']);

        // Change sort to income_desc
        $test->set('screeningFilters.sort_by', 'income_desc');
        $candidatesDesc = $test->instance()->getScreenedCandidates();
        $this->assertEquals('R:'.$res2->id, $candidatesDesc->first()['key']);

        // Select all candidates and enroll
        $test->call('toggleSelectAllCandidates')
            ->assertSet('selectedCandidateKeys', ['R:'.$res2->id, 'R:'.$res1->id])
            ->call('enrollSelectedCandidates')
            ->assertSet('screeningOpen', false);

        $this->assertDatabaseHas('social_assistance_applications', [
            'social_assistance_program_id' => $program->id,
            'resident_id' => $res1->id,
            'recipient_type' => 'INDIVIDUAL',
            'status' => 'DRAFT',
        ]);
        $this->assertDatabaseHas('social_assistance_applications', [
            'social_assistance_program_id' => $program->id,
            'resident_id' => $res2->id,
            'recipient_type' => 'INDIVIDUAL',
            'status' => 'DRAFT',
        ]);
    }
}
