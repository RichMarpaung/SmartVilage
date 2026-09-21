<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'letter_type', 'source_id', 'steps', 'history', 'current_step', 'state', 'signed_at', 'issued_at'])]
class LetterWorkflowRun extends Model
{
    protected function casts(): array
    {
        return ['steps' => 'array', 'history' => 'array', 'signed_at' => 'datetime', 'issued_at' => 'datetime'];
    }
}
