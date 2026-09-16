<?php

namespace App\Actions;

use App\Models\StuntingAttachment;
use App\Models\StuntingRecord;
use App\Models\User;
use App\Support\StuntingScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachStuntingEvidence
{
    public function handle(User $actor, string $recordUid, UploadedFile $file): StuntingAttachment
    {
        validator(['file' => $file], ['file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'])->validate();
        $r = app(StuntingScope::class)->apply($actor, StuntingRecord::query())->where('uid', $recordUid)->firstOrFail();
        app(StuntingScope::class)->authorize($actor, 'input', $r->village_id, $r->enrollment->posyandu_id);
        $path = 'stunting/evidence/'.Str::uuid().'.enc';
        try {
            return DB::transaction(function () use ($actor, $r, $file, $path) {
                $r = StuntingRecord::lockForUpdate()->findOrFail($r->id);
                abort_unless($r->created_by === $actor->id && $r->status === 'DRAFT' && ! $r->replacement()->exists(), 422, 'Bukti hanya ditambahkan pencatat sebelum pengajuan.');
                $contents = $file->getContent();
                abort_unless(Storage::disk('local')->put($path, Crypt::encryptString($contents)), 500);
                $a = StuntingAttachment::create(['record_id' => $r->id, 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => strlen($contents), 'sha256' => hash('sha256', $contents), 'created_by' => $actor->id]);
                app(RecordUserActivity::class)->handle($actor, 'STUNTING_EVIDENCE_ATTACHED', 'Bukti pelayanan terenkripsi disimpan.', $a, after: ['uid' => $a->uid], villageId: $r->village_id);

                return $a;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }
}
