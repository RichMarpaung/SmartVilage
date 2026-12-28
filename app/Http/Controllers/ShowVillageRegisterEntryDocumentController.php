<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageRegisterEntry;
use App\Support\AdministrationScope;
use App\Support\VillageRegisterCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageRegisterEntryDocumentController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $entry = VillageRegisterEntry::where('uid', $uid)->firstOrFail();

        $group = collect(VillageRegisterCatalog::groups())
            ->first(fn (array $item) => isset($item['books'][$entry->book_code]));

        abort_unless(
            $user instanceof User
            && $group !== null
            && $user->hasPermission($group['permission'])
            && $scope->allowsVillage($user, $entry->village_id),
            403
        );

        $path = $entry->documentPath();
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $filename = $entry->documentName() ?: ('dokumen-'.$entry->book_code.'-'.$entry->uid.'.pdf');
        $mime = $entry->extra['document_mime'] ?? Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type' => $mime,
        ]);
    }
}
