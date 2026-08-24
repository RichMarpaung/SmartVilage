<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\PopulationChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowPopulationChangePhotoController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user?->hasPermission('population.view'), 403);

        $query = PopulationChangeRequest::query()->with('resident')->where('uid', $uid);
        if ($user->activeRoleCode() !== 'super_admin') {
            $query->whereHas('resident', function (Builder $query) use ($user): void {
                match ($user->scope_type) {
                    'village' => $query->where('village_id', $user->scope_id),
                    'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                    'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                    default => $query->whereRaw('1 = 0'),
                };
            });
        }

        $request = $query->firstOrFail();
        $path = $request->proposed_payload['photo_path'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        app(RecordUserActivity::class)->handle($user, 'POPULATION_CHANGE_PHOTO_OPENED', 'Foto usulan perubahan penduduk dibuka.', $request, villageId: $request->resident->village_id);

        return Storage::disk('local')->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
