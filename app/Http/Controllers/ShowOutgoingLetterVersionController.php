<?php

namespace App\Http\Controllers;

use App\Models\OutgoingLetterVersion;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowOutgoingLetterVersionController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('surat_keluar.view'), 403);
        $version = OutgoingLetterVersion::query()->with('outgoingLetter')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $version->outgoingLetter->village_id), 403);
        abort_unless(Storage::disk($version->disk)->exists($version->path), 404);

        return Storage::disk($version->disk)->response($version->path, $version->original_name, [
            'Content-Type' => $version->mime_type, 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
