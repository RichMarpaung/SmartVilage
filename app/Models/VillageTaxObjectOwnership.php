<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'tax_object_id', 'taxpayer_id', 'ownership_role', 'share_percent', 'valid_from', 'valid_until', 'source_archive_link_id', 'is_active', 'created_by'])]
class VillageTaxObjectOwnership extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['share_percent' => 'decimal:2', 'valid_from' => 'date', 'valid_until' => 'date', 'is_active' => 'boolean'];
    }

    public function taxObject(): BelongsTo
    {
        return $this->belongsTo(VillageTaxObject::class, 'tax_object_id');
    }

    public function taxpayer(): BelongsTo
    {
        return $this->belongsTo(VillageTaxpayer::class);
    }

    public function sourceArchiveLink(): BelongsTo
    {
        return $this->belongsTo(DigitalArchiveLink::class, 'source_archive_link_id');
    }
}
