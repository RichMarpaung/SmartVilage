<?php

namespace App\Support;

class StuntingCatalog
{
    public const KINDS = ['MEASUREMENT' => 'Pengukuran balita', 'ANC' => 'Pemeriksaan kehamilan (ANC)', 'RISK' => 'Penilaian risiko keluarga', 'SERVICE' => 'Pelaksanaan pelayanan', 'VISIT' => 'Hasil kunjungan', 'EVALUATION' => 'Evaluasi intervensi'];

    public const SERVICES = ['PMT' => 'Pemberian makanan tambahan', 'IMMUNIZATION' => 'Imunisasi', 'VITAMIN' => 'Vitamin', 'IRON' => 'Tablet tambah darah', 'COUNSELING' => 'Konseling', 'EXAMINATION' => 'Pemeriksaan kesehatan', 'REFERRAL' => 'Rujukan', 'BREASTFEEDING' => 'ASI / MPASI', 'WATER' => 'Air minum', 'SANITATION' => 'Sanitasi', 'HOUSING' => 'Perbaikan hunian', 'SOCIAL_ASSISTANCE' => 'Bantuan sosial', 'EDUCATION' => 'Edukasi', 'ECONOMIC' => 'Pemberdayaan ekonomi'];

    public const STATUSES = ['DRAFT' => 'Draf', 'SUBMITTED' => 'Diajukan', 'VALIDATED' => 'Tervalidasi', 'RETURNED' => 'Dikembalikan', 'PLANNED' => 'Direncanakan', 'APPROVED' => 'Disetujui', 'COMPLETED' => 'Selesai', 'CANCELLED' => 'Dibatalkan', 'PUBLISHED' => 'Terbit', 'SCHEDULED' => 'Terjadwal', 'OPEN' => 'Sesi terbuka', 'CLOSED' => 'Sesi ditutup', 'REQUESTED' => 'Dimohonkan', 'REJECTED' => 'Ditolak', 'REVOKED' => 'Dicabut'];

    public const CLASSES = ['UNAVAILABLE' => 'Belum dapat dinilai', 'NORMAL' => 'Normal', 'STUNTED' => 'Pendek', 'SEVERELY_STUNTED' => 'Sangat pendek', 'TALL' => 'Tinggi', 'UNDERWEIGHT' => 'Berat badan kurang', 'SEVERELY_UNDERWEIGHT' => 'Berat badan sangat kurang', 'RISK_OVERWEIGHT' => 'Berisiko berat/gizi lebih', 'WASTED' => 'Gizi kurang', 'SEVERELY_WASTED' => 'Gizi buruk', 'OVERWEIGHT' => 'Gizi lebih', 'OBESE' => 'Obesitas'];

