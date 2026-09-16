<?php

namespace App\Support;

use App\Models\StuntingEnrollment;
use App\Models\StuntingStaffAssignment;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class StuntingScope
{
    public const STAFF_ROLES = ['kader_posyandu', 'bidan', 'petugas_gizi', 'tpps_desa', 'pendamping_keluarga', 'auditor_stunting'];

    public function assignments(User $actor): Builder
    {
        $today = LocalTime::now()->toDateString();

        return StuntingStaffAssignment::where('user_id', $actor->id)->where('role_code', $actor->activeRoleCode())
            ->whereDate('starts_at', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today));
    }

    public function villages(User $actor): Builder
    {
        if (! $actor->hasPermission('stunting.view')) {
            return Village::whereRaw('1 = 0');
        }
        if (in_array($actor->activeRoleCode(), self::STAFF_ROLES, true)) {
            return Village::whereIn('id', $this->assignments($actor)->select('village_id'));
        }

        return app(AdministrationScope::class)->apply($actor, Village::query(), 'villages.id');
    }

    public function apply(User $actor, Builder $query, bool $individual = true): Builder
    {
        $query->whereIn('village_id', $this->villages($actor)->select('villages.id'));
        if ($individual && ! $actor->hasPermission('stunting.individual')) {
            return $query->whereRaw('1 = 0');
        }
        if (in_array($actor->activeRoleCode(), self::STAFF_ROLES, true) && $individual) {
            $enrollments = StuntingEnrollment::query()->where(function (Builder $q) use ($actor) {
                $q->whereIn('village_id', $this->assignments($actor)->whereNull('posyandu_id')->select('village_id'))
                    ->orWhereIn('posyandu_id', $this->assignments($actor)->whereNotNull('posyandu_id')->select('posyandu_id'));
            });
            if ($query->getModel() instanceof StuntingEnrollment) {
                $query->whereIn('id', $enrollments->select('id'));
            } elseif (in_array($query->getModel()->getTable(), ['stunting_records', 'stunting_interventions', 'stunting_visits'], true)) {
                $query->whereIn('enrollment_id', $enrollments->select('id'));
            } elseif ($query->getModel()->getTable() === 'stunting_sessions') {
                $query->where(fn (Builder $q) => $q
                    ->whereIn('village_id', $this->assignments($actor)->whereNull('posyandu_id')->select('village_id'))
                    ->orWhereIn('posyandu_id', $this->assignments($actor)->select('posyandu_id')));
            }
        }

        return $query;
    }

    public function authorize(User $actor, string $permission, int $villageId, ?int $posyanduId = null): void
    {
        abort_unless($actor->hasPermission('stunting.'.$permission) && $this->villages($actor)->whereKey($villageId)->exists(), 403);
        if ($posyanduId && in_array($actor->activeRoleCode(), self::STAFF_ROLES, true)) {
            abort_unless($this->assignments($actor)->where('village_id', $villageId)
                ->where(fn (Builder $q) => $q->whereNull('posyandu_id')->orWhere('posyandu_id', $posyanduId))->exists(), 403);
        }
    }
}
