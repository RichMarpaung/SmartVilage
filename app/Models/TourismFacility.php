<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'tourism_destination_id', 'category', 'name', 'distance_info',
    'description', 'document_path', 'document_name', 'document_mime',
    'sort_order', 'created_by',
])]
class TourismFacility extends Model
{
    use HasUid, SoftDeletes;

    public const CATEGORIES = [
        'HOTEL' => 'Hotel / Penginapan Terdekat',
        'HOMESTAY' => 'Homestay Warga',
        'PARKING' => 'Area Parkir',
        'TOILET' => 'Toilet / Kamar Mandi',
        'PRAYER_ROOM' => 'Mushola / Tempat Ibadah',
        'FOOD' => 'Kuliner / Warung / Kafe',
        'INFORMATION' => 'Pusat Informasi / Tiket',
        'SOUVENIR' => 'Toko Oleh-oleh / UMKM',
        'HEALTH_POST' => 'Pos Kesehatan / P3K',
        'ACCESSIBILITY' => 'Akses Ramah Difabel',
        'OTHER' => 'Fasilitas Lainnya',
    ];

    public function destination(): BelongsTo
    {
        return $this->belongsTo(TourismDestination::class, 'tourism_destination_id')->withTrashed();
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function isImageDocument(): bool
    {
        return str_starts_with((string) $this->document_mime, 'image/');
    }
}
