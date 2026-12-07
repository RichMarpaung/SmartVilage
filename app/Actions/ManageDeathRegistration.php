<?php

namespace App\Actions;

use App\Models\DeathRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Support\LetterWorkflow;
use App\Support\PopulationScope;
use App\Support\VillageLetterPresentation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageDeathRegistration
{
    public function submit(User $user, array $payload, ?DeathRegistration $registration = null): DeathRegistration
    {
        abort_unless($user->isCitizen() || $this->can($user, 'create'), 403);

        return DB::transaction(function () use ($user, $payload, $registration): DeathRegistration {
            $resident = Resident::query()->lockForUpdate()->findOrFail($payload['resident_id']);
            abort_unless(app(PopulationScope::class)->allowsResident($user, $resident), 403);
            $this->ensureCitizenOwnsResident($user, $resident, $registration);
            $this->ensureEligibleResident($resident, $registration);
            if ($user->isCitizen()) {
                $payload['reporter_resident_id'] = $user->resident_id;
                $payload['reporter_name'] = $user->name;
                $payload['reporter_nik'] = $user->resident?->nik;
                $payload['reporter_source'] = 'RESIDENT';
                $payload['death_certificate_number'] = null;
                $payload['death_certificate_date'] = null;
            }
            $attributes = [
                ...$payload,
                'family_card_id' => $resident->familyCard?->id,
                'status' => 'PENDING',
                'approval_required' => true,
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
                app(LetterWorkflow::class)->start($registration->fresh(), $user, true);
                $this->audit($user, 'population.death.resubmit', 'Pengajuan kematian diperbaiki dan diajukan ulang.', $registration, $resident->village_id);

                return $registration->fresh();
            }

            $registration = DeathRegistration::query()->create([
                ...$attributes,
                'registration_number' => $this->registrationNumber(),
            ]);
            app(LetterWorkflow::class)->start($registration->fresh(), $user);
            $this->audit($user, 'population.death.submit', 'Pengajuan kematian dibuat.', $registration, $resident->village_id);

            return $registration;
        });
    }

    public function verify(User $reviewer, DeathRegistration $registration, bool $requiresHeadApproval, ?string $reason = null): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($reviewer, $registration, 'verify'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($reviewer, $registration->resident), 403);
        DB::transaction(function () use ($reviewer, $registration): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensurePending($registration);
            $run = app(LetterWorkflow::class)->advance($reviewer, $registration, 'verify');
            $registration->update([
                'status' => $run->state === 'SIGNING' ? 'VERIFIED' : 'PENDING',
                'approval_required' => true, 'approval_reason' => 'Sesuai alur surat desa',
                'verified_by' => $reviewer->id, 'verified_at' => now(),
                'approved_by' => null, 'approved_at' => null,
                'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null,
            ]);
            $this->audit($reviewer, 'population.death.verify', 'Pengajuan kematian diverifikasi desa.', $registration, $registration->resident->village_id);
        });
    }

    public function approve(User $approver, DeathRegistration $registration): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($approver, $registration, 'sign'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($approver, $registration->resident), 403);
        DB::transaction(function () use ($approver, $registration): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensureVerified($registration);
            app(LetterWorkflow::class)->advance($approver, $registration, 'sign');
            $registration->update(['status' => 'APPROVED', 'approved_by' => $approver->id, 'approved_at' => now(), 'reviewed_by' => $approver->id, 'reviewed_at' => now(), 'review_note' => null]);
            app(IssueLetterNumber::class)->handle($approver, $registration);
            $registration->refresh();
            app(RecordPopulationRegisterEvent::class)->handle($approver, $registration->fresh());
            app(MarkResidentDeceased::class)->handle(
                $approver,
                $registration->resident,
                $registration->letter_number ?: $registration->registration_number,
                'Status penduduk otomatis diperbarui menjadi Meninggal Dunia setelah surat kematian disetujui & ditandatangani.',
            );
            app(VillageLetterPresentation::class)->for($registration->fresh());
            $this->audit($approver, 'population.death.approve', 'Pengajuan kematian disetujui sebagai surat desa dan status penduduk diperbarui menjadi Meninggal.', $registration, $registration->resident->village_id);
        });
    }

    public function reject(User $reviewer, DeathRegistration $registration, string $note): void
    {
        $allowed = app(LetterWorkflow::class)->canAct($reviewer, $registration, 'verify') || app(LetterWorkflow::class)->canAct($reviewer, $registration, 'sign');
        abort_unless($allowed, 403);
        abort_unless(app(PopulationScope::class)->allowsResident($reviewer, $registration->resident), 403);
        DB::transaction(function () use ($reviewer, $registration, $note): void {
            $registration = DeathRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($registration->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Pengajuan kematian ini sudah diproses.']);
            }
            app(LetterWorkflow::class)->returnForCorrection($reviewer, $registration, $note);
            $registration->update([
                'status' => 'REJECTED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => trim($note),
            ]);
            $this->audit($reviewer, 'population.death.reject', 'Pengajuan kematian ditolak.', $registration, $registration->resident->village_id);
        });
    }

    private function audit(User $actor, string $action, string $description, DeathRegistration $registration, int $villageId): void
    {
        app(RecordUserActivity::class)->handle($actor, $action, $description, $registration, after: [
            'registration_number' => $registration->registration_number,
            'status' => $registration->status,
        ], villageId: $villageId);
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
