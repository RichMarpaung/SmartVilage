<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\DigitalArchiveVersion;
use App\Models\User;
use App\Support\AdministrationScope;
use App\Support\ArchiveAccess;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowDigitalArchiveVersionController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope, ArchiveAccess $access): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('arsip_digital.download'), 403);
        $version = DigitalArchiveVersion::query()->with('archive')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $version->archive->village_id), 403);
        abort_unless($access->allows($user, $version->archive), 403);
        abort_unless(Storage::disk($version->disk)->exists($version->path), 404);
        app(RecordUserActivity::class)->handle($user, 'DIGITAL_ARCHIVE_VERSION_OPENED', 'Versi arsip digital dibuka.', $version->archive);

        return Storage::disk($version->disk)->response($version->path, $version->original_name, [
            'Content-Type' => $version->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
