<?php

namespace App\Http\Controllers;

use App\Models\TourismDestinationMedium;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicTourismMediumController extends Controller
{
    public function __invoke(Request $request, string $uid): StreamedResponse
    {
        $media = TourismDestinationMedium::query()
            ->where('uid', $uid)
            ->whereHas('destination', fn ($q) => $q
                ->whereNull('deleted_at')
                ->where('operational_status', 'ACTIVE')
                ->where('is_published', true))
            ->firstOrFail();

        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'public, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
