<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function assertPdfResponse(TestResponse $response, ?string $filename = null): void
    {
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        if ($filename !== null) {
            $this->assertStringContainsString(
                $filename,
                (string) $response->headers->get('content-disposition'),
            );
        }
    }
}
