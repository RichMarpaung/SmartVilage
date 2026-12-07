<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait ManagesCitizenAccountSettings
{
    public string $accountUsername = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public ?string $accountNotice = null;

    public ?string $accountError = null;

    public bool $showPasswordForm = false;

    public function initAccountSettings(): void
    {
        $this->accountUsername = auth()->user()?->username ?? '';
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->accountNotice = null;
        $this->accountError = null;
    }

    public function togglePasswordForm(): void
    {
        $this->showPasswordForm = ! $this->showPasswordForm;
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->accountNotice = null;
        $this->accountError = null;
    }

    public function saveAccountSettings(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user, 401);

        $rules = [
            'accountUsername' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ];

        $messages = [
            'accountUsername.required' => 'Username wajib diisi.',
            'accountUsername.min' => 'Username minimal 3 karakter.',
            'accountUsername.max' => 'Username maksimal 50 karakter.',
            'accountUsername.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'accountUsername.unique' => 'Username sudah digunakan oleh akun lain.',
        ];

        $isChangingPassword = filled($this->newPassword) || filled($this->currentPassword);

        if ($isChangingPassword) {
            $rules['currentPassword'] = ['required', 'string'];
            $rules['newPassword'] = ['required', 'string', 'confirmed', Password::min(8)];

            $messages['currentPassword.required'] = 'Password saat ini wajib diisi jika ingin mengubah password.';
            $messages['newPassword.required'] = 'Password baru wajib diisi.';
            $messages['newPassword.confirmed'] = 'Konfirmasi password baru tidak cocok.';
            $messages['newPassword.min'] = 'Password baru minimal 8 karakter.';
        }

        $validated = $this->validate($rules, $messages);

        if ($isChangingPassword) {
            if (! Hash::check($this->currentPassword, $user->password)) {
                $this->addError('currentPassword', 'Password saat ini tidak sesuai.');
                $this->accountError = 'Password saat ini tidak sesuai.';

                return;
            }

            $user->password = $this->newPassword;
            $user->password_changed_at = now();
            $user->must_change_password = false;
        }

        $user->username = $validated['accountUsername'];
        $user->save();

        session(['smart_village_user_name' => $user->name]);

        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->showPasswordForm = false;
        $this->accountNotice = $isChangingPassword
            ? 'Username dan password berhasil diperbarui.'
            : 'Username berhasil diperbarui.';
        $this->accountError = null;
    }
}
