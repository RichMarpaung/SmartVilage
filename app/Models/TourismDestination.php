<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'village_id', 'tourism_category_id', 'code', 'name', 'tagline', 'description',
    'cover_photo_path', 'cover_photo_mime',
    'address', 'latitude', 'longitude', 'operating_hours', 'ticket_price', 'ticket_note',
    'manager_name', 'whatsapp_number', 'instagram_handle', 'facilities',
    'operational_status', 'is_published', 'is_featured', 'duplicate_reason', 'created_by',
])]
class TourismDestination extends Model
{
    use HasUid, SoftDeletes;

    public const FACILITIES = [
        'HOTEL' => 'Hotel / Penginapan Terdekat',
        'HOMESTAY' => 'Homestay Warga',
        'TOILET' => 'Toilet',
        'PARKING' => 'Area Parkir',
        'PRAYER_ROOM' => 'Mushola / Tempat Ibadah',
        'FOOD' => 'Kuliner / Warung',
        'INFORMATION' => 'Pusat Informasi',
        'SOUVENIR' => 'Toko Oleh-oleh / UMKM',
        'HEALTH_POST' => 'Pos Kesehatan / P3K',
        'ACCESSIBILITY' => 'Akses Ramah Difabel',
    ];

    public const STATUSES = [
        'ACTIVE' => 'Buka / Aktif',
        'TEMPORARILY_CLOSED' => 'Tutup Sementara',
        'INACTIVE' => 'Tidak Aktif',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'ticket_price' => 'integer',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function formattedTicketPrice(): string
    {
        if ((int) $this->ticket_price <= 0) {
            return 'Gratis';
        }

        return 'Rp '.number_format((int) $this->ticket_price, 0, ',', '.');
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        $url = 'https://wa.me/'.$digits;

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TourismCategory::class, 'tourism_category_id');
    }

    public function attractions(): HasMany
    {
        return $this->hasMany(TourismAttraction::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(TourismDestinationMedium::class);
    }

    public function facilityItems(): HasMany
    {
        return $this->hasMany(TourismFacility::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(TourismDailyVisit::class);
    }
}
