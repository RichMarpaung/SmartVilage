<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class AssistanceWorkflow
{
    private const TRANSITIONS = [
        'SUBMITTED' => ['VERIFIED', 'REVISION_REQUIRED'],
        'VERIFIED' => ['APPROVED', 'REJECTED'],
        'APPROVED' => ['PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'],
        'PARTIALLY_DISTRIBUTED' => ['PARTIALLY_DISTRIBUTED', 'DISTRIBUTED'],
        'REVISION_REQUIRED' => ['SUBMITTED'],
    ];

    public function ensureAllowed(string $from, string $to): void
    {
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'Perubahan status bantuan tidak sesuai alur.']);
        }
    }

    public function distributionStatus(float $distributed, float $approved): string
    {
        return $distributed >= $approved ? 'DISTRIBUTED' : 'PARTIALLY_DISTRIBUTED';
    }
}
