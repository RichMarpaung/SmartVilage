# Unified Login Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Satu form login di halaman `/` tanpa pemilihan role — akun menentukan portal dan dashboard secara otomatis — dengan polesan UI/UX bernuansa smart village.

**Architecture:** `AuthenticatePortalUser` menjadi portal-less (deteksi portal dari role user dengan urutan prioritas). Komponen Livewire baru `PortalLogin` menggantikan `RolePicker` + `LoginForm`, menyatukan hero desa (kiri) dan form login (kanan) di satu halaman. Route `/login/{role}` dihapus, diganti `POST /login` sebagai fallback non-JS.

**Tech Stack:** Laravel 12, Livewire, Alpine.js, Tailwind CSS (compiled via Vite), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-08-02-unified-login-design.md`

## Global Constraints

- Semua copy UI berbahasa Indonesia.
- Session keys TIDAK berubah: `smart_village_role`, `smart_village_role_code`, `smart_village_user_id`, `smart_village_user_name`, `smart_village_user_email`.
- Nilai `smart_village_role` tetap salah satu dari: `super-admin`, `citizen`, `village`, `district`, `regency` (dashboard bergantung pada nilai ini).
- Prioritas portal multi-role: `super-admin` > `regency` > `district` > `village` > `citizen`.
- Working tree berisi banyak modifikasi TIDAK terkait fitur ini. `git add` hanya file yang disebut plan ini — JANGAN `git add -A` / `git add .`.
- Setiap perubahan class Tailwind baru di Blade wajib diikuti `npx vite build` (project ini serve bundle hasil compile, bukan dev server).
- Validasi Blade dengan `php -l <file>`, BUKAN `php artisan view:cache`.
- Jangan menaruh `@disabled`/`@checked` di dalam tag `<x-...>`; gunakan `:disabled="..."`.
- Test suite: `php artisan test` (semua hijau di akhir setiap task).

---

### Task 1: Backend + komponen login terpadu

Satu unit atomik: action, routes, komponen Livewire, view fungsional, dan semua test harus berubah bersama agar suite tetap hijau.

**Files:**
- Modify: `app/Actions/AuthenticatePortalUser.php`
- Modify: `routes/web.php`
- Modify: `app/Livewire/Dashboard.php` (baris ~67: `redirectRoute('role-picker')`)
- Create: `app/Livewire/PortalLogin.php`
- Create: `resources/views/livewire/portal-login.blade.php`
- Create: `resources/views/pages/home.blade.php`
- Delete: `app/Livewire/RolePicker.php`, `app/Livewire/LoginForm.php`, `resources/views/pages/role-picker.blade.php`, `resources/views/pages/login.blade.php`, `resources/views/livewire/role-picker.blade.php`, `resources/views/livewire/login-form.blade.php`
- Test: `tests/Feature/SmartVillageAppTest.php`, `tests/Feature/UserManagementTest.php`

**Interfaces:**
- Produces: `AuthenticatePortalUser::handle(string $login, string $password): array{0: User, 1: string $roleCode, 2: string $portal}` — dipakai route `POST /login` dan `PortalLogin::login()`.
- Produces: route name `home` (menggantikan `role-picker`), route name `login.submit` = `POST /login` (tanpa parameter).
- Produces: komponen `App\Livewire\PortalLogin` dengan properti publik `$login`, `$password`, `$remember` dan method `login()`.

- [ ] **Step 1: Tulis test yang gagal — action portal-less** di `tests/Feature/UserManagementTest.php`

Ubah test lama `test_successful_and_failed_login_attempts_are_audited_without_passwords` dan tambah dua test baru. Tambahkan import `App\Models\Role` bila belum ada.

```php
public function test_successful_and_failed_login_attempts_are_audited_without_passwords(): void
{
    try {
        app(AuthenticatePortalUser::class)->handle('operator_desa', 'password-salah');
    } catch (ValidationException) {
    }
    app(AuthenticatePortalUser::class)->handle('operator_desa', 'password');

    $this->assertDatabaseHas('login_audits', ['identifier' => 'operator_desa', 'status' => 'FAILED', 'failure_reason' => 'INVALID_CREDENTIALS', 'portal' => 'unified']);
    $this->assertDatabaseHas('login_audits', ['identifier' => 'operator_desa', 'status' => 'SUCCESS', 'failure_reason' => null, 'portal' => 'village']);
    $this->assertDatabaseMissing('login_audits', ['identifier' => 'password-salah']);
}

