<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['village_id', 'book_type', 'year', 'current_number'])]
class AdministrationBookSequence extends Model {}
