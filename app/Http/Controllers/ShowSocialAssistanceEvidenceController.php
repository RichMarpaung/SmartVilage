<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\SocialAssistanceDistribution;
use App\Models\User;
use App\Support\SocialAssistanceScope;
use Illuminate\Support\Facades\Storage;

class ShowSocialAssistanceEvidenceController extends Controller
{
    public function __invoke(string $uid, SocialAssistanceScope $scope)
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('bansos.download'), 403);
        $record = SocialAssistanceDistribution::query()->with('application.program')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, (int) $record->application->program->village_id), 403);
        abort_unless(Storage::disk($record->evidence_disk)->exists($record->evidence_path), 404);

        $content = Storage::disk($record->evidence_disk)->get($record->evidence_path);
        abort_unless(hash_equals($record->evidence_checksum, hash('sha256', $content)), 500, 'Integritas bukti tidak cocok.');
        app(RecordUserActivity::class)->handle($user, 'SOCIAL_ASSISTANCE_EVIDENCE_DOWNLOADED', 'Bukti penyaluran bantuan sosial diunduh.', $record, null, ['uid' => $record->uid], $record->application->program->village_id);
        $name = str_replace(['"', "\r", "\n"], '', basename($record->evidence_original_name));

        return response($content, 200, ['Content-Type' => $record->evidence_mime ?: 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
