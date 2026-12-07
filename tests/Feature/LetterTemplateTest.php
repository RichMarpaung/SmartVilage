<?php

namespace Tests\Feature;

use App\Actions\ManageBirthRegistration;
use App\Actions\ManageVillageLetterAssets;
use App\Livewire\VillageLetterAssets;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLetterSetting;
use App\Models\VillageProfileVersion;
use App\Support\LetterTemplate;
use App\Support\VillageLetterPresentation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LetterTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_header_uses_reference_identities_and_profile_logo_without_manual_fields(): void
    {
        $operator = $this->activate('operator_desa');
        $profile = $this->profile($operator);
        $ui = Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSettings')
            ->assertSee('Identitas otomatis')->assertDontSee('Gambar kop lengkap')
            ->set('settings.logo_position', 'right')->set('settings.border_style', 'solid')
            ->set('settings.font_family', 'sans')->set('settings.margin_left', 25)
            ->call('saveSettings')->assertHasNoErrors();
        $setting = VillageLetterSetting::where('village_id', $operator->scope_id)->firstOrFail();
        $this->assertNull($setting->letterhead_path);
        $this->assertSame('profile', $setting->header_template['logo_source']);
        $presentation = app(VillageLetterPresentation::class)->for($this->birth($operator));
        $this->assertSame($profile->office_address, $presentation['office_address']);
        $this->assertSame($profile->logo_path, $presentation['logo_path']);
        $this->assertNotNull($presentation['logo_image']);
        $this->assertSame(Village::findOrFail($operator->scope_id)->name, $presentation['village']);
        $this->assertSame('right', $presentation['header_template']['logo_position']);
        $html = view('birth-registrations.print', ['registration' => $this->birth($operator), 'presentation' => $presentation])->render();
        $this->assertStringContainsString('1px solid #111', $html);
        $this->assertStringContainsString('DejaVu Sans', $html);
        $this->assertStringContainsString($profile->office_address, $html);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'VILLAGE_LETTER_TEMPLATE_UPDATED', 'actor_id' => $operator->id]);
    }

    public function test_each_service_can_have_its_own_wording_and_tokens_are_resolved(): void
    {
        $operator = $this->activate('operator_desa');
        $ui = Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id]);
        foreach (array_keys(LetterTemplate::TYPES) as $type) {
            $ui->call('openContentTemplate', $type)->set('contentForm.title', 'SURAT '.strtoupper($type))
                ->set('contentForm.opening', 'Pemerintah {jenis_desa} {desa} melalui {jabatan} menerangkan:')
                ->set('contentForm.closing', 'Diterbitkan di {desa} pada {tanggal}.')->call('saveContentTemplate')->assertHasNoErrors();
        }
        $setting = VillageLetterSetting::where('village_id', $operator->scope_id)->firstOrFail();
        $this->assertCount(count(LetterTemplate::TYPES), $setting->letter_templates);
        $presentation = app(VillageLetterPresentation::class)->for($this->birth($operator));
        $this->assertSame('SURAT BIRTH', $presentation['content_template']['title']);
        $this->assertStringContainsString($presentation['village'], $presentation['content_template']['opening']);
        $this->assertStringNotContainsString('{desa}', $presentation['content_template']['opening']);
        $this->assertSame('SURAT SKTM', $setting->letter_templates['sktm']['title']);
    }

    public function test_issued_header_logo_and_wording_are_frozen_after_template_changes(): void
    {
        $operator = $this->activate('operator_desa');
        $assets = app(ManageVillageLetterAssets::class);
        $assets->template($operator, $operator->scope_id, [...LetterTemplate::defaults(), 'logo_source' => 'custom', 'signature_alignment' => 'left'], UploadedFile::fake()->image('logo-original.png'));
        $assets->contentTemplate($operator, $operator->scope_id, 'birth', [...LetterTemplate::contentDefaults('birth'), 'title' => 'SURAT KELAHIRAN DESA']);
        $birth = $this->birth($operator, 'VERIFIED');
        $head = $this->activate('kepala_desa');
        app(ManageBirthRegistration::class)->approve($head, $birth);
        $original = app(VillageLetterPresentation::class)->for($birth->fresh());
        $this->assertSame('local', $original['logo_disk']);
        $this->assertNotNull($original['logo_image']);
        $this->activate('operator_desa');
        $assets->template($operator, $operator->scope_id, [...LetterTemplate::defaults(), 'logo_source' => 'custom', 'logo_position' => 'top', 'signature_alignment' => 'right'], UploadedFile::fake()->image('logo-replacement.png', 600, 600));
        $assets->contentTemplate($operator, $operator->scope_id, 'birth', [...LetterTemplate::contentDefaults('birth'), 'title' => 'JUDUL BARU']);
        $this->assertSame($original, app(VillageLetterPresentation::class)->for($birth->fresh()));
        Storage::disk('local')->assertExists($original['logo_path']);
        $this->assertSame('JUDUL BARU', app(VillageLetterPresentation::class)->for($this->birth($operator))['content_template']['title']);
        $this->activate('kepala_desa');
        $this->assertPdfResponse($this->get(route('birth-registrations.print', $birth->uid)));
    }

    public function test_template_validation_rejects_invalid_css_options_and_unknown_tokens(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openSettings')
            ->set('settings.font_family', 'url(https://invalid.test)')->call('saveSettings')->assertHasErrors('font_family')
            ->set('settings.font_family', 'serif')->set('settings.margin_left', 100)->call('saveSettings')->assertHasErrors('margin_left')
            ->set('settings.margin_left', 20)->set('settings.logo_source', 'custom')->call('saveSettings')->assertHasErrors('logo');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openContentTemplate', 'sktm')
            ->set('contentForm.opening', '{token_tidak_ada}')->call('saveContentTemplate')->assertHasErrors('opening');
        $this->assertDatabaseCount('village_letter_settings', 0);
    }

    public function test_template_content_is_escaped_and_cannot_execute_blade_or_html(): void
    {
        $operator = $this->activate('operator_desa');
        $input = [...LetterTemplate::contentDefaults('birth'), 'title' => '<script>alert(1)</script> @php echo 99; @endphp'];
        app(ManageVillageLetterAssets::class)->contentTemplate($operator, $operator->scope_id, 'birth', $input);
        $birth = $this->birth($operator);
        $html = view('birth-registrations.print', ['registration' => $birth, 'presentation' => app(VillageLetterPresentation::class)->for($birth)])->render();
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('@php echo 99; @endphp', $html);
    }

    public function test_template_saves_enforce_permissions_and_village_scope(): void
    {
        $operator = $this->activate('operator_desa');
        $other = Village::where('id', '!=', $operator->scope_id)->firstOrFail();
        Livewire::test(VillageLetterAssets::class, ['villageId' => $other->id])->assertForbidden();
        $this->activate('kasi_pemerintahan');
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('openContentTemplate', 'birth')->assertForbidden();
        Livewire::test(VillageLetterAssets::class, ['villageId' => $operator->scope_id])->call('saveSettings')->assertForbidden();
    }

    public function test_two_logos_have_independent_images_sizes_and_frozen_presentations(): void
    {
        $actor = $this->activate('operator_desa');
        $ui = Livewire::test(VillageLetterAssets::class, ['villageId' => $actor->scope_id])->call('openSettings')
            ->set('settings.logo_layout', 'dual')->assertSee('Logo kiri')->assertSee('Logo kanan')
            ->set('settings.logo_source', 'custom')->set('settings.right_logo_source', 'custom')
            ->set('settings.logo_size_mm', 20)->set('settings.right_logo_size_mm', 16)
            ->set('templateLogo', UploadedFile::fake()->image('left.png', 128, 128))
            ->set('templateRightLogo', UploadedFile::fake()->image('right.png', 256, 256))
            ->call('saveSettings')->assertHasNoErrors();
        $birth = $this->birth($actor, 'VERIFIED');
        app(ManageBirthRegistration::class)->approve($this->activate('kepala_desa'), $birth);
        $original = app(VillageLetterPresentation::class)->for($birth->fresh());
        $this->assertNotNull($original['logo_image']);
        $this->assertNotNull($original['right_logo_image']);
        $this->assertNotSame($original['logo_path'], $original['right_logo_path']);
        $html = view('birth-registrations.print', ['registration' => $birth, 'presentation' => $original])->render();
        $this->assertStringContainsString('alt="Logo kiri"', $html);
        $this->assertStringContainsString('alt="Logo kanan"', $html);
        $this->assertStringContainsString('width: 20mm', $html);
        $this->assertStringContainsString('width: 16mm', $html);
        $this->assertPdfResponse($this->get(route('birth-registrations.print', $birth->uid)));
        $this->activate('operator_desa');
        $ui->call('openSettings')->assertSet('settings.logo_layout', 'dual')
            ->set('settings.logo_layout', 'single')->call('saveSettings')->assertHasNoErrors();
        $this->assertNull(app(VillageLetterPresentation::class)->for($this->birth($actor))['right_logo_image']);
        $this->assertSame($original, app(VillageLetterPresentation::class)->for($birth->fresh()));
        Storage::disk('local')->assertExists($original['right_logo_path']);
    }

    public function test_right_logo_has_its_own_validation_and_can_use_the_profile_automatically(): void
    {
        $actor = $this->activate('operator_desa');
        $profile = $this->profile($actor);
        $ui = Livewire::test(VillageLetterAssets::class, ['villageId' => $actor->scope_id])->call('openSettings')
            ->set('settings.logo_layout', 'dual')->set('settings.right_logo_source', 'custom')
            ->call('saveSettings')->assertHasErrors('right_logo')
            ->set('templateRightLogo', UploadedFile::fake()->create('invalid.pdf', 1, 'application/pdf'))
            ->call('saveSettings')->assertHasErrors('right_logo');
        $ui->set('templateRightLogo', null)->set('settings.right_logo_source', 'profile')
            ->set('settings.right_logo_size_mm', 40)->call('saveSettings')->assertHasErrors('right_logo_size_mm')
            ->set('settings.right_logo_size_mm', 17)->call('saveSettings')->assertHasNoErrors();
        $presentation = app(VillageLetterPresentation::class)->for($this->birth($actor));
        $this->assertSame($profile->logo_path, $presentation['right_logo_path']);
        $this->assertSame('public', $presentation['right_logo_disk']);
    }

    private function profile(User $actor): VillageProfileVersion
    {
        $logo = UploadedFile::fake()->image('logo-profile.png')->store('village-profiles', 'public');

        return VillageProfileVersion::create(['village_id' => $actor->scope_id, 'version' => 1, 'status' => 'APPROVED', 'is_current' => true, 'logo_path' => $logo, 'office_address' => 'Jalan Kantor Desa Nomor 1', 'phone' => '081234567890', 'email' => 'desa@example.test', 'area_unit' => 'KM2', 'created_by' => $actor->id]);
    }

    private function birth(User $actor, string $status = 'PENDING'): BirthRegistration
    {
        return BirthRegistration::create(['family_card_id' => FamilyCard::where('village_id', $actor->scope_id)->value('id'), 'registration_number' => 'TEMPLATE-'.str()->random(8), 'child_name' => 'Anak Uji', 'gender' => 'MALE', 'birth_date' => today()->subDays(2), 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor', 'reporter_relationship' => 'FATHER', 'status' => $status, 'approval_required' => true, 'submitted_by' => $actor->id]);
    }

    private function activate(string $code): User
    {
        $actor = User::where('username', $code)->firstOrFail();
        $this->actingAs($actor);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $actor->id]);

        return $actor;
    }
}
