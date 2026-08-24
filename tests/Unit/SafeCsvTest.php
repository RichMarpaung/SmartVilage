<?php

namespace Tests\Unit;

use App\Support\SafeCsv;
use PHPUnit\Framework\TestCase;

class SafeCsvTest extends TestCase
{
    public function test_formula_like_values_are_neutralized(): void
    {
        $this->assertSame("'=HYPERLINK(\"https://example.test\")", SafeCsv::sanitize('=HYPERLINK("https://example.test")'));
        $this->assertSame("'+628123", SafeCsv::sanitize('+628123'));
        $this->assertSame("'-10", SafeCsv::sanitize('-10'));
        $this->assertSame("'@SUM(A1:A2)", SafeCsv::sanitize('@SUM(A1:A2)'));
        $this->assertSame('Nama biasa', SafeCsv::sanitize('Nama biasa'));
        $this->assertSame(10, SafeCsv::sanitize(10));
    }
}
