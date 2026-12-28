<?php

namespace App\Http\Controllers;

use App\Models\PoliticalPartyCadre;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowPoliticalCadreDocumentController extends Controller
{
    public function __invoke(string $uid, Request $request): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && ! $user->isCitizen(), 403);

        $cadre = app(AdministrationScope::class)
            ->apply($user, PoliticalPartyCadre::query(), 'village_id')
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless(
            $cadre->sk_document_path && Storage::disk('local')->exists($cadre->sk_document_path),
            404,
            'Dokumen SK kader tidak ditemukan.'
        );

        $filename = $cadre->sk_document_name ?: basename($cadre->sk_document_path);
        $mime = $cadre->sk_document_mime ?: 'application/octet-stream';

        return Storage::disk('local')->response($cadre->sk_document_path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
        ]);
    }
}
