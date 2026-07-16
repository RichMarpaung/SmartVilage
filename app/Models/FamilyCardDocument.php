<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uid', 'family_card_id', 'issued_date', 'reference_number', 'issuer_name',
    'issuer_nip', 'pdf_path', 'sha256', 'source_type', 'verification_status',
    'uploaded_by', 'verified_by', 'verified_at',
])]
class FamilyCardDocument extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['issued_date' => 'date', 'verified_at' => 'datetime'];
    }

    public function familyCard(): BelongsTo
    {
        return $this->belongsTo(FamilyCard::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
