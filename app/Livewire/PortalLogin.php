<?php

namespace App\Livewire;

use App\Actions\AuthenticatePortalUser;
use App\Actions\RegisterCitizen;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Support\LoginCaptcha;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class PortalLogin extends Component
{
    use WithFileUploads;

    public string $login = '';

    public string $password = '';

    public string $captcha = '';

    public string $captchaImage = '';

    public bool $remember = false;

    public function mount(LoginCaptcha $captcha): void
    {
        $this->captchaImage = $captcha->generate();
    }

    public function refreshCaptcha(LoginCaptcha $captcha): void
    {
        $this->captcha = '';
        $this->resetErrorBag('captcha');
        $this->captchaImage = $captcha->generate();
        $this->dispatch('captcha-refreshed');
    }

    public bool $showRegistration = false;

    public $ktpPhoto = null;

    public string $ocrNotice = '';

    #[Locked]
    public ?string $ocrNik = null;

    public array $registrationForm = [
        'nik' => '',
        'family_card_number' => '',
        'email' => '',
        'password' => '',
        'password_confirmation' => '',
    ];

    public function openRegistration(): void
    {
        abort_if(Auth::check(), 403);
        $this->resetValidation();
        $this->reset('registrationForm', 'ktpPhoto', 'ocrNotice', 'ocrNik');
        $this->showRegistration = true;
    }

    public function closeRegistration(): void
    {
        $this->resetValidation();
        $this->reset('registrationForm', 'ktpPhoto', 'ocrNotice', 'ocrNik', 'showRegistration');
    }

    public function updatedKtpPhoto(RegisterCitizen $registration): void
    {
        $this->ocrNik = null;
        $this->validateKtpPhoto();
        $nik = $registration->readNik($this->ktpPhoto);
        $this->ocrNik = $nik;
        if ($nik !== null) {
            $this->registrationForm['nik'] = $nik;
        }
        $this->ocrNotice = $nik
            ? 'NIK terbaca dari foto. Periksa angkanya sebelum mengirim.'
            : 'NIK tidak terbaca jelas. Isi NIK secara manual; operator akan memeriksa foto KTP.';
    }

    public function register()
    {
        $this->validateKtpPhoto();
        [, $token] = app(RegisterCitizen::class)->handle(
            $this->registrationForm,
            $this->ktpPhoto,
            skipOcr: true,
            precomputedOcrNik: $this->ocrNik,
        );

        return redirect()->route('citizen-registration.status', $token);
    }

    private function validateKtpPhoto(): void
    {
        $this->validate(
            ['ktpPhoto' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096']],
            [
                'ktpPhoto.required' => 'Foto KTP wajib diunggah.',
                'ktpPhoto.image' => 'Berkas harus berupa foto KTP.',
                'ktpPhoto.mimes' => 'Foto KTP harus berformat JPG, PNG, atau WebP.',
                'ktpPhoto.max' => 'Ukuran foto KTP maksimal 4 MB.',
            ],
        );
    }

    public function authenticate()
    {
        $validator = Validator::make(
            ['login' => $this->login, 'password' => $this->password, 'captcha' => $this->captcha],
            [
                'login' => ['required', 'string', 'min:3'],
                'password' => ['required', 'string'],
                'captcha' => ['required', 'string'],
            ],
            [
                'login.required' => 'Email, username, atau no. HP wajib diisi.',
                'login.min' => 'Email, username, atau no. HP minimal 3 karakter.',
                'password.required' => 'Password wajib diisi.',
                'captcha.required' => 'Kode captcha wajib diisi.',
            ],
        );

        if ($validator->fails()) {
            $this->dispatch('login-failed', message: $validator->errors()->first());

            throw new ValidationException($validator);
        }

        $captchaService = app(LoginCaptcha::class);

        if (! $captchaService->verify($this->captcha)) {
            $this->captcha = '';
            $this->captchaImage = $captchaService->generate();
            $this->dispatch('captcha-refreshed');
            $this->dispatch('login-failed', message: 'Kode captcha tidak sesuai.');

            throw ValidationException::withMessages([
                'captcha' => 'Kode captcha tidak sesuai.',
            ]);
        }

        try {
            [$user, $roleCode, $portal] = app(AuthenticatePortalUser::class)->handle($this->login, $this->password);
        } catch (ValidationException $exception) {
            $this->captcha = '';
            $this->captchaImage = $captchaService->generate();
            $this->dispatch('captcha-refreshed');
            $this->dispatch('login-failed', message: $exception->validator->errors()->first());

            throw $exception;
        }

        Auth::login($user, $this->remember);
        session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        session([
            'smart_village_role' => $portal,
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->displayName(),
            'smart_village_user_email' => $user->email,
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Backward-compatible alias for existing callers and tests.
     */
    public function login()
    {
        return $this->authenticate();
    }

    public function render(): View
    {
        return view('livewire.portal-login', [
            'villageSummary' => $this->villageSummary(),
        ]);
    }

    private function villageSummary(): array
    {
        $registeredRws = NeighborhoodUnit::query()
            ->join('hamlets', 'hamlets.id', '=', 'neighborhood_units.hamlet_id')
            ->select('hamlets.village_id', 'neighborhood_units.rw')
            ->distinct();

        $latestUpdate = collect([
            FamilyCard::query()->max('updated_at'),
            Resident::query()->max('updated_at'),
            NeighborhoodUnit::query()->max('updated_at'),
        ])->filter()->max();

        return [
            'updated_at' => $latestUpdate
                ? Carbon::parse($latestUpdate)->locale('id')->translatedFormat('j F Y')
                : 'Belum ada data',
            'items' => [
                ['value' => FamilyCard::query()->where('status', 'ACTIVE')->count(), 'label' => 'Kepala Keluarga'],
                ['value' => Resident::query()->where('verification_status', 'VERIFIED')->where('life_status', 'ALIVE')->count(), 'label' => 'Warga Terdaftar'],
                ['value' => NeighborhoodUnit::query()->count(), 'label' => 'RT'],
                ['value' => DB::query()->fromSub($registeredRws, 'registered_rws')->count(), 'label' => 'RW'],
            ],
        ];
    }
}
