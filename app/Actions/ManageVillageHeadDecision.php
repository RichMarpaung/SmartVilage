<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageHeadDecision;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageHeadDecision
{
    private const REGISTER_FIELDS = [
        'decision_number', 'decision_at', 'title', 'summary',
        'reported_number', 'reported_at', 'notes',
    ];

    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function create(User $actor, array $payload): VillageHeadDecision
    {
        abort_unless($actor->hasPermission('keputusan_kepala_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageHeadDecision {
            $decision = VillageHeadDecision::query()->create([
                ...$payload,
                'village_id' => $villageId,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->activity->handle(
                $actor,
                'VILLAGE_HEAD_DECISION_CREATED',
                'Register Keputusan Kepala Desa ditambahkan.',
                $decision,
                null,
                $decision->only(self::REGISTER_FIELDS),
            );

            return $decision;
        });
    }

    public function update(User $actor, VillageHeadDecision $decision, array $payload): VillageHeadDecision
    {
        abort_unless(
            $actor->hasPermission('keputusan_kepala_desa.manage')
            && $this->scope->allowsVillage($actor, (int) $decision->village_id),
            403,
        );
        abort_unless((int) ($payload['village_id'] ?? $decision->village_id) === (int) $decision->village_id, 403);
        unset($payload['village_id']);

        return DB::transaction(function () use ($actor, $decision, $payload): VillageHeadDecision {
            $before = $decision->only(self::REGISTER_FIELDS);
            $decision->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $decision->fresh();
            $this->activity->handle(
                $actor,
                'VILLAGE_HEAD_DECISION_UPDATED',
                'Register Keputusan Kepala Desa diperbarui.',
                $fresh,
                $before,
                $fresh->only(self::REGISTER_FIELDS),
            );

            return $fresh;
        });
    }
}
