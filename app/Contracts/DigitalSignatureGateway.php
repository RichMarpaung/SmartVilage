<?php

namespace App\Contracts;

interface DigitalSignatureGateway
{
    /** @return array{signed:bool,method:string,reference:?string,notes:string} */
    public function sign(string $privateFilePath, array $metadata = []): array;

    public function connected(): bool;
}
