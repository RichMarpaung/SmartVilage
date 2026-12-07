<?php

namespace App\Actions;

use App\Models\CitizenRegistration;
use App\Models\LoginAudit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatePortalUser
{
    public const PORTALS = [
        'super-admin' => [
            'label' => 'Super Admin',
            'allowed_roles' => ['super_admin'],
        ],
        'citizen' => [
            'label' => 'Masyarakat',
            'allowed_roles' => ['masyarakat'],
        ],
        'village' => [
            'label' => 'Desa',
            'allowed_roles' => [
                'kepala_desa',
                'sekretaris_desa',
                'kaur_tata_usaha',
                'kaur_keuangan',
                'kaur_perencanaan',
                'kasi_pemerintahan',
                'kasi_kesejahteraan',
                'kasi_pelayanan',
                'operator_desa',
                'petugas_loket',
                'operator_pelayanan',
                'petugas_pengaduan_demo',
                'ketua_rt',
                'ketua_rw',
                'direktur_bumdes',
                'sekretaris_bumdes',
                'bendahara_bumdes',
                'manajer_unit_bumdes',
                'kasir_bumdes',
                'pengawas_bumdes',
                'penyuluh_pertanian',
                'penyuluh_perikanan',
                'ketua_kelompok_nelayan',
                'ketua_pokdakan',
                'nelayan',
                'pembudidaya_ikan',
                'auditor_perikanan',
                'ketua_kelompok_tani',
                'pendamping_umkm',
                'pelaku_umkm',
                'auditor_umkm',
                'kader_posyandu',
                'bidan',
                'petugas_gizi',
                'tpps_desa',
                'pendamping_keluarga',
                'auditor_stunting',
            ],
        ],
        'district' => [
            'label' => 'Kecamatan',
            'allowed_roles' => ['admin_kecamatan', 'operator_puskesmas'],
        ],
        'regency' => [
            'label' => 'Kabupaten',
            'allowed_roles' => ['admin_kabupaten', 'dinas_umkm', 'operator_dinas', 'petugas_dinas'],
        ],
    ];

    public const PORTAL_PRIORITY = ['super-admin', 'regency', 'district', 'village', 'citizen'];

    /**
     * @return array{0: User, 1: string, 2: string}
     */
    public function handle(string $login, string $password): array
    {
        $throttleKey = $this->throttleKey($login);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->recordAttempt('unified', $login, null, 'FAILED', 'THROTTLED');

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->orWhere('phone', $login)
            ->with('roles')
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            $this->recordAttempt('unified', $login, $user, 'FAILED', 'INVALID_CREDENTIALS');
            throw ValidationException::withMessages([
                'login' => 'Identitas atau password tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, 60);
            $this->recordAttempt('unified', $login, $user, 'FAILED', 'INACTIVE_ACCOUNT');
            $registrationStatus = CitizenRegistration::query()->where('user_id', $user->id)->value('status');
            throw ValidationException::withMessages([
                'login' => $registrationStatus && $registrationStatus !== 'REJECTED'
                    ? 'Pendaftaran akun Anda masih diproses. Lihat progres melalui tautan yang diberikan saat mendaftar.'
                    : 'Akun tidak aktif.',
            ]);
        }

        if (($resolved = $this->resolvePortal($user)) !== null) {
            [$roleCode, $portal] = $resolved;

            $this->recordAttempt($portal, $login, $user, 'SUCCESS');
            RateLimiter::clear($throttleKey);

            return [$user, $roleCode, $portal];
        }

        $this->recordAttempt('unified', $login, $user, 'FAILED', 'NO_PORTAL_ROLE');
        throw ValidationException::withMessages([
            'login' => 'Akun ini belum memiliki akses portal. Hubungi operator desa.',
        ]);
    }

    private function throttleKey(string $login): string
    {
        $identifier = Str::lower(trim($login));

        return 'login:'.hash('sha256', $identifier.'|'.request()->ip());
    }

    /**
     * @return array{0: string, 1: string}|null [roleCode, portal]
     */
    public function resolvePortal(User $user): ?array
    {
        $roleCodes = $user->roles->pluck('code')->all();

        foreach (self::PORTAL_PRIORITY as $portal) {
            $matched = array_values(array_intersect(self::PORTALS[$portal]['allowed_roles'], $roleCodes));

            if ($matched !== []) {
                return [$matched[0], $portal];
            }
        }

        return null;
    }

    private function recordAttempt(string $portal, string $identifier, ?User $user, string $status, ?string $reason = null): void
    {
        LoginAudit::query()->create([
            'user_id' => $user?->id,
            'identifier' => $identifier,
            'portal' => $portal,
            'status' => $status,
            'failure_reason' => $reason,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
