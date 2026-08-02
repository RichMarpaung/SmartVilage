<?php

namespace App\Livewire;

use App\Actions\AuthenticatePortalUser;
use App\Models\FamilyCard;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class PortalLogin extends Component
{
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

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
            [$user, $roleCode, $portal] = app(AuthenticatePortalUser::class)->handle($this->login, $this->password);
        } catch (ValidationException $exception) {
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
            'smart_village_user_name' => $user->name,
            'smart_village_user_email' => $user->email,
        ]);

        return redirect()->route('dashboard');
    }

    public function render(): View
    {
        return view('livewire.portal-login', [
            'villageSummary' => $this->villageSummary(),
            'greeting' => $this->greeting(),
        ]);
    }

    private function greeting(): string
    {
        $hour = (int) now()->format('G');

        return match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };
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
