<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectMedium;
use App\Support\VillageTaxScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttachVillageTaxObjectPhoto
{
    public function __construct(private VillageTaxScope $scope, private RecordUserActivity $activity) {}

    public function handle(User $actor, VillageTaxObject $object, UploadedFile $file, string $kind = 'OBJECT_PHOTO'): VillageTaxObjectMedium
    {
        if (! $actor->hasPermission('pajak_retribusi.manage_object') || ! $this->scope->allowsVillage($actor, (int) $object->village_id)) {
            throw new AuthorizationException('Anda tidak memiliki izin mengunggah foto objek.');
        }
        validator(['file' => $file, 'kind' => $kind], ['file' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'], 'kind' => ['required', 'in:OBJECT_PHOTO,SURVEY_PHOTO,OTHER_PHOTO']])->validate();
        $raw = file_get_contents($file->getRealPath());
        $image = $raw === false || ! function_exists('imagecreatefromstring') ? false : @imagecreatefromstring($raw);
        if ($image === false || imagesx($image) * imagesy($image) > 20_000_000) {
            if ($image !== false) {
                imagedestroy($image);
            }
            throw ValidationException::withMessages(['file' => 'Isi atau resolusi foto tidak valid.']);
        }
        ob_start();
        imagewebp($image, null, 85);
        $content = (string) ob_get_clean();
        imagedestroy($image);
        $path = 'administration/'.$object->village_id.'/tax-objects/'.$object->uid.'/'.Str::ulid().'.webp';
        try {
            Storage::disk('local')->put($path, $content);
            $medium = $object->media()->create([
                'kind' => $kind, 'disk' => 'local', 'path' => $path,
                'original_name' => mb_substr(str_replace(["\r", "\n", '"'], '', basename($file->getClientOriginalName())), 0, 200),
                'mime_type' => 'image/webp', 'size_bytes' => strlen($content), 'checksum' => hash('sha256', $content),
                'visibility' => 'STAFF', 'uploaded_by' => $actor->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        $this->activity->handle($actor, 'VILLAGE_TAX_OBJECT_PHOTO_ATTACHED', 'Foto objek pajak ditambahkan.', $object, null, ['medium_uid' => $medium->uid, 'kind' => $kind], $object->village_id);

        return $medium;
    }
}
