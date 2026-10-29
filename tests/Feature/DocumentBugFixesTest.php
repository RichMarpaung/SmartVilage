<?php

namespace Tests\Feature;

use App\Actions\ReviewCitizenRegistration;
use App\Livewire\Dashboard;
use App\Livewire\SocialAssistanceWorkspace;
use App\Livewire\VillageProfile;
use App\Models\CitizenRegistration;
use App\Models\CommunityUnit;
use App\Models\FamilyCard;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Role;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DocumentBugFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_family_profiles_are_sorted_by_assessment_date_then_version(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        $profiles = collect();
        foreach (['2026-01-01', '2026-02-01', '2026-02-01'] as $index => $date) {
            $profiles->push(FamilySocioeconomicProfile::create([
                'family_card_id' => $card->id, 'version' => 100 + $index, 'assessed_at' => $date,
                'source' => 'Audit', 'family_size' => 2, 'dwelling_status' => 'OWNED',
                'drinking_water_source' => 'WELL', 'sanitation' => 'PRIVATE', 'electricity_source' => 'PLN',
                'created_by' => $operator->id,
            ]));
        }
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_recipients'])
            ->call('openCreate')->call('selectFamily', $card->id)
            ->assertViewHas('profiles', fn ($rows) => $rows->take(3)->pluck('id')->all() === $profiles->reverse()->pluck('id')->values()->all());
    }

    public function test_bansos_form_saves_empty_optional_relations_as_null(): void
    {
        $operator = $this->activate('operator_desa');
        $program = SocialAssistanceProgram::create([
            'village_id' => $operator->scope_id, 'code' => 'EMPTY-RELATION', 'name' => 'Bantuan keluarga',
            'category' => 'BLT_DD', 'source_level' => 'VILLAGE', 'benefit_type' => 'CASH', 'distribution_unit' => 'rupiah',
            'period_label' => '2026', 'starts_at' => today(), 'ends_at' => today()->addMonth(),
            'application_opens_at' => today(), 'application_closes_at' => today()->addMonth(),
            'status' => 'OPEN', 'created_by' => $operator->id, 'updated_by' => $operator->id,
        ]);
        $card = FamilyCard::where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_recipients'])
            ->call('openCreate')->call('selectFamily', $card->id)
            ->set('form.social_assistance_program_id', $program->id)->set('form.requested_value', 600000)
            ->call('save')->assertHasNoErrors()->assertSet('formOpen', false);
        $this->assertDatabaseHas('social_assistance_applications', [
            'social_assistance_program_id' => $program->id, 'family_card_id' => $card->id,
            'resident_id' => null, 'family_socioeconomic_profile_id' => null, 'special_population_record_id' => null,
        ]);
    }

    public function test_local_roles_get_their_own_village_without_a_search(): void
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $hamlet = Hamlet::where('village_id', $operator->scope_id)->firstOrFail();
        $rw = CommunityUnit::create(['hamlet_id' => $hamlet->id, 'number' => '98', 'is_active' => true]);
        $rt = NeighborhoodUnit::create(['hamlet_id' => $hamlet->id, 'community_unit_id' => $rw->id, 'rt' => '98', 'rw' => '98', 'is_active' => true]);
        foreach ([['ketua_rw', 'community_unit', $rw->id], ['ketua_rt', 'neighborhood_unit', $rt->id]] as [$role, $scope, $id]) {
            $user = $operator->replicate(['uid', 'phone', 'resident_id']);
            $user->fill(['username' => 'audit_'.$role, 'email' => $role.'@example.test', 'scope_type' => $scope, 'scope_id' => $id])->save();
            $user->roles()->sync([Role::where('code', $role)->firstOrFail()->id]);
            $this->actingAs($user);
            $user->useActiveRole($role);
            session(['smart_village_role' => 'village', 'smart_village_role_code' => $role]);
            Livewire::test(VillageProfile::class)->assertSet('form.village_id', (int) $operator->scope_id)
                ->assertViewHas('requiresVillageSelection', false);
            try {
                Livewire::test(VillageProfile::class)->call('selectVillage', Village::whereKeyNot($operator->scope_id)->value('id'));
                $this->fail('Outside village must be rejected.');
            } catch (ModelNotFoundException $e) {
                $this->assertSame(Village::class, $e->getModel());
            }
            Livewire::test(Dashboard::class)->assertDontSeeHtml('wire:click="showPage(\'population_residents\')"')
                ->assertSee('Pengaduan Warga')->call('showPage', 'complaint_list')->assertSet('activePage', 'complaint_list');
        }
    }

    public function test_tampered_family_id_does_not_disclose_another_villages_profiles(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::where('village_id', $operator->scope_id)->firstOrFail()->replicate(['uid']);
        $card->fill(['number' => '9999999999999909', 'village_id' => Village::whereKeyNot($operator->scope_id)->value('id')])->save();
        FamilySocioeconomicProfile::create([
            'family_card_id' => $card->id, 'version' => 1, 'assessed_at' => today(),
            'source' => 'Private outside profile', 'family_size' => 2, 'dwelling_status' => 'OWNED',
            'drinking_water_source' => 'WELL', 'sanitation' => 'PRIVATE', 'electricity_source' => 'PLN', 'created_by' => $operator->id,
        ]);
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_recipients'])
            ->call('openCreate')->set('form.family_card_id', $card->id)
            ->assertViewHas('profiles', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('members', fn ($rows) => $rows->isEmpty());
    }

    public function test_correction_requires_explicit_review_before_account_approval(): void
    {
        $registration = $this->registration();
        $operator = $this->activate('operator_desa');
        $action = app(ReviewCitizenRegistration::class);
        $action->handle($operator, $registration, 'CORRECTION', 'Perbaiki data identitas.');
        $this->assertFalse($registration->user->fresh()->is_active);
        try {
            $action->handle($operator, $registration, 'APPROVED', null);
            $this->fail('Correction must be reopened before approval.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }
        $action->handle($operator, $registration, 'REVIEWING', null);
        $action->handle($operator, $registration, 'APPROVED', null);
        $this->assertSame('APPROVED', $registration->fresh()->status);
        $this->assertTrue($registration->user->fresh()->is_active);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'CITIZEN_REGISTRATION_REVIEWING']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'CITIZEN_REGISTRATION_APPROVED']);
    }

    public function test_reviewer_can_approve_registration_for_an_already_active_matching_account(): void
    {
        $registration = $this->registration();
        $registration->user->update(['is_active' => true]);
        app(ReviewCitizenRegistration::class)->handle($this->activate('operator_desa'), $registration, 'APPROVED', null);
        $this->assertSame('APPROVED', $registration->fresh()->status);
    }

    public function test_approval_still_rejects_an_account_linked_to_a_different_resident(): void
    {
        $registration = $this->registration();
        $other = $registration->resident->replicate(['uid']);
        $other->fill(['nik' => '9999999999999901'])->save();
        $registration->user->update(['resident_id' => $other->id]);
        $this->expectException(ValidationException::class);
        app(ReviewCitizenRegistration::class)->handle($this->activate('operator_desa'), $registration, 'APPROVED', null);
    }

    public function test_outside_operator_cannot_reopen_a_correction(): void
    {
        $registration = $this->registration();
        $registration->update(['status' => 'CORRECTION']);
        $operator = $this->activate('operator_desa');
        $operator->update(['scope_id' => Village::whereKeyNot($registration->village_id)->value('id')]);
        $this->expectException(HttpException::class);
        app(ReviewCitizenRegistration::class)->handle($operator, $registration, 'REVIEWING', null);
    }

    public function test_profile_edit_rejects_a_tampered_village_before_loading_its_fields(): void
    {
        $operator = $this->activate('operator_desa');
        $outsideId = Village::whereKeyNot($operator->scope_id)->value('id');
        VillageProfileVersion::create([
            'village_id' => $outsideId, 'version' => 1, 'status' => 'APPROVED', 'is_current' => true,
            'motto' => 'Private profile in another village', 'area_unit' => 'KM2', 'created_by' => $operator->id,
        ]);
        Livewire::test(VillageProfile::class, ['settingsContext' => true])
            ->set('form.village_id', $outsideId)->call('openForm')->assertForbidden();
    }

    public function test_searching_for_another_family_clears_the_previous_recipient_and_references(): void
    {
        $operator = $this->activate('operator_desa');
        $card = FamilyCard::where('village_id', $operator->scope_id)->where('status', 'ACTIVE')->firstOrFail();
        Livewire::test(SocialAssistanceWorkspace::class, ['section' => 'bansos_recipients'])
            ->call('openCreate')->call('selectFamily', $card->id)
            ->assertSet('form.family_card_id', $card->id)
            ->set('familySearch', $card->number.' · '.($card->head?->full_name ?? 'Tanpa kepala keluarga'))
            ->assertSet('form.family_card_id', $card->id)
            ->set('familySearch', 'Keluarga lain yang belum dipilih')
            ->assertSet('form.family_card_id', '')
            ->assertSet('form.resident_id', '')
            ->assertSet('form.family_socioeconomic_profile_id', '')
            ->assertSet('form.special_population_record_id', '')
            ->call('save')->assertHasErrors(['family_card_id']);
    }

    public function test_profile_scope_is_checked_before_a_logo_is_written(): void
    {
        Storage::fake('public');
        $operator = $this->activate('operator_desa');
        Livewire::test(VillageProfile::class, ['settingsContext' => true])->call('openForm')
            ->set('form.village_id', Village::whereKeyNot($operator->scope_id)->value('id'))
            ->set('logo', UploadedFile::fake()->image('logo.png'))
            ->call('save')->assertForbidden();
        $this->assertSame([], Storage::disk('public')->allFiles('village-profiles'));
        $this->assertDatabaseCount('village_profile_versions', 0);
    }

    public function test_changing_village_discards_the_previous_profile_edit(): void
    {
        $operator = User::where('username', 'operator_desa')->firstOrFail();
        $pending = VillageProfileVersion::create([
            'village_id' => $operator->scope_id, 'version' => 1, 'status' => 'DRAFT',
            'motto' => 'Draft in the previous village', 'area_unit' => 'KM2', 'created_by' => $operator->id,
        ]);
        $this->activate('super_admin');
        $otherId = Village::whereKeyNot($operator->scope_id)->value('id');
        Livewire::test(VillageProfile::class, ['settingsContext' => true])
            ->call('selectVillage', $operator->scope_id)->call('openForm')->assertSet('draftUid', $pending->uid)
            ->call('selectVillage', $otherId)->assertSet('formOpen', false)->assertSet('draftUid', null)
            ->call('openForm')->assertSet('form.motto', '')->assertSet('form.village_id', $otherId);
    }

    private function registration(): CitizenRegistration
    {
        $user = User::where('username', 'masyarakat')->firstOrFail();
        $resident = $user->resident;
        $user->update(['is_active' => false]);

        return CitizenRegistration::create(['resident_id' => $resident->id, 'user_id' => $user->id,
            'village_id' => $resident->village_id, 'tracking_hash' => hash('sha256', 'audit-test'),
            'status' => 'PENDING', 'ktp_path' => 'audit/ktp.png']);
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($username);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username]);

        return $user;
    }
}
