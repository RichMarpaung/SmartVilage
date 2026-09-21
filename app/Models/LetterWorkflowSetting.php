<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'letter_type', 'verifier_position_ids', 'signer_position_id', 'updated_by'])]
class LetterWorkflowSetting extends Model
{
    protected function casts(): array
    {
        return ['verifier_position_ids' => 'array'];
    }
}
