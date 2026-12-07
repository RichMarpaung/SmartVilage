<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'umkm_training_id', 'umkm_business_id', 'participant_name',
    'attendance_status', 'certificate_number', 'notes', 'registered_by',
])]
class UmkmTrainingParticipant extends Model
{
    use HasUid;

    public const ATTENDANCE_STATUSES = [
        'REGISTERED' => 'Terdaftar',
        'ATTENDED' => 'Hadir',
        'COMPLETED' => 'Lulus / Bersertifikat',
        'ABSENT' => 'Tidak Hadir',
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(UmkmTraining::class, 'umkm_training_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'umkm_business_id');
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
