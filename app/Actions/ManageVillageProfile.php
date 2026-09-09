<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageProfile
{
    public function __construct(private AdministrationScope $scope, private RecordUserActivity $activity) {}

    public function saveDraft(User $actor, int $villageId, array $payload, ?VillageProfileVersion $draft = null): VillageProfileVersion
    {
        abort_unless($actor->hasPermission('profil_desa.manage') && $this->scope->allowsVillage($actor, $villageId), 403);
        if ($draft && ! in_array($draft->status, ['DRAFT', 'REJECTED'], true)) {
            throw ValidationException::withMessages(['form' => 'Profil yang sudah diajukan tidak dapat diubah.']);
        }

        return DB::transaction(function () use ($actor, $villageId, $payload, $draft) {
            $profile = $draft ?: new VillageProfileVersion([
                'village_id' => $villageId,
                'version' => ((int) VillageProfileVersion::where('village_id', $villageId)->max('version')) + 1,
                'created_by' => $actor->id,
            ]);
            $profile->fill([...$payload, 'status' => 'DRAFT', 'review_notes' => null, 'reviewed_by' => null, 'reviewed_at' => null])->save();
            $this->activity->handle($actor, 'VILLAGE_PROFILE_DRAFT_SAVED', 'Draf profil desa disimpan.', $profile, null, $profile->toArray(), $villageId);

            return $profile->fresh();
        });
    }

    public function submit(User $actor, VillageProfileVersion $profile): void
    {
        abort_unless($actor->hasPermission('profil_desa.submit') && $this->scope->allowsVillage($actor, $profile->village_id), 403);
        abort_unless(in_array($profile->status, ['DRAFT', 'REJECTED'], true), 422);
        $profile->update(['status' => 'SUBMITTED', 'submitted_by' => $actor->id, 'submitted_at' => now(), 'review_notes' => null]);
        $this->activity->handle($actor, 'VILLAGE_PROFILE_SUBMITTED', 'Profil desa diajukan untuk persetujuan.', $profile, null, ['status' => 'SUBMITTED'], $profile->village_id);
    }

    public function review(User $actor, VillageProfileVersion $profile, bool $approve, ?string $notes): void
    {
        abort_unless($actor->hasPermission('profil_desa.approve') && $this->scope->allowsVillage($actor, $profile->village_id), 403);
        abort_unless($profile->status === 'SUBMITTED', 422);
        if (! $approve && blank($notes)) {
            throw ValidationException::withMessages(['reviewNotes' => 'Alasan penolakan wajib diisi.']);
        }
        DB::transaction(function () use ($actor, $profile, $approve, $notes) {
            if ($approve) {
                VillageProfileVersion::where('village_id', $profile->village_id)->where('is_current', true)->update(['is_current' => false]);
            }
            $profile->update(['status' => $approve ? 'APPROVED' : 'REJECTED', 'is_current' => $approve, 'review_notes' => $notes, 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
            $this->activity->handle($actor, $approve ? 'VILLAGE_PROFILE_APPROVED' : 'VILLAGE_PROFILE_REJECTED', $approve ? 'Profil desa disetujui dan diaktifkan.' : 'Profil desa dikembalikan untuk diperbaiki.', $profile, null, ['status' => $profile->status], $profile->village_id);
        });
    }
}
