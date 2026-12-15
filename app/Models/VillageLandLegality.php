<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'village_land_parcel_id', 'village_id', 'right_type', 'document_type', 'document_number', 'normalized_number_hash', 'issued_on', 'expires_on', 'issuer', 'digital_archive_link_id', 'document_file_disk', 'document_file_path', 'document_file_name', 'document_file_mime', 'document_file_size', 'document_file_checksum', 'status', 'current_key', 'created_by', 'verified_by', 'verified_at', 'ended_at', 'notes'])]
class VillageLandLegality extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['document_number' => 'encrypted', 'document_file_size' => 'integer', 'issued_on' => 'date', 'expires_on' => 'date', 'verified_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(VillageLandParcel::class, 'village_land_parcel_id');
    }
}
