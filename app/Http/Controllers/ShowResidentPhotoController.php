<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowResidentPhotoController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user, 403);

        $query = Resident::withTrashed()->where('uid', $uid);

        if ($user->isCitizen()) {
            $familyCardNumber = $user->resident?->family_card_number;
            $query->where('family_card_number', $familyCardNumber ?: '__none__');
        } else {
            abort_unless($user->hasPermission('population.view'), 403);

            if ($user->activeRoleCode() !== 'super_admin') {
                $query->where(function (Builder $query) use ($user): void {
                    match ($user->scope_type) {
                        'village' => $query->where('village_id', $user->scope_id),
                        'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                        'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                        default => $query->whereRaw('1 = 0'),
                    };
                });
            }
        }

        $resident = $query->firstOrFail();
        abort_unless($resident->photo_path && Storage::disk('local')->exists($resident->photo_path), 404);
        app(RecordUserActivity::class)->handle($user, 'RESIDENT_PHOTO_OPENED', 'Foto penduduk privat dibuka.', $resident, villageId: $resident->village_id);

        $extension = strtolower(pathinfo($resident->photo_path, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'webp' => 'image/webp',
            'png' => 'image/png',
            'avif' => 'image/avif',
            default => 'image/jpeg',
        };

        return Storage::disk('local')->response($resident->photo_path, basename($resident->photo_path), [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, max-age=86400, stale-while-revalidate=3600',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
