<?php

namespace Tests\Feature;

use App\Livewire\BirthRegistrations;
use App\Livewire\Dashboard;
use App\Livewire\MovementRegistrations;
use App\Livewire\PublicServices;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_service_operator_has_unified_public_service_navigation_and_inbox(): void
    {
        $operator = $this->activate('operator_pelayanan');
        $this->createApplications($operator);

        Livewire::test(Dashboard::class)
            ->assertSee('Pelayanan Publik')
            ->assertSee('Dashboard Pelayanan')
            ->assertSee('Permohonan')
            ->assertDontSee("showPage('public_service_verification')", false)
            ->assertDontSee("showPage('public_service_approval')", false)
            ->call('showPage', 'public_service_dashboard')
            ->assertSet('activePage', 'public_service_dashboard')
            ->assertSee('Daftar Layanan Aktif')
            ->assertSee('Surat Kelahiran')
            ->assertSee('Surat Kematian')
            ->assertSee('Pindah Datang/Keluar')
            ->assertSee('Bayi Pelayanan')
            ->assertSee('Warga Meninggal')
            ->assertSee('Warga Pindah');

        Livewire::test(PublicServices::class, ['section' => 'public_service_applications'])
            ->set('statusFilter', 'PENDING')
            ->assertSee('Bayi Pelayanan')
            ->assertDontSee('Warga Meninggal')
            ->assertDontSee('Warga Pindah');

        Livewire::test(BirthRegistrations::class)
            ->assertSee('Buat Pengajuan')
            ->assertSee('Bayi Pelayanan');

        $movement = MovementRegistration::query()->where('full_name', 'Warga Pindah')->firstOrFail();
        $movement->update(['status' => 'PENDING']);

        $this->activate('kasi_pemerintahan');
        Livewire::test(MovementRegistrations::class)
            ->call('openReview', $movement->uid)
            ->call('verifyAndIssue')
            ->assertHasNoErrors();

        $this->assertSame('VERIFIED', $movement->fresh()->status);
        $this->assertNull($movement->fresh()->approved_at);
    }

    public function test_head_only_sees_approval_queue_and_can_open_existing_workflow(): void
    {
        $submitter = User::query()->where('username', 'operator_pelayanan')->firstOrFail();
        $this->createApplications($submitter);
        $this->activate('kepala_desa');

        Livewire::test(Dashboard::class)
            ->assertSee('Pelayanan Publik')
            ->assertSee('Permohonan')
            ->assertDontSee("showPage('public_service_approval')", false)
            ->assertDontSee("showPage('public_service_verification')", false)
            ->call('showPage', 'public_service_applications')
            ->assertSet('activePage', 'public_service_applications');

        Livewire::test(PublicServices::class, ['section' => 'public_service_applications'])
            ->set('statusFilter', 'VERIFIED')
            ->assertSee('Warga Meninggal')
            ->assertDontSee('Bayi Pelayanan')
            ->assertDontSee('Warga Pindah');

        Livewire::test(BirthRegistrations::class)
            ->assertSee('Bayi Pelayanan');
    }

    public function test_user_without_approval_permission_cannot_open_approval_queue(): void
    {
        $this->activate('operator_pelayanan');

        Livewire::test(PublicServices::class, ['section' => 'public_service_approval'])
            ->assertForbidden();
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }

    private function createApplications(User $submitter): void
    {
        $card = FamilyCard::query()->where('village_id', $submitter->scope_id)->firstOrFail();
        $resident = Resident::query()->where('village_id', $submitter->scope_id)->firstOrFail();
        $resident->update(['full_name' => 'Warga Meninggal']);
        $otherVillage = Village::query()->whereKeyNot($submitter->scope_id)->firstOrFail();

        BirthRegistration::query()->create([
            'registration_number' => 'LAY-KLH-001',
            'family_card_id' => $card->id,
            'mother_resident_id' => $resident->id,
            'child_name' => 'Bayi Pelayanan',
            'gender' => 'FEMALE',
            'birth_place' => 'Soppeng',
            'birth_date' => now()->subDay(),
            'reporter_name' => 'Pelapor Kelahiran',
            'reporter_relationship' => 'FAMILY',
            'status' => 'PENDING',
            'submitted_by' => $submitter->id,
        ]);

        DeathRegistration::query()->create([
            'registration_number' => 'LAY-KMT-001',
            'resident_id' => $resident->id,
            'family_card_id' => $card->id,
            'death_date' => now(),
            'death_place' => 'Soppeng',
            'cause_category' => 'ILLNESS',
            'death_cause' => 'Sakit',
            'reporter_name' => 'Pelapor Kematian',
            'reporter_relationship' => 'FAMILY',
            'status' => 'VERIFIED',
            'submitted_by' => $submitter->id,
        ]);

        MovementRegistration::query()->create([
            'registration_number' => 'LAY-PND-001',
            'movement_type' => 'DEPARTURE',
            'resident_id' => $resident->id,
            'nik' => $resident->nik,
            'family_card_number' => $resident->family_card_number,
            'full_name' => 'Warga Pindah',
            'gender' => $resident->gender,
            'origin_village_id' => $submitter->scope_id,
            'destination_village_id' => $otherVillage->id,
            'origin_address' => 'Alamat asal',
            'destination_address' => 'Alamat tujuan',
            'movement_date' => now(),
            'movement_reason' => 'Pekerjaan',
            'movement_classification' => 'INDIVIDUAL',
            'family_members_count' => 1,
            'reporter_name' => 'Pelapor Pindah',
            'reporter_relationship' => 'SELF',
            'status' => 'APPROVED',
            'submitted_by' => $submitter->id,
        ]);
    }
}
