<?php

namespace App\Models;

/**
 * Backward-compatible alias for older integrations. New code must use Resident.
 */
class Masyarakat extends Resident
{
    protected $table = 'residents';
}
