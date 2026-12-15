<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Support\PopulationData;
use App\Support\PopulationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ManagePopulationChange
{
    public function create(User $user, array $payload): PopulationChangeRequest
    {
        abort_unless($user->hasPermission('population.create'), 403);
        abort_unless(app(PopulationScope::class)->allowsVillage($user, isset($payload['village_id']) ? (int) $payload['village_id'] : null), 403);

        return DB::transaction(function () use ($user, $payload): PopulationChangeRequest {
            $payload = PopulationData::normalize($payload);
            $resident = Resident::query()->create([
                ...$payload,
                'verification_status' => 'PENDING',
                'source_type' => 'MANUAL',
            ]);

            $request = PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'CREATE',
                'status' => 'PENDING',
                'proposed_payload' => PopulationData::fromModel($resident),
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
            $this->audit($user, 'population.resident.submit_create', 'Mengajukan data penduduk baru untuk verifikasi desa.', $resident, $request);

            return $request;
        });
    }

    public function update(User $user, Resident $resident, array $payload, ?string $category = null): PopulationChangeRequest
    {
        abort_unless($user->hasPermission('population.update'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($user, $resident), 403);

        return DB::transaction(function () use ($user, $resident, $payload, $category): PopulationChangeRequest {
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);
            $this->ensureNoPendingRequest($resident);
            $payload = PopulationData::normalize($payload);

            if ($resident->verification_status === 'REJECTED') {
                $resident->update([...$payload, 'verification_status' => 'PENDING']);

                $request = PopulationChangeRequest::query()->create([
                    'resident_id' => $resident->id,
                    'type' => 'CREATE',
                    'category' => $category,
                    'status' => 'PENDING',
                    'proposed_payload' => PopulationData::fromModel($resident),
                    'source_type' => 'MANUAL',
                    'submitted_by' => $user->id,
                ]);
                $this->audit($user, 'population.resident.resubmit', 'Mengajukan ulang perbaikan data penduduk.', $resident, $request);

                return $request;
            }

            $beforePayload = PopulationData::fromModel($resident);

            if (PopulationData::changedFields($beforePayload, $payload) === []) {
                throw ValidationException::withMessages([
                    'populationForm' => 'Tidak ada perubahan data yang perlu diajukan.',
                ]);
            }

            $request = PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'UPDATE',
                'category' => $category,
                'status' => 'PENDING',
                'before_payload' => $beforePayload,
                'proposed_payload' => $payload,
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
            $this->audit($user, 'population.resident.submit_update', 'Mengajukan perubahan data penduduk.', $resident, $request);

            return $request;
        });
    }

    public function archive(User $user, Resident $resident, ?string $archiveReason = null, ?string $archiveNote = null): PopulationChangeRequest
    {
        abort_unless($user->hasPermission('population.delete'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($user, $resident), 403);

        return DB::transaction(function () use ($user, $resident, $archiveReason, $archiveNote): PopulationChangeRequest {
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);
            $this->ensureNoPendingRequest($resident);

            $archivePayload = array_filter([
                'archive_reason' => $archiveReason ? trim($archiveReason) : null,
                'archive_note' => $archiveNote ? trim($archiveNote) : null,
            ], fn ($value) => $value !== null && $value !== '');

            $request = PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'ARCHIVE',
                'status' => 'PENDING',
                'before_payload' => PopulationData::fromModel($resident),
                'proposed_payload' => $archivePayload !== [] ? $archivePayload : null,
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
            $reasonLabel = $archiveReason ? (PopulationData::ARCHIVE_REASONS[$archiveReason] ?? $archiveReason) : null;
            $auditMessage = $reasonLabel
                ? "Mengajukan pengarsipan data penduduk ({$reasonLabel})."
                : 'Mengajukan pengarsipan data penduduk.';
            $this->audit($user, 'population.resident.submit_archive', $auditMessage, $resident, $request);

            return $request;
        });
    }

    public function approve(User $reviewer, PopulationChangeRequest $request): void
    {
        abort_unless($reviewer->hasPermission('population.verify'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($reviewer, $request->resident), 403);

        DB::transaction(function () use ($reviewer, $request): void {
            $request = PopulationChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensurePending($request);
            $resident = Resident::withTrashed()->lockForUpdate()->findOrFail($request->resident_id);

            if ($request->type === 'CREATE') {
                $resident->update([
                    'verification_status' => 'VERIFIED',
                    'verified_at' => now(),
                    'verified_by' => $reviewer->id,
                ]);
                $this->ensureSoleFamilyHead($resident);
                FamilyCard::ensureForResident($resident->fresh());
                FamilyCard::reconcileHead($resident->family_card_number);
            }

            if ($request->type === 'UPDATE') {
                $payload = PopulationData::normalize($request->proposed_payload ?? []);
                $oldFamilyCardNumber = $resident->family_card_number;
                $this->ensureNikAvailable($resident, (string) ($payload['nik'] ?? ''));
                $oldPhoto = $resident->photo_path;
                $resident->update([
                    ...$payload,
                    'verification_status' => 'VERIFIED',
                    'verified_at' => now(),
                    'verified_by' => $reviewer->id,
                ]);
                $this->ensureSoleFamilyHead($resident);
                FamilyCard::ensureForResident($resident->fresh());
                FamilyCard::reconcileHead($oldFamilyCardNumber);
                FamilyCard::reconcileHead($resident->family_card_number);

                if ($oldPhoto && $oldPhoto !== $resident->photo_path) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($oldPhoto));
                }
            }

            if ($request->type === 'ARCHIVE') {
                $familyCardNumber = $resident->family_card_number;
                $proposed = $request->proposed_payload ?? [];
                $resident->archived_by = $reviewer->id;
                $resident->archive_reason = $proposed['archive_reason'] ?? $resident->archive_reason;
                $resident->archive_note = $proposed['archive_note'] ?? $resident->archive_note;
                $resident->save();
                $resident->delete();
                if ($resident->user) {
                    $resident->user->update(['is_active' => false]);
                    app(RevokeUserSessions::class)->handle($resident->user);
                }
                FamilyCard::reconcileHead($familyCardNumber);
            }

            $request->update([
                'status' => 'APPROVED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
            $this->audit($reviewer, 'population.resident.approve', 'Menyetujui perubahan data penduduk.', $resident, $request);
        });
    }

    public function reject(User $reviewer, PopulationChangeRequest $request, string $note): void
    {
        abort_unless($reviewer->hasPermission('population.verify'), 403);
        abort_unless(app(PopulationScope::class)->allowsResident($reviewer, $request->resident), 403);

        DB::transaction(function () use ($reviewer, $request, $note): void {
            $request = PopulationChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensurePending($request);
            $resident = Resident::query()->lockForUpdate()->findOrFail($request->resident_id);

            if ($request->type === 'CREATE') {
                $resident->update(['verification_status' => 'REJECTED']);
            }

            if ($request->type === 'UPDATE') {
                $proposedPhoto = $request->proposed_payload['photo_path'] ?? null;
                $currentPhoto = $request->before_payload['photo_path'] ?? null;

                if ($proposedPhoto && $proposedPhoto !== $currentPhoto) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($proposedPhoto));
                }
            }

            $request->update([
                'status' => 'REJECTED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
            $this->audit($reviewer, 'population.resident.reject', 'Menolak perubahan data penduduk.', $resident, $request);
        });
    }

    private function audit(User $actor, string $action, string $description, Resident $resident, PopulationChangeRequest $request): void
    {
        app(RecordUserActivity::class)->handle($actor, $action, $description, $resident, null, [
            'request_uid' => $request->uid,
            'request_type' => $request->type,
            'request_status' => $request->status,
        ], $resident->village_id);
    }

    private function ensureNoPendingRequest(Resident $resident): void
    {
        if ($resident->changeRequests()->where('status', 'PENDING')->exists()) {
            throw ValidationException::withMessages([
                'populationForm' => 'Penduduk ini masih memiliki permohonan yang menunggu verifikasi.',
            ]);
        }
    }

    private function ensurePending(PopulationChangeRequest $request): void
    {
        if ($request->status !== 'PENDING') {
            throw ValidationException::withMessages([
                'review' => 'Permohonan ini sudah diproses.',
            ]);
        }
    }

    private function ensureNikAvailable(Resident $resident, string $nik): void
    {
        if (Resident::withTrashed()->where('nik', $nik)->whereKeyNot($resident->id)->exists()) {
            throw ValidationException::withMessages([
                'review' => 'NIK usulan sudah digunakan oleh penduduk lain.',
            ]);
        }
    }

    private function ensureSoleFamilyHead(Resident $resident): void
    {
        if ($resident->family_relationship !== 'HEAD') {
            return;
        }

        Resident::query()
            ->where('family_card_number', $resident->family_card_number)
            ->where('family_relationship', 'HEAD')
            ->whereKeyNot($resident->id)
            ->update(['family_relationship' => 'OTHER']);
    }
}