public function test_unified_login_picks_highest_priority_portal_for_multi_role_account(): void
{
    $user = User::query()->where('username', 'masyarakat')->firstOrFail();
    $operatorRole = Role::query()->where('code', 'operator_desa')->firstOrFail();
    $user->roles()->syncWithoutDetaching([$operatorRole->id]);

    [$authUser, $roleCode, $portal] = app(AuthenticatePortalUser::class)->handle('masyarakat', 'password');

    $this->assertSame('village', $portal);
    $this->assertSame('operator_desa', $roleCode);
    $this->assertTrue($authUser->is($user));
}

public function test_unified_login_rejects_account_without_any_portal_role(): void
{
    $user = User::query()->where('username', 'masyarakat')->firstOrFail();
    $user->roles()->detach();

    try {
        app(AuthenticatePortalUser::class)->handle('masyarakat', 'password');
        $this->fail('ValidationException was expected.');
    } catch (ValidationException) {
    }

    $this->assertDatabaseHas('login_audits', ['identifier' => 'masyarakat', 'status' => 'FAILED', 'failure_reason' => 'NO_PORTAL_ROLE', 'portal' => 'unified']);
}
```

- [ ] **Step 2: Jalankan — pastikan gagal**

Run: `php artisan test --filter=UserManagementTest`
Expected: FAIL (signature `handle()` masih menerima 3 argumen).

- [ ] **Step 3: Refactor `AuthenticatePortalUser`**

Ganti method `handle()` (konstanta `PORTALS` tetap, tambah `PORTAL_PRIORITY`):

```php
public const PORTAL_PRIORITY = ['super-admin', 'regency', 'district', 'village', 'citizen'];

/**
 * @return array{0: User, 1: string, 2: string}
 */
public function handle(string $login, string $password): array
{
    $user = User::query()
        ->where('email', $login)
        ->orWhere('username', $login)
        ->orWhere('phone', $login)
        ->with('roles')
        ->first();

    if (! $user || ! Hash::check($password, $user->password)) {
        $this->recordAttempt('unified', $login, $user, 'FAILED', 'INVALID_CREDENTIALS');
        throw ValidationException::withMessages([
            'login' => 'Identitas atau password tidak sesuai.',
        ]);
    }

    if (! $user->is_active) {
        $this->recordAttempt('unified', $login, $user, 'FAILED', 'INACTIVE_ACCOUNT');
        throw ValidationException::withMessages([
            'login' => 'Akun tidak aktif.',
        ]);
    }

    $roleCodes = $user->roles->pluck('code')->all();

    foreach (self::PORTAL_PRIORITY as $portal) {
        $matched = array_values(array_intersect(self::PORTALS[$portal]['allowed_roles'], $roleCodes));

        if ($matched !== []) {
            $this->recordAttempt($portal, $login, $user, 'SUCCESS');

            return [$user, $matched[0], $portal];
        }
    }

    $this->recordAttempt('unified', $login, $user, 'FAILED', 'NO_PORTAL_ROLE');
    throw ValidationException::withMessages([
        'login' => 'Akun ini belum memiliki akses portal. Hubungi operator desa.',
    ]);
}
```

Hapus `abort_unless(...)` lama di awal `handle()`. `recordAttempt()` tidak berubah.

- [ ] **Step 4: Jalankan — action hijau**

Run: `php artisan test --filter=UserManagementTest`
Expected: PASS.

- [ ] **Step 5: Perbarui `routes/web.php`**

Hapus array `$portalRoles`, route `GET /login/{role}`, `POST /login/{role}`. Ganti dengan:

```php
Route::get('/', function () {
    if (session()->has('smart_village_role')) {
        return redirect()->route('dashboard');
    }

    return view('pages.home');
})->name('home');

