<?php

namespace App\Http\Controllers;

use App\Models\DeathRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class PrintDeathLetterController extends Controller
{
    public function __invoke(string $uid): Response
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view') || ($user->isCitizen() && $user->hasPermission('pelayanan_publik.view')), 403);
        $query = DeathRegistration::query()->where('status', 'APPROVED');

        if ($user->isCitizen()) {
            $query->where('submitted_by', $user->id);
        } elseif (! $user->roles()->where('code', 'super_admin')->exists()) {
            $query->whereHas('resident', fn (Builder $query) => match ($user->scope_type) {
                'village' => $query->where('village_id', $user->scope_id),
                'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                default => $query->whereRaw('1 = 0'),
            });
        }

        $registration = $query->with(['resident.village.district.regency.province', 'resident.hamlet', 'resident.neighborhoodUnit', 'familyCard', 'reviewer'])
            ->where('uid', $uid)->firstOrFail();

        return response()->view('death-registrations.print', compact('registration'));
    }
}
