<?php

namespace Tests\Unit;

use App\Support\LocalTime;
use Tests\TestCase;

class LocalTimeTest extends TestCase
{
    public function test_wita_input_is_stored_as_utc_across_day_boundary(): void
    {
        $utc = LocalTime::fromInput('2026-08-09T01:30');

        $this->assertSame('2026-08-08 17:30:00', $utc?->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $utc?->timezoneName);
        $this->assertSame('2026-08-09T01:30', LocalTime::input($utc));
    }

    public function test_format_explicitly_labels_wita(): void
    {
        $this->assertSame('09/08/2026 01:30 WITA', LocalTime::format('2026-08-08 17:30:00'));
    }
}
