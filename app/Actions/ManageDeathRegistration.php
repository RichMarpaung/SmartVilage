<?php

namespace App\Actions;

use App\Models\DeathRegistration;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageDeathRegistration
{
    public function submit(User $user, array $payload, ?DeathRegistration $registration = null): DeathRegistration
    {
        return DB::transaction(function () use ($user, $payload, $registration): DeathRegistration {
            $resident = Resident::query()->lockForUpdate()->findOrFail($payload['resident_id']);
            $this->ensureCitizenOwnsResident($user, $resident, $registration);
            $this->ensureEligibleResident($resident, $registration);
            if ($user->isCitizen()) {
                $payload['reporter_name'] = $user->name;
                $payload['reporter_nik'] = $user->resident?->nik;
                $payload['death_certificate_number'] = null;
                $payload['death_certificate_date'] = null;
            }
            $attributes = [
                ...$payload,
                'family_card_id' => $resident->familyCard?->id,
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
                    throw ValidationException::withMessages(['deathForm' => 'Hanya pengajuan yang ditolak yang dapat diperbaiki.']);
                }
                $registration->update($attributes);

                return $registration->fresh();
            }

            return DeathRegistration::query()->create([
                ...$attributes,
                'registration_number' => $this->registrationNumber(),
            ]);
        });
    }

    public function verify(User $reviewer, DeathRegistration $registration, bool $requiresHeadApproval, ?string $reason = null): void
    {
        abort_unless($this->can($reviewer, 'verify'), 403);
        DB::transaction(function () use ($reviewer, $registration, $requiresHeadApproval, $reason): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensurePending($registration);
            if ($requiresHeadApproval && blank($reason)) {
                throw ValidationException::withMessages(['approvalReason' => 'Alasan persetujuan Kepala Desa wajib diisi.']);
            }
            $registration->update([
                'status' => $requiresHeadApproval ? 'VERIFIED' : 'APPROVED',
                'approval_required' => $requiresHeadApproval,
                'approval_reason' => $requiresHeadApproval ? trim((string) $reason) : null,
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'reviewed_by' => $requiresHeadApproval ? null : $reviewer->id,
                'reviewed_at' => $requiresHeadApproval ? null : now(),
                'review_note' => null,
            ]);
        });
    }

    public function approve(User $approver, DeathRegistration $registration): void
    {
        abort_unless($this->can($approver, 'approve'), 403);
        DB::transaction(function () use ($approver, $registration): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensureVerified($registration);
            $registration->update(['status' => 'APPROVED', 'approved_by' => $approver->id, 'approved_at' => now(), 'reviewed_by' => $approver->id, 'reviewed_at' => now(), 'review_note' => null]);
        });
    }

    public function reject(User $reviewer, DeathRegistration $registration, string $note): void
    {
        $allowed = ($registration->status === 'PENDING' && $this->can($reviewer, 'verify')) || ($registration->status === 'VERIFIED' && $this->can($reviewer, 'approve'));
        abort_unless($allowed, 403);
        DB::transaction(function () use ($reviewer, $registration, $note): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($registration->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Pengajuan kematian ini sudah diproses.']);
            }
            $registration->update([
                'status' => 'REJECTED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => trim($note),
            ]);
        });
    }

    private function ensureEligibleResident(Resident $resident, ?DeathRegistration $registration): void
    {
        if ($resident->verification_status !== 'VERIFIED' || $resident->life_status !== 'ALIVE') {
            throw ValidationException::withMessages(['deathForm.resident_id' => 'Penduduk harus terverifikasi dan berstatus hidup.']);
        }

        if (DeathRegistration::query()->where('resident_id', $resident->id)->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
            throw ValidationException::withMessages(['deathForm.resident_id' => 'Penduduk ini sudah memiliki pengajuan kematian.']);
        }
    }

    private function ensureCitizenOwnsResident(User $user, Resident $resident, ?DeathRegistration $registration): void
    {
        if (! $user->isCitizen()) {
            return;
        }

        if (! $user->resident || $resident->family_card_number !== $user->resident->family_card_number) {
            throw ValidationException::withMessages(['deathForm.resident_id' => 'Penduduk harus merupakan anggota keluarga Anda.']);
        }

        if ($registration && $registration->submitted_by !== $user->id) {
            throw ValidationException::withMessages(['deathForm' => 'Anda hanya dapat memperbaiki pengajuan milik sendiri.']);
        }
    }

    private function ensurePending(DeathRegistration $registration): void
    {
        if ($registration->status !== 'PENDING') {
            throw ValidationException::withMessages(['review' => 'Pengajuan kematian ini sudah diproses.']);
        }
    }

    private function ensureVerified(DeathRegistration $registration): void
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

    private function registrationNumber(): string
    {
        do {
            $number = 'KMT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (DeathRegistration::query()->where('registration_number', $number)->exists());

        return $number;
    }
}
