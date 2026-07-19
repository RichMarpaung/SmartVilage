<?php

namespace App\Support;

use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class VoterDataQuery
{
    public static function make(User $user, Carbon $electionDate): Builder
    {
        $cutoff = $electionDate->copy()->subYears(17)->toDateString();

        return Resident::query()
            ->whereIn('village_id', self::scopedVillages($user)->select('villages.id'))
            ->where('verification_status', 'VERIFIED')
            ->where('life_status', 'ALIVE')
            ->where('citizenship', 'INDONESIAN_CITIZEN')
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereDate('birth_date', '<=', $cutoff)
                    ->orWhereIn('marital_status', ['MARRIED', 'DIVORCED', 'WIDOWED']);
            });
    }

    public static function scopedVillages(User $user): Builder
    {
        $query = Village::query();
        if ($user->roles()->where('code', 'super_admin')->exists()) {
            return $query;
        }

        return match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
