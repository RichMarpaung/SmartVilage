<?php

namespace Tests\Feature;

use App\Actions\ManageBirthRegistration;
use App\Actions\ManageVillageLetterAssets;
use App\Livewire\SettingsWorkspace;
use App\Livewire\VillageLetterAssets;
use App\Livewire\VillageProfile;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\OfficialLetterSignature;
use App\Models\Position;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageOfficialAssignment;
use App\Support\VillageLetterPresentation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VillageLetterAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_operator_uploads_letterhead_and_qr_from_profile_with_audit(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();
        Livewire::test(VillageProfile::class)->assertSee('Buka Pengaturan')->assertDontSeeLivewire(VillageLetterAssets::class);
        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_letters'])->assertSeeLivewire(VillageLetterAssets::class);
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSettings')
            ->set('settings.logo_source', 'custom')
            ->set('templateLogo', UploadedFile::fake()->image('logo.png', 220, 220))
            ->call('saveSettings')->assertHasNoErrors()->assertSee('berhasil disimpan');
        $setting = VillageLetterSetting::firstOrFail();
        Storage::disk('local')->assertExists($setting->template_logo_path);
        $this->assertNull($setting->letterhead_path);
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSignature')
            ->set('signatureRole', 'kepala_desa')
            ->set('qrImage', UploadedFile::fake()->image('qr.png', 300, 300))->call('saveSignature')->assertHasNoErrors();
        Storage::disk('local')->assertExists(OfficialLetterSignature::firstOrFail()->image_path);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'OFFICIAL_LETTER_QR_UPDATED', 'actor_id' => $operator->id]);
    }

    public function test_upload_requires_permission_and_village_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        Livewire::test(VillageLetterAssets::class, ['villageId' => $other->id])->assertForbidden();
        $regional = $this->activate('admin_kecamatan');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSettings')->assertForbidden();
        $this->assertFalse($regional->hasPermission('profil_desa.manage'));
    }

    public function test_upload_rejects_non_images_and_unknown_signatory_role(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSettings')
            ->set('settings.logo_source', 'custom')->set('templateLogo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))->call('saveSettings')->assertHasErrors('logo');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSignature')
            ->set('signatureRole', 'operator_desa')
            ->set('qrImage', UploadedFile::fake()->image('qr.png'))->call('saveSignature')->assertHasErrors('signatureRole');
        $this->assertDatabaseCount('official_letter_signatures', 0);
    }

    public function test_approval_freezes_correct_official_qr_and_later_replacement_does_not_change_it(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();
        $official = $this->official($operator->scope_id);
        $assets = app(ManageVillageLetterAssets::class);
        $assets->signature($operator, $operator->scope_id, ['official_id' => $official->id, 'user_id' => $head->id, 'size_mm' => 25], UploadedFile::fake()->image('original.png'));
        $assets->settings($operator, $operator->scope_id, ['letterhead_height_mm' => 35, 'signature_alignment' => 'right'], UploadedFile::fake()->image('kop.png', 1000, 200));
        $birth = $this->birth($operator, 'VERIFIED');
        $this->assertNull(app(VillageLetterPresentation::class)->for($birth)['signature_image']);
        $this->assertDatabaseCount('letter_presentations', 0);
        $this->activate('kepala_desa');
        app(ManageBirthRegistration::class)->approve($head, $birth);
        $original = app(VillageLetterPresentation::class)->for($birth->fresh());
        $this->assertNotNull($original['signature_image']);
        $this->assertSame('Pejabat Referensi', $original['signer_name']);
        $this->assertSame('Kepala Desa', $original['signer_position']);
        $this->activate('operator_desa');
        $assets->signature($operator, $operator->scope_id, ['official_id' => $official->id, 'user_id' => $head->id, 'size_mm' => 35], UploadedFile::fake()->image('new.png', 600, 600));
        $assets->settings($operator, $operator->scope_id, ['letterhead_height_mm' => 45, 'signature_alignment' => 'left'], UploadedFile::fake()->image('new-kop.png'));
        $this->assertSame($original, app(VillageLetterPresentation::class)->for($birth->fresh()));
        $this->get(route('birth-registrations.print', $birth->uid))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_head_account_can_use_a_qr_without_an_official_assignment(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();

        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])
            ->call('openSignature')
            ->assertDontSee('Cari pejabat dari Data Aparatur')
            ->set('signatureRole', 'kepala_desa')
            ->set('qrImage', UploadedFile::fake()->image('qr-akun.png'))
            ->call('saveSignature')
            ->assertHasNoErrors();

        $signature = OfficialLetterSignature::firstOrFail();
        $this->assertNull($signature->village_official_assignment_id);
        $this->assertSame($head->id, $signature->user_id);

        $birth = $this->birth($operator, 'VERIFIED');
        $this->activate('kepala_desa');
        app(ManageBirthRegistration::class)->approve($head, $birth);
        $presentation = app(VillageLetterPresentation::class)->for($birth->fresh());
        $this->assertSame($head->name, $presentation['signer_name']);
        $this->assertNotNull($presentation['signature_image']);
    }

    public function test_head_uploads_own_qr_with_role_filled_automatically(): void
    {
        $head = $this->activate('kepala_desa');

        Livewire::test(VillageLetterAssets::class, ['villageId' => $head->scope_id])
            ->call('openSignature')
            ->assertSet('signatureRole', 'kepala_desa')
            ->assertSee('Kepala Desa Jampu')
            ->set('qrImage', UploadedFile::fake()->image('qr-kepala.png', 300, 300))
            ->call('saveSignature')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('official_letter_signatures', ['village_id' => $head->scope_id, 'user_id' => $head->id, 'village_official_assignment_id' => null]);
    }

    public function test_head_cannot_assign_a_qr_to_another_role(): void
    {
        $head = $this->activate('kepala_desa');

        Livewire::test(VillageLetterAssets::class, ['villageId' => $head->scope_id])
            ->call('openSignature')
            ->set('signatureRole', 'sekretaris_desa')
            ->set('qrImage', UploadedFile::fake()->image('qr-sekretaris.png'))
            ->call('saveSignature')
            ->assertForbidden();

        $this->assertDatabaseCount('official_letter_signatures', 0);
    }

    public function test_verifier_does_not_receive_head_qr_and_new_upload_does_not_stamp_old_approval(): void
    {
        $operator = $this->activate('operator_desa');
        $head = User::where('username', 'kepala_desa')->firstOrFail();
        $official = $this->official($operator->scope_id);
        app(ManageVillageLetterAssets::class)->signature($operator, $operator->scope_id, ['official_id' => $official->id, 'user_id' => $head->id, 'size_mm' => 25], UploadedFile::fake()->image('qr.png'));
        $birth = $this->birth($operator, 'APPROVED');
        $birth->update(['approved_by' => $operator->id, 'approved_at' => now(), 'reviewed_by' => $operator->id, 'reviewed_at' => now(), 'approval_required' => false]);
        $this->assertNull(app(VillageLetterPresentation::class)->for($birth->fresh())['signature_image']);
        $old = $this->birth($operator, 'APPROVED');
        $old->update(['approved_by' => $head->id, 'approved_at' => now()->subDay(), 'reviewed_at' => now()->subDay()]);
        $this->assertNull(app(VillageLetterPresentation::class)->for($old->fresh())['signature_image']);
    }

    private function official(int $villageId): VillageOfficialAssignment
    {
        return VillageOfficialAssignment::create(['village_id' => $villageId, 'position_id' => Position::where('code', 'kepala_desa')->value('id'), 'source_type' => 'EXTERNAL', 'official_name' => 'Pejabat Referensi', 'position_name' => 'Kepala Desa', 'appointment_type' => 'DEFINITIVE', 'started_at' => today()->subYear(), 'status' => 'ACTIVE', 'appointment_decision_number' => 'SK/1', 'appointment_decision_date' => today()->subYear(), 'external_reason' => 'Uji', 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
    }

    private function birth(User $operator, string $status): BirthRegistration
    {
        return BirthRegistration::create(['family_card_id' => FamilyCard::where('village_id', $operator->scope_id)->value('id'), 'registration_number' => 'TEST-'.str()->random(8), 'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => today()->subDays(2), 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'status' => $status, 'approval_required' => true, 'submitted_by' => $operator->id]);
    }

    private function activate(string $username): User
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $username, 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
