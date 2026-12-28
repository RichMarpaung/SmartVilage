<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uid',
    'village_id',
    'category',
    'level',
    'name',
    'npsn_or_code',
    'accreditation_status',
    'ownership',
    'teacher_count',
    'student_count',
    'classroom_count',
    'condition_status',
    'hamlet_id',
    'address',
    'latitude',
    'longitude',
    'is_active',
    'notes',
    'supporting_document_path',
    'supporting_document_name',
    'supporting_document_mime',
    'created_by',
    'updated_by',
])]
class VillageEducationInstitution extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return [
            'teacher_count' => 'integer',
            'student_count' => 'integer',
            'classroom_count' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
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

    public function members(): HasMany
    {
        return $this->hasMany(VillageEducationMember::class, 'institution_id');
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(VillageEducationMember::class, 'institution_id')->where('member_type', 'TEACHER');
    }

    public function students(): HasMany
    {
        return $this->hasMany(VillageEducationMember::class, 'institution_id')->where('member_type', 'STUDENT');
    }
}
