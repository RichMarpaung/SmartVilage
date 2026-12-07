<?php

namespace Tests\Feature;

use App\Livewire\CitizenSocialAssistance;
use App\Livewire\Dashboard;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CitizenSocialAssistanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    public function test_citizen_can_view_social_assistance_menu_and_page(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        $village = Village::query()->firstOrFail();

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();

        // Buat program bansos dan pengajuan untuk keluarga warga
        $program = SocialAssistanceProgram::query()->create([
            'village_id' => $village->id,
            'code' => 'BLT-DD-2026',
            'name' => 'Bantuan Langsung Tunai Dana Desa',
            'category' => 'BLT_DANA_DESA',
            'source_level' => 'VILLAGE',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'MONTHLY',
            'default_benefit_value' => 300000,
            'recipient_quota' => 50,
            'period_label' => 'Tahun 2026',
            'starts_at' => now()->startOfYear()->toDateString(),
            'ends_at' => now()->endOfYear()->toDateString(),
            'application_opens_at' => now()->startOfYear()->toDateString(),
            'application_closes_at' => now()->endOfYear()->toDateString(),
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
        ]);

        $familyCard = $citizen->resident->familyCard;

        $application = SocialAssistanceApplication::query()->create([
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $familyCard->id,
            'recipient_type' => 'FAMILY',
            'recipient_key' => 'FAMILY:'.$familyCard->id,
            'active_recipient_key' => 'FAMILY:'.$familyCard->id,
            'source' => 'VILLAGE_PROPOSAL',
            'requested_value' => 300000,
            'approved_value' => 300000,
            'status' => 'APPROVED',
            'decided_at' => now(),
            'created_by' => $operator->id,
        ]);

        SocialAssistanceDistribution::query()->create([
            'social_assistance_application_id' => $application->id,
            'sequence_number' => 1,
            'scheduled_for' => now()->toDateString(),
            'distributed_at' => now()->toDateString(),
            'value' => 300000,
            'method' => 'CASH',
            'location' => 'Kantor Desa',
            'received_by_resident_id' => $citizen->resident_id,
            'receipt_number' => 'REC-BLT-001',
            'evidence_disk' => 'local',
            'evidence_path' => 'evidence/test.jpg',
            'evidence_original_name' => 'test.jpg',
            'evidence_mime' => 'image/jpeg',
            'evidence_size' => 1024,
            'evidence_checksum' => 'fake-checksum',
            'distributed_by' => $operator->id,
        ]);

        // Cek dashboard warga memiliki tombol Bantuan Sosial
        Livewire::test(Dashboard::class)
            ->assertSet('activePage', 'dashboard')
            ->assertSee('Bantuan Sosial')
            ->call('showPage', 'citizen_bansos')
            ->assertSet('activePage', 'citizen_bansos')
            ->assertSee('Bantuan Langsung Tunai Dana Desa')
            ->assertSee('BLT-DD-2026');

        // Akses langsung route /warga/bantuan-sosial
        $response = $this->get('/warga/bantuan-sosial');
        $response->assertOk();
        $response->assertSee('Bantuan Sosial');
        $response->assertSee('Bantuan Langsung Tunai Dana Desa');
    }

    public function test_citizen_only_sees_family_social_assistance(): void
    {
        $citizen = $this->citizen();
        $this->loginCitizen($citizen);

        $village = Village::query()->firstOrFail();

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();

        $program = SocialAssistanceProgram::query()->create([
            'village_id' => $village->id,
            'code' => 'PKH-2026',
            'name' => 'Program Keluarga Harapan',
            'category' => 'PKH',
            'source_level' => 'NATIONAL',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'QUARTERLY',
            'default_benefit_value' => 750000,
            'recipient_quota' => 100,
            'period_label' => '2026',
            'starts_at' => now()->startOfYear()->toDateString(),
            'ends_at' => now()->endOfYear()->toDateString(),
            'application_opens_at' => now()->startOfYear()->toDateString(),
            'application_closes_at' => now()->endOfYear()->toDateString(),
            'status' => 'ACTIVE',
            'created_by' => $operator->id,
        ]);

        $familyCard = $citizen->resident->familyCard;

        // Bantuan untuk keluarga warga ini
        $myApp = SocialAssistanceApplication::query()->create([
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $familyCard->id,
            'recipient_type' => 'FAMILY',
            'recipient_key' => 'FAMILY:'.$familyCard->id,
            'active_recipient_key' => 'FAMILY:'.$familyCard->id,
            'source' => 'MINISTRY_DATA',
            'requested_value' => 750000,
            'approved_value' => 750000,
            'status' => 'APPROVED',
            'created_by' => $operator->id,
        ]);

        // Bantuan untuk keluarga LAIN
        $otherFamily = FamilyCard::query()->create([
            'village_id' => $village->id,
            'number' => '7604010101999999',
            'address' => 'Dusun Seberang',
        ]);

        $otherResident = Resident::query()->create([
            'village_id' => $village->id,
            'family_card_id' => $otherFamily->id,
            'family_card_number' => $otherFamily->number,
            'nik' => '7604010101990001',
            'full_name' => 'Warga Keluarga Lain',
            'gender' => 'MALE',
            'birth_place' => 'Topoyo',
            'birth_date' => '1990-01-01',
            'religion' => 'ISLAM',
            'education' => 'SMA',
            'occupation' => 'Petani',
            'marital_status' => 'MARRIED',
            'family_role' => 'HEAD',
            'current_address' => 'Dusun Seberang, Desa Topoyo',
        ]);

        $otherApp = SocialAssistanceApplication::query()->create([
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $otherFamily->id,
            'recipient_type' => 'FAMILY',
            'recipient_key' => 'FAMILY:'.$otherFamily->id,
            'active_recipient_key' => 'FAMILY:'.$otherFamily->id,
            'source' => 'MINISTRY_DATA',
            'requested_value' => 1500000,
            'approved_value' => 1500000,
            'status' => 'APPROVED',
            'created_by' => $operator->id,
        ]);

        Livewire::test(CitizenSocialAssistance::class)
            ->assertSee('Program Keluarga Harapan')
            ->assertSee($citizen->resident->full_name)
            ->assertDontSee('Warga Keluarga Lain')
            ->call('openDetail', $myApp->uid)
            ->assertSet('detailModalOpen', true)
            ->assertSee('Informasi Program')
            ->assertSee('Riwayat Penyaluran')
            ->call('closeDetail')
            ->assertSet('detailModalOpen', false);
    }

    public function test_non_citizen_cannot_access_citizen_social_assistance(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => 'operator_desa',
            'smart_village_user_id' => $operator->id,
        ]);

        Livewire::test(CitizenSocialAssistance::class)
            ->assertForbidden();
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
