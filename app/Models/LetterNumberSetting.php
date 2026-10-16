<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'letter_type', 'classification_code', 'number_format', 'sequence_digits', 'updated_by'])]
class LetterNumberSetting extends Model
{
    protected function casts(): array
    {
        return ['sequence_digits' => 'integer'];
    }
}
