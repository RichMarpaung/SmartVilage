<?php

namespace App\Http\Controllers;

use App\Models\TourismDestinationMedium;
use App\Support\TourismScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowTourismMediumController extends Controller
{
    public function __invoke(Request $request, string $uid, TourismScope $scope): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('pariwisata.view'), 403);
        $media = $scope->apply($request->user(), TourismDestinationMedium::withTrashed())->where('uid', $uid)->firstOrFail();
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, ['Content-Type' => $media->mime_type, 'Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }
}