Route::post('/login', function (Request $request, AuthenticatePortalUser $authenticate) {
    $credentials = $request->validate([
        'login' => ['required', 'string', 'min:3'],
        'password' => ['required', 'string'],
    ]);

    [$user, $roleCode, $portal] = $authenticate->handle($credentials['login'], $credentials['password']);

    Auth::login($user, $request->boolean('remember'));
    $request->session()->regenerate();
    $user->forceFill(['last_login_at' => now()])->save();

    session([
        'smart_village_role' => $portal,
        'smart_village_role_code' => $roleCode,
        'smart_village_user_id' => $user->id,
        'smart_village_user_name' => $user->name,
        'smart_village_user_email' => $user->email,
    ]);

    return redirect()->route('dashboard');
})->name('login.submit');
```

Ubah redirect logout di akhir file: `return redirect()->route('role-picker');` → `return redirect()->route('home');`

- [ ] **Step 6: Perbarui `app/Livewire/Dashboard.php`**

Baris ~67: `$this->redirectRoute('role-picker');` → `$this->redirectRoute('home');`

- [ ] **Step 7: Buat `app/Livewire/PortalLogin.php`**

Gabungan `villageSummary()` dari `RolePicker` + `login()` dari `LoginForm` (tanpa role):

```php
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
```

Catatan: method `login()` dan properti `$login` memang berdampingan — pola yang sama sudah dipakai `LoginForm` lama dan valid di Livewire.

- [ ] **Step 8: Buat `resources/views/pages/home.blade.php`**

```blade
<x-layouts.app title="Masuk - Smart Village">
    <livewire:portal-login />
