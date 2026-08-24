<?php

namespace App\Contracts;

use App\Models\DocumentApplication;

interface PopulationRegistryGateway
{
    /** @return array{method:string,status:string,provider:string,reference:?string,notes:string} */
    public function verificationStatus(string $identifier): array;

    /** @return array{accepted:bool,method:string,reference:?string,notes:string} */
    public function submitDocumentApplication(DocumentApplication $application): array;

    public function connected(): bool;
}
