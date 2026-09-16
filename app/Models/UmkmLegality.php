<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uid', 'umkm_business_id', 'digital_archive_id', 'type', 'document_number', 'normalized_number_hash', 'issued_on', 'expires_on', 'status', 'verification_method', 'verified_by', 'verified_at', 'notes', 'created_by'])]
class UmkmLegality extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['document_number' => 'encrypted', 'issued_on' => 'date', 'expires_on' => 'date', 'verified_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'umkm_business_id');
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(DigitalArchive::class, 'digital_archive_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
