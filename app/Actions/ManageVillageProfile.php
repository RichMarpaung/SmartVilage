<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageProfile
{
    public function __construct(private AdministrationScope $scope, private RecordUserActivity $activity) {}

    public function save(User $actor, int $villageId, array $payload, ?VillageProfileVersion $pending = null): VillageProfileVersion
    {
        abort_unless($actor->hasPermission('profil_desa.manage') && $this->scope->allowsVillage($actor, $villageId), 403);
        abort_if($pending && ((int) $pending->village_id !== $villageId || ! in_array($pending->status, ['DRAFT', 'REJECTED', 'SUBMITTED'], true)), 403);

        return DB::transaction(function () use ($actor, $villageId, $payload, $pending) {
            $profile = $pending ? VillageProfileVersion::query()->lockForUpdate()->findOrFail($pending->id) : new VillageProfileVersion([
                'village_id' => $villageId,
                'version' => ((int) VillageProfileVersion::where('village_id', $villageId)->max('version')) + 1,
                'created_by' => $actor->id,
            ]);
            $before = $profile->exists ? $profile->toArray() : null;
            VillageProfileVersion::query()->where('village_id', $villageId)->where('is_current', true)->update(['is_current' => false]);
            $profile->fill([...$payload, 'status' => 'APPROVED', 'is_current' => true,
                'submitted_by' => null, 'submitted_at' => null, 'review_notes' => null,
                'reviewed_by' => null, 'reviewed_at' => null])->save();
            $this->activity->handle($actor, 'VILLAGE_PROFILE_SAVED', 'Profil desa diperbarui dan langsung aktif.', $profile, $before, $profile->toArray(), $villageId);

            return $profile->fresh();
        });
    }
}
