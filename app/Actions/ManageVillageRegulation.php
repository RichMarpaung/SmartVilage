<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageRegulation;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageRegulation
{
    private const REGISTER_FIELDS = [
        'regulation_type', 'regulation_number', 'stipulated_at', 'title', 'summary',
        'agreement_at', 'reported_number', 'reported_at', 'village_gazette_number',
        'village_gazette_promulgated_at', 'village_news_number',
        'village_news_promulgated_at', 'notes',
    ];

    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageGeneralAdministrationRegister $registers,
    ) {}

    public function create(User $actor, array $payload): VillageRegulation
    {
        abort_unless($actor->hasPermission('peraturan_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $payload, $villageId): VillageRegulation {
            $regulation = VillageRegulation::query()->create([
                ...$payload,
                'village_id' => $villageId,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->registers->syncPromulgations($regulation);
            $this->activity->handle(
                $actor,
                'VILLAGE_REGULATION_CREATED',
                'Register peraturan desa ditambahkan.',
                $regulation,
                null,
                $regulation->only(self::REGISTER_FIELDS),
            );

            return $regulation;
        });
    }

    public function update(User $actor, VillageRegulation $regulation, array $payload): VillageRegulation
    {
        abort_unless(
            $actor->hasPermission('peraturan_desa.manage')
            && $this->scope->allowsVillage($actor, (int) $regulation->village_id),
            403,
        );
        abort_unless((int) ($payload['village_id'] ?? $regulation->village_id) === (int) $regulation->village_id, 403);
        unset($payload['village_id']);

        return DB::transaction(function () use ($actor, $regulation, $payload): VillageRegulation {
            $before = $regulation->only(self::REGISTER_FIELDS);
            $regulation->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $regulation->fresh();
            $this->registers->syncPromulgations($fresh);
            $this->activity->handle(
                $actor,
                'VILLAGE_REGULATION_UPDATED',
                'Register peraturan desa diperbarui.',
                $fresh,
                $before,
                $fresh->only(self::REGISTER_FIELDS),
            );

            return $fresh;
        });
    }
}
