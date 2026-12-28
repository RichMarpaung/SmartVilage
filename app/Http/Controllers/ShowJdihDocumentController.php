<?php

namespace App\Http\Controllers;

use App\Models\JdihDocument;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowJdihDocumentController extends Controller
{
    public function __invoke(string $uid, Request $request): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->hasPermission('jdih.view'), 403);

        $scopedVillageIds = app(AdministrationScope::class)
            ->apply($user, Village::query(), 'villages.id')
            ->select('villages.id');

        $document = JdihDocument::query()
            ->where(fn (Builder $query) => $query
                ->whereNull('village_id')
                ->orWhereIn('village_id', $scopedVillageIds))
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless(
            $document->document_path && Storage::disk('local')->exists($document->document_path),
            404,
            'Berkas dokumen hukum tidak ditemukan.'
        );

        $filename = $document->document_name ?: basename($document->document_path);
        $mime = $document->document_mime ?: 'application/octet-stream';

        return Storage::disk('local')->response($document->document_path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
        ]);
    }
}
