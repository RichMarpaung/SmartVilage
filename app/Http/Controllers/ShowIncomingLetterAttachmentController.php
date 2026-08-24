<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\IncomingLetterAttachment;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowIncomingLetterAttachmentController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('surat_masuk.view'), 403);
        $attachment = IncomingLetterAttachment::query()->with('incomingLetter')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $attachment->incomingLetter->village_id), 403);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);
        app(RecordUserActivity::class)->handle($user, 'INCOMING_LETTER_ATTACHMENT_OPENED', 'Lampiran surat masuk dibuka.', $attachment->incomingLetter);

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
        );
    }
}