</x-layouts.app>
```

- [ ] **Step 9: Buat `resources/views/livewire/portal-login.blade.php`**

Basis: salin `resources/views/livewire/role-picker.blade.php`. Bagian KIRI (background, brand, headline, kartu statistik — baris 1–72 file lama) dipertahankan apa adanya pada task ini. Bagian `<aside>` (baris 74–174 lama) diganti seluruhnya dengan form login berikut. Toast error mengikuti pola `login-form.blade.php` lama (Alpine `login-failed` listener) dan dipasang pada elemen `<main>`:

Pada tag `<main>` tambahkan atribut Alpine toast (salin dari `login-form.blade.php` baris 2–12): `x-data="{ toastOpen: false, ... }"` dan `x-on:login-failed.window="showToast($event.detail.message)"`, lalu sisipkan markup toast (baris 26–39 file lama, ganti kelas posisi menjadi `fixed right-4 top-4 z-50 ...` sama persis) tepat setelah div wash terakhir.

```blade
<aside class="animate-fade relative flex max-h-[calc(100dvh-2rem)] min-w-0 flex-col overflow-hidden rounded-[2.25rem] border border-white/80 bg-white/95 p-6 shadow-[0_40px_100px_-40px_rgba(6,78,59,0.45)] backdrop-blur-md sm:max-h-[calc(100dvh-3rem)] sm:p-7 lg:max-h-none lg:w-[520px] lg:shrink-0 lg:justify-center lg:rounded-l-[2.25rem] lg:rounded-r-none lg:border-0 lg:p-12 [animation-delay:0.1s]">
    {{-- Ornamen pohon desa di sudut kanan atas (identik dengan sebelumnya) --}}
    <img
        src="{{ asset('images/village-tree.png') }}"
        alt=""
        aria-hidden="true"
        class="pointer-events-none absolute right-0 top-0 h-56 w-56 max-w-none translate-x-[12%] select-none object-contain sm:h-64 sm:w-64"
    >

    <div class="relative shrink-0">
        <p class="flex items-center gap-2 text-sm font-semibold text-emerald-600">
            <x-icon name="sun" class="h-4 w-4" />
            {{ $greeting }} 👋
        </p>
        <h2 class="mt-1.5 text-[1.85rem] font-bold leading-tight tracking-tight text-stone-900 sm:text-[2rem]">Masuk ke Smart Village</h2>
        <p class="mt-1.5 max-w-sm text-sm leading-6 text-stone-500">Satu akun untuk semua layanan — sistem otomatis mengenali peran Anda.</p>
    </div>

    <form data-login-form method="POST" action="{{ route('login.submit') }}" wire:submit="login" x-data="{ login: @entangle('login').live, password: @entangle('password').live, showPassword: false }" class="relative mt-8 space-y-4">
        @csrf

        <label class="block">
            <span class="mb-2 block text-sm font-semibold text-stone-700">Email / Username / No. HP</span>
            <div class="relative">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400">
                    <x-icon name="user" class="h-5 w-5" />
                </span>
                <input data-login-input wire:model.live="login" name="login" type="text" autocomplete="username" autofocus required minlength="3"
                       class="w-full rounded-2xl border border-stone-200 bg-white/80 py-3 pl-11 pr-4 text-stone-900 outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
            </div>
            @error('login') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>

        <label class="block">
            <span class="mb-2 block text-sm font-semibold text-stone-700">Password</span>
            <div class="relative">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400">
                    <x-icon name="lock" class="h-5 w-5" />
                </span>
                <input data-login-input wire:model.live="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="current-password" required
                       class="w-full rounded-2xl border border-stone-200 bg-white/80 py-3 pl-11 pr-12 text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                <button type="button" x-on:click="showPassword = !showPassword" x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                        class="absolute inset-y-0 right-3 my-auto grid h-8 w-8 cursor-pointer place-items-center rounded-full text-stone-400 transition hover:bg-stone-100 hover:text-stone-600">
                    <span x-show="!showPassword"><x-icon name="eye" class="h-5 w-5" /></span>
                    <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="h-5 w-5" /></span>
                </button>
            </div>
            @error('password') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>

        <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-stone-600">
            <input wire:model="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 cursor-pointer rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
            Ingat saya
        </label>

        @php
            $loginIncomplete = trim($login) === '' || mb_strlen(trim($login)) < 3 || trim($password) === '';
        @endphp

        <button data-login-submit type="submit"
                x-bind:disabled="login.trim().length < 3 || password.trim().length === 0"
                x-bind:class="login.trim().length < 3 || password.trim().length === 0 ? 'cursor-not-allowed bg-stone-300 text-stone-500 shadow-none' : 'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105'"
                wire:loading.attr="disabled"
                wire:target="login"
                @disabled($loginIncomplete)
                @class([
                    'group mt-2 flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3.5 font-semibold transition duration-300 focus:outline-none focus:ring-4 focus:ring-emerald-200',
                    'cursor-not-allowed bg-stone-300 text-stone-500 shadow-none' => $loginIncomplete,
                    'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105' => ! $loginIncomplete,
                ])>
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading.flex wire:target="login" class="items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path></svg>
                Memeriksa…
            </span>
            <x-icon name="arrow-right" class="h-5 w-5 transition duration-300 group-hover:translate-x-0.5" wire:loading.remove wire:target="login" />
        </button>
    </form>

    <p class="relative mt-5 flex items-center justify-center gap-1.5 text-xs text-stone-400">
        <x-icon name="lock" class="h-3.5 w-3.5" />
        Koneksi aman · Data warga dilindungi
    </p>
