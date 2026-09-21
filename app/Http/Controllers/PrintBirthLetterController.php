<?php

namespace App\Http\Controllers;

use App\Models\BirthRegistration;
use App\Models\User;
use App\Support\VillageLetterPresentation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class PrintBirthLetterController extends Controller
{
    public function __invoke(string $uid): Response
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view') || $user->hasPermission('pelayanan_publik.view'), 403);

        $query = BirthRegistration::query()->where('status', 'APPROVED');
        if ($user->isCitizen()) {
            $query->where('submitted_by', $user->id);
        } elseif (! $user->hasActiveRole('super_admin')) {
            $query->whereHas('familyCard', fn (Builder $query) => match ($user->scope_type) {
                'village' => $query->where('village_id', $user->scope_id),
                'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                default => $query->whereRaw('1 = 0'),
            });
        }

        $registration = $query->with(['familyCard.village.district.regency.province', 'familyCard.hamlet', 'familyCard.neighborhoodUnit', 'mother', 'father', 'reviewer'])->where('uid', $uid)->firstOrFail();

        return Pdf::loadView('birth-registrations.print', ['registration' => $registration, 'presentation' => app(VillageLetterPresentation::class)->for($registration)])
            ->setPaper('a4')
            ->stream("surat-keterangan-kelahiran-{$registration->uid}.pdf");
    }
}
