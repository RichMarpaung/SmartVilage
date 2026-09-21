<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageLandSurveyMedium;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ShowVillageLandSurveyMediumController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && $actor->hasPermission('tanah_di_desa.download'), 403);
        $medium = VillageLandSurveyMedium::query()->with('survey.parcel')->where('uid', $uid)->whereNull('inactive_at')->firstOrFail();
        abort_unless($scope->allowsVillage($actor, (int) $medium->survey->parcel->village_id), 403);
        abort_unless(Storage::disk($medium->disk)->exists($medium->path), 404);
        $content = Storage::disk($medium->disk)->get($medium->path);
        abort_unless(hash_equals($medium->checksum, hash('sha256', $content)), 500, 'Integritas media survei tidak cocok.');
        $activity->handle($actor, 'VILLAGE_LAND_SURVEY_MEDIA_DOWNLOADED', 'Media survei Persil diunduh.', $medium->survey->parcel, null, ['medium_uid' => $medium->uid], $medium->survey->parcel->village_id);

        $filename = str_replace(['"', "\r", "\n"], '', $medium->original_name);

        return response($content, 200, [
            'Content-Type' => $medium->mime_type,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
