<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'tax_object_id', 'survey_id', 'kind', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'visibility', 'uploaded_by', 'inactive_at'])]
class VillageTaxObjectMedium extends Model
{
    use HasUid;

    protected $table = 'village_tax_object_media';

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'inactive_at' => 'datetime'];
    }

    public function taxObject(): BelongsTo
    {
        return $this->belongsTo(VillageTaxObject::class, 'tax_object_id');
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(VillageTaxSurvey::class);
    }
}
