<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\PopulationChangeRequest;
use App\Models\Resident;
use App\Models\User;
use App\Support\PopulationData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ManagePopulationChange
{
    public function create(User $user, array $payload): PopulationChangeRequest
    {
        return DB::transaction(function () use ($user, $payload): PopulationChangeRequest {
            $payload = PopulationData::normalize($payload);
            $resident = Resident::query()->create([
                ...$payload,
                'verification_status' => 'PENDING',
                'source_type' => 'MANUAL',
            ]);

            return PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'CREATE',
                'status' => 'PENDING',
                'proposed_payload' => PopulationData::fromModel($resident),
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
        });
    }

    public function update(User $user, Resident $resident, array $payload, ?string $category = null): PopulationChangeRequest
    {
        return DB::transaction(function () use ($user, $resident, $payload, $category): PopulationChangeRequest {
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);
            $this->ensureNoPendingRequest($resident);
            $payload = PopulationData::normalize($payload);

            if ($resident->verification_status === 'REJECTED') {
                $resident->update([...$payload, 'verification_status' => 'PENDING']);

                return PopulationChangeRequest::query()->create([
                    'resident_id' => $resident->id,
                    'type' => 'CREATE',
                    'category' => $category,
                    'status' => 'PENDING',
                    'proposed_payload' => PopulationData::fromModel($resident),
                    'source_type' => 'MANUAL',
                    'submitted_by' => $user->id,
                ]);
            }

            $beforePayload = PopulationData::fromModel($resident);

            if (PopulationData::changedFields($beforePayload, $payload) === []) {
                throw ValidationException::withMessages([
                    'populationForm' => 'Tidak ada perubahan data yang perlu diajukan.',
                ]);
            }

            return PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'UPDATE',
                'category' => $category,
                'status' => 'PENDING',
                'before_payload' => $beforePayload,
                'proposed_payload' => $payload,
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
        });
    }

    public function archive(User $user, Resident $resident): PopulationChangeRequest
    {
        return DB::transaction(function () use ($user, $resident): PopulationChangeRequest {
            $resident = Resident::query()->lockForUpdate()->findOrFail($resident->id);
            $this->ensureNoPendingRequest($resident);

            return PopulationChangeRequest::query()->create([
                'resident_id' => $resident->id,
                'type' => 'ARCHIVE',
                'status' => 'PENDING',
                'before_payload' => PopulationData::fromModel($resident),
                'source_type' => 'MANUAL',
                'submitted_by' => $user->id,
            ]);
        });
    }

    public function approve(User $reviewer, PopulationChangeRequest $request): void
    {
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
                    DB::afterCommit(fn () => Storage::disk('public')->delete($oldPhoto));
                }
            }

            if ($request->type === 'ARCHIVE') {
                $familyCardNumber = $resident->family_card_number;
                $resident->archived_by = $reviewer->id;
                $resident->save();
                $resident->delete();
                $resident->user?->update(['is_active' => false]);
                FamilyCard::reconcileHead($familyCardNumber);
            }

            $request->update([
                'status' => 'APPROVED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
        });
    }

    public function reject(User $reviewer, PopulationChangeRequest $request, string $note): void
    {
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
                    DB::afterCommit(fn () => Storage::disk('public')->delete($proposedPhoto));
                }
            }

            $request->update([
                'status' => 'REJECTED',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
        });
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
