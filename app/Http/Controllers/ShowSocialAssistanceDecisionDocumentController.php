<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\SocialAssistanceApplication;
use App\Models\User;
use App\Support\SocialAssistanceScope;
use Illuminate\Support\Facades\Storage;

class ShowSocialAssistanceDecisionDocumentController extends Controller
{
    public function __invoke(string $uid, SocialAssistanceScope $scope)
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('bansos.download'), 403);
        $record = SocialAssistanceApplication::query()->with('program')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, (int) $record->program->village_id), 403);
        abort_unless($record->decision_document_disk && $record->decision_document_path && Storage::disk($record->decision_document_disk)->exists($record->decision_document_path), 404);

        $content = Storage::disk($record->decision_document_disk)->get($record->decision_document_path);
        abort_unless(hash_equals((string) $record->decision_document_checksum, hash('sha256', $content)), 500, 'Integritas dokumen tidak cocok.');
        app(RecordUserActivity::class)->handle($user, 'SOCIAL_ASSISTANCE_DECISION_DOWNLOADED', 'Dokumen keputusan bantuan sosial diunduh.', $record, null, ['uid' => $record->uid], $record->program->village_id);
        $name = str_replace(['"', "\r", "\n"], '', basename($record->decision_document_original_name ?: 'keputusan-bansos'));

        return response($content, 200, ['Content-Type' => $record->decision_document_mime ?: 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
