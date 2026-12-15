<?php

namespace App\Support;

use App\Models\Resident;

final class PopulationData
{
    public const FIELDS = [
        'nik', 'family_card_number', 'family_card_id', 'full_name', 'nickname', 'photo_path', 'gender', 'blood_type',
        'birth_place', 'birth_date', 'religion', 'citizenship', 'marital_status',
        'marriage_registration_status',
        'family_relationship', 'occupation', 'monthly_income', 'employment_status', 'education', 'literacy_code',
        'current_address', 'previous_address', 'village_id',
        'hamlet_id', 'neighborhood_unit_id', 'resident_status', 'stay_status', 'residing_since',
        'contact_phone', 'contact_email', 'father_name', 'father_nik',
        'mother_name', 'mother_nik', 'has_birth_certificate', 'birth_certificate_number',
        'has_marriage_certificate', 'marriage_certificate_number', 'marriage_date',
        'has_divorce_certificate', 'divorce_certificate_number', 'divorce_date',
        'passport_number', 'passport_expiry_date', 'residence_permit_type',
        'residence_permit_number', 'residence_permit_expiry_date', 'life_status', 'notes',
        'bpjs_number', 'bpjs_status', 'chronic_disease', 'healthcare_facility', 'npwp_number',
    ];

    public const BOOLEAN_FIELDS = [
        'has_birth_certificate', 'has_marriage_certificate',
        'has_divorce_certificate',
    ];

    public const DATE_FIELDS = [
        'birth_date', 'marriage_date', 'divorce_date', 'passport_expiry_date',
        'residence_permit_expiry_date', 'residing_since',
    ];

    public const ARCHIVE_REASONS = [
        'MOVED' => 'Pindah Keluar',
        'DECEASED' => 'Meninggal Dunia',
        'DUPLICATE' => 'Data Ganda',
        'INVALID_DATA' => 'Salah Input / Data Tidak Valid',
        'OTHER' => 'Lainnya',
    ];

    public const RESIDENT_STATUSES = [
        'PERMANENT' => 'Tetap',
        'TEMPORARY' => 'Sementara',
        'MOVED' => 'Pindah',
    ];

    public const LABELS = [
        'nik' => 'NIK', 'family_card_number' => 'Nomor KK', 'family_card_id' => 'Kartu Keluarga', 'full_name' => 'Nama Lengkap', 'nickname' => 'Nama Panggilan',
        'photo_path' => 'Foto', 'gender' => 'Jenis Kelamin', 'blood_type' => 'Golongan Darah',
        'birth_place' => 'Tempat Lahir', 'birth_date' => 'Tanggal Lahir', 'religion' => 'Agama/Kepercayaan',
        'citizenship' => 'Kewarganegaraan', 'marital_status' => 'Status Perkawinan',
        'marriage_registration_status' => 'Pencatatan Perkawinan',
        'family_relationship' => 'Hubungan dalam Keluarga', 'occupation' => 'Pekerjaan',
        'monthly_income' => 'Pendapatan per Bulan', 'employment_status' => 'Status Bekerja',
        'education' => 'Pendidikan', 'literacy_code' => 'Kemampuan Membaca Huruf', 'current_address' => 'Alamat Sekarang',
        'previous_address' => 'Alamat Sebelumnya', 'village_id' => 'Desa', 'hamlet_id' => 'Dusun',
        'neighborhood_unit_id' => 'RT/RW', 'resident_status' => 'Status Penduduk',
        'stay_status' => 'Status Tempat Tinggal', 'residing_since' => 'Tinggal Sejak',
        'contact_phone' => 'Telepon Penduduk', 'contact_email' => 'Email Penduduk',
        'father_name' => 'Nama Ayah', 'father_nik' => 'NIK Ayah', 'mother_name' => 'Nama Ibu',
        'mother_nik' => 'NIK Ibu', 'has_birth_certificate' => 'Memiliki Akta Lahir',
        'birth_certificate_number' => 'Nomor Akta Lahir', 'has_marriage_certificate' => 'Memiliki Akta Perkawinan',
        'marriage_certificate_number' => 'Nomor Akta Perkawinan', 'marriage_date' => 'Tanggal Perkawinan',
        'has_divorce_certificate' => 'Memiliki Akta Perceraian', 'divorce_certificate_number' => 'Nomor Akta Perceraian',
        'divorce_date' => 'Tanggal Perceraian', 'passport_number' => 'Nomor Paspor',
        'passport_expiry_date' => 'Masa Berlaku Paspor', 'residence_permit_type' => 'Jenis Izin Tinggal',
        'residence_permit_number' => 'Nomor Izin Tinggal', 'residence_permit_expiry_date' => 'Masa Berlaku Izin Tinggal',
        'life_status' => 'Status Hidup', 'notes' => 'Catatan Administrasi',
        'bpjs_number' => 'Nomor BPJS/JKN', 'bpjs_status' => 'Status Kepesertaan BPJS',
        'chronic_disease' => 'Riwayat Penyakit Menahun/Kronis', 'healthcare_facility' => 'Faskes Tingkat 1',
        'npwp_number' => 'NPWP Pribadi',
    ];