</aside>
```

Salin juga blok `@once <script> ... </script> @endonce` fallback non-JS dari `login-form.blade.php` lama (baris 106–128) apa adanya ke akhir file, sebelum penutup `</main>`.

- [ ] **Step 10: Tambah icon `eye` dan `eye-off`** di `resources/views/components/icon.blade.php`

Sisipkan sebelum `@case('home')`:

```blade
@case('eye')
    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
    <circle cx="12" cy="12" r="3" />
    @break
@case('eye-off')
    <path d="M9.9 4.24A9.6 9.6 0 0 1 12 4c6.5 0 10 8 10 8a17.4 17.4 0 0 1-1.67 2.68" />
    <path d="M6.61 6.61A17.9 17.9 0 0 0 2 12s3.5 8 10 8a9.9 9.9 0 0 0 5.39-1.61" />
    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
    <line x1="2" x2="22" y1="2" y2="22" />
    @break
```

- [ ] **Step 11: Hapus file lama**

```bash
git rm app/Livewire/RolePicker.php app/Livewire/LoginForm.php \
  resources/views/pages/role-picker.blade.php resources/views/pages/login.blade.php \
  resources/views/livewire/role-picker.blade.php resources/views/livewire/login-form.blade.php
```

- [ ] **Step 12: Perbarui `tests/Feature/SmartVillageAppTest.php`**

Ganti import `LoginForm`/`RolePicker` dengan `App\Livewire\PortalLogin`. Perubahan per test:

- `test_role_picker_page_renders_available_roles` → ganti nama `test_home_page_renders_unified_login`:

```php
public function test_home_page_renders_unified_login(): void
{
    $this->get('/')
        ->assertOk()
        ->assertSee('Masuk ke Smart Village')
        ->assertSee('Password')
        ->assertSee('Sekilas Desa');
}
```

- `test_authenticated_session_is_redirected_from_root_to_dashboard` → tetap, tidak berubah.
- `test_authenticated_session_is_redirected_from_login_page_to_dashboard` → HAPUS (route `/login/{role}` sudah tidak ada).
- `test_role_picker_redirects_to_selected_role_login` → HAPUS.
- `test_public_village_summary_aggregates_all_registered_villages` → ganti `Livewire::test(RolePicker::class)` menjadi `Livewire::test(PortalLogin::class)`; isi assertion tetap.
- `test_login_authenticates_seeded_user_and_redirects_to_dashboard` → `Livewire::test(PortalLogin::class)` tanpa parameter `['role' => ...]`; assertion session tetap (`regency`, `admin_kabupaten` terdeteksi otomatis).
- `test_standard_post_login_authenticates_masyarakat_user` → `route('login.submit')` tanpa parameter; assertion tetap.
- `test_standard_post_login_authenticates_super_admin_on_super_admin_portal` → ganti nama `test_standard_post_login_detects_super_admin_portal_automatically`; `route('login.submit')` tanpa parameter; assertion tetap.
- `test_super_admin_cannot_login_from_kabupaten_portal` → HAPUS (skenario mismatch tidak mungkin lagi; penggantinya test prioritas multi-role di UserManagementTest).
- `test_standard_post_login_accepts_masyarakat_username` → `route('login.submit')` tanpa parameter.
- `test_standard_post_login_redirects_back_with_errors_for_wrong_user` → `from(route('home'))`, post ke `route('login.submit')` tanpa parameter, `assertRedirect(route('home'))`.
- `test_login_rejects_wrong_password` → `Livewire::test(PortalLogin::class)` tanpa parameter role.
- `test_login_requires_identity_and_password` → `Livewire::test(PortalLogin::class)` tanpa parameter role.
- `test_login_rejects_user_without_selected_portal_role` → HAPUS (digantikan `test_unified_login_rejects_account_without_any_portal_role` di UserManagementTest).
- `test_dashboard_requires_selected_role_session` → `assertRedirect(route('home'))`.
- `test_logout_clears_authenticated_session` → login via `Livewire::test(PortalLogin::class)` tanpa role; `assertRedirect(route('home'))` untuk logout.

- [ ] **Step 13: Jalankan suite penuh**

Run: `php artisan test`
Expected: PASS semua. Jika ada test lain yang merujuk route/komponen lama (cari dengan `grep -rn "role-picker\|LoginForm\|RolePicker\|login.submit" tests/ app/ resources/`), perbaiki dengan pola yang sama.

- [ ] **Step 14: Validasi Blade + build**

```bash
php -l resources/views/livewire/portal-login.blade.php
npx vite build
```

- [ ] **Step 15: Commit (hanya file plan ini)**

```bash
git add app/Actions/AuthenticatePortalUser.php routes/web.php app/Livewire/Dashboard.php \
  app/Livewire/PortalLogin.php resources/views/livewire/portal-login.blade.php \
  resources/views/pages/home.blade.php resources/views/components/icon.blade.php \
  tests/Feature/SmartVillageAppTest.php tests/Feature/UserManagementTest.php public/build
