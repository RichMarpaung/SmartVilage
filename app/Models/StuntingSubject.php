<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StuntingSubject extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['notes' => 'encrypted'];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'resident_id')->withTrashed();
    }

    public function birth(): BelongsTo
    {
        return $this->belongsTo(BirthRegistration::class, 'birth_registration_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StuntingEnrollment::class, 'subject_id');
    }

    public function name(): string
    {
        return $this->resident?->full_name ?? $this->birth?->child_name ?? 'Identitas tidak tersedia';
    }

    public function birthDate(): ?CarbonInterface
    {
        return $this->resident?->birth_date ?? $this->birth?->birth_date;
    }

    public function gender(): ?string
    {
        return $this->resident?->gender ?? $this->birth?->gender;
    }
}
