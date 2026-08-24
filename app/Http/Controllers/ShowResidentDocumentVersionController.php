<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\ResidentDocumentVersion;
use App\Support\PopulationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowResidentDocumentVersionController extends Controller
{
    public function __invoke(string $uid, Request $request, PopulationScope $scope, RecordUserActivity $activity): StreamedResponse
    {
        $version = ResidentDocumentVersion::query()->with('document.resident')->where('uid', $uid)->firstOrFail();
        $user = $request->user();
        abort_unless($user->hasPermission('dokumen_penduduk.download'), 403);
        abort_unless($scope->allowsResident($user, $version->document->resident), 403);

        $activity->handle($user, 'RESIDENT_DOCUMENT_DOWNLOADED', 'Dokumen resmi penduduk diunduh.', $version->document, after: ['version' => $version->version_number]);

        return Storage::disk($version->disk)->download(
            $version->path,
            $version->original_name,
            ['Content-Type' => $version->mime_type, 'Cache-Control' => 'private, no-store, max-age=0'],
        );
    }
}
