<?php

namespace App\Actions;

use App\Models\LoginAudit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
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
                'kasi_pemerintahan',
                'operator_desa',
                'petugas_loket',
                'operator_pelayanan',
            ],
        ],
        'district' => [
            'label' => 'Kecamatan',
            'allowed_roles' => ['admin_kecamatan'],
        ],
        'regency' => [
            'label' => 'Kabupaten',
            'allowed_roles' => ['admin_kabupaten'],
        ],
    ];

    /**
     * @return array{0: User, 1: string}
     */
    public function handle(string $portal, string $login, string $password): array
    {
        abort_unless(array_key_exists($portal, self::PORTALS), 404);

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->orWhere('phone', $login)
            ->with('roles')
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            $this->recordAttempt($portal, $login, $user, 'FAILED', 'INVALID_CREDENTIALS');
            throw ValidationException::withMessages([
                'login' => 'Identitas atau password tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            $this->recordAttempt($portal, $login, $user, 'FAILED', 'INACTIVE_ACCOUNT');
            throw ValidationException::withMessages([
                'login' => 'Akun tidak aktif.',
            ]);
        }

        $roleCode = $user->roles->pluck('code')
            ->first(fn (string $code) => in_array($code, self::PORTALS[$portal]['allowed_roles'], true));

        if (! $roleCode) {
            $this->recordAttempt($portal, $login, $user, 'FAILED', 'PORTAL_ROLE_MISMATCH');
            throw ValidationException::withMessages([
                'login' => 'Akun ini tidak memiliki akses ke portal '.self::PORTALS[$portal]['label'].'.',
            ]);
        }

        $this->recordAttempt($portal, $login, $user, 'SUCCESS');

        return [$user, $roleCode];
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
