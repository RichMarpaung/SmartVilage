<?php

namespace App\Actions;

use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageVillageOfficialAssignment
{
    private const AUDIT_FIELDS = [
        'village_id', 'position_id', 'hamlet_id', 'community_unit_id', 'neighborhood_unit_id', 'village_organization_id', 'resident_id', 'source_type', 'official_name',
        'position_name', 'niap', 'nip', 'gender', 'birth_place', 'birth_date',
        'religion', 'rank_grade', 'last_education', 'appointment_type',
        'appointment_decision_number', 'appointment_decision_date', 'started_at',
        'dismissal_decision_number', 'dismissal_decision_date', 'ended_at', 'status',
        'external_reason', 'notes',
    ];

    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageOfficialAccess $officialAccess,
    ) {}

    public function create(User $actor, array $payload): VillageOfficialAssignment
    {
        abort_unless($actor->hasPermission('pemerintah_desa.manage') || $actor->hasPermission('aparatur_pemerintah_desa.manage'), 403);
        $villageId = (int) ($payload['village_id'] ?? $actor->scope_id);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
        $payload = $this->prepare($payload, $villageId);
        $this->ensureAvailablePosition($payload);

        return DB::transaction(function () use ($actor, $payload): VillageOfficialAssignment {
            $assignment = VillageOfficialAssignment::query()->create([
                ...$payload,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->activity->handle(
                $actor,
                'VILLAGE_OFFICIAL_ASSIGNMENT_CREATED',
                'Penempatan aparat Pemerintah Desa ditambahkan.',
                $assignment,
                null,
                $assignment->only(self::AUDIT_FIELDS),
                (int) $assignment->village_id,
            );

            return $assignment;
        });
    }

    public function update(User $actor, VillageOfficialAssignment $assignment, array $payload): VillageOfficialAssignment
    {
        abort_unless(
            ($actor->hasPermission('pemerintah_desa.manage') || $actor->hasPermission('aparatur_pemerintah_desa.manage'))
            && $this->scope->allowsVillage($actor, (int) $assignment->village_id),
            403,
        );
        abort_unless((int) ($payload['village_id'] ?? $assignment->village_id) === (int) $assignment->village_id, 403);
        $payload = $this->prepare($payload, (int) $assignment->village_id, $assignment);
        $this->ensureAvailablePosition($payload, $assignment->id);

        return DB::transaction(function () use ($actor, $assignment, $payload): VillageOfficialAssignment {
            $before = $assignment->only(self::AUDIT_FIELDS);
            $assignment->update([...$payload, 'updated_by' => $actor->id]);
            $fresh = $assignment->fresh();
            if ($fresh->status === 'ENDED') {
                $this->officialAccess->revoke($actor, $fresh);
            }
            $this->activity->handle(
                $actor,
                'VILLAGE_OFFICIAL_ASSIGNMENT_UPDATED',
                'Penempatan aparat Pemerintah Desa diperbarui.',
                $fresh,
                $before,
                $fresh->only(self::AUDIT_FIELDS),
                (int) $fresh->village_id,
            );

            return $fresh;
        });
    }

    private function prepare(array $payload, int $villageId, ?VillageOfficialAssignment $assignment = null): array
    {
        $position = Position::query()
            ->whereKey($payload['position_id'])
            ->where('is_active', true)
            ->whereIn('organization_group', ['VILLAGE_GOVERNMENT', 'BPD'])
            ->firstOrFail();

        $payload['village_id'] = $villageId;
        $payload['position_name'] = $position->name;
        $payload['status'] = blank($payload['ended_at'] ?? null) ? 'ACTIVE' : 'ENDED';

        $target = match ($position->code) {
            'kepala_dusun' => ['hamlet_id', Hamlet::class],
            'ketua_rw' => ['community_unit_id', CommunityUnit::class],
            'ketua_rt' => ['neighborhood_unit_id', NeighborhoodUnit::class],
            default => null,
        };
        foreach (['hamlet_id', 'community_unit_id', 'neighborhood_unit_id'] as $field) {
            if (! $target || $field !== $target[0]) {
                $payload[$field] = null;
            }
        }
        if ($target) {
            [$field, $model] = $target;
            $record = $model::query()->findOrFail($payload[$field]);
            $targetVillageId = $record instanceof Hamlet ? $record->village_id : $record->hamlet->village_id;
            abort_unless((int) $targetVillageId === $villageId, 422);
        }

        if (($payload['source_type'] ?? null) === 'RESIDENT') {
            $resident = Resident::withTrashed()
                ->whereKey($payload['resident_id'])
                ->where('village_id', $villageId)
                ->when(! $assignment || (int) $assignment->resident_id !== (int) $payload['resident_id'], fn ($query) => $query->where('life_status', 'ALIVE')->whereNull('deleted_at'))
                ->firstOrFail();
            $payload = [
                ...$payload,
                'official_name' => $resident->full_name,
                'gender' => $resident->gender,
                'birth_place' => $resident->birth_place,
                'birth_date' => $resident->birth_date?->format('Y-m-d'),
                'religion' => $resident->religion,
                'last_education' => $resident->education,
                'external_reason' => null,
            ];
        } else {
            $payload['resident_id'] = null;
            $payload['official_name'] = trim((string) $payload['official_name']);
        }

        foreach (['niap', 'nip', 'rank_grade', 'dismissal_decision_number', 'dismissal_decision_date', 'ended_at', 'external_reason', 'notes'] as $field) {
            $payload[$field] = blank($payload[$field] ?? null) ? null : $payload[$field];
        }

        return $payload;
    }

    private function ensureAvailablePosition(array $payload, ?int $ignoreId = null): void
    {
        if ($payload['status'] !== 'ACTIVE') {
            return;
        }

        $position = Position::query()->findOrFail($payload['position_id']);
        $occupied = VillageOfficialAssignment::query()
            ->where('village_id', $payload['village_id'])
            ->where('position_id', $position->id)
            ->where('status', 'ACTIVE')
            ->when($position->allows_multiple_holders, function ($query) use ($position, $payload) {
                $targetField = ['kepala_dusun' => 'hamlet_id', 'ketua_rw' => 'community_unit_id', 'ketua_rt' => 'neighborhood_unit_id'][$position->code] ?? null;

                return $targetField ? $query->where($targetField, $payload[$targetField]) : $query->whereRaw('1 = 0');
            })
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($occupied) {
            throw ValidationException::withMessages([
                'form.position_id' => 'Jabatan tersebut masih ditempati pejabat aktif. Akhiri masa jabatan sebelumnya terlebih dahulu.',
            ]);
        }
    }
}
