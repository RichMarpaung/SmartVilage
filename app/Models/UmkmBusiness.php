<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'village_id', 'owner_resident_id', 'business_category_id', 'hamlet_id', 'neighborhood_unit_id',
    'code', 'name', 'tagline', 'business_type', 'established_year', 'scale', 'address', 'latitude', 'longitude',
    'operating_hours', 'phone', 'whatsapp_number', 'instagram_handle', 'marketplace_url', 'logo_path', 'email',
    'operational_status', 'is_published_in_storefront', 'verification_status', 'created_by', 'submitted_by',
    'submitted_at', 'verified_by', 'verified_at', 'approved_by', 'approved_at', 'review_notes', 'notes',
])]
class UmkmBusiness extends Model
{
    use HasUid;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'established_year' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_published_in_storefront' => 'boolean',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'owner_resident_id')->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(UmkmBusinessEvent::class);
    }

    public function scaleHistories(): HasMany
    {
        return $this->hasMany(UmkmBusinessScaleHistory::class);
    }

    public function legalities(): HasMany
    {
        return $this->hasMany(UmkmLegality::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(UmkmProduct::class);
    }

    public function monthlyMetrics(): HasMany
    {
        return $this->hasMany(UmkmMonthlyMetric::class);
    }

    public function trainingParticipations(): HasMany
    {
        return $this->hasMany(UmkmTrainingParticipant::class);
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $raw = $this->whatsapp_number ?: $this->phone;
        if (! $raw) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '');
    }
}
