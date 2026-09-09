<?php

namespace App\Support;

use App\Models\DigitalArchive;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ArchiveAccess
{
    /** @return list<string> */
    public function allowedLevels(User $user): array
    {
        $levels = ['PUBLIC', 'INTERNAL'];
        $role = $user->activeRoleCode();

        if (in_array($role, ['super_admin', 'kepala_desa', 'sekretaris_desa', 'kaur_tata_usaha'], true)) {
            $levels[] = 'RESTRICTED';
        }
        if (in_array($role, ['super_admin', 'kepala_desa', 'sekretaris_desa'], true)) {
            $levels[] = 'CONFIDENTIAL';
        }

        return $levels;
    }

    /** @param Builder<DigitalArchive> $query */
    public function apply(User $user, Builder $query): Builder
    {
        return $query->whereIn('access_level', $this->allowedLevels($user));
    }

    public function allows(User $user, DigitalArchive $archive): bool
    {
        return in_array($archive->access_level, $this->allowedLevels($user), true);
    }
}
