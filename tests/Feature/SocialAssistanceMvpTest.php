<?php

namespace Tests\Feature;

use App\Actions\ManageSocialAssistanceApplication;
use App\Actions\ManageSocialAssistanceProgram;
use App\Actions\RecordSocialAssistanceDistribution;
use App\Actions\TransitionSocialAssistanceApplication;
use App\Livewire\Dashboard;
use App\Livewire\SocialAssistanceWorkspace;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Role;
use App\Models\SpecialPopulationRecord;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SocialAssistanceMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_module_is_available_without_a_bansos_dashboard(): void
    {
        $this->activate('operator_desa');

        Livewire::test(Dashboard::class)
            ->assertSee('Bantuan Sosial')->assertSee('Program')->assertSee('Calon &amp; Penerima', false)
            ->assertDontSee('Dashboard Bansos')->call('showPage', 'bansos_programs')->assertSet('activePage', 'bansos_programs');
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_programs'])
            ->assertOk()->call('openCreate')->assertSet('form.category', 'BLT_DD')->assertSet('form.benefit_type', 'CASH');
    }

    public function test_complete_workflow_uses_existing_ddk_and_special_population_record(): void
    {
        Storage::fake('local');
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->with('members')->firstOrFail();
        $receiver = $card->members->firstWhere('verification_status', 'VERIFIED');
        $this->assertNotNull($receiver);
        $profile = $this->profile($card, $operator);
        $poverty = SpecialPopulationRecord::query()->create([
            'category' => 'POVERTY', 'family_card_id' => $card->id, 'family_socioeconomic_profile_id' => $profile->id,
            'classification' => 'POOR', 'source' => 'MUSDES', 'reference_number' => 'BA-01/2026',
            'assessed_at' => today(), 'valid_from' => today()->subDay(), 'valid_until' => today()->addYear(),
            'status' => 'APPROVED', 'submitted_by' => $operator->id, 'approved_by' => $operator->id, 'approved_at' => now(),
        ]);

        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');
        $application = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, [
            'social_assistance_program_id' => $program->id, 'family_card_id' => $card->id,
            'recipient_type' => 'FAMILY', 'resident_id' => null, 'family_socioeconomic_profile_id' => $profile->id,
            'special_population_record_id' => $poverty->id, 'source' => 'VILLAGE_DATA',
            'eligibility_notes' => 'Layak menurut DDK dan hasil Musdes.', 'proposal_notes' => null, 'requested_value' => 600000,
        ]);
        app(ManageSocialAssistanceApplication::class)->submit($operator, $application);

        $secretary = $this->activate('sekretaris_desa');
        app(TransitionSocialAssistanceApplication::class)->handle($secretary, $application->fresh(), 'VERIFY', ['notes' => 'Dokumen cocok.']);
        $head = $this->activate('kepala_desa');
        app(TransitionSocialAssistanceApplication::class)->handle($head, $application->fresh(), 'APPROVE', [
            'approved_value' => 600000, 'decision_method' => 'DECREE', 'decision_reference' => 'SK-01/2026',
            'decision_date' => today()->toDateString(), 'notes' => 'Disetujui.',
        ]);

        $operator = $this->activate('operator_desa');
        $distribution = app(RecordSocialAssistanceDistribution::class)->record($operator, $application->fresh(), [
            'distributed_at' => today()->toDateString(), 'value' => 600000, 'method' => 'CASH', 'location' => 'Kantor Desa',
            'received_by_resident_id' => $receiver->id, 'receipt_number' => 'BST-001', 'notes' => null,
        ], UploadedFile::fake()->image('bukti.jpg'));

        $application->refresh();
        $this->assertSame('DISTRIBUTED', $application->status);
        $this->assertSame($profile->id, $application->family_socioeconomic_profile_id);
        $this->assertSame($poverty->id, $application->special_population_record_id);
        $this->assertSame($card->number, $application->identity_snapshot['family_card_number']);
        Storage::disk('local')->assertExists($distribution->evidence_path);
        $this->actingAs($operator)->get(route('social-assistance.distributions.evidence', $distribution->uid))->assertOk();
        $this->actingAs($operator)->get(route('social-assistance.reports.csv', ['village_id' => $operator->scope_id]))->assertOk();
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'SOCIAL_ASSISTANCE_DISTRIBUTED', 'village_id' => $operator->scope_id]);
    }

    public function test_submit_requires_ddk_and_prevents_duplicate_active_recipient(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id, null));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');
        $payload = ['social_assistance_program_id' => $program->id, 'family_card_id' => $card->id, 'recipient_type' => 'FAMILY', 'resident_id' => null, 'family_socioeconomic_profile_id' => null, 'special_population_record_id' => null, 'source' => 'VILLAGE_DATA', 'eligibility_notes' => null, 'proposal_notes' => null, 'requested_value' => 100000];
        $draft = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, $payload);

        try {
            app(ManageSocialAssistanceApplication::class)->submit($operator, $draft);
            $this->fail('Pengajuan tanpa DDK seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('form.family_socioeconomic_profile_id', $exception->errors());
        }

        $payload['family_socioeconomic_profile_id'] = $this->profile($card, $operator)->id;
        app(ManageSocialAssistanceApplication::class)->saveDraft($operator, $payload, $draft);
        app(ManageSocialAssistanceApplication::class)->submit($operator, $draft->fresh());
        $this->expectException(ValidationException::class);
        app(ManageSocialAssistanceApplication::class)->saveDraft($operator, $payload);
    }

    public function test_submitter_cannot_verify_and_verifier_cannot_approve(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $profile = $this->profile($card, $operator);
        $program = app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($operator->scope_id, null));
        app(ManageSocialAssistanceProgram::class)->transition($operator, $program, 'OPEN');
        $application = app(ManageSocialAssistanceApplication::class)->saveDraft($operator, ['social_assistance_program_id' => $program->id, 'family_card_id' => $card->id, 'recipient_type' => 'FAMILY', 'resident_id' => null, 'family_socioeconomic_profile_id' => $profile->id, 'special_population_record_id' => null, 'source' => 'VILLAGE_DATA', 'eligibility_notes' => null, 'proposal_notes' => null, 'requested_value' => 100000]);
        app(ManageSocialAssistanceApplication::class)->submit($operator, $application);

        $operator->roles()->attach(Role::query()->where('code', 'sekretaris_desa')->value('id'));
        $operator->useActiveRole('sekretaris_desa');
        try {
            app(TransitionSocialAssistanceApplication::class)->handle($operator, $application->fresh(), 'VERIFY');
            $this->fail('Pengaju seharusnya tidak dapat memverifikasi pengajuannya sendiri.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $secretary = $this->activate('sekretaris_desa');
        app(TransitionSocialAssistanceApplication::class)->handle($secretary, $application->fresh(), 'VERIFY');
        $secretary->roles()->attach(Role::query()->where('code', 'kepala_desa')->value('id'));
        $secretary->useActiveRole('kepala_desa');
        $this->expectException(ValidationException::class);
        app(TransitionSocialAssistanceApplication::class)->handle($secretary, $application->fresh(), 'APPROVE', [
            'approved_value' => 100000, 'decision_method' => 'DECREE', 'decision_date' => today()->toDateString(),
        ]);
    }

    public function test_operator_cannot_create_program_outside_village_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideVillageId = Village::query()->whereKeyNot($operator->scope_id)->value('id');

        $this->expectException(HttpException::class);
        app(ManageSocialAssistanceProgram::class)->save($operator, $this->programPayload($outsideVillageId, null));
    }

    public function test_locked_program_message_identifies_the_field_that_cannot_change(): void
    {
        $operator = $this->activate('operator_desa');
        $payload = $this->programPayload($operator->scope_id, null);
        $manager = app(ManageSocialAssistanceProgram::class);
        $program = $manager->save($operator, $payload);
        $card = FamilyCard::query()->where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        app(ManageSocialAssistanceApplication::class)->saveDraft($operator, [
            'social_assistance_program_id' => $program->id, 'family_card_id' => $card->id,
            'recipient_type' => 'FAMILY', 'source' => 'VILLAGE_DATA', 'requested_value' => 600000,
        ]);

        try {
            $manager->save($operator, [...$payload, 'benefit_type' => 'GOODS'], $program);
            $this->fail('Benefit type must remain locked after applications exist.');
        } catch (ValidationException $exception) {
            $this->assertSame('Jenis Manfaat tidak dapat diubah karena program sudah memiliki calon penerima.', $exception->errors()['form.benefit_type'][0]);
        }
    }

    private function profile(FamilyCard $card, User $actor): FamilySocioeconomicProfile
    {
        return FamilySocioeconomicProfile::query()->create([
            'family_card_id' => $card->id, 'version' => ((int) $card->socioeconomicProfiles()->max('version')) + 1,
            'assessed_at' => today(), 'source' => 'Pendataan Desa', 'family_size' => max(1, $card->members()->count()),
            'dwelling_status' => 'OWNED', 'drinking_water_source' => 'WELL', 'sanitation' => 'PRIVATE',
            'electricity_source' => 'PLN', 'created_by' => $actor->id,
        ]);
    }

    private function programPayload(int $villageId, ?string $special = 'POVERTY'): array
    {
        return [
            'village_id' => $villageId, 'code' => 'BLT-'.fake()->unique()->numerify('###'), 'name' => 'BLT Desa Uji',
            'category' => 'BLT_DD', 'source_level' => 'VILLAGE', 'source_name' => 'Dana Desa', 'benefit_type' => 'CASH',
            'distribution_unit' => 'rupiah', 'default_benefit_value' => 600000, 'recipient_quota' => 10, 'period_label' => '2026',
            'starts_at' => today()->subMonth()->toDateString(), 'ends_at' => today()->addMonths(3)->toDateString(),
            'application_opens_at' => today()->subDay()->toDateString(), 'application_closes_at' => today()->addMonth()->toDateString(),
            'eligibility_notes' => 'Keluarga layak berdasarkan data desa.', 'requires_musdes' => false, 'required_special_category' => $special,
        ];
    }

    private function activate(string $username): User
    {
        $user = User::query()->where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session(['smart_village_role' => $user->scope_type === 'village' ? 'village' : $user->scope_type, 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
