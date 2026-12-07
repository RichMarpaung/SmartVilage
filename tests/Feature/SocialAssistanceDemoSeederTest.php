<?php

namespace Tests\Feature;

use App\Livewire\CitizenSocialAssistance;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SocialAssistanceDemoSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SocialAssistanceDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(TestCitizenSeeder::class);
    }

    public function test_social_assistance_demo_seeder_runs_and_is_idempotent(): void
    {
        // Jalankan seeder pertama kali
        $this->seed(SocialAssistanceDemoSeeder::class);

        $initialProgramsCount = SocialAssistanceProgram::query()->count();
        $initialAppsCount = SocialAssistanceApplication::query()->count();
        $initialDistCount = SocialAssistanceDistribution::query()->count();

        $this->assertGreaterThan(0, $initialProgramsCount);
        $this->assertGreaterThan(0, $initialAppsCount);
        $this->assertGreaterThan(0, $initialDistCount);

        // Jalankan seeder kedua kali (harus idempotent tanpa error)
        $this->seed(SocialAssistanceDemoSeeder::class);

        $this->assertSame($initialProgramsCount, SocialAssistanceProgram::query()->count());
        $this->assertSame($initialAppsCount, SocialAssistanceApplication::query()->count());
        $this->assertSame($initialDistCount, SocialAssistanceDistribution::query()->count());
    }

    public function test_seeded_citizen_can_view_seeded_social_assistance(): void
    {
        $this->seed(SocialAssistanceDemoSeeder::class);

        $citizen = User::query()->where('username', 'masyarakat')->with('resident.familyCard')->firstOrFail();
        $this->actingAs($citizen);
        session([
            'smart_village_role' => 'citizen',
            'smart_village_role_code' => 'masyarakat',
            'smart_village_user_id' => $citizen->id,
            'smart_village_user_name' => $citizen->name,
            'smart_village_user_email' => $citizen->email,
        ]);

        Livewire::test(CitizenSocialAssistance::class)
            ->assertSee('Bantuan Langsung Tunai Dana Desa')
            ->assertSee('Disalurkan Sebagian')
            ->assertSee('Rp 300.000');
    }
}
