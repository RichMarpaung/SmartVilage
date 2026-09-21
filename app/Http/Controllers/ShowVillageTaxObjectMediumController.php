<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageTaxObjectMedium;
use App\Support\VillageTaxScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ShowVillageTaxObjectMediumController extends Controller
{
    public function __invoke(string $uid, VillageTaxScope $scope, RecordUserActivity $activity): Response
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->hasPermission('pajak_retribusi.download'), 403);
        $medium = VillageTaxObjectMedium::query()->with('taxObject')->where('uid', $uid)->whereNull('inactive_at')->firstOrFail();
        abort_unless($scope->allowsVillage($actor, (int) $medium->taxObject->village_id), 403);
        abort_unless(Storage::disk($medium->disk)->exists($medium->path), 404);
        $content = Storage::disk($medium->disk)->get($medium->path);
        abort_unless(hash_equals($medium->checksum, hash('sha256', $content)), 500, 'Integritas foto objek tidak cocok.');
        $activity->handle($actor, 'VILLAGE_TAX_OBJECT_MEDIUM_DOWNLOADED', 'Foto objek pajak diunduh.', $medium->taxObject, null, ['medium_uid' => $medium->uid], $medium->taxObject->village_id);

        return response($content, 200, ['Content-Type' => $medium->mime_type, 'Content-Disposition' => 'attachment; filename="foto-objek.webp"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
