<?php

namespace Tests\Feature;

use App\Actions\ManageVillageLetterAssets;
use App\Livewire\RegionalLogos;
use App\Livewire\SettingsWorkspace;
use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterTemplate;
use App\Support\VillageLetterPresentation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class RegionalLogosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_only_superadmin_can_upload_regional_logos_and_letters_use_matching_regions(): void
    {
        $operator = $this->activate('operator_desa');
        Livewire::test(RegionalLogos::class)->assertForbidden();
        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_regional_logos'])->assertForbidden();
        $village = Village::with('district.regency.province')->findOrFail($operator->scope_id);
        $this->expectException(ValidationException::class);
        app(ManageVillageLetterAssets::class)->template($operator, $village->id, [...LetterTemplate::defaults(), 'logo_source' => 'province', 'signature_alignment' => 'right']);
    }

    public function test_superadmin_uploads_province_and_regency_logos_for_letter_headers(): void
    {
        $village = Village::with('district.regency.province')->where('name', 'Jampu')->firstOrFail();
        $province = $village->district->regency->province;
        $regency = $village->district->regency;
        $admin = $this->activate('super_admin');
        Livewire::test(SettingsWorkspace::class, ['section' => 'settings_regional_logos'])->assertSeeLivewire(RegionalLogos::class);
        Livewire::test(RegionalLogos::class)
            ->call('selectRegion', $province->id)
            ->set('logo', UploadedFile::fake()->image('provinsi.png'))
            ->call('save')->assertHasNoErrors()
            ->call('setType', 'regency')
            ->call('selectRegion', $regency->id)
            ->set('logo', UploadedFile::fake()->image('kabupaten.png'))
            ->call('save')->assertHasNoErrors();

        $provincePath = $province->fresh()->logo_path;
        $regencyPath = $regency->fresh()->logo_path;
        Storage::disk('local')->assertExists($provincePath);
        Storage::disk('local')->assertExists($regencyPath);
        $this->assertDatabaseHas('user_activity_logs', ['actor_id' => $admin->id, 'action' => 'REGIONAL_LOGO_UPDATED']);

        $operator = $this->activate('operator_desa');
        app(ManageVillageLetterAssets::class)->template($operator, $village->id, [
            ...LetterTemplate::defaults(), 'logo_layout' => 'dual', 'logo_source' => 'province',
            'right_logo_source' => 'regency', 'signature_alignment' => 'right',
        ]);
        $birth = BirthRegistration::create([
            'family_card_id' => FamilyCard::where('village_id', $village->id)->value('id'),
            'registration_number' => 'REGIONAL-LOGO-TEST', 'child_name' => 'Anak Uji', 'gender' => 'MALE',
            'birth_date' => today()->subDays(2), 'birth_place' => 'Desa', 'reporter_name' => 'Pelapor',
            'reporter_relationship' => 'FATHER', 'status' => 'PENDING', 'approval_required' => true,
            'submitted_by' => $operator->id,
        ]);
        $presentation = app(VillageLetterPresentation::class)->for($birth);
        $this->assertSame($provincePath, $presentation['logo_path']);
        $this->assertSame($regencyPath, $presentation['right_logo_path']);
        $this->assertNotNull($presentation['logo_image']);
        $this->assertNotNull($presentation['right_logo_image']);
        $preview = LetterTemplate::preview($village->id, [...LetterTemplate::defaults(), 'logo_layout' => 'dual', 'logo_source' => 'province', 'right_logo_source' => 'regency'], 'birth');
        $this->assertStringContainsString('data:image/png;base64,', $preview);
    }

    private function activate(string $code): User
    {
        $actor = User::where('username', $code)->firstOrFail();
        $this->actingAs($actor);
        session(['smart_village_role' => $code === 'super_admin' ? 'super-admin' : 'village', 'smart_village_role_code' => $code, 'smart_village_user_id' => $actor->id]);

        return $actor;
    }
}
