<?php

namespace App\Http\Controllers;

use App\Models\MovementRegistration;
use App\Models\User;
use App\Models\Village;
use App\Support\VillageLetterPresentation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class PrintMovementLetterController extends Controller
{
    public function __invoke(string $uid): Response
    {
        /** @var User $user */
        $user = auth()->user() ?? abort(403);
        abort_unless($user->hasPermission('population.view') || $user->hasPermission('pelayanan_publik.view'), 403);
        if ($user->isCitizen()) {
            $registration = MovementRegistration::query()->where('status', 'APPROVED')->where('submitted_by', $user->id)
                ->with(['originVillage.district.regency.province', 'destinationVillage.district.regency.province', 'reviewer'])
                ->where('uid', $uid)->firstOrFail();

            return $this->pdf($registration);
        }

        $scopedVillages = $this->scopedVillages($user)->select('villages.id');
        $registration = MovementRegistration::query()->where('status', 'APPROVED')
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('movement_type', 'ARRIVAL')->whereIn('destination_village_id', clone $scopedVillages))
                ->orWhere(fn (Builder $query) => $query->where('movement_type', 'DEPARTURE')->whereIn('origin_village_id', clone $scopedVillages)))
            ->with(['originVillage.district.regency.province', 'destinationVillage.district.regency.province', 'reviewer'])
            ->where('uid', $uid)->firstOrFail();

        return $this->pdf($registration);
    }

    private function pdf(MovementRegistration $registration): Response
    {
        return Pdf::loadView('movement-registrations.print', ['registration' => $registration, 'presentation' => app(VillageLetterPresentation::class)->for($registration)])
            ->setPaper('a4')
            ->stream("surat-keterangan-pindah-{$registration->uid}.pdf");
    }

    private function scopedVillages(User $user): Builder
    {
        $query = Village::query();
        if ($user->hasActiveRole('super_admin')) {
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
