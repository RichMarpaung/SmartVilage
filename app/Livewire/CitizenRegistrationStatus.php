<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Actions\RegisterCitizen;
use App\Models\CitizenRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class CitizenRegistrationStatus extends Component
{
    use WithFileUploads;

    public string $token;

    public $ktpPhoto = null;

    public string $notice = '';

    public function mount(string $token): void
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token), 404);
        $this->token = $token;
        $this->registration();
    }

    public function resubmit(): void
    {
        $registration = $this->registration();
        abort_unless($registration->status === 'CORRECTION', 403);
        $this->validate(['ktpPhoto' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096']]);

        $key = 'citizen-registration-correction:'.hash('sha256', (string) request()->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['ktpPhoto' => 'Terlalu banyak percobaan. Coba lagi beberapa saat.']);
        }
        RateLimiter::hit($key, 3600);

        $ocrNik = app(RegisterCitizen::class)->readNik($this->ktpPhoto);
        if ($ocrNik !== null && $ocrNik !== $registration->resident?->nik) {
            throw ValidationException::withMessages(['ktpPhoto' => 'NIK pada foto tidak sesuai dengan data pendaftaran.']);
        }

        $path = \App\Support\WebpConverter::storeAsWebp($this->ktpPhoto, 'citizen-registrations/'.$registration->village_id, 'local', maxDimension: 1200);
        $oldPath = $registration->ktp_path;
        try {
            DB::transaction(function () use ($registration, $path, $ocrNik): void {
                $updated = CitizenRegistration::query()->whereKey($registration->id)->where('status', 'CORRECTION')->update([
                    'ktp_path' => $path,
                    'ocr_nik' => $ocrNik,
                    'status' => 'PENDING',
                    'review_note' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['ktpPhoto' => 'Status pendaftaran berubah. Muat ulang halaman ini.']);
                }
                app(RecordUserActivity::class)->handle($registration->user, 'CITIZEN_REGISTRATION_RESUBMITTED', 'Foto KTP pendaftaran diperbaiki.', $registration, before: ['status' => 'CORRECTION'], after: ['status' => 'PENDING'], villageId: $registration->village_id);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        Storage::disk('local')->delete($oldPath);
        $this->ktpPhoto = null;
        $this->notice = 'Perbaikan sudah dikirim. Operator desa akan memeriksa kembali.';
    }

    public function render(): View
    {
        return view('livewire.citizen-registration-status', ['registration' => $this->registration()]);
    }

    private function registration(): CitizenRegistration
    {
        return CitizenRegistration::query()->with('village')->where('tracking_hash', hash('sha256', $this->token))->firstOrFail();
    }
}
