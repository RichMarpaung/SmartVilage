<?php

namespace App\Actions;

use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttachComplaintFile
{
    public function __construct(private readonly ComplaintScope $scope, private readonly RecordUserActivity $activity) {}

    public function handle(User $actor, Complaint $complaint, UploadedFile $upload, string $kind = 'SUBMISSION'): ComplaintAttachment
    {
        abort_unless($this->scope->allows($actor, $complaint), 403);
        abort_unless(($actor->isCitizen() && $actor->hasPermission('pengaduan.submit') && (int) $complaint->reporter_user_id === (int) $actor->id && in_array($complaint->status, ['DRAFT', 'REVISION_REQUIRED'], true))
            || (! $actor->isCitizen() && $actor->hasPermission('pengaduan.follow_up')), 403);
        validator(['file' => $upload, 'kind' => $kind], [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'kind' => ['required', 'in:SUBMISSION,FIELD_BEFORE,FIELD_AFTER,RESOLUTION,DOCUMENT'],
        ])->validate();

        [$content, $mime, $extension] = $this->safeContent($upload);
        $path = 'complaints/'.$complaint->uid.'/'.(string) Str::ulid().'.enc';
        try {
            abort_unless(Storage::disk('local')->put($path, Crypt::encryptString($content)), 500);
            $attachment = $complaint->attachments()->create([
                'kind' => $kind, 'disk' => 'local', 'path' => $path,
                'original_name' => pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME).'.'.$extension,
                'mime_type' => $mime, 'size_bytes' => strlen($content), 'checksum' => hash('sha256', $content),
                'visibility' => $kind === 'DOCUMENT' ? 'INTERNAL' : 'REPORTER', 'uploaded_by' => $actor->id,
            ]);
            $this->activity->handle($actor, 'COMPLAINT_ATTACHMENT_CREATED', 'Lampiran privat pengaduan ditambahkan.', $complaint, null, ['attachment_uid' => $attachment->uid, 'kind' => $kind], $complaint->village_id);

            return $attachment;
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    private function safeContent(UploadedFile $upload): array
    {
        $mime = $upload->getMimeType();
        if ($mime === 'application/pdf') {
            $content = $upload->getContent();
            if (! str_starts_with($content, '%PDF-')) {
                throw ValidationException::withMessages(['attachment' => 'Isi PDF tidak valid.']);
            }

            return [$content, 'application/pdf', 'pdf'];
        }

        $info = @getimagesize($upload->getRealPath());
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info[0] * $info[1] > 12000000) {
            throw ValidationException::withMessages(['attachment' => 'Gambar tidak valid atau dimensinya terlalu besar.']);
        }
        $image = @imagecreatefromstring($upload->getContent());
        if (! $image) {
            throw ValidationException::withMessages(['attachment' => 'Gambar tidak dapat diproses.']);
        }
        ob_start();
        $ok = imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);
        if (! $ok || ! is_string($content)) {
            throw ValidationException::withMessages(['attachment' => 'Gambar gagal diamankan.']);
        }

        return [$content, 'image/webp', 'webp'];
    }
}
