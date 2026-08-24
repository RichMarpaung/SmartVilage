<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\PopulationExternalVerification;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowPopulationExternalVerificationEvidenceController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user?->hasPermission('population.view'), 403);

        $query = PopulationExternalVerification::query()->where('uid', $uid)->where('subject_type', (new Resident)->getMorphClass());
        if ($user->activeRoleCode() !== 'super_admin') {
            $query->whereHasMorph('subject', [Resident::class], function (Builder $query) use ($user): void {
                match ($user->scope_type) {
                    'village' => $query->where('village_id', $user->scope_id),
                    'district' => $query->whereHas('village', fn (Builder $query) => $query->where('district_id', $user->scope_id)),
                    'regency' => $query->whereHas('village.district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
                    default => $query->whereRaw('1 = 0'),
                };
            });
        }

        $verification = $query->firstOrFail();
        abort_unless($verification->evidence_disk && $verification->evidence_path, 404);
        abort_unless(Storage::disk($verification->evidence_disk)->exists($verification->evidence_path), 404);
        app(RecordUserActivity::class)->handle($user, 'EXTERNAL_VERIFICATION_EVIDENCE_OPENED', 'Bukti verifikasi eksternal dibuka.', $verification);

        return Storage::disk($verification->evidence_disk)->response($verification->evidence_path, basename($verification->evidence_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
