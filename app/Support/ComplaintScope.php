<?php

namespace App\Support;

use App\Models\Complaint;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;

class ComplaintScope
{
    public function apply(User $actor, Builder $query): Builder
    {
        abort_unless($actor->hasPermission('pengaduan.view'), 403);

        if ($actor->isCitizen()) {
            return $query->where('reporter_user_id', $actor->id);
        }

        if ($actor->activeRoleCode() !== 'super_admin') {
            $query->whereIn('village_id', $this->villages($actor)->select('villages.id'));
        }
        if ($actor->hasActiveRole('operator_dinas')) {
            return $query->whereHas('assignments', function (Builder $assignment) use ($actor): void {
                $assignment->where(function (Builder $scoped) use ($actor): void {
                    $scoped->where('to_user_id', $actor->id);
                    if ($actor->institution_id) {
                        $scoped->orWhere('institution_id', $actor->institution_id);
                    }
                });
            });
        }
        if ($actor->hasActiveRole('petugas_dinas')) {
            return $query->whereHas('assignments', fn (Builder $assignment) => $assignment->where('to_user_id', $actor->id));
        }
        if (in_array($actor->activeRoleCode(), ['ketua_rt', 'ketua_rw'], true)) {
            $query->where(fn (Builder $q) => $q->where('reporter_user_id', $actor->id)
                ->orWhereHas('assignments', fn (Builder $a) => $a->where('to_user_id', $actor->id)));
        }

        return $query;
    }

    public function allows(User $actor, Complaint $complaint): bool
    {
        return $this->apply($actor, Complaint::query())->whereKey($complaint->id)->exists();
    }

    public function villages(User $actor): Builder
    {
        if ($actor->isCitizen()) {
            return Village::query()->whereKey($actor->resident?->village_id);
        }
        if ($actor->activeRoleCode() === 'super_admin') {
            return Village::query();
        }

        return match ($actor->scope_type) {
            'regency' => Village::query()->whereHas('district', fn (Builder $q) => $q->where('regency_id', $actor->scope_id)),
            'district' => Village::query()->where('district_id', $actor->scope_id),
            'village' => Village::query()->whereKey($actor->scope_id),
            default => Village::query()->whereRaw('1 = 0'),
        };
    }
}
