<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\ComplaintAttachment;
use App\Support\ComplaintScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class ShowComplaintAttachmentController extends Controller
{
    public function __invoke(Request $request, string $uid)
    {
        $actor = $request->user();
        abort_unless($actor?->hasPermission('pengaduan.download'), 403);
        $attachment = ComplaintAttachment::query()->with('complaint')->where('uid', $uid)->whereNull('inactive_at')->firstOrFail();
        abort_unless(app(ComplaintScope::class)->allows($actor, $attachment->complaint), 403);
        if ($attachment->visibility === 'INTERNAL') {
            abort_unless(! $actor->isCitizen() && ($actor->hasPermission('pengaduan.audit') || (int) $attachment->complaint->currentAssignment?->to_user_id === (int) $actor->id), 403);
        }
        $content = Crypt::decryptString(Storage::disk($attachment->disk)->get($attachment->path));
        abort_unless(hash_equals($attachment->checksum, hash('sha256', $content)), 500, 'Integritas lampiran tidak cocok.');
        app(RecordUserActivity::class)->handle($actor, 'COMPLAINT_ATTACHMENT_DOWNLOADED', 'Lampiran pengaduan diunduh.', $attachment->complaint, null, ['attachment_uid' => $attachment->uid], $attachment->complaint->village_id);

        return response($content, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'attachment; filename="lampiran-'.$attachment->uid.'.'.($attachment->mime_type === 'application/pdf' ? 'pdf' : 'webp').'"',
            'Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
