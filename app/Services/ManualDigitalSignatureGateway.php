<?php

namespace App\Services;

use App\Contracts\DigitalSignatureGateway;

class ManualDigitalSignatureGateway implements DigitalSignatureGateway
{
    public function sign(string $privateFilePath, array $metadata = []): array
    {
        return ['signed' => false, 'method' => 'MANUAL', 'reference' => null, 'notes' => 'TTE tersertifikasi belum terhubung. Dokumen tidak diberi klaim tanda tangan elektronik.'];
    }

    public function connected(): bool
    {
        return false;
    }
}
