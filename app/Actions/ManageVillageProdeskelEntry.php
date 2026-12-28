<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageProdeskelEntry;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;

class ManageVillageProdeskelEntry
{
    public function __construct(
        private AdministrationScope $scope,
        private RecordUserActivity $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $sectionPayload
     */
    public function saveSection(User $actor, int $villageId, int $year, string $sectionKey, array $sectionPayload): VillageProdeskelEntry
    {
        abort_unless($actor->hasPermission('profil_desa.manage') && $this->scope->allowsVillage($actor, $villageId), 403);

        return DB::transaction(function () use ($actor, $villageId, $year, $sectionKey, $sectionPayload): VillageProdeskelEntry {
            $entry = VillageProdeskelEntry::query()
                ->where('village_id', $villageId)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $before = $entry?->toArray();
            $payload = is_array($entry?->payload) ? $entry->payload : [];
            $payload[$sectionKey] = $sectionPayload;

            if (! $entry) {
                $entry = new VillageProdeskelEntry([
                    'village_id' => $villageId,
                    'year' => $year,
                ]);
            }

            $entry->fill([
                'payload' => $payload,
                'updated_by' => $actor->id,
            ])->save();

            $this->activity->handle(
                $actor,
                'PRODESKEL_ENTRY_SAVED',
                "Data tambahan Prodeskel ({$sectionKey}) tahun {$year} diperbarui.",
                $entry,
                $before,
                $entry->toArray(),
                $villageId,
            );

            return $entry->fresh();
        });
    }
}
