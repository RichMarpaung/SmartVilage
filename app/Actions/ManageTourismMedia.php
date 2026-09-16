<?php

namespace App\Actions;

use App\Models\TourismDestination;
use App\Models\TourismDestinationMedium;
use App\Models\User;
use App\Support\TourismScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageTourismMedia
{
    private const MAX_TOTAL_BYTES = 104857600;

    public function __construct(private readonly TourismScope $scope, private readonly RecordUserActivity $activity) {}

    public function upload(User $actor, TourismDestination $destination, UploadedFile $upload, ?string $caption = null): TourismDestinationMedium
    {
        abort_unless($actor->hasPermission('pariwisata.manage') && $this->scope->allows($actor, $destination), 403);
        abort_if($destination->trashed(), 422);
        if (! $upload->isValid() || $upload->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['photo' => 'Ukuran foto maksimal 5 MB.']);
        }
        $info = @getimagesize($upload->getRealPath());
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info[0] > 6000 || $info[1] > 6000 || $info[0] * $info[1] > 12000000) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak valid atau dimensinya melebihi batas.']);
        }
        $image = @imagecreatefromstring(file_get_contents($upload->getRealPath()));
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak dapat diproses.']);
        }
        ob_start();
        $encoded = imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);
        if (! $encoded || ! is_string($content)) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal diproses ke format aman.']);
        }
        $size = strlen($content);
        $path = 'tourism/'.$destination->uid.'/'.(string) Str::ulid().'.webp';
        try {
            return DB::transaction(function () use ($actor, $destination, $caption, $content, $size, $path) {
                TourismDestination::query()->whereKey($destination->id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
                $all = TourismDestinationMedium::withTrashed()->where('tourism_destination_id', $destination->id);
                if ((clone $all)->count() >= 50 || (int) (clone $all)->sum('size_bytes') + $size > self::MAX_TOTAL_BYTES || TourismDestinationMedium::query()->where('tourism_destination_id', $destination->id)->count() >= 10) {
                    throw ValidationException::withMessages(['photo' => 'Kuota galeri destinasi telah penuh.']);
                }
                if (! Storage::disk('local')->put($path, $content)) {
                    throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan.']);
                }
                $media = TourismDestinationMedium::query()->create(['tourism_destination_id' => $destination->id, 'disk' => 'local', 'path' => $path, 'mime_type' => 'image/webp', 'size_bytes' => $size, 'caption' => trim($caption ?? '') ?: null, 'sort_order' => (int) TourismDestinationMedium::query()->where('tourism_destination_id', $destination->id)->max('sort_order') + 1, 'created_by' => $actor->id]);
                $this->activity->handle($actor, 'TOURISM_MEDIA_CREATED', 'Foto destinasi ditambahkan.', $media, null, $media->toArray(), (int) $destination->village_id);

                return $media;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }
}