    /** Field metadata is shared by form rendering and server validation. */
    public static function fields(string $kind): array
    {
        $specific = match ($kind) {
            'MEASUREMENT' => [
                'weight_kg' => ['Berat badan (kg)', 'number', 'required|numeric|between:0.5,80'],
                'height_cm' => ['Panjang / tinggi badan (cm)', 'number', 'required|numeric|between:30,150'],
                'method' => ['Metode pengukuran', ['LENGTH' => 'Telentang (panjang badan)', 'HEIGHT' => 'Berdiri (tinggi badan)'], 'required|in:LENGTH,HEIGHT'],
                'head_cm' => ['Lingkar kepala (cm)', 'number', 'nullable|numeric|between:15,70'],
                'muac_cm' => ['Lingkar lengan atas (cm)', 'number', 'nullable|numeric|between:5,40'],
                'oedema' => ['Edema bilateral', ['0' => 'Tidak', '1' => 'Ya, perlu penilaian petugas'], 'required|boolean'],
                'source' => ['Sumber pengukuran', ['POSYANDU' => 'Posyandu', 'HOME_VISIT' => 'Kunjungan rumah', 'HEALTH_FACILITY' => 'Fasilitas kesehatan', 'LEGACY' => 'Data umum lama (asal historis belum diketahui)'], 'required|in:POSYANDU,HOME_VISIT,HEALTH_FACILITY,LEGACY'],
                'repeat_reason' => ['Alasan pengukuran ulang pada tanggal sama', 'textarea', 'nullable|string|max:1000'],
            ],
            'ANC' => [
                'gestational_weeks' => ['Usia kehamilan (minggu)', 'number', 'required|integer|between:1,45'],
                'weight_kg' => ['Berat badan (kg)', 'number', 'required|numeric|between:20,300'],
                'muac_cm' => ['Lingkar lengan atas (cm)', 'number', 'nullable|numeric|between:10,70'],
                'systolic' => ['Tekanan darah sistolik (mmHg)', 'number', 'nullable|integer|between:50,260'],
                'diastolic' => ['Tekanan darah diastolik (mmHg)', 'number', 'nullable|integer|between:20,180'],
                'hemoglobin' => ['Hemoglobin (g/dL)', 'number', 'nullable|numeric|between:2,25'],
                'risk' => ['Penilaian petugas (bukan diagnosis otomatis)', ['UNKNOWN' => 'Belum dinilai', 'LOW' => 'Tidak ditemukan risiko saat pemeriksaan', 'HIGH' => 'Perlu tindak lanjut'], 'required|in:UNKNOWN,LOW,HIGH'],
                'clinical_basis' => ['Dasar penilaian dan tindak lanjut', 'textarea', 'required|string|max:3000'],
            ],
            'RISK' => [
                'water_risk' => ['Risiko air minum', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'sanitation_risk' => ['Risiko sanitasi', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'housing_risk' => ['Risiko hunian', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'economic_risk' => ['Risiko ekonomi', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'parent_education_risk' => ['Kebutuhan edukasi orang tua', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'health_risk' => ['Risiko kesehatan keluarga', self::riskChoices(), 'required|in:UNKNOWN,YES,NO'],
                'evidence' => ['Bukti verifikasi lapangan (nilai DDK tidak dianggap konfirmasi)', 'textarea', 'required|string|max:3000'],
                'ddk_missing_reason' => ['Alasan tidak memakai referensi DDK (wajib jika belum tersedia)', 'textarea', 'nullable|string|max:1000'],
            ],
            'SERVICE' => [
                'service_code' => ['Jenis pelayanan', self::SERVICES, 'required|in:'.implode(',', array_keys(self::SERVICES))],
                'quantity' => ['Jumlah layanan / dosis tercatat', 'number', 'nullable|numeric|min:0|max:100000'],
                'unit' => ['Satuan', ['SERVICE' => 'Layanan', 'TABLET' => 'Tablet', 'DOSE' => 'Dosis', 'PACKAGE' => 'Paket', 'PERSON' => 'Orang'], 'required|in:SERVICE,TABLET,DOSE,PACKAGE,PERSON'],
                'evidence' => ['Hasil / bukti pelayanan (termasuk nama vaksin bila imunisasi)', 'textarea', 'required|string|max:3000'],
                'external_reference' => ['Referensi bukti bantuan dari luar aplikasi', 'text', 'nullable|string|max:255'],
                'manual_reason' => ['Alasan pencatatan sumber eksternal', 'textarea', 'nullable|string|max:1000'],
            ],
            'VISIT' => [
                'outcome' => ['Hasil kunjungan', ['MET' => 'Bertemu sasaran', 'NOT_MET' => 'Sasaran tidak ditemui', 'REFERRED' => 'Dirujuk'], 'required|in:MET,NOT_MET,REFERRED'],
                'findings' => ['Temuan', 'textarea', 'required|string|max:3000'],
                'follow_up' => ['Rencana tindak lanjut', 'textarea', 'required|string|max:3000'],
            ],
            'EVALUATION' => [
                'outcome' => ['Hasil evaluasi', ['IMPROVED' => 'Membaik', 'UNCHANGED' => 'Belum berubah', 'WORSENED' => 'Memburuk', 'UNKNOWN' => 'Belum dapat dinilai'], 'required|in:IMPROVED,UNCHANGED,WORSENED,UNKNOWN'],
                'findings' => ['Dasar evaluasi', 'textarea', 'required|string|max:3000'],
                'follow_up' => ['Tindak lanjut', 'textarea', 'required|string|max:3000'],
            ],
            default => [],
        };

        return [...$specific, 'notes' => ['Catatan', 'textarea', 'nullable|string|max:3000'], 'correction_reason' => ['Alasan koreksi (wajib saat membuat versi koreksi)', 'textarea', 'nullable|string|max:1000']];
    }

    private static function riskChoices(): array
    {
        return ['UNKNOWN' => 'Belum dikonfirmasi', 'YES' => 'Ada risiko terkonfirmasi', 'NO' => 'Tidak ditemukan risiko setelah verifikasi'];
    }
}
