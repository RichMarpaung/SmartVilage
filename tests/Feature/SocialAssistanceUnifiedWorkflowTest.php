<?php

namespace Tests\Feature;

use App\Actions\ManageSocialAssistanceApplication;
use App\Actions\ManageSocialAssistanceProgram;
use App\Livewire\Dashboard;
use App\Livewire\SocialAssistanceWorkspace;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SocialAssistanceUnifiedWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bansos_menu_is_single_top_level_without_children_dropdown(): void
    {
        $this->activate('operator_desa');

        $component = Livewire::test(Dashboard::class);
        $menus = collect($component->get('config')['menus'])->values();

        $bansosMenu = $menus->firstWhere('key', 'bansos');
        $this->assertNotNull($bansosMenu);
        $this->assertSame('Bantuan Sosial', $bansosMenu['label']);
        $this->assertSame('Masyarakat', $bansosMenu['section']);
        // Menu berdiri sendiri tanpa children dropdown
        $this->assertArrayNotHasKey('children', $bansosMenu);

        // Halaman bansos dapat dibuka langsung
        $component->call('showPage', 'bansos')
            ->assertSet('activePage', 'bansos');
    }

    public function test_program_can_be_selected_to_view_candidates_and_recipients_directly_inside_it(): void
    {
        $operator = $this->activate('operator_desa');
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id));

        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->assertOk()
            ->assertSee($program->name)
            ->call('selectProgram', $program->uid)
            ->assertSet('selectedProgramUid', $program->uid)
            ->assertSee('Tahapan Alur Persetujuan (ACC) Penerima')
            ->assertSee('Tahapan Alur Persetujuan (ACC) Penerima')
            ->call('clearSelectedProgram')
            ->assertSet('selectedProgramUid', null);
    }

    public function test_program_close_requires_confirmation_and_can_be_reopened(): void
    {
        $operator = $this->activate('operator_desa');
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');

        $component = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->assertOk()
            ->call('confirmCloseProgram', $program->uid)
            ->assertSet('closeConfirmOpen', true)
            ->assertSet('closeTargetUid', $program->uid)
            ->assertSee('Tutup Pendaftaran Program?')
            ->call('executeCloseProgram')
            ->assertSet('closeConfirmOpen', false)
            ->assertSet('closeTargetUid', null);

        $this->assertSame('CLOSED', $program->fresh()->status);

        // Program yang sudah ditutup dapat dibuka kembali jika ada kesalahan
        $component->call('transitionProgram', $program->uid, 'OPEN');
        $this->assertSame('OPEN', $program->fresh()->status);
    }

    public function test_clear_acc_workflow_from_draft_submission_to_approval_and_distribution(): void
    {
        Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $head = $card->head;
        $this->assertNotNull($head);

        $profile = $this->profile($card, $operator);
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');

        // 1. Simpan sebagai Draf
        $application = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, [
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $card->id,
            'recipient_type' => 'FAMILY',
            'resident_id' => null,
            'family_socioeconomic_profile_id' => $profile->id,
            'special_population_record_id' => null,
            'source' => 'VILLAGE_DATA',
            'requested_value' => 300000,
        ]);
        $this->assertSame('DRAFT', $application->status);

        // Buka program dan lihat calon di dalam program
        $component = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->assertSee('Ajukan Verifikasi →');

        // 2. Operator klik "Ajukan Verifikasi" (atau batch submitAllDrafts)
        $component->call('submitApplication', $application->uid);
        $this->assertSame('SUBMITTED', $application->fresh()->status);

        // 3. Verifikasi oleh Sekretaris Desa
        $secretary = $this->activate('sekretaris_desa');
        $secretaryComponent = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->assertSee('Verifikasi')
            ->call('reviewDirectly', $application->uid, 'VERIFY')
            ->assertSet('reviewOpen', true)
            ->set('review.notes', 'Berkas dan kriteria lengkap dan valid.')
            ->call('saveReview')
            ->assertSet('reviewOpen', false);

        $this->assertSame('VERIFIED', $application->fresh()->status);

        // 4. Persetujuan (ACC) oleh Kepala Desa
        $headUser = $this->activate('kepala_desa');
        $headComponent = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->assertSee('ACC / Setujui')
            ->call('reviewDirectly', $application->uid, 'APPROVE')
            ->assertSet('reviewOpen', true)
            ->set('review.approved_value', 300000)
            ->set('review.decision_method', 'DECREE')
            ->set('review.decision_reference', '140/SK-KADES/2026')
            ->set('review.decision_date', today()->toDateString())
            ->set('review.notes', 'Disetujui untuk disalurkan.')
            ->call('saveReview')
            ->assertSet('reviewOpen', false);

        $this->assertSame('APPROVED', $application->fresh()->status);

        // 5. Penyaluran oleh Petugas / Operator
        $operator = $this->activate('operator_desa');
        $file = UploadedFile::fake()->create('bukti_penyaluran.jpg', 200, 'image/jpeg');

        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->assertSee('Catat Penyaluran')
            ->call('distributeDirectly', $application->uid)
            ->assertSet('distributionOpen', true)
            ->set('distribution.received_by_resident_id', $head->id)
            ->set('distribution.receipt_number', 'BKT-001')
            ->set('distribution.location', 'Kantor Desa')
            ->set('distributionEvidence', $file)
            ->call('saveDistribution')
            ->assertSet('distributionOpen', false);

        $this->assertSame('DISTRIBUTED', $application->fresh()->status);
    }

    public function test_submission_validation_error_surfaces_in_toast_and_operator_sees_verifier_guidance(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $profile = $this->profile($card, $operator);

        $payload = $this->programPayload($operator->scope_id);
        $payload['application_opens_at'] = today()->subMonths(2)->toDateString();
        $payload['application_closes_at'] = today()->subMonth()->toDateString();
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $payload);
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');

        $application = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, [
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $card->id,
            'recipient_type' => 'FAMILY',
            'resident_id' => null,
            'family_socioeconomic_profile_id' => $profile->id,
            'special_population_record_id' => null,
            'source' => 'VILLAGE_DATA',
            'requested_value' => 300000,
        ]);

        // 1. Pindah tab tidak melempar error locked property
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('switchSection', 'bansos_recipients')
            ->assertSet('section', 'bansos_recipients')
            ->call('switchSection', 'bansos_programs')
            ->assertSet('section', 'bansos_programs');

        // 2. Pengajuan di luar jadwal pendaftaran menampilkan toast error yang jelas (tidak gagal diam-diam)
        $component = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->assertSee('Masa pendaftaran program')
            ->call('submitApplication', $application->uid);

        $this->assertNotNull($component->get('error'));
        $this->assertStringContainsString('Masa pendaftaran program', (string) $component->get('error'));
        $this->assertSame('DRAFT', $application->fresh()->status);

        // 3. Perpanjang tanggal pendaftaran, ajukan verifikasi, lalu pastikan operator melihat info penanggung jawab
        $program->update(['application_closes_at' => today()->addMonth()]);
        $component->call('submitApplication', $application->uid)
            ->assertSet('error', null)
            ->assertSee('Menunggu Sekdes / Kasi Kesra')
            ->call('openDetail', $application->uid)
            ->assertSee('Sekretaris Desa');

        $this->assertSame('SUBMITTED', $application->fresh()->status);
    }

    public function test_submit_and_cancel_submission_require_confirmation_and_revert_to_draft(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $profile = $this->profile($card, $operator);
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');

        $application = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, [
            'social_assistance_program_id' => $program->id,
            'family_card_id' => $card->id,
            'recipient_type' => 'FAMILY',
            'resident_id' => null,
            'family_socioeconomic_profile_id' => $profile->id,
            'special_population_record_id' => null,
            'source' => 'VILLAGE_DATA',
            'requested_value' => 300000,
        ]);

        // 1. Konfirmasi sebelum mengajukan (Batal -> tetap DRAFT)
        $component = Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->call('selectProgram', $program->uid)
            ->call('confirmSubmitApplication', $application->uid)
            ->assertSet('actionConfirmOpen', true)
            ->assertSee('Ajukan Calon ke Tahap Verifikasi?')
            ->assertSee('Ya, Ajukan Verifikasi')
            ->call('cancelActionConfirm')
            ->assertSet('actionConfirmOpen', false);

        $this->assertSame('DRAFT', $application->fresh()->status);

        // 2. Konfirmasi dan eksekusi pengajuan -> SUBMITTED + muncul tombol Batal Ajukan
        $component->call('confirmSubmitApplication', $application->uid)
            ->call('executeActionConfirm')
            ->assertSet('actionConfirmOpen', false)
            ->assertSee('Batal Ajukan');

        $application->refresh();
        $this->assertSame('SUBMITTED', $application->status);
        $this->assertSame($operator->id, $application->submitted_by);

        // 3. Konfirmasi Batal Ajukan (Batal -> tetap SUBMITTED)
        $component->call('confirmCancelSubmission', $application->uid)
            ->assertSet('actionConfirmOpen', true)
            ->assertSee('Tarik Pengajuan ke Draf?')
            ->assertSee('Ya, Kembalikan ke Draf')
            ->call('cancelActionConfirm')
            ->assertSet('actionConfirmOpen', false);

        $this->assertSame('SUBMITTED', $application->fresh()->status);

        // 4. Eksekusi Batal Ajukan -> kembali ke DRAFT & riwayat tercatat
        $component->call('confirmCancelSubmission', $application->uid)
            ->call('executeActionConfirm')
            ->assertSet('actionConfirmOpen', false)
            ->assertSee('Ajukan Verifikasi →');

        $application->refresh();
        $this->assertSame('DRAFT', $application->status);
        $this->assertNull($application->submitted_by);
        $this->assertNull($application->submitted_at);
        $this->assertDatabaseHas('social_assistance_application_events', [
            'social_assistance_application_id' => $application->id,
            'action' => 'SUBMISSION_CANCELLED',
            'from_status' => 'SUBMITTED',
            'to_status' => 'DRAFT',
        ]);

        // 5. Konfirmasi Ajukan Semua Draf (Batch)
        $component->call('confirmSubmitAllDrafts')
            ->assertSet('actionConfirmOpen', true)
            ->assertSee('Ajukan Semua Draf ke Verifikasi (1 Calon)?')
            ->call('executeActionConfirm')
            ->assertSet('actionConfirmOpen', false);

        $this->assertSame('SUBMITTED', $application->fresh()->status);

        // 6. Konfirmasi Hapus Calon dari Daftar Penerima (Batal -> tetap ada; Ya -> terhapus)
        $component->call('openDetail', $application->uid)
            ->call('confirmRemoveCandidate', $application->uid)
            ->assertSet('actionConfirmOpen', true)
            ->assertSee('Batalkan & Hapus dari Daftar Calon?')
            ->assertSee('Ya, Batalkan & Hapus')
            ->call('cancelActionConfirm')
            ->assertSet('actionConfirmOpen', false);

        $this->assertDatabaseHas('social_assistance_applications', ['id' => $application->id]);

        $component->call('confirmRemoveCandidate', $application->uid)
            ->call('executeActionConfirm')
            ->assertSet('actionConfirmOpen', false)
            ->assertSet('detailUid', null);

        $this->assertDatabaseMissing('social_assistance_applications', ['id' => $application->id]);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'SOCIAL_ASSISTANCE_APPLICATION_DELETED',
            'village_id' => $operator->scope_id,
        ]);
    }

    private function profile(FamilyCard $card, User $actor): FamilySocioeconomicProfile
    {
        return FamilySocioeconomicProfile::query()->create([
            'family_card_id' => $card->id,
            'version' => ((int) $card->socioeconomicProfiles()->max('version')) + 1,
            'assessed_at' => today(),
            'source' => 'Pendataan Desa',
            'family_size' => max(1, $card->members()->count()),
            'monthly_income' => 500000,
            'welfare_decile' => 1,
            'dwelling_status' => 'OWNED',
            'drinking_water_source' => 'WELL',
            'sanitation' => 'PRIVATE',
            'electricity_source' => 'PLN',
            'created_by' => $actor->id,
        ]);
    }

    private function programPayload(int $villageId): array
    {
        return [
            'village_id' => $villageId,
            'code' => 'BLT-TEST-'.rand(100, 999),
            'name' => 'BLT Dana Desa Terpadu',
            'category' => 'BLT_DD',
            'source_level' => 'VILLAGE',
            'source_name' => 'APBDes Dana Desa',
            'benefit_type' => 'CASH',
            'distribution_unit' => 'rupiah',
            'default_benefit_value' => 300000,
            'recipient_quota' => 25,
            'period_label' => '2026',
            'starts_at' => today()->subMonth()->toDateString(),
            'ends_at' => today()->addMonths(3)->toDateString(),
            'application_opens_at' => today()->subDay()->toDateString(),
            'application_closes_at' => today()->addMonth()->toDateString(),
            'eligibility_notes' => 'Keluarga desil 1-4 penghasilan rendah.',
            'requires_musdes' => false,
            'required_special_category' => null,
            'target_recipient_type' => 'FAMILY',
            'criteria_family_head_only' => true,
            'criteria_max_decile' => 4,
            'criteria_max_income' => 1500000,
        ];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session([
            'smart_village_role' => 'village',
            'smart_village_role_code' => $username,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
        ]);

        return $user;
    }
}
