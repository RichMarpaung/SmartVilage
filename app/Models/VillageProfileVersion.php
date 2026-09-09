<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_id', 'version', 'status', 'local_code', 'office_address', 'phone', 'email', 'website', 'logo_path', 'vision', 'missions', 'motto', 'anniversary_date', 'area_size', 'area_unit', 'office_latitude', 'office_longitude', 'review_notes', 'is_current', 'created_by', 'submitted_by', 'submitted_at', 'reviewed_by', 'reviewed_at'])]
class VillageProfileVersion extends Model
{
    use HasUid;

    public const STATUSES = ['DRAFT' => 'Draf', 'SUBMITTED' => 'Menunggu persetujuan', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak'];

    protected function casts(): array
    {
        return ['missions' => 'array', 'anniversary_date' => 'date', 'area_size' => 'decimal:4', 'office_latitude' => 'decimal:7', 'office_longitude' => 'decimal:7', 'is_current' => 'boolean', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
