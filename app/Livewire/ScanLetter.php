<?php

namespace App\Livewire;

use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\VillageHeadDecision;
use App\Models\VillageRegulation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ScanLetter extends Component
{
    public string $query = '';

    public ?string $error = null;

    public function mount(): void
    {
        $user = $this->user();
        abort_unless(
            ! $user->isCitizen() && ($user->hasPermission('pelayanan_publik.view') || $user->hasPermission('surat_keluar.view')),
            403
        );
    }

    public function verifyInput(?string $raw = null): void
    {
        $this->error = null;
        $value = trim((string) ($raw ?? $this->query));

        if ($value === '') {
            $this->error = 'Masukkan hasil scan QR/barcode, ID verifikasi, atau nomor surat terlebih dahulu.';

            return;
        }

        $this->query = $value;
        $candidateUid = $this->extractUid($value) ?? $value;

        $matchedUid = $this->findLetterUid($candidateUid, $value);

        if ($matchedUid === null) {
            $this->error = 'Surat tidak ditemukan pada sistem Smart Village. Periksa kembali barcode atau nomor surat.';

            return;
        }

        $this->redirectRoute('public-services.verify-letter', ['uid' => $matchedUid]);
    }

    public function render(): View
    {
        return view('livewire.scan-letter');
    }

    private function extractUid(string $value): ?string
    {
        $path = parse_url($value, PHP_URL_PATH);
        $target = is_string($path) && $path !== '' ? $path : $value;

        if (preg_match('~/layanan/verifikasi/([A-Za-z0-9\-]+)~', $target, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function findLetterUid(string $uidCandidate, string $rawQuery): ?string
    {
        $models = [
            [OutgoingLetter::class, 'letter_number'],
            [BirthRegistration::class, 'letter_number', 'registration_number'],
            [DeathRegistration::class, 'letter_number', 'registration_number'],
            [MovementRegistration::class, 'letter_number', 'registration_number'],
            [VillageRegulation::class, 'regulation_number'],
            [VillageHeadDecision::class, 'decision_number'],
        ];

        foreach ($models as $definition) {
            $modelClass = $definition[0];
            $numberColumns = array_slice($definition, 1);

            $record = $modelClass::query()
                ->where('uid', $uidCandidate)
                ->orWhere(function ($q) use ($numberColumns, $rawQuery): void {
                    foreach ($numberColumns as $index => $column) {
                        if ($index === 0) {
                            $q->where($column, $rawQuery);
                        } else {
                            $q->orWhere($column, $rawQuery);
                        }
                    }
                })
                ->first(['uid']);

            if ($record) {
                return $record->uid;
            }
        }

        return null;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