git commit -m "feat: unify login into single account-aware portal gate

Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

(File yang dihapus lewat `git rm` sudah ter-stage otomatis.)

---

### Task 2: Polesan nuansa Smart Village

Murni view (`portal-login.blade.php`) — data hidup dan micro-interactions. Tidak ada perubahan backend, sehingga cukup dilindungi test render yang sudah ada.

**Files:**
- Modify: `resources/views/livewire/portal-login.blade.php`
- Test: `tests/Feature/SmartVillageAppTest.php` (1 assertion tambahan)

**Interfaces:**
- Consumes: `$villageSummary['items']` (array of `['value' => int, 'label' => string]`) dan `$villageSummary['updated_at']` (string) dari `PortalLogin::render()`.

- [ ] **Step 1: Tambah assertion test untuk elemen smart village**

Di `test_home_page_renders_unified_login` tambahkan:

```php
        ->assertSee('Data tersinkron')
        ->assertSee('Surat online')
        ->assertSee('Arsip digital')
```

Run: `php artisan test --filter=test_home_page_renders_unified_login` — Expected: FAIL.

- [ ] **Step 2: Indikator sinkron berdenyut** (kartu Sekilas Desa)

Ganti blok "Diperbarui {{ ... }}" (ikon calendar + teks) dengan:

```blade
<p class="mt-2 flex items-center gap-1.5 text-[0.7rem] text-emerald-100/70">
    <span class="relative flex h-2 w-2">
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span>
    </span>
    Data tersinkron · {{ $villageSummary['updated_at'] }}
</p>
```

- [ ] **Step 3: Animasi count-up statistik**

Ganti isi loop `@foreach ($villageSummary['items'] ...)`:

```blade
<div>
    <p class="text-2xl font-bold tracking-tight tabular-nums"
       x-data="{ shown: 0, target: {{ $summaryItem['value'] }} }"
       x-init="const start = performance.now();
               const step = (t) => {
                   const p = Math.min((t - start) / 900, 1);
                   shown = Math.round(target * (1 - Math.pow(1 - p, 3)));
                   if (p < 1) requestAnimationFrame(step);
               };
               requestAnimationFrame(step)"
       x-text="shown.toLocaleString('id-ID')">{{ number_format($summaryItem['value'], 0, ',', '.') }}</p>
    <p class="text-xs text-emerald-100/75">{{ $summaryItem['label'] }}</p>
</div>
```

(Nilai server-side tetap dirender sebagai isi awal agar test `assertViewHas`/non-JS tetap benar.)

- [ ] **Step 4: Jam & tanggal real-time di panel login**

Di dalam `<div class="relative shrink-0">` panel kanan, setelah paragraf deskripsi, tambahkan:

```blade
<p class="mt-3 flex w-fit items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50/70 px-3 py-1 text-xs font-medium text-emerald-700"
   x-data="{ now: '' , tick() { this.now = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }) + ' · ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); } }"
   x-init="tick(); setInterval(() => tick(), 1000)">
    <x-icon name="clock" class="h-3.5 w-3.5" />
    <span x-text="now"></span>
</p>
```