    public static function normalize(array $payload): array
    {
        $normalized = array_intersect_key($payload, array_flip(self::FIELDS));

        foreach (self::BOOLEAN_FIELDS as $field) {
            $normalized[$field] = (bool) ($normalized[$field] ?? false);
        }

        foreach ($normalized as $field => $value) {
            if ($value === '') {
                $normalized[$field] = null;
            }
        }

        if (isset($normalized['monthly_income']) && $normalized['monthly_income'] !== null) {
            $normalized['monthly_income'] = (int) preg_replace('/[^0-9]/', '', (string) $normalized['monthly_income']);
        }

        return $normalized;
    }

    /**
     * Hitung kelengkapan data profil penduduk secara terstandar.
     *
     * @return array{0: int, 1: array<int, string>} [completion_percentage, missing_fields]
     */
    public static function profileCompleteness(?Resident $resident): array
    {
        if (! $resident) {
            return [0, []];
        }

        $fields = [
            'nik' => 'NIK',
            'family_card_number' => 'Nomor KK',
            'full_name' => 'Nama lengkap',
            'gender' => 'Jenis kelamin',
            'blood_type' => 'Golongan darah',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'religion' => 'Agama/kepercayaan',
            'citizenship' => 'Kewarganegaraan',
            'marital_status' => 'Status perkawinan',
            'family_relationship' => 'Hubungan keluarga',
            'occupation' => 'Pekerjaan',
            'education' => 'Pendidikan',
            'monthly_income' => 'Pendapatan per bulan',
            'current_address' => 'Alamat',
            'village_id' => 'Desa/kelurahan',
            'hamlet_id' => 'Dusun',
            'neighborhood_unit_id' => 'RT/RW',
            'father_name' => 'Nama ayah',
            'mother_name' => 'Nama ibu',
        ];

        $missing = collect($fields)
            ->filter(fn (string $label, string $field) => blank($resident->{$field}))
            ->values()
            ->all();

        $completion = (int) round(((count($fields) - count($missing)) / count($fields)) * 100);

        return [$completion, $missing];
    }

    public static function fromModel(Resident $resident): array
    {
        $payload = collect(self::FIELDS)
            ->mapWithKeys(fn (string $field) => [$field => $resident->{$field}])
            ->all();

        foreach (self::DATE_FIELDS as $field) {
            $payload[$field] = $resident->{$field}?->format('Y-m-d');
        }

        return self::normalize($payload);
    }

    /**
     * @return array<int, string>
     */
    public static function changedFields(array $before, array $proposed): array
    {
        return collect(self::LABELS)
            ->keys()
            ->filter(fn (string $field) => self::comparisonValue($field, $before[$field] ?? null) !== self::comparisonValue($field, $proposed[$field] ?? null))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function proposedFields(array $proposed): array
    {
        return collect(self::LABELS)
            ->keys()
            ->filter(fn (string $field) => array_key_exists($field, $proposed) && ! in_array($proposed[$field], [null, ''], true))
            ->values()
            ->all();
    }

    private static function comparisonValue(string $field, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($field, self::BOOLEAN_FIELDS, true)) {
            return (bool) $value;
        }

        if (in_array($field, self::DATE_FIELDS, true)) {
            $timestamp = strtotime((string) $value);

            return $timestamp === false ? (string) $value : date('Y-m-d', $timestamp);
        }

        if (in_array($field, ['family_card_id', 'village_id', 'hamlet_id', 'neighborhood_unit_id'], true)) {
            return (string) $value;
        }

        return is_string($value) ? trim($value) : $value;
    }
}
