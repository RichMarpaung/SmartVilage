<?php

namespace App\Actions;

use App\Models\MovementRegistration;
use App\Models\Resident;
use App\Models\User;
use App\Support\LetterWorkflow;
use App\Support\PopulationScope;
use App\Support\VillageLetterPresentation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageMovementRegistration
{
    public function submit(User $user, array $payload, ?MovementRegistration $registration = null): MovementRegistration
    {
        abort_unless($user->isCitizen() || $this->can($user, 'create'), 403);

        return DB::transaction(function () use ($user, $payload, $registration): MovementRegistration {
            $this->ensureCitizenAccess($user, $payload, $registration);
            if ($payload['movement_type'] === 'DEPARTURE') {
                $resident = Resident::query()->lockForUpdate()->findOrFail($payload['resident_id']);
                abort_unless(app(PopulationScope::class)->allowsResident($user, $resident), 403);
                if ($resident->verification_status !== 'VERIFIED' || $resident->life_status !== 'ALIVE') {
                    throw ValidationException::withMessages(['movementForm.resident_id' => 'Penduduk harus terverifikasi dan berstatus hidup.']);
                }
            }
            if (! $user->isCitizen()) {
                $localVillageId = $payload['movement_type'] === 'ARRIVAL' ? $payload['destination_village_id'] : $payload['origin_village_id'];
                abort_unless(app(PopulationScope::class)->allowsVillage($user, (int) $localVillageId), 403);
            }

            if (MovementRegistration::query()->where('nik', $payload['nik'])->where('status', 'PENDING')->when($registration, fn ($query) => $query->whereKeyNot($registration->id))->exists()) {
                throw ValidationException::withMessages(['movementForm.nik' => 'NIK ini masih memiliki pengajuan pindah yang menunggu verifikasi.']);
            }

            $attributes = [
                ...$payload,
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
                    throw ValidationException::withMessages(['movementForm' => 'Hanya pengajuan yang ditolak yang dapat diperbaiki.']);
                }
                $registration->update($attributes);
                app(LetterWorkflow::class)->start($registration->fresh(), $user, true);
                $this->audit($user, 'population.movement.resubmit', 'Pengajuan perpindahan diperbaiki dan diajukan ulang.', $registration);

                return $registration->fresh();
            }

            $registration = MovementRegistration::query()->create([
                ...$attributes,
                'registration_number' => $this->registrationNumber($payload['movement_type']),
            ]);
            app(LetterWorkflow::class)->start($registration->fresh(), $user);
            $this->audit($user, 'population.movement.submit', 'Pengajuan perpindahan dibuat.', $registration);

            return $registration;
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

        $payload['reporter_resident_id'] = $resident->id;
        $payload['reporter_name'] = $user->name;
        $payload['reporter_nik'] = $resident->nik;
        $payload['reporter_source'] = 'RESIDENT';
        $payload['reporter_relationship'] = $selected->is($resident) ? 'SELF' : 'FAMILY';
    }

    public function verify(User $reviewer, MovementRegistration $registration, bool $requiresHeadApproval, ?string $reason = null): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($reviewer, $registration, 'verify'), 403);
        abort_unless($this->allowsRegistration($reviewer, $registration), 403);
        DB::transaction(function () use ($reviewer, $registration): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensurePending($registration);
            $run = app(LetterWorkflow::class)->advance($reviewer, $registration, 'verify');
            $registration->update([
                'status' => $run->state === 'SIGNING' ? 'VERIFIED' : 'PENDING',
                'approval_required' => true, 'approval_reason' => 'Sesuai alur surat desa',
                'verified_by' => $reviewer->id, 'verified_at' => now(),
                'approved_by' => null, 'approved_at' => null,
                'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null,
            ]);
            $this->audit($reviewer, 'population.movement.verify', 'Pengajuan perpindahan diverifikasi desa.', $registration);
        });
    }

    public function approve(User $approver, MovementRegistration $registration): void
    {
        abort_unless(app(LetterWorkflow::class)->canAct($approver, $registration, 'sign'), 403);
        abort_unless($this->allowsRegistration($approver, $registration), 403);
        DB::transaction(function () use ($approver, $registration): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->ensureVerified($registration);
            app(LetterWorkflow::class)->advance($approver, $registration, 'sign');
            $registration->update(['status' => 'APPROVED', 'approved_by' => $approver->id, 'approved_at' => now(), 'reviewed_by' => $approver->id, 'reviewed_at' => now(), 'review_note' => null]);
            app(IssueLetterNumber::class)->handle($approver, $registration);
            $registration->refresh();
            if ($registration->resident_id) {
                $resident = \App\Models\Resident::withTrashed()->lockForUpdate()->find($registration->resident_id);
                if ($resident) {
                    if ($registration->movement_type === 'OUTGOING' && $resident->resident_status !== 'MOVED') {
                        $resident->update([
                            'resident_status' => 'MOVED',
                            'source_updated_at' => now(),
                        ]);
                        if ($resident->family_card_number) {
                            \App\Models\FamilyCard::reconcileHead($resident->family_card_number);
                        }
                    } elseif ($registration->movement_type === 'INCOMING' && $resident->resident_status === 'MOVED') {
                        $resident->update([
                            'resident_status' => 'PERMANENT',
                            'source_updated_at' => now(),
                        ]);
                    }
                }
            }
            app(RecordPopulationRegisterEvent::class)->handle($approver, $registration->fresh());
            app(VillageLetterPresentation::class)->for($registration->fresh());
            $this->audit($approver, 'population.movement.approve', 'Pengajuan perpindahan disetujui sebagai surat desa.', $registration);
        });
    }

    public function reject(User $reviewer, MovementRegistration $registration, string $note): void
    {
        $allowed = app(LetterWorkflow::class)->canAct($reviewer, $registration, 'verify') || app(LetterWorkflow::class)->canAct($reviewer, $registration, 'sign');
        abort_unless($allowed, 403);
        abort_unless($this->allowsRegistration($reviewer, $registration), 403);
        DB::transaction(function () use ($reviewer, $registration, $note): void {
            $registration = MovementRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($registration->status, ['PENDING', 'VERIFIED'], true)) {
                throw ValidationException::withMessages(['review' => 'Pengajuan pindah ini sudah diproses.']);
            }
            app(LetterWorkflow::class)->returnForCorrection($reviewer, $registration, $note);
            $registration->update(['status' => 'REJECTED', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => trim($note)]);
            $this->audit($reviewer, 'population.movement.reject', 'Pengajuan perpindahan ditolak.', $registration);
        });
    }

    private function audit(User $actor, string $action, string $description, MovementRegistration $registration): void
    {
        $villageId = $registration->movement_type === 'ARRIVAL' ? $registration->destination_village_id : $registration->origin_village_id;
        app(RecordUserActivity::class)->handle($actor, $action, $description, $registration, after: [
            'registration_number' => $registration->registration_number,
            'movement_type' => $registration->movement_type,
            'status' => $registration->status,
        ], villageId: $villageId);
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

    private function allowsRegistration(User $user, MovementRegistration $registration): bool
    {
        $villageId = $registration->movement_type === 'ARRIVAL'
            ? $registration->destination_village_id
            : $registration->origin_village_id;

        return app(PopulationScope::class)->allowsVillage($user, $villageId);
    }

    private function registrationNumber(string $type): string
    {
        do {
            $number = ($type === 'ARRIVAL' ? 'DTG-' : 'PDH-').now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (MovementRegistration::query()->where('registration_number', $number)->exists());

        return $number;
    }
}
