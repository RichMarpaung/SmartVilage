<?php

namespace App\Actions;

use App\Models\BirthRegistration;
use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageBirthRegistration
{
    public function submit(User $user, array $payload, ?BirthRegistration $registration = null): BirthRegistration
    {
        return DB::transaction(function () use ($user, $payload, $registration): BirthRegistration {
            $card = FamilyCard::query()->lockForUpdate()->findOrFail($payload['family_card_id']);
            $this->ensureCitizenOwnsCard($user, $card, $registration);
            $this->ensureParentsBelongToCard($card, $payload);
            $this->ensureNikAvailable($payload['child_nik'], $registration);

            if ($user->isCitizen()) {
                $payload['reporter_name'] = $user->name;
                $payload['birth_certificate_number'] = null;
                $payload['birth_certificate_date'] = null;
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
                    throw ValidationException::withMessages(['birthForm' => 'Hanya pengajuan yang ditolak yang dapat diperbaiki.']);
                }
                $registration->update($attributes);

                return $registration->fresh();
            }

            return BirthRegistration::query()->create([
                ...$attributes,
                'registration_number' => $this->registrationNumber(),
            ]);
        });
    }

    public function verify(User $reviewer, BirthRegistration $registration, bool $requiresHeadApproval, ?string $reason = null): void
    {
        abort_unless($this->can($reviewer, 'verify'), 403);

        DB::transaction(function () use ($reviewer, $registration, $requiresHeadApproval, $reason): void {
            $registration = BirthRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensurePending($registration);
            $card = FamilyCard::query()->lockForUpdate()->findOrFail($registration->family_card_id);
            $this->ensureParentsBelongToCard($card, $registration->toArray());
            $this->ensureNikAvailable($registration->child_nik, $registration);

            if ($requiresHeadApproval && blank($reason)) {
                throw ValidationException::withMessages(['approvalReason' => 'Alasan persetujuan Kepala Desa wajib diisi.']);
            }

            $registration->update([
                'status' => $requiresHeadApproval ? 'VERIFIED' : 'APPROVED',
                'approval_required' => $requiresHeadApproval,
                'approval_reason' => $requiresHeadApproval ? trim((string) $reason) : null,
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'reviewed_by' => $requiresHeadApproval ? null : $reviewer->id,
                'reviewed_at' => $requiresHeadApproval ? null : now(),
                'review_note' => null,
            ]);
        });
    }

    public function approve(User $approver, BirthRegistration $registration): void
    {
        abort_unless($this->can($approver, 'approve'), 403);

        DB::transaction(function () use ($approver, $registration): void {
            $registration = BirthRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensureVerified($registration);
            $registration->update([
                'status' => 'APPROVED',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
        });
    }

    public function reject(User $reviewer, BirthRegistration $registration, string $note): void
    {
        $allowed = ($registration->status === 'PENDING' && $this->can($reviewer, 'verify'))
            || ($registration->status === 'VERIFIED' && $this->can($reviewer, 'approve'));
        abort_unless($allowed, 403);

        DB::transaction(function () use ($reviewer, $registration, $note): void {
            $registration = BirthRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($registration->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Pengajuan kelahiran ini sudah diproses.']);
            }
            $registration->update([
                'status' => 'REJECTED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => trim($note),
            ]);
        });
    }

    private function ensureParentsBelongToCard(FamilyCard $card, array $payload): void
    {
        $motherId = $payload['mother_resident_id'] ?? null;
        $mother = ! $motherId || Resident::query()->whereKey($motherId)
            ->where('family_card_number', $card->number)->where('gender', 'FEMALE')
            ->where('verification_status', 'VERIFIED')->exists();
        $fatherId = $payload['father_resident_id'] ?? null;
        $father = ! $fatherId || Resident::query()->whereKey($fatherId)
            ->where('family_card_number', $card->number)->where('gender', 'MALE')
            ->where('verification_status', 'VERIFIED')->exists();

        if (! $mother || ! $father) {
            throw ValidationException::withMessages(['birthForm.family_card_id' => 'Data orang tua harus berasal dari anggota KK terverifikasi yang dipilih.']);
        }
    }

    private function ensureCitizenOwnsCard(User $user, FamilyCard $card, ?BirthRegistration $registration): void
    {
        if (! $user->isCitizen()) {
            return;
        }

        if (! $user->resident || $card->number !== $user->resident->family_card_number) {
            throw ValidationException::withMessages(['birthForm.family_card_id' => 'Kartu Keluarga tidak terhubung dengan akun Anda.']);
        }

        if ($registration && $registration->submitted_by !== $user->id) {
            throw ValidationException::withMessages(['birthForm' => 'Anda hanya dapat memperbaiki pengajuan milik sendiri.']);
        }
    }

    private function ensureNikAvailable(?string $nik, ?BirthRegistration $registration = null): void
    {
        if (blank($nik)) {
            return;
        }

        if (Resident::withTrashed()->where('nik', $nik)->exists()
            || BirthRegistration::query()->where('child_nik', $nik)->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
            throw ValidationException::withMessages(['birthForm.child_nik' => 'NIK bayi sudah terdaftar.']);
        }
    }

    private function ensurePending(BirthRegistration $registration): void
    {
        if ($registration->status !== 'PENDING') {
            throw ValidationException::withMessages(['review' => 'Pengajuan kelahiran ini sudah diproses.']);
        }
    }

    private function ensureVerified(BirthRegistration $registration): void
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
            $number = 'KLH-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (BirthRegistration::query()->where('registration_number', $number)->exists());

        return $number;
    }
}
