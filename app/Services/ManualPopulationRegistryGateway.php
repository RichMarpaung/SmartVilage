<?php

namespace App\Services;

use App\Contracts\PopulationRegistryGateway;
use App\Models\DocumentApplication;

class ManualPopulationRegistryGateway implements PopulationRegistryGateway
{
    public function verificationStatus(string $identifier): array
    {
        return ['method' => 'MANUAL', 'status' => 'NOT_CHECKED', 'provider' => 'DUKCAPIL_MANUAL', 'reference' => null, 'notes' => 'Belum ada koneksi API. Petugas wajib mencatat bukti resmi secara manual.'];
    }

    public function submitDocumentApplication(DocumentApplication $application): array
    {
        return ['accepted' => false, 'method' => 'MANUAL', 'reference' => null, 'notes' => 'Pengajuan tidak dikirim otomatis. Catat nomor referensi Dukcapil setelah penyerahan manual.'];
    }

    public function connected(): bool
    {
        return false;
    }
}
