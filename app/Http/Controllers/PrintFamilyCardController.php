<?php

namespace App\Http\Controllers;

use App\Models\FamilyCard;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PrintFamilyCardController extends Controller
{
    public function __invoke(string $uid): View
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user?->hasPermission('population.view'), 403);

        $query = FamilyCard::query()
            ->with(['head', 'members' => fn ($query) => $query->orderByRaw("case when family_relationship = 'HEAD' then 0 else 1 end")->orderBy('full_name'), 'village.district.regency.province', 'hamlet', 'neighborhoodUnit'])
            ->where('uid', $uid);

        if (! $user->roles()->where('code', 'super_admin')->exists()) {
            match ($user->scope_type) {
                'village' => $query->where('village_id', $user->scope_id),
                'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                default => $query->whereRaw('1 = 0'),
            };
        }

        return view('family-cards.print', ['card' => $query->firstOrFail()]);
    }
}
