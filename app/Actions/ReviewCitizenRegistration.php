<?php

namespace App\Actions;

use App\Models\CitizenRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewCitizenRegistration
{
    public function handle(User $actor, CitizenRegistration $registration, string $decision, ?string $note): CitizenRegistration
    {
        abort_unless($actor->is_active && ($actor->activeRoleCode() === 'super_admin' || ($actor->activeRoleCode() === 'operator_desa' && $actor->scope_type === 'village' && (int) $actor->scope_id === (int) $registration->village_id)), 403);

        if (! in_array($decision, ['APPROVED', 'CORRECTION', 'REJECTED', 'REVIEWING'], true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan tidak valid.']);
        }
        if (in_array($decision, ['CORRECTION', 'REJECTED'], true) && blank($note)) {
            throw ValidationException::withMessages(['reviewNote' => 'Alasan wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $registration, $decision, $note): CitizenRegistration {
            $locked = CitizenRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $reopeningCorrection = $locked->status === 'CORRECTION' && $decision === 'REVIEWING';
            if (! $reopeningCorrection && ! in_array($locked->status, ['PENDING', 'REVIEWING'], true)) {
                throw ValidationException::withMessages(['decision' => 'Pendaftaran ini sudah diputuskan.']);
            }

            $resident = $locked->resident;
            if ($decision === 'APPROVED') {
                if (! $resident || $resident->trashed() || $resident->verification_status !== 'VERIFIED' || $resident->life_status !== 'ALIVE' || (int) $resident->village_id !== (int) $locked->village_id) {
                    throw ValidationException::withMessages(['decision' => 'Data penduduk berubah. Periksa kembali sebelum menyetujui.']);
                }
                $role = Role::query()->where('code', 'masyarakat')->firstOrFail();
                $user = User::query()->lockForUpdate()->findOrFail($locked->user_id);
                if ((int) $user->resident_id !== (int) $resident->id) {
                    throw ValidationException::withMessages(['decision' => 'Akun pendaftaran terhubung ke penduduk yang berbeda. Minta administrator memeriksa hubungan akun sebelum menyetujui.']);
                }
                $user->roles()->syncWithoutDetaching([$role->id]);
                $user->update(['name' => $resident->full_name, 'is_active' => true]);
            }

            $from = $locked->status;
            $locked->update([
                'status' => $decision,
                'reviewed_by' => $actor->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);
            app(RecordUserActivity::class)->handle($actor, 'CITIZEN_REGISTRATION_'.$decision, 'Status pendaftaran akun masyarakat diperbarui.', $locked, before: ['status' => $from], after: ['status' => $decision], villageId: $locked->village_id);

            return $locked->fresh();
        });
    }
}
