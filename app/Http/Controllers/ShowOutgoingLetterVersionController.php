<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\OutgoingLetterVersion;
use App\Models\User;
use App\Support\AdministrationScope;
use App\Support\OutgoingLetterAccess;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowOutgoingLetterVersionController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $version = OutgoingLetterVersion::query()->with('outgoingLetter')->where('uid', $uid)->firstOrFail();
        abort_unless(OutgoingLetterAccess::allows($user, $version->outgoingLetter->letter_type, 'view'), 403);
        abort_unless($scope->allowsVillage($user, $version->outgoingLetter->village_id), 403);
        abort_unless(Storage::disk($version->disk)->exists($version->path), 404);
        app(RecordUserActivity::class)->handle($user, 'OUTGOING_LETTER_VERSION_OPENED', 'Versi surat keluar dibuka.', $version->outgoingLetter);

        return Storage::disk($version->disk)->response($version->path, $version->original_name, [
            'Content-Type' => $version->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
