<?php

namespace App\Actions;

use App\Models\User;
use App\Models\VillageLandParcelSurvey;
use App\Models\VillageLandSurveyMedium;
use App\Support\AdministrationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttachVillageLandSurveyMedia
{
    public function __construct(private AdministrationScope $scope, private RecordUserActivity $activity) {}

    public function handle(User $actor, VillageLandParcelSurvey $survey, UploadedFile $file, string $kind): VillageLandSurveyMedium
    {
        $survey->loadMissing('parcel');
        if (! $actor->hasPermission('tanah_di_desa.survey') || ! $this->scope->allowsVillage($actor, (int) $survey->parcel->village_id)) {
            throw new AuthorizationException('Akses media survei ditolak.');
        }
        if ($actor->activeRoleCode() === 'petugas_survei_persil' && (int) $survey->surveyed_by !== (int) $actor->id) {
            throw new AuthorizationException('Petugas hanya dapat mengelola media surveinya sendiri.');
        }
        validator(['file' => $file, 'kind' => $kind], [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'kind' => ['required', 'in:SURVEY_PHOTO,SKETCH,SUPPORTING_DOCUMENT'],
        ])->validate();

        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');
        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca.']);
        }
        $extension = 'pdf';
        $mime = 'application/pdf';
        $content = $raw;
        if ($isImage) {
            $image = function_exists('imagecreatefromstring') ? @imagecreatefromstring($raw) : false;
            if ($image === false || imagesx($image) * imagesy($image) > 20_000_000) {
                if ($image !== false) {
                    imagedestroy($image);
                }
                throw ValidationException::withMessages(['file' => 'Isi atau resolusi gambar tidak valid.']);
            }
            ob_start();
            imagewebp($image, null, 85);
            $content = (string) ob_get_clean();
            imagedestroy($image);
            $extension = 'webp';
            $mime = 'image/webp';
        } elseif (! str_starts_with($raw, '%PDF-')) {
            throw ValidationException::withMessages(['file' => 'Isi PDF tidak valid.']);
        }

        $path = 'administration/'.$survey->parcel->village_id.'/land-surveys/'.$survey->uid.'/'.Str::ulid().'.'.$extension;
        try {
            Storage::disk('local')->put($path, $content);
            $medium = $survey->media()->create([
                'kind' => $kind,
                'disk' => 'local',
                'path' => $path,
                'original_name' => mb_substr(str_replace(["\r", "\n", '"'], '', basename($file->getClientOriginalName())), 0, 200),
                'mime_type' => $mime,
                'size_bytes' => strlen($content),
                'checksum' => hash('sha256', $content),
                'uploaded_by' => $actor->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        $this->activity->handle($actor, 'VILLAGE_LAND_SURVEY_MEDIA_ATTACHED', 'Media survei Persil ditambahkan.', $survey->parcel, null, ['medium_uid' => $medium->uid, 'kind' => $kind], $survey->parcel->village_id);

        return $medium;
    }
}
