<?php

namespace Tests\Feature;

use App\Livewire\PortalLogin;
use App\Support\LoginCaptcha;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestCitizenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_generates_captcha_image_and_session_code(): void
    {
        $component = Livewire::test(PortalLogin::class);

        $code = session(LoginCaptcha::SESSION_KEY);
        $this->assertIsString($code);
        $this->assertSame(5, strlen($code));
        $this->assertStringStartsWith('data:image/', $component->get('captchaImage'));
    }

    public function test_login_rejects_wrong_captcha_and_regenerates_code(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $component = Livewire::test(PortalLogin::class);
        $firstCode = session(LoginCaptcha::SESSION_KEY);

        $component
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'password')
            ->set('captcha', 'WRONG')
            ->call('authenticate')
            ->assertHasErrors(['captcha'])
            ->assertDispatched('login-failed')
            ->assertDispatched('captcha-refreshed')
            ->assertSet('captcha', '');

        $this->assertGuest();
        $this->assertNotSame($firstCode, session(LoginCaptcha::SESSION_KEY));
    }

    public function test_login_accepts_case_insensitive_captcha_and_consumes_session_code(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $component = Livewire::test(PortalLogin::class);
        $code = (string) session(LoginCaptcha::SESSION_KEY);

        $component
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'password')
            ->set('captcha', strtolower($code))
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertNull(session(LoginCaptcha::SESSION_KEY));
    }

    public function test_refresh_captcha_rotates_code_and_clears_error(): void
    {
        $component = Livewire::test(PortalLogin::class);
        $firstCode = session(LoginCaptcha::SESSION_KEY);
        $firstImage = $component->get('captchaImage');

        $component
            ->set('captcha', 'WRONG')
            ->call('refreshCaptcha')
            ->assertSet('captcha', '')
            ->assertDispatched('captcha-refreshed');

        $this->assertNotSame($firstCode, session(LoginCaptcha::SESSION_KEY));
        $this->assertNotSame($firstImage, $component->get('captchaImage'));
    }

    public function test_wrong_password_rotates_captcha_to_prevent_replay(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $component = Livewire::test(PortalLogin::class);
        $firstCode = (string) session(LoginCaptcha::SESSION_KEY);

        $component
            ->set('login', 'admin.kabupaten@smart-village.test')
            ->set('password', 'salah')
            ->set('captcha', $firstCode)
            ->call('authenticate')
            ->assertHasErrors(['login'])
            ->assertDispatched('captcha-refreshed');

        $this->assertGuest();
        $this->assertNotSame($firstCode, session(LoginCaptcha::SESSION_KEY));
    }

    public function test_standard_post_login_requires_valid_captcha(): void
    {
        $this->seed([DatabaseSeeder::class, TestCitizenSeeder::class]);

        $this->from(route('home'))
            ->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), [
                'login' => 'masyarakat@smart-village.test',
                'password' => 'password',
                'captcha' => 'SALAH',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }
}
