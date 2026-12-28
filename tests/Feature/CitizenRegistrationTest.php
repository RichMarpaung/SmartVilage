<?php

namespace Tests\Feature;

use App\Actions\RegisterCitizen;
use App\Contracts\OcrEngine;
use App\Livewire\CitizenRegistrationReview;
use App\Livewire\CitizenRegistrationStatus;
use App\Livewire\Dashboard;
use App\Livewire\PortalLogin;
use App\Models\CitizenRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Support\LoginCaptcha;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CitizenRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_registration_requires_a_matching_verified_resident_and_operator_approval(): void
    {
        $resident = $this->newResident();
        $this->mockOcr($resident->nik);

        $component = Livewire::test(PortalLogin::class)
            ->call('openRegistration')
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp.jpg'))
            ->set('registrationForm.nik', $resident->nik)
            ->set('registrationForm.family_card_number', $resident->family_card_number)
            ->set('registrationForm.email', 'warga.baru@example.test')
            ->set('registrationForm.password', 'PasswordBaru123')
            ->set('registrationForm.password_confirmation', 'PasswordBaru123')
            ->call('register')
            ->assertHasNoErrors();

        $registration = CitizenRegistration::query()->firstOrFail();
        $user = $registration->user;
        $this->assertFalse($user->is_active);
        $this->assertSame($resident->id, $user->resident_id);
        $this->assertSame('PENDING', $registration->status);
        $this->assertTrue(Storage::disk('local')->exists($registration->ktp_path));
        $this->assertGuest();
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'CITIZEN_REGISTRATION_SUBMITTED']);
        $component->assertRedirect();

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        Livewire::test(CitizenRegistrationReview::class)
            ->assertSee($resident->full_name)
            ->call('openDetail', $registration->uid)
            ->call('decide', 'APPROVED')
            ->assertHasNoErrors();
        $this->assertTrue($user->fresh()->is_active);
        $this->assertTrue($user->fresh()->hasRole('masyarakat'));
        $this->assertSame('APPROVED', $registration->fresh()->status);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'CITIZEN_REGISTRATION_APPROVED']);
    }

    public function test_registration_rejects_unknown_nik_and_mismatched_photo(): void
    {
        $resident = $this->newResident();
        $this->mockOcr('9999999999999999');
        Livewire::test(PortalLogin::class)
            ->call('openRegistration')
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp.jpg'))
            ->set('registrationForm.nik', $resident->nik)
            ->set('registrationForm.family_card_number', $resident->family_card_number)
            ->set('registrationForm.email', 'warga.baru@example.test')
            ->set('registrationForm.password', 'PasswordBaru123')
            ->set('registrationForm.password_confirmation', 'PasswordBaru123')
            ->call('register')
            ->assertHasErrors(['registrationForm.nik']);
        $this->assertDatabaseCount('citizen_registrations', 0);

        $this->mockOcr('9999999999999999');
        $this->expectException(ValidationException::class);
        app(RegisterCitizen::class)->handle($this->payload('9999999999999999', $resident->family_card_number), UploadedFile::fake()->image('ktp.jpg'));
    }

    public function test_tracking_link_is_private_and_other_village_operator_cannot_review(): void
    {
        $resident = $this->newResident();
        $this->mockOcr($resident->nik);
        [$registration, $token] = app(RegisterCitizen::class)->handle($this->payload($resident->nik, $resident->family_card_number), UploadedFile::fake()->image('ktp.jpg'));

        $this->get(route('citizen-registration.status', $token))->assertOk()->assertSee('Terkirim')->assertDontSee($resident->nik);
        $this->get(route('citizen-registration.status', str_repeat('x', 64)))->assertNotFound();
        $this->get(route('citizen-registration.ktp', $registration->uid))->assertRedirect(route('home'));

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $operator->update(['scope_id' => $resident->village_id + 999]);
        $this->actingAs($operator);
        $this->get(route('citizen-registration.ktp', $registration->uid))->assertForbidden();
        $this->withoutExceptionHandling();
        $this->expectException(ModelNotFoundException::class);
        Livewire::test(CitizenRegistrationReview::class)->call('openDetail', $registration->uid);
    }

    public function test_operator_can_request_a_new_photo_and_citizen_can_resubmit_it_from_tracking_link(): void
    {
        $resident = $this->newResident();
        $this->mockOcr($resident->nik);
        [$registration, $token] = app(RegisterCitizen::class)->handle($this->payload($resident->nik, $resident->family_card_number), UploadedFile::fake()->image('ktp.jpg'));
        $oldPath = $registration->ktp_path;

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        Livewire::test(CitizenRegistrationReview::class)
            ->call('openDetail', $registration->uid)
            ->set('reviewNote', 'Foto KTP kurang jelas.')
            ->call('decide', 'CORRECTION')
            ->assertHasNoErrors();
        $this->assertSame('CORRECTION', $registration->fresh()->status);
        $this->post(route('logout'));

        $this->get(route('citizen-registration.status', $token))->assertOk()->assertSee('Foto KTP kurang jelas.');
        Livewire::test(CitizenRegistrationStatus::class, ['token' => $token])
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp-baru.jpg'))
            ->call('resubmit')
            ->assertHasNoErrors();
        $this->assertSame('PENDING', $registration->fresh()->status);
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertTrue(Storage::disk('local')->exists($registration->fresh()->ktp_path));
    }

    public function test_mismatched_kk_does_not_create_an_account_and_pending_account_cannot_log_in(): void
    {
        $resident = $this->newResident();
        $this->mockOcr($resident->nik);

        try {
            app(RegisterCitizen::class)->handle($this->payload($resident->nik, '1111111111111111'), UploadedFile::fake()->image('ktp.jpg'));
            $this->fail('Mismatched family card should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('registrationForm.nik', $exception->errors());
        }
        $this->assertDatabaseCount('citizen_registrations', 0);
        app(RegisterCitizen::class)->handle($this->payload($resident->nik, $resident->family_card_number), UploadedFile::fake()->image('ktp.jpg'));
        $this->withSession([LoginCaptcha::SESSION_KEY => 'ABC23'])
            ->post(route('login.submit'), ['login' => 'warga.baru@example.test', 'password' => 'PasswordBaru123', 'captcha' => 'ABC23'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_unknown_nik_shows_office_guidance_and_rejection_requires_a_reason(): void
    {
        $this->mockOcr('9999999999999999');
        try {
            app(RegisterCitizen::class)->handle($this->payload('9999999999999999', '1111111111111111'), UploadedFile::fake()->image('ktp.jpg'));
            $this->fail('Unknown resident should fail.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('kantor desa/kelurahan', $exception->errors()['registrationForm.nik'][0]);
        }

        $resident = $this->newResident();
        $this->mockOcr($resident->nik);
        [$registration, $token] = app(RegisterCitizen::class)->handle($this->payload($resident->nik, $resident->family_card_number), UploadedFile::fake()->image('ktp.jpg'));
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        Livewire::test(CitizenRegistrationReview::class)
            ->call('openDetail', $registration->uid)
            ->call('decide', 'REJECTED')
            ->assertHasErrors(['reviewNote'])
            ->set('reviewNote', 'Foto tidak memperlihatkan identitas yang sesuai.')
            ->call('decide', 'REJECTED')
            ->assertHasNoErrors();
        $this->assertFalse($registration->user->fresh()->is_active);
        $this->post(route('logout'));
        $this->get(route('citizen-registration.status', $token))->assertOk()->assertSee('Ditolak')->assertSee('Foto tidak memperlihatkan identitas');
    }

    public function test_operator_has_review_menu_and_citizen_does_not(): void
    {
        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa']);
        Livewire::test(Dashboard::class)
            ->assertSee('Registrasi Masyarakat')
            ->call('showPage', 'citizen_registrations')
            ->assertSee('Periksa foto KTP');

        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();
        $this->actingAs($citizen);
        session(['smart_village_role' => 'citizen', 'smart_village_role_code' => 'masyarakat']);
        Livewire::test(Dashboard::class)->assertDontSee('Registrasi Masyarakat');
    }

    public function test_nik_is_shown_as_ocr_result_and_manual_field_appears_only_if_ocr_fails(): void
    {
        $this->mockOcr('7312020303900003');
        Livewire::test(PortalLogin::class)
            ->call('openRegistration')
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp.jpg'))
            ->assertSee('NIK terbaca dari foto KTP')
            ->assertSee('7312020303900003')
            ->assertDontSee('wire:model="registrationForm.nik"', false);

        $this->mock(OcrEngine::class)->shouldReceive('recognize')->andReturn(['text' => 'Tidak terbaca', 'confidence' => null, 'searchable_pdf_path' => null]);
        Livewire::test(PortalLogin::class)
            ->call('openRegistration')
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp.jpg'))
            ->assertSee('NIK sesuai KTP')
            ->assertSee('wire:model="registrationForm.nik"', false);
    }

    public function test_empty_registration_shows_visible_upload_error(): void
    {
        Livewire::test(PortalLogin::class)
            ->call('openRegistration')
            ->call('register')
            ->assertHasErrors(['ktpPhoto'])
            ->assertSee('Foto KTP wajib diunggah.');
    }

    private function newResident(): Resident
    {
        $base = Resident::query()->firstOrFail();
        $resident = $base->replicate();
        $resident->uid = null;
        $resident->nik = '7312020303900003';
        $resident->family_card_id = null;
        $resident->family_card_number = '7312020303900000';
        $resident->full_name = 'Warga Pendaftar';
        $resident->save();

        return $resident;
    }

    private function payload(string $nik, string $kk): array
    {
        return ['nik' => $nik, 'family_card_number' => $kk, 'email' => 'warga.baru@example.test', 'password' => 'PasswordBaru123', 'password_confirmation' => 'PasswordBaru123'];
    }

    private function mockOcr(string $nik): void
    {
        $this->mock(OcrEngine::class)->shouldReceive('recognize')->andReturn(['text' => 'NIK: '.$nik, 'confidence' => null, 'searchable_pdf_path' => null]);
    }
}
