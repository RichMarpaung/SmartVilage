<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProvisionSuperAdmin extends Command
{
    protected $signature = 'smart-village:provision-admin
        {--name= : Nama lengkap administrator}
        {--email= : Email administrator}
        {--username= : Username administrator}';

    protected $description = 'Membuat Super Admin pertama dengan password acak sekali pakai';

    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Nama lengkap')));
        $email = trim((string) ($this->option('email') ?: $this->ask('Email')));
        $username = trim((string) ($this->option('username') ?: $this->ask('Username')));

        $validated = validator(compact('name', 'email', 'username'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'username' => ['required', 'alpha_dash', 'min:3', 'max:64', 'unique:users,username'],
        ])->validate();
        $role = Role::query()->where('code', 'super_admin')->first();
        if (! $role) {
            throw ValidationException::withMessages(['role' => 'Role super_admin belum tersedia. Jalankan seeder referensi terlebih dahulu.']);
        }

        $temporaryPassword = Str::password(24, true, true, true, false);
        $user = User::query()->create([
            ...$validated,
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
            'password_changed_at' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->roles()->attach($role);

        $this->newLine();
        $this->warn('Password sementara hanya ditampilkan satu kali:');
        $this->line($temporaryPassword);
        $this->warn('Simpan melalui kanal aman. Administrator wajib menggantinya saat login pertama.');

        return self::SUCCESS;
    }
}
