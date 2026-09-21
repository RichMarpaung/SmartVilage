<?php

namespace App\Support;

use App\Models\User;

class OutgoingLetterAccess
{
    public static function allows(User $actor, ?string $type, string $ability): bool
    {
        return $actor->is_active && ! $actor->isCitizen()
            && ($actor->hasPermission('surat_keluar.'.$ability)
                || ($type === 'SKTM' && in_array($ability, ['view', 'create', 'update'], true)
                    && $actor->hasPermission('pelayanan_publik.'.$ability)));
    }
}
