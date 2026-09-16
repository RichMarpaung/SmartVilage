<?php

namespace App\Actions;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\FamilyCard;
use App\Models\MovementRegistration;
use App\Models\PopulationReconciliation;
use App\Models\Resident;
use App\Models\StuntingSubject;
use App\Models\User;
use App\Support\PopulationScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagePopulationReconciliation
{
    public function prepare(User $actor, Model $subject, ?string $externalReference, array $proposedPayload = [], ?string $evidencePath = null): PopulationReconciliation
    {
        abort_unless($actor->hasPermission('population.approve'), 403);
        $this->ensureSupportedAndApproved($subject);
        abort_unless($this->allowsSubject($actor, $subject), 403);

        $proposedPayload = validator($proposedPayload, [
            'nik' => ['sometimes', 'required', 'digits:16'],
            'family_card_number' => ['sometimes', 'required', 'digits:16'],
            'resident_status' => ['sometimes', 'required', 'in:PERMANENT,TEMPORARY'],
        ])->validate();

        if (blank($externalReference) && blank($evidencePath)) {
            throw ValidationException::withMessages(['externalReference' => 'Nomor referensi atau bukti resmi Dukcapil wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $subject, $externalReference, $proposedPayload, $evidencePath): PopulationReconciliation {
            $reconciliation = PopulationReconciliation::query()->lockForUpdate()->firstOrCreate(
                ['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey()],
                [
                    'status' => 'READY_TO_RECONCILE',
                    'external_provider' => 'DUKCAPIL_MANUAL',
                    'external_reference' => filled($externalReference) ? trim((string) $externalReference) : null,
                    'evidence_disk' => $evidencePath ? 'local' : null,
                    'evidence_path' => $evidencePath,
                    'proposed_payload' => $proposedPayload,
                    'prepared_by' => $actor->id,
                    'prepared_at' => now(),
                ],
            );
            if ($reconciliation->status === 'READY_TO_RECONCILE') {
                $reconciliation->update([
                    'proposed_payload' => [...($reconciliation->proposed_payload ?? []), ...$proposedPayload],
                    'external_reference' => filled($externalReference) ? trim($externalReference) : $reconciliation->external_reference,
                    'evidence_disk' => $evidencePath ? 'local' : $reconciliation->evidence_disk,
                    'evidence_path' => $evidencePath ?: $reconciliation->evidence_path,
                ]);
            }
            app(RecordUserActivity::class)->handle($actor, 'population.reconciliation.prepare', 'Rekonsiliasi Dukcapil disiapkan.', $reconciliation, after: ['status' => $reconciliation->status, 'provider' => $reconciliation->external_provider]);

            return $reconciliation;
        });
    }

    public function reconcile(User $actor, PopulationReconciliation $reconciliation): PopulationReconciliation
    {
        abort_unless($actor->hasPermission('population.approve'), 403);

        return DB::transaction(function () use ($actor, $reconciliation): PopulationReconciliation {
            $reconciliation = PopulationReconciliation::query()->lockForUpdate()->findOrFail($reconciliation->id);
            if ($reconciliation->status === 'RECONCILED') {
                return $reconciliation;
            }
            if ($reconciliation->status !== 'READY_TO_RECONCILE') {
                throw ValidationException::withMessages(['reconciliation' => 'Rekonsiliasi belum siap diterapkan.']);
            }

            $subject = $reconciliation->subject()->lockForUpdate()->firstOrFail();
            $this->ensureSupportedAndApproved($subject);
            abort_unless($this->allowsSubject($actor, $subject), 403);
            [$resident, $before] = match (true) {
                $subject instanceof BirthRegistration => $this->reconcileBirth($subject, $reconciliation, $actor),
                $subject instanceof DeathRegistration => $this->reconcileDeath($subject, $reconciliation, $actor),
                $subject instanceof MovementRegistration => $this->reconcileMovement($subject, $reconciliation, $actor),
            };

            $after = $this->residentSnapshot($resident->fresh());
            $reconciliation->update([
                'status' => 'RECONCILED',
                'before_payload' => $before,
                'after_payload' => $after,
                'reconciled_by' => $actor->id,
                'reconciled_at' => now(),
            ]);

            app(RecordUserActivity::class)->handle(
                $actor,
                'population.reconcile',
                'Merekonsiliasi peristiwa kependudukan dengan konfirmasi Dukcapil.',
                $resident,
                $before,
                $after,
                $resident->village_id,
            );

            return $reconciliation->fresh();
        });
    }

    private function reconcileBirth(BirthRegistration $registration, PopulationReconciliation $reconciliation, User $actor): array
    {
        $card = FamilyCard::query()->lockForUpdate()->findOrFail($registration->family_card_id);
        $nik = $reconciliation->proposed_payload['nik'] ?? $registration->child_nik;
        if (blank($nik)) {
            throw ValidationException::withMessages(['nik' => 'NIK hasil Dukcapil wajib diisi sebelum kelahiran direkonsiliasi.']);
        }

        $existing = Resident::withTrashed()->where('nik', $nik)->lockForUpdate()->first();
        if ($existing && $registration->child_resident_id !== $existing->id) {
            throw ValidationException::withMessages(['nik' => 'NIK hasil Dukcapil sudah terhubung ke penduduk lain.']);
        }

        $resident = $existing ?: new Resident;
        $before = $resident->exists ? $this->residentSnapshot($resident) : null;
        $resident->fill([
            'nik' => $nik,
            'family_card_number' => $card->number,
            'family_card_id' => $card->id,
            'full_name' => $registration->child_name,
            'gender' => $registration->gender,
            'birth_place' => $registration->birth_place,
            'birth_date' => $registration->birth_date,
            'religion' => $registration->religion,
            'citizenship' => $registration->citizenship ?: 'INDONESIAN_CITIZEN',
            'marital_status' => 'SINGLE',
            'family_relationship' => 'CHILD',
            'current_address' => $card->address,
            'village_id' => $card->village_id,
            'hamlet_id' => $card->hamlet_id,
            'neighborhood_unit_id' => $card->neighborhood_unit_id,
            'resident_status' => 'PERMANENT',
            'father_name' => $registration->father_name ?: $registration->father?->full_name,
            'father_nik' => $registration->father_nik ?: $registration->father?->nik,
            'mother_name' => $registration->mother_name ?: $registration->mother?->full_name,
            'mother_nik' => $registration->mother_nik ?: $registration->mother?->nik,
            'has_birth_certificate' => filled($registration->birth_certificate_number),
            'birth_certificate_number' => $registration->birth_certificate_number,
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'verified_by' => $actor->id,
            'source_type' => 'DUKCAPIL_DOCUMENT',
            'source_reference' => $reconciliation->external_reference,
            'source_updated_at' => now(),
        ]);
        $resident->save();
        if ($resident->trashed()) {
            $resident->restore();
        }
        $registration->update(['child_nik' => $nik, 'child_resident_id' => $resident->id]);
        $stunting = StuntingSubject::where('birth_registration_id', $registration->id)->lockForUpdate()->first();
        if ($stunting) {
            $stunting->update(['resident_id' => $resident->id]);
        }

        return [$resident, $before];
    }

    private function reconcileDeath(DeathRegistration $registration, PopulationReconciliation $reconciliation, User $actor): array
    {
        $resident = Resident::withTrashed()->lockForUpdate()->findOrFail($registration->resident_id);
        $before = $this->residentSnapshot($resident);
        $resident->update([
            'life_status' => 'DECEASED',
            'source_type' => 'DUKCAPIL_DOCUMENT',
            'source_reference' => $reconciliation->external_reference,
            'source_updated_at' => now(),
        ]);
        if ($resident->user) {
            $resident->user->update(['is_active' => false]);
            app(RevokeUserSessions::class)->handle($resident->user);
        }
        FamilyCard::reconcileHead($resident->family_card_number);

        return [$resident, $before];
    }

    private function reconcileMovement(MovementRegistration $registration, PopulationReconciliation $reconciliation, User $actor): array
    {
        $resident = Resident::withTrashed()->where('nik', $registration->nik)->lockForUpdate()->first();
        if ($registration->movement_type === 'ARRIVAL' && ! $resident) {
            if (blank($registration->family_card_number) || blank($registration->birth_place) || blank($registration->birth_date)) {
                throw ValidationException::withMessages(['reconciliation' => 'Nomor KK, tempat lahir, dan tanggal lahir wajib lengkap untuk membuat data pendatang.']);
            }
            $resident = new Resident;
        }
        if (! $resident) {
            throw ValidationException::withMessages(['reconciliation' => 'Data penduduk asal tidak ditemukan.']);
        }

        $before = $resident->exists ? $this->residentSnapshot($resident) : null;
        $oldFamilyCardNumber = $resident->family_card_number;
        $resident->fill([
            'nik' => $registration->nik,
            'family_card_id' => null,
            'family_card_number' => $reconciliation->proposed_payload['family_card_number'] ?? ($registration->family_card_number ?: $resident->family_card_number),
            'full_name' => $registration->full_name,
            'gender' => $registration->gender,
            'birth_place' => $registration->birth_place ?: $resident->birth_place,
            'birth_date' => $registration->birth_date ?: $resident->birth_date,
            'religion' => $resident->religion ?: 'ISLAM',
            'citizenship' => $registration->citizenship ?: $resident->citizenship ?: 'INDONESIAN_CITIZEN',
            'marital_status' => $resident->marital_status ?: 'SINGLE',
            'family_relationship' => $registration->family_relationship ?: $resident->family_relationship ?: 'OTHER',
            'previous_address' => $registration->origin_address,
            'current_address' => $registration->destination_address,
            'village_id' => $registration->destination_village_id,
            'hamlet_id' => $registration->movement_type === 'ARRIVAL' ? $registration->local_hamlet_id : null,
            'neighborhood_unit_id' => $registration->movement_type === 'ARRIVAL' ? $registration->local_neighborhood_unit_id : null,
            'resident_status' => $reconciliation->proposed_payload['resident_status'] ?? ($resident->resident_status ?: 'PERMANENT'),
            'life_status' => 'ALIVE',
            'verification_status' => 'VERIFIED',
            'verified_at' => now(),
            'verified_by' => $actor->id,
            'source_type' => 'DUKCAPIL_DOCUMENT',
            'source_reference' => $reconciliation->external_reference,
            'source_updated_at' => now(),
        ]);
        $resident->save();
        if ($resident->trashed()) {
            $resident->restore();
        }
        $registration->update(['resident_id' => $resident->id]);
        FamilyCard::ensureForResident($resident);
        if ($oldFamilyCardNumber) {
            FamilyCard::reconcileHead($oldFamilyCardNumber);
        }

        return [$resident, $before];
    }

    private function ensureSupportedAndApproved(Model $subject): void
    {
        if (! $subject instanceof BirthRegistration && ! $subject instanceof DeathRegistration && ! $subject instanceof MovementRegistration) {
            throw ValidationException::withMessages(['reconciliation' => 'Jenis peristiwa kependudukan tidak didukung.']);
        }
        if ($subject->status !== 'APPROVED') {
            throw ValidationException::withMessages(['reconciliation' => 'Surat desa harus disetujui sebelum rekonsiliasi.']);
        }
    }

    private function allowsSubject(User $actor, Model $subject): bool
    {
        $scope = app(PopulationScope::class);

        return match (true) {
            $subject instanceof BirthRegistration => $scope->allowsFamilyCard($actor, $subject->familyCard),
            $subject instanceof DeathRegistration => $scope->allowsResident($actor, $subject->resident),
            $subject instanceof MovementRegistration => $scope->allowsVillage($actor, $subject->movement_type === 'ARRIVAL' ? $subject->destination_village_id : $subject->origin_village_id),
            default => false,
        };
    }

    private function residentSnapshot(Resident $resident): array
    {
        return $resident->only([
            'id', 'nik', 'family_card_number', 'full_name', 'village_id', 'hamlet_id',
            'neighborhood_unit_id', 'current_address', 'previous_address', 'resident_status',
            'life_status', 'verification_status', 'source_type', 'source_reference',
        ]);
    }
}