- [ ] **Step 5: Chip kemampuan sistem**

Setelah baris "Koneksi aman · Data warga dilindungi", tambahkan:

```blade
<div class="relative mt-4 flex flex-wrap items-center justify-center gap-2">
    @foreach ([['icon' => 'bolt', 'label' => 'Surat online'], ['icon' => 'folder', 'label' => 'Arsip digital'], ['icon' => 'chart', 'label' => 'Data real-time']] as $capability)
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50/60 px-3 py-1 text-xs font-semibold text-emerald-700">
            <x-icon :name="$capability['icon']" class="h-3.5 w-3.5" />
            {{ $capability['label'] }}
        </span>
    @endforeach
</div>
```

- [ ] **Step 6: Overlay jaringan halus di atas foto desa**

Setelah `<img ... village-hero.png ...>` (sebelum div wash pertama), tambahkan SVG dekoratif ini:

```blade
{{-- Overlay "desa terhubung": node & garis sangat halus, hanya desktop --}}
<svg aria-hidden="true" class="pointer-events-none absolute inset-0 -z-20 hidden h-full w-full opacity-[0.13] lg:block" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid slice" fill="none" stroke="#a7f3d0" stroke-width="1">
    <path d="M180 420 L340 300 L560 360 L700 250 L850 330" stroke-dasharray="4 6" />
    <path d="M340 300 L470 180 L700 250" stroke-dasharray="4 6" />
    @foreach ([[180, 420], [340, 300], [470, 180], [560, 360], [700, 250], [850, 330]] as [$cx, $cy])
        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="4" fill="#a7f3d0" stroke="none">
            <animate attributeName="opacity" values="0.4;1;0.4" dur="3s" repeatCount="indefinite" begin="{{ $loop->index * 0.5 }}s" />
        </circle>
    @endforeach
</svg>
```

- [ ] **Step 7: Jalankan test + validasi + build**

```bash
php artisan test --filter=SmartVillageAppTest
php -l resources/views/livewire/portal-login.blade.php
npx vite build
```

Expected: PASS, no syntax errors, build sukses.

- [ ] **Step 8: Commit**

```bash
git add resources/views/livewire/portal-login.blade.php tests/Feature/SmartVillageAppTest.php public/build
git commit -m "feat: add living-data polish to unified login page

Co-Authored-By: Claude Fable 5 <noreply@anthropic.com>"
```

---

### Task 3: Sapu bersih & verifikasi akhir

**Files:**
- Verify only (tidak ada file baru; perbaikan kecil bila grep menemukan sisa referensi).

- [ ] **Step 1: Cari referensi basi**

```bash
grep -rn "role-picker\|RolePicker\|LoginForm\|login-form\|'login'\s*=>\s*\[" app/ routes/ resources/views/ tests/ config/ --include="*.php"
grep -rn "/login/" _doc/ resources/ app/ 2>/dev/null
```

Expected: tidak ada referensi ke route `role-picker`, route `login` (GET per-role), komponen `RolePicker`/`LoginForm`. Referensi `login.submit` dan properti `$login` di `PortalLogin` adalah sah. Jika `_doc/akun-demo-smart-village.md` menyebut URL `/login/{role}`, JANGAN diedit tanpa konfirmasi (file itu punya modifikasi user yang belum di-commit) — laporkan saja ke user.

- [ ] **Step 2: Suite penuh terakhir**

Run: `php artisan test`
Expected: PASS semua.

- [ ] **Step 3: Verifikasi visual manual**

Jalankan `php artisan serve` sementara, buka `/`, cek: form tampil, greeting sesuai jam, jam berjalan, count-up statistik, chip & badge keamanan tampil, toggle password bekerja, layout mobile (≤768px) tidak pecah. Matikan server setelah selesai. Laporkan hasil (screenshot bila memungkinkan) ke user.
