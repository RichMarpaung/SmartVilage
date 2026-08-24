<?php

namespace Tests\Feature;

use App\Actions\AuthenticatePortalUser;
use App\Actions\RevokeUserSessions;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear($this->loginThrottleKey('operator_desa'));
    }

    public function test_private_routes_require_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('home'));
        $this->post(route('logout'))->assertRedirect(route('home'));
    }

    public function test_inactive_authenticated_user_is_logged_out_on_the_next_request(): void
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertFalse($user->fresh()->hasPermission('population.view'));
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                app(AuthenticatePortalUser::class)->handle('operator_desa', 'password-salah');
            } catch (ValidationException) {
            }
        }

        try {
            app(AuthenticatePortalUser::class)->handle('operator_desa', 'password-salah');
            $this->fail('Login seharusnya dibatasi.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Terlalu banyak percobaan masuk', $exception->getMessage());
        }

        $this->assertDatabaseHas('login_audits', [
            'identifier' => 'operator_desa',
            'failure_reason' => 'THROTTLED',
        ]);
    }

    public function test_forced_password_change_blocks_dashboard_until_password_is_replaced(): void
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();
        $user->update(['must_change_password' => true, 'password_changed_at' => null]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.change'));

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'PasswordBaru2026',
                'password_confirmation' => 'PasswordBaru2026',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);
        $this->assertTrue(Hash::check('PasswordBaru2026', $user->password));
    }

    public function test_session_revocation_deletes_database_sessions_and_rotates_remember_token(): void
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();
        $oldToken = $user->remember_token;
        $sessionId = Str::random(40);
        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);

        app(RevokeUserSessions::class)->handle($user);

        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
    }

    public function test_demo_seeder_is_blocked_in_production(): void
    {
        $originalEnvironment = $this->app->environment();
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->expectException(RuntimeException::class);
            app(DemoSeeder::class)->run();
        } finally {
            $this->app->detectEnvironment(fn () => $originalEnvironment);
        }
    }

    public function test_private_routes_send_no_store_security_headers(): void
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();

        $this->actingAs($user)
            ->withSession([
                'smart_village_role' => 'village',
                'smart_village_role_code' => 'operator_desa',
                'smart_village_user_id' => $user->id,
            ])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_removed_active_role_clears_portal_session_on_next_request(): void
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();
        $user->roles()->detach();

        $this->actingAs($user)
            ->withSession([
                'smart_village_role' => 'village',
                'smart_village_role_code' => 'operator_desa',
                'smart_village_user_id' => $user->id,
            ])
            ->get(route('dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionMissing('smart_village_role_code');
    }

    public function test_first_admin_provisioning_uses_a_one_time_random_password(): void
    {
        $this->artisan('smart-village:provision-admin', [
            '--name' => 'Administrator Produksi',
            '--email' => 'admin.production@example.test',
            '--username' => 'admin_production',
        ])
            ->expectsOutputToContain('Password sementara hanya ditampilkan satu kali')
            ->assertSuccessful();

        $user = User::query()->where('username', 'admin_production')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertFalse(Hash::check('password', $user->password));
    }

    private function loginThrottleKey(string $login): string
    {
        return 'login:'.hash('sha256', strtolower(trim($login)).'|127.0.0.1');
    }
}
