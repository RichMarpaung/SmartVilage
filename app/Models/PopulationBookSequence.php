<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'book_type', 'year', 'month', 'current_number'])]
class PopulationBookSequence extends Model {}
