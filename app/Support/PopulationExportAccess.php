<?php

namespace App\Support;

use App\Models\ReportExport;
use App\Models\User;
use App\Models\Village;

class PopulationExportAccess
{
    public static function snapshot(User $user): array
    {
        return [
            'role' => $user->activeRoleCode(),
            'scope_type' => $user->scope_type,
            'scope_id' => $user->scope_id === null ? null : (int) $user->scope_id,
            'villages' => $user->activeRoleCode() === 'super_admin' ? ['*']
                : app(AdministrationScope::class)->apply($user, Village::query(), 'villages.id')
                    ->orderBy('villages.id')->pluck('villages.id')->map(fn ($id) => (int) $id)->all(),
        ];
    }

    public static function allows(User $user, ReportExport $export): bool
    {
        return $user->is_active && (int) $export->user_id === (int) $user->id
            && $user->hasPermission('population.view') && $user->hasPermission('laporan.view')
            && $user->hasPermission('laporan.export')
            && $export->access_scope !== null
            && $export->access_scope === self::snapshot($user);
    }
}
