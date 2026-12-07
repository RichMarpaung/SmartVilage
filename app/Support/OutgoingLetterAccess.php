<?php

namespace App\Support;

use App\Models\User;

class OutgoingLetterAccess
{
    public static function allows(User $actor, ?string $type, string $ability): bool
    {
        $isPopulationLetter = in_array($type, PublicServiceCatalog::codes(), true)
            || in_array($type, ['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], true);

        if (! $actor->is_active) {
            return false;
        }

        if ($actor->isCitizen()) {
            return $isPopulationLetter
                && in_array($ability, ['view', 'create', 'update'], true)
                && ($actor->hasPermission('pelayanan_publik.'.$ability)
                    || ($ability === 'update' && $actor->hasPermission('pelayanan_publik.create')));
        }

        return $actor->hasPermission('surat_keluar.'.$ability)
            || ($isPopulationLetter && in_array($ability, ['view', 'create', 'update'], true)
                && $actor->hasPermission('pelayanan_publik.'.$ability));
    }
}
