<?php

namespace App\Actions;

use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageMovementRegistration
{
    public function submit(User $user, array $payload, ?MovementRegistration $registration = null): MovementRegistration
    {
        return DB::transaction(function () use ($user, $payload, $registration): MovementRegistration {
            $this->ensureCitizenAccess($user, $payload, $registration);
            if ($payload['movement_type'] === 'DEPARTURE') {
                $resident = Resident::query()->lockForUpdate()->findOrFail($payload['resident_id']);
                if ($resident->verification_status !== 'VERIFIED' || $resident->life_status !== 'ALIVE') {
                    throw ValidationException::withMessages(['movementForm.resident_id' => 'Penduduk harus terverifikasi dan berstatus hidup.']);
                }
            }

            if (MovementRegistration::query()->where('nik', $payload['nik'])->where('status', 'PENDING')->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
                throw ValidationException::withMessages(['movementForm.nik' => 'NIK ini masih memiliki pengajuan pindah yang menunggu verifikasi.']);
            }

            $attributes = [
                ...$payload,
                'status' => 'PENDING',
                'approval_required' => false,
                'approval_reason' => null,
                'submitted_by' => $user->id,
                'verified_by' => null,
                'verified_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_note' => null,
            ];

            if ($registration) {
                if ($registration->status !== 'REJECTED') {
                    throw ValidationException::withMessages(['movementForm' => 'Hanya pengajuan yang ditolak yang dapat diperbaiki.']);
                }
                $registration->update($attributes);

                return $registration->fresh();
            }

            return MovementRegistration::query()->create([
                ...$attributes,
                'registration_number' => $this->registrationNumber($payload['movement_type']),
            ]);
        });
    }

    private function ensureCitizenAccess(User $user, array &$payload, ?MovementRegistration $registration): void
    {
        if (! $user->isCitizen()) {
            return;
        }

        if ($payload['movement_type'] !== 'DEPARTURE') {
            throw ValidationException::withMessages(['movementForm.movement_type' => 'Akun masyarakat hanya dapat mengajukan pindah keluar.']);
        }

        $resident = $user->resident;
        $selected = isset($payload['resident_id']) ? Resident::query()->find($payload['resident_id']) : null;
        if (! $resident || ! $selected || $selected->family_card_number !== $resident->family_card_number) {
            throw ValidationException::withMessages(['movementForm.resident_id' => 'Penduduk harus merupakan anggota keluarga Anda.']);
        }

        if ($registration && $registration->submitted_by !== $user->id) {
            throw ValidationException::withMessages(['movementForm' => 'Anda hanya dapat memperbaiki pengajuan milik sendiri.']);
        }

        $payload['reporter_name'] = $user->name;
        $payload['reporter_nik'] = $resident->nik;
        $payload['reporter_relationship'] = $selected->is($resident) ? 'SELF' : 'FAMILY';
    }

    public function verify(User $reviewer, MovementRegistration $registration, bool $requiresHeadApproval, ?string $reason = null): void
    {
        abort_unless($this->can($reviewer, 'verify'), 403);
        DB::transaction(function () use ($reviewer, $registration, $requiresHeadApproval, $reason): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensurePending($registration);
            if ($requiresHeadApproval && blank($reason)) {
                throw ValidationException::withMessages(['approvalReason' => 'Alasan persetujuan Kepala Desa wajib diisi.']);
            }
            $registration->update(['status' => $requiresHeadApproval ? 'VERIFIED' : 'APPROVED', 'approval_required' => $requiresHeadApproval,
                'approval_reason' => $requiresHeadApproval ? trim((string) $reason) : null, 'verified_by' => $reviewer->id, 'verified_at' => now(),
                'reviewed_by' => $requiresHeadApproval ? null : $reviewer->id, 'reviewed_at' => $requiresHeadApproval ? null : now(), 'review_note' => null]);
        });
    }

    public function approve(User $approver, MovementRegistration $registration): void
    {
        abort_unless($this->can($approver, 'approve'), 403);
        DB::transaction(function () use ($approver, $registration): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensureVerified($registration);
            $registration->update(['status' => 'APPROVED', 'approved_by' => $approver->id, 'approved_at' => now(), 'reviewed_by' => $approver->id, 'reviewed_at' => now(), 'review_note' => null]);
        });
    }

    public function reject(User $reviewer, MovementRegistration $registration, string $note): void
    {
        $allowed = ($registration->status === 'PENDING' && $this->can($reviewer, 'verify')) || ($registration->status === 'VERIFIED' && $this->can($reviewer, 'approve'));
        abort_unless($allowed, 403);
        DB::transaction(function () use ($reviewer, $registration, $note): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($registration->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Pengajuan pindah ini sudah diproses.']);
            }
            $registration->update(['status' => 'REJECTED', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => trim($note)]);
        });
    }

    private function ensurePending(MovementRegistration $registration): void
    {
        if ($registration->status !== 'PENDING') {
            throw ValidationException::withMessages(['review' => 'Pengajuan pindah ini sudah diproses.']);
        }
    }

    private function ensureVerified(MovementRegistration $registration): void
    {
        if ($registration->status !== 'VERIFIED' || ! $registration->approval_required) {
            throw ValidationException::withMessages(['review' => 'Pengajuan belum menunggu persetujuan Kepala Desa.']);
        }
    }

    private function can(User $user, string $action): bool
    {
        return $user->hasPermission("population.{$action}")
            || $user->hasPermission("pelayanan_publik.{$action}");
    }

    private function registrationNumber(string $type): string
    {
        do {
            $number = ($type === 'ARRIVAL' ? 'DTG-' : 'PDH-').now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (MovementRegistration::query()->where('registration_number', $number)->exists());

        return $number;
    }
}
