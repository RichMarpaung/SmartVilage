<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use App\Support\ApplicationBranding;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_authenticated_logo_follows_account_region_and_falls_back_to_parent_region(): void
    {
        $village = Village::with('district.regency.province')->where('name', 'Jampu')->firstOrFail();
        $regency = $village->district->regency;
        $province = $regency->province;
        $province->update(['logo_path' => UploadedFile::fake()->image('province.png')->store('regional-logos/province', 'local')]);
        $regency->update(['logo_path' => UploadedFile::fake()->image('regency.png')->store('regional-logos/regency', 'local')]);
        $branding = app(ApplicationBranding::class);

        $regencyUser = $this->activate('admin_kabupaten');
        $this->assertSame('Logo Kabupaten '.$regency->name, $branding->for($regencyUser)['alt']);
        Livewire::test(Dashboard::class)->assertSee('Logo Kabupaten '.$regency->name);

        $districtUser = $this->activate('admin_kecamatan');
        $this->assertSame('Logo Kabupaten '.$regency->name, $branding->for($districtUser)['alt']);

        $villageUser = $this->activate('operator_desa');
        $this->assertSame('Logo Kabupaten '.$regency->name, $branding->for($villageUser)['alt']);
        $profileLogo = UploadedFile::fake()->image('village.png')->store('village-profiles', 'public');
        VillageProfileVersion::create(['village_id' => $village->id, 'version' => 1, 'status' => 'APPROVED', 'is_current' => true, 'logo_path' => $profileLogo, 'created_by' => $villageUser->id]);
        $this->assertSame('Logo Desa '.$village->name, $branding->for($villageUser)['alt']);
        Livewire::test(Dashboard::class)->assertSee('Logo Desa '.$village->name);

        $citizen = $this->activate('masyarakat');
        $this->assertSame('Logo Desa '.$village->name, $branding->for($citizen)['alt']);
        $this->assertSame('Logo Provinsi '.$province->name, $branding->for($regencyUser->forceFill(['scope_type' => 'province', 'scope_id' => $province->id]))['alt']);
        $this->assertNull($branding->for($this->activate('super_admin')));
    }

    public function test_missing_logos_keep_the_default_application_icon(): void
    {
        $user = $this->activate('operator_desa');
        $this->assertNull(app(ApplicationBranding::class)->for($user));
        Livewire::test(Dashboard::class)->assertDontSee('alt="Logo Desa', false);
    }

    private function activate(string $code): User
    {
        $user = User::where('username', $code)->firstOrFail();
        $this->actingAs($user);
        $user->useActiveRole($code);
        session(['smart_village_role' => $code === 'masyarakat' ? 'citizen' : ($code === 'super_admin' ? 'super-admin' : ($user->scope_type === 'village' ? 'village' : $user->scope_type)), 'smart_village_role_code' => $code, 'smart_village_user_id' => $user->id, 'smart_village_user_name' => $user->name]);

        return $user;
    }
}
