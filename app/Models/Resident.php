<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'uid', 'nik', 'family_card_number', 'family_card_id', 'full_name', 'nickname', 'photo_path', 'gender', 'blood_type',
    'birth_place', 'birth_date', 'religion', 'citizenship', 'marital_status', 'marriage_registration_status',
    'family_relationship', 'occupation', 'education', 'literacy_code',
    'current_address', 'previous_address', 'village_id',
    'hamlet_id', 'neighborhood_unit_id', 'resident_status', 'stay_status', 'residing_since',
    'contact_phone', 'contact_email', 'father_name', 'father_nik',
    'mother_name', 'mother_nik', 'has_birth_certificate', 'birth_certificate_number',
    'has_marriage_certificate', 'marriage_certificate_number', 'marriage_date',
    'has_divorce_certificate', 'divorce_certificate_number', 'divorce_date',
    'passport_number', 'passport_expiry_date', 'residence_permit_type',
    'residence_permit_number', 'residence_permit_expiry_date', 'life_status', 'notes',
    'monthly_income', 'employment_status', 'education_status', 'school_name',
    'school_grade', 'student_nisn', 'has_scholarship', 'scholarship_type',
    'bpjs_number', 'bpjs_status', 'chronic_disease', 'healthcare_facility', 'npwp_number',
    'has_disability', 'disability_description',
    'verification_status', 'verified_at', 'verified_by', 'source_type', 'source_reference',
    'source_updated_at', 'archived_by', 'archive_reason', 'archive_note',
])]
class Resident extends Model
{
    use HasFactory;
    use HasUid;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Resident $resident): void {
            if ($resident->family_card_id) {
                $card = FamilyCard::query()->find($resident->family_card_id);
                if ($card && (int) $card->village_id === (int) $resident->village_id) {
                    $resident->family_card_number = $card->number;

                    return;
                }
                $resident->family_card_id = null;
            }

            if ($resident->family_card_number && $resident->village_id) {
                $resident->family_card_id = FamilyCard::query()
                    ->where('number', $resident->family_card_number)
                    ->where('village_id', $resident->village_id)
                    ->value('id');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'residing_since' => 'date',
            'has_disability' => 'boolean',
            'has_birth_certificate' => 'boolean',
            'has_marriage_certificate' => 'boolean',
            'marriage_date' => 'date',
            'has_divorce_certificate' => 'boolean',
            'divorce_date' => 'date',
            'passport_expiry_date' => 'date',
            'residence_permit_expiry_date' => 'date',
            'monthly_income' => 'integer',
            'has_scholarship' => 'boolean',
            'verified_at' => 'datetime',
            'source_updated_at' => 'datetime',
        ];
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

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function getNameAttribute(): string
    {
        return $this->full_name ?? '';
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(PopulationChangeRequest::class);
    }

    public function externalVerifications(): MorphMany
    {
        return $this->morphMany(PopulationExternalVerification::class, 'subject');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ResidentDocument::class);
    }

    public function activeKtpDocument(): HasOne
    {
        return $this->hasOne(ResidentDocument::class)
            ->where('type', 'KTP_EL')->where('status', 'ACTIVE')->latestOfMany();
    }

    public function officialAssignments(): HasMany
    {
        return $this->hasMany(VillageOfficialAssignment::class);
    }

    public function documentApplications(): HasMany
    {
        return $this->hasMany(DocumentApplication::class);
    }

    public function birthRegistration(): HasOne
    {
        return $this->hasOne(BirthRegistration::class, 'child_resident_id');
    }

    public function deathRegistration(): HasOne
    {
        return $this->hasOne(DeathRegistration::class);
    }

    public function movementRegistrations(): HasMany
    {
        return $this->hasMany(MovementRegistration::class);
    }

    public function specialPopulationRecords(): HasMany
    {
        return $this->hasMany(SpecialPopulationRecord::class);
    }

    public function outOfSchoolChild(): HasOne
    {
        return $this->hasOne(OutOfSchoolChild::class);
    }

    public function healthMeasurements(): HasMany
    {
        return $this->hasMany(ResidentHealthMeasurement::class);
    }

    public function diseaseRecords(): HasMany
    {
        return $this->hasMany(ResidentDiseaseRecord::class);
    }

    public function puskesmasVisits(): HasMany
    {
        return $this->hasMany(PuskesmasVisit::class);
    }

    public function fisheryActors(): HasMany
    {
        return $this->hasMany(FisheryActor::class);
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }
}
