<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uid', 'village_id', 'user_id', 'hamlet_id', 'starts_on', 'ends_on', 'status', 'assigned_by', 'ended_by', 'end_reason'])]
class VillageLandSurveyAssignment extends Model
{
    use HasUid;

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
