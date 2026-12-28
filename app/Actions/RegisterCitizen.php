<?php

namespace App\Actions;

use App\Contracts\OcrEngine;
use App\Models\CitizenRegistration;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterCitizen
{
    public function readNik(UploadedFile $photo): ?string
    {
        try {
            $result = app(OcrEngine::class)->recognize($photo->getRealPath(), $photo->getMimeType(), config('administration.ocr.languages'));
            $text = strtoupper($result['text']);
            if (preg_match('/NIK\s*[:.]?\s*((?:[0-9][\s.-]*){16})(?![0-9])/', $text, $match)) {
                $nik = preg_replace('/\D/', '', $match[1]);

                return strlen($nik) === 16 ? $nik : null;
            }

            preg_match_all('/(?<!\d)(?:\d[\s.-]*){16}(?!\d)/', $text, $matches);

            return count($matches[0]) === 1 ? preg_replace('/\D/', '', $matches[0][0]) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array{0: CitizenRegistration, 1: string} */
    public function handle(array $data, UploadedFile $photo, bool $skipOcr = false, ?string $precomputedOcrNik = null): array
    {
        abort_if(auth()->check(), 403);

        $key = 'citizen-registration:'.hash('sha256', (string) request()->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['registrationForm.nik' => 'Terlalu banyak percobaan. Coba lagi beberapa saat.']);
        }
        RateLimiter::hit($key, 3600);

        $ocrNik = $skipOcr ? $precomputedOcrNik : $this->readNik($photo);
        $data['nik'] = $ocrNik ?? ($data['nik'] ?? '');
        $data['email'] = Str::lower(trim($data['email'] ?? ''));
        $validated = Validator::make(['registrationForm' => $data, 'ktpPhoto' => $photo], [
            'registrationForm.nik' => ['required', 'regex:/^[0-9]{16}$/'],
            'registrationForm.family_card_number' => ['required', 'regex:/^[0-9]{16}$/'],
            'registrationForm.email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'registrationForm.password' => ['required', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers()],
            'ktpPhoto' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096'],
        ], [
            'registrationForm.nik.required' => 'NIK belum terbaca. Unggah ulang foto yang jelas atau isi NIK secara manual.',
            'registrationForm.nik.regex' => 'NIK harus terdiri dari 16 angka.',
            'registrationForm.family_card_number.required' => 'Nomor KK wajib diisi.',
            'registrationForm.family_card_number.regex' => 'Nomor KK harus terdiri dari 16 angka.',
            'registrationForm.email.required' => 'Email wajib diisi.',
            'registrationForm.email.email' => 'Alamat email tidak valid.',
            'registrationForm.email.unique' => 'Email sudah digunakan. Silakan masuk atau gunakan email lain.',
            'registrationForm.password.required' => 'Password wajib diisi.',
            'registrationForm.password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'ktpPhoto.*' => 'Foto KTP harus berupa JPG, PNG, atau WebP maksimal 4 MB.',
        ])->validate()['registrationForm'];

        $path = null;
        try {
            return DB::transaction(function () use ($validated, $photo, $ocrNik, &$path): array {
                $resident = Resident::query()->where('nik', $validated['nik'])->lockForUpdate()->first();
                if (! $resident) {
                    throw ValidationException::withMessages(['registrationForm.nik' => 'Data Anda belum terdaftar dalam sistem. Silakan datang ke kantor desa/kelurahan domisili dengan membawa KTP dan KK.']);
                }
                if ($resident->family_card_number !== $validated['family_card_number'] || $resident->verification_status !== 'VERIFIED' || $resident->life_status !== 'ALIVE') {
                    throw ValidationException::withMessages(['registrationForm.nik' => 'Data belum cocok atau belum terverifikasi. Silakan hubungi operator desa dengan membawa KTP dan KK.']);
                }
                if ($resident->user()->exists()) {
                    throw ValidationException::withMessages(['registrationForm.nik' => 'Penduduk ini sudah memiliki akun atau pendaftaran yang sedang diproses. Silakan masuk atau hubungi operator desa.']);
                }
                if (! Role::query()->where('code', 'masyarakat')->exists()) {
                    throw ValidationException::withMessages(['registrationForm.nik' => 'Pendaftaran belum tersedia. Silakan hubungi operator desa.']);
                }

                $user = User::query()->create([
                    'resident_id' => $resident->id,
                    'name' => $resident->full_name,
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'scope_type' => null,
                    'scope_id' => null,
                    'is_active' => false,
                ]);
                $token = Str::random(64);
                $path = \App\Support\WebpConverter::storeAsWebp($photo, 'citizen-registrations/'.$resident->village_id, 'local', maxDimension: 1200);
                $registration = CitizenRegistration::query()->create([
                    'resident_id' => $resident->id,
                    'user_id' => $user->id,
                    'village_id' => $resident->village_id,
                    'tracking_hash' => hash('sha256', $token),
                    'status' => 'PENDING',
                    'ktp_path' => $path,
                    'ocr_nik' => $ocrNik,
                ]);
                app(RecordUserActivity::class)->handle($user, 'CITIZEN_REGISTRATION_SUBMITTED', 'Pendaftaran akun masyarakat dikirim.', $registration, after: ['status' => 'PENDING'], villageId: $resident->village_id);

                return [$registration, $token];
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['registrationForm.nik' => 'Pendaftaran untuk data ini sudah ada. Silakan hubungi operator desa.']);
            }
            throw $exception;
        }
    }
}
