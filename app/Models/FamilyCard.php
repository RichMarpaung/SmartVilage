<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'uid', 'number', 'head_resident_id', 'address', 'postal_code', 'village_id', 'hamlet_id',
    'neighborhood_unit_id', 'issued_date', 'status',
    'registered_at', 'surveyor_name', 'verification_status', 'verified_at', 'verified_by',
    'contact_phone', 'contact_email', 'npwp_number',
])]
class FamilyCard extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'registered_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'head_resident_id')->withTrashed();
    }

    public function members(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FamilyCardDocument::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(FamilyCardLocation::class)->orderByDesc('recorded_at');
    }

    public function birthRegistrations(): HasMany
    {
        return $this->hasMany(BirthRegistration::class);
    }

    public function deathRegistrations(): HasMany
    {
        return $this->hasMany(DeathRegistration::class);
    }

    public function movementRegistrations(): HasMany
    {
        return $this->hasMany(MovementRegistration::class, 'family_card_number', 'number');
    }

    public function specialPopulationRecords(): HasMany
    {
        return $this->hasMany(SpecialPopulationRecord::class);
    }

    public function socioeconomicProfiles(): HasMany
    {
        return $this->hasMany(FamilySocioeconomicProfile::class);
    }

    public function latestSocioeconomicProfile(): HasOne
    {
        return $this->hasOne(FamilySocioeconomicProfile::class)->latestOfMany('assessed_at');
    }

    public function planningRecords(): HasMany
    {
        return $this->hasMany(FamilyPlanningRecord::class)->orderByDesc('assessed_at');
    }

    public function latestPlanningRecord(): HasOne
    {
        return $this->hasOne(FamilyPlanningRecord::class)->latestOfMany('assessed_at');
    }

    public function resilienceRecords(): HasMany
    {
        return $this->hasMany(FamilyResilienceRecord::class)->orderByDesc('assessed_at');
    }

    public function latestResilienceRecord(): HasOne
    {
        return $this->hasOne(FamilyResilienceRecord::class)->latestOfMany('assessed_at');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function decileRecords(): HasMany
    {
        return $this->hasMany(FamilyDecileRecord::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function hamlet(): BelongsTo
    {
        return $this->belongsTo(Hamlet::class);
    }

    public function neighborhoodUnit(): BelongsTo
    {
        return $this->belongsTo(NeighborhoodUnit::class);
    }

    public static function ensureForResident(Resident $resident): self
    {
        $card = static::query()->firstOrCreate(
            ['number' => $resident->family_card_number],
            [
                'uid' => (string) Str::ulid(),
                'head_resident_id' => $resident->family_relationship === 'HEAD' ? $resident->id : null,
                'address' => $resident->current_address,
                'village_id' => $resident->village_id,
                'hamlet_id' => $resident->hamlet_id,
                'neighborhood_unit_id' => $resident->neighborhood_unit_id,
                'status' => 'ACTIVE',
            ],
        );

        if ((int) $card->village_id !== (int) $resident->village_id) {
            throw ValidationException::withMessages([
                'confirmedFamilyCardNumber' => 'Nomor KK masih terdaftar di desa asal. Isi nomor KK tujuan sesuai dokumen Dukcapil sebelum rekonsiliasi.',
            ]);
        }

        if ($resident->family_relationship === 'HEAD' && $card->head_resident_id !== $resident->id) {
            $card->update(['head_resident_id' => $resident->id]);
        }

        if ((int) $resident->family_card_id !== (int) $card->id) {
            $resident->updateQuietly(['family_card_id' => $card->id]);
        }

        return $card;
    }

    public static function reconcileHead(string $number): void
    {
        $card = static::query()->where('number', $number)->first();

        if (! $card) {
            return;
        }

        $headId = Resident::query()
            ->where('family_card_id', $card->id)
            ->where('family_relationship', 'HEAD')
            ->where('verification_status', 'VERIFIED')
            ->value('id');

        if ($card->head_resident_id !== $headId) {
            $card->update(['head_resident_id' => $headId]);
        }
    }
}
