<?php

namespace App\Livewire;

use App\Actions\AuthenticatePortalUser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

class LoginForm extends Component
{
    public string $role = 'citizen';

    #[Validate('required|string|min:3')]
    public string $login = '';

    #[Validate('required|string')]
    public string $password = '';

    public array $roles = [
        'citizen' => [
            'label' => 'Masyarakat',
            'headline' => 'Masuk ke layanan warga',
            'description' => 'Pantau pengajuan surat dan layanan desa dari satu tempat.',
            'icon' => 'user',
            'allowed_roles' => ['masyarakat'],
        ],
        'village' => [
            'label' => 'Desa',
            'headline' => 'Masuk ke dashboard desa',
            'description' => 'Kelola pelayanan, penduduk, dan administrasi kantor desa.',
            'icon' => 'building',
            'allowed_roles' => [
                'kepala_desa',
                'sekretaris_desa',
                'kaur_tata_usaha',
                'kasi_pemerintahan',
                'operator_desa',
                'petugas_loket',
                'operator_pelayanan',
            ],
        ],
        'district' => [
            'label' => 'Kecamatan',
            'headline' => 'Masuk ke dashboard kecamatan',
            'description' => 'Koordinasikan dan rekap data layanan antar desa.',
            'icon' => 'landmark',
            'allowed_roles' => ['admin_kecamatan'],
        ],
        'regency' => [
            'label' => 'Kabupaten',
            'headline' => 'Masuk ke monitoring kabupaten',
            'description' => 'Lihat rekap layanan dan statistik desa secara ringkas.',
            'icon' => 'map',
            'allowed_roles' => ['admin_kabupaten'],
        ],
    ];

    public function mount(string $role): void
    {
        abort_unless(array_key_exists($role, $this->roles), 404);

        $this->role = $role;
    }

    public function login()
    {
        $validator = Validator::make(
            ['login' => $this->login, 'password' => $this->password],
            [
                'login' => ['required', 'string', 'min:3'],
                'password' => ['required', 'string'],
            ],
            [
                'login.required' => 'Email, username, atau no. HP wajib diisi.',
                'login.min' => 'Email, username, atau no. HP minimal 3 karakter.',
                'password.required' => 'Password wajib diisi.',
            ],
        );

        if ($validator->fails()) {
            $this->dispatch('login-failed', message: $validator->errors()->first());

            throw new ValidationException($validator);
        }

        try {
            [$user, $roleCode] = app(AuthenticatePortalUser::class)->handle($this->role, $this->login, $this->password);
        } catch (ValidationException $exception) {
            $this->dispatch('login-failed', message: $exception->validator->errors()->first());

            throw $exception;
        }

        Auth::login($user);
        $user->forceFill(['last_login_at' => now()])->save();

        session([
            'smart_village_role' => $this->role,
            'smart_village_role_code' => $roleCode,
            'smart_village_user_id' => $user->id,
            'smart_village_user_name' => $user->name,
            'smart_village_user_email' => $user->email,
        ]);

        return redirect()->route('dashboard');
    }

    public function render(): View
    {
        return view('livewire.login-form', [
            'roleData' => $this->roles[$this->role],
        ]);
    }
}
