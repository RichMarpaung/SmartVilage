<?php

namespace Tests\Unit;

use App\Support\SensitiveData;
use PHPUnit\Framework\TestCase;

class SensitiveDataTest extends TestCase
{
    public function test_identifiers_and_secrets_are_sanitized_for_audit_payloads(): void
    {
        $payload = SensitiveData::sanitizePayload([
            'nik' => '7312020101900001',
            'password' => 'rahasia',
            'nested' => ['family_card_number' => '7312020101900000'],
            'status' => 'APPROVED',
        ]);

        $this->assertSame('7312••••••••0001', $payload['nik']);
        $this->assertSame('[REDACTED]', $payload['password']);
        $this->assertSame('7312••••••••0000', $payload['nested']['family_card_number']);
        $this->assertSame('APPROVED', $payload['status']);
    }
}
