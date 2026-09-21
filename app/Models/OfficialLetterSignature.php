<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['village_id', 'village_official_assignment_id', 'user_id', 'image_path', 'size_mm', 'updated_by'])]
class OfficialLetterSignature extends Model
{
    public function official(): BelongsTo
    {
        return $this->belongsTo(VillageOfficialAssignment::class, 'village_official_assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
