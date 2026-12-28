<?php

namespace App\Http\Controllers;

use App\Models\TourismFacility;
use App\Support\TourismScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowTourismFacilityDocumentController extends Controller
{
    public function __invoke(Request $request, string $uid): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('pariwisata.view'), 403);

        $facility = TourismFacility::withTrashed()
            ->with('destination')
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless(
            $facility->destination && app(TourismScope::class)->allows($request->user(), $facility->destination),
            403
        );

        abort_unless(
            $facility->document_path && Storage::disk('local')->exists($facility->document_path),
            404
        );

        $filename = $facility->document_name ?: basename($facility->document_path);

        return Storage::disk('local')->response($facility->document_path, $filename, [
            'Content-Type' => $facility->document_mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
