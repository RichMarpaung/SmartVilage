<?php

namespace App\Actions;

use App\Models\OfficialAccessGrant;
use App\Models\Role;
use App\Models\User;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageOfficialAccess
{
    public function __construct(private AdministrationScope $scope, private RecordUserActivity $activity) {}

    public function grant(User $actor, VillageOfficialAssignment $assignment): OfficialAccessGrant
    {
        abort_unless(($actor->hasPermission('pemerintah_desa.manage') || $actor->hasPermission('aparatur_pemerintah_desa.manage')) && $this->scope->allowsVillage($actor, $assignment->village_id), 403);
        if ($assignment->status !== 'ACTIVE' || ! $assignment->resident_id) {
            throw ValidationException::withMessages(['access' => 'Akses hanya dapat diaktifkan untuk pejabat aktif yang terhubung ke Data Penduduk.']);
        }
        $user = User::where('resident_id', $assignment->resident_id)->first();
        if (! $user) {
            throw ValidationException::withMessages(['access' => 'Penduduk ini belum mempunyai akun. Buat dan hubungkan akun melalui Manajemen Pengguna terlebih dahulu.']);
        }
        [$roleCode, $scopeType, $scopeId] = $this->mapping($assignment);
        $role = Role::where('code', $roleCode)->firstOrFail();
        if ($user->scope_type && ($user->scope_type !== $scopeType || (int) $user->scope_id !== $scopeId)) {
            throw ValidationException::withMessages(['access' => 'Akun sudah mempunyai cakupan berbeda. Sesuaikan melalui Manajemen Pengguna sebelum aktivasi.']);
        }

        return DB::transaction(function () use ($actor, $assignment, $user, $role, $scopeType, $scopeId) {
            $existing = OfficialAccessGrant::query()
                ->where('village_official_assignment_id', $assignment->id)
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->whereNull('revoked_at')
                ->first();
            if ($existing) {
                $user->update(['scope_type' => $scopeType, 'scope_id' => $scopeId, 'is_active' => true]);

                return $existing;
            }

            $attached = ! $user->roles()->whereKey($role->id)->exists();
            if ($attached) {
                $user->roles()->attach($role->id);
            }
            $user->update(['scope_type' => $scopeType, 'scope_id' => $scopeId, 'is_active' => true]);
            $grant = OfficialAccessGrant::create(['village_official_assignment_id' => $assignment->id, 'user_id' => $user->id, 'role_id' => $role->id, 'scope_type' => $scopeType, 'scope_id' => $scopeId, 'role_attached_by_grant' => $attached, 'granted_at' => now(), 'granted_by' => $actor->id]);
            $this->activity->handle($actor, 'OFFICIAL_ACCESS_GRANTED', 'Akses jabatan '.$assignment->position_name.' diaktifkan.', $user, null, ['role' => $role->code, 'scope_type' => $scopeType, 'scope_id' => $scopeId], $assignment->village_id);

            return $grant;
        });
    }

    public function revoke(User $actor, VillageOfficialAssignment $assignment): void
    {
        abort_unless(($actor->hasPermission('pemerintah_desa.manage') || $actor->hasPermission('aparatur_pemerintah_desa.manage')) && $this->scope->allowsVillage($actor, $assignment->village_id), 403);
        DB::transaction(function () use ($actor, $assignment) {
            $grants = OfficialAccessGrant::where('village_official_assignment_id', $assignment->id)->whereNull('revoked_at')->with('user')->get();
            foreach ($grants as $grant) {
                $grant->update(['revoked_at' => now(), 'revoked_by' => $actor->id]);
                $hasActiveGrant = OfficialAccessGrant::where('user_id', $grant->user_id)->where('role_id', $grant->role_id)->whereNull('revoked_at')->exists();
                $roleWasProvisioned = OfficialAccessGrant::where('user_id', $grant->user_id)->where('role_id', $grant->role_id)->where('role_attached_by_grant', true)->exists();
                if (! $hasActiveGrant && $roleWasProvisioned) {
                    $grant->user->roles()->detach($grant->role_id);
                    if (! $grant->user->roles()->exists()) {
                        $grant->user->update(['is_active' => false]);
                    }
                }
            }
            $this->activity->handle($actor, 'OFFICIAL_ACCESS_REVOKED', 'Akses yang berasal dari penempatan jabatan dicabut.', $assignment, null, ['grants' => $grants->count()], $assignment->village_id);
        });
    }

    private function mapping(VillageOfficialAssignment $a): array
    {
        $code = $a->position->code;
        $role = in_array($code, ['kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha', 'kaur_keuangan', 'kaur_perencanaan', 'kasi_pemerintahan', 'kasi_kesejahteraan', 'kasi_pelayanan', 'operator_desa', 'ketua_rt', 'ketua_rw'], true) ? $code : null;
        if (! $role) {
            throw ValidationException::withMessages(['access' => 'Jabatan ini tidak mempunyai role aplikasi otomatis.']);
        }

        return match ($code) {
            'ketua_rt' => [$role, 'neighborhood_unit', (int) $a->neighborhood_unit_id],'ketua_rw' => [$role, 'community_unit', (int) $a->community_unit_id],default => [$role, 'village', (int) $a->village_id]
        };
    }
}
