<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\StuntingAttachment;
use App\Models\StuntingRecord;
use App\Support\StuntingScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class StuntingEvidenceController extends Controller
{
    public function __invoke(Request $request, string $uid)
    {
        $actor = $request->user();
        abort_unless($actor?->hasPermission('stunting.individual'), 403);
        $a = StuntingAttachment::where('uid', $uid)->whereIn('record_id', app(StuntingScope::class)->apply($actor, StuntingRecord::query())->select('id'))->firstOrFail();
        $content = Crypt::decryptString(Storage::disk('local')->get($a->path));
        abort_unless(hash_equals($a->sha256, hash('sha256', $content)), 500, 'Integritas dokumen tidak cocok.');
        $extension = match ($a->mime_type) {
            'application/pdf' => 'pdf', 'image/png' => 'png', default => 'jpg'
        };
        app(RecordUserActivity::class)->handle($actor, 'STUNTING_EVIDENCE_DOWNLOADED', 'Bukti pelayanan diunduh.', $a, after: ['uid' => $a->uid], villageId: $a->record->village_id);

        return response($content, 200, ['Content-Type' => $a->mime_type, 'Content-Disposition' => 'attachment; filename="bukti-'.$a->uid.'.'.$extension.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
