<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\CitizenRegistration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowCitizenRegistrationKtpController extends Controller
{
    public function __invoke(string $uid): StreamedResponse
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->is_active, 403);
        $registration = CitizenRegistration::query()->where('uid', $uid)->firstOrFail();
        abort_unless($actor->activeRoleCode() === 'super_admin' || ($actor->activeRoleCode() === 'operator_desa' && $actor->scope_type === 'village' && (int) $actor->scope_id === (int) $registration->village_id), 403);
        abort_unless(Storage::disk('local')->exists($registration->ktp_path), 404);
        app(RecordUserActivity::class)->handle($actor, 'CITIZEN_REGISTRATION_KTP_VIEWED', 'Foto KTP pendaftaran dibuka.', $registration, villageId: $registration->village_id);

        return Storage::disk('local')->response($registration->ktp_path, basename($registration->ktp_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
