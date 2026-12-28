<?php

namespace App\Http\Controllers;

use App\Models\TourismDestination;
use App\Support\TourismScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowTourismCoverController extends Controller
{
    public function __invoke(Request $request, string $uid): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('pariwisata.view'), 403);

        $destination = app(TourismScope::class)
            ->apply($request->user(), TourismDestination::withTrashed())
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless(
            $destination->cover_photo_path && Storage::disk('local')->exists($destination->cover_photo_path),
            404
        );

        return Storage::disk('local')->response($destination->cover_photo_path, null, [
            'Content-Type' => $destination->cover_photo_mime ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
