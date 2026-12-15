<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageLandLegality;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageLandLegalityDocumentController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('tanah_di_desa.view'), 403);

        $legality = VillageLandLegality::query()->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($actor, (int) $legality->village_id), 403);
        abort_unless($legality->document_file_path && $legality->document_file_disk, 404);
        abort_unless(Storage::disk($legality->document_file_disk)->exists($legality->document_file_path), 404);

        return Storage::disk($legality->document_file_disk)->response(
            $legality->document_file_path,
            $legality->document_file_name ?: 'dokumen-kepemilikan',
            ['Content-Type' => $legality->document_file_mime ?: 'application/octet-stream']
        );
    }
}
