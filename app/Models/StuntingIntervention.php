<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StuntingIntervention extends Model
{
    use HasUid;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'due_at' => 'date', 'plan' => 'encrypted', 'source_reference' => 'encrypted'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StuntingEnrollment::class, 'enrollment_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(VillageBudgetLine::class, 'budget_line_id');
    }
}
