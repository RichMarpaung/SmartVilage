<?php

namespace Database\Seeders;

use App\Actions\IssueLetterNumber;
use App\Models\LetterDistribution;
use App\Models\LetterWorkflowRun;
use App\Models\OutgoingLetter;
use App\Models\OutgoingLetterVersion;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Support\LetterWorkflow;
use App\Support\PopulationLetterData;
use App\Support\PublicServiceCatalog;
use App\Support\SktmLetterData;
use App\Support\VillageLetterPresentation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicServiceLettersDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedTopoyo();
            $this->seedJampu();
        });
    }

    /**
     * Seed sampel layanan persuratan untuk Desa Topoyo (Mamuju Tengah).
     */
    private function seedTopoyo(): void
    {
        $village = Village::query()->where('code', '76.06.04.2002')->first()
            ?? Village::query()->where('name', 'like', '%Topoyo%')->first();

        if (! $village) {
            return;
        }

        $operator = User::query()->where('username', 'operator_topoyo')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->first()
            ?? User::query()->first();

        $verifier = User::query()->where('username', 'kaurtu_topoyo')->first()
            ?? User::query()->where('username', 'kasipel_topoyo')->first()
            ?? $operator;

        $signer = User::query()->where('username', 'kades_topoyo')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->whereHas('roles', fn ($q) => $q->where('code', 'kepala_desa'))->first()
            ?? $operator;

        $wargaUser = User::query()->where('username', 'warga_topoyo')->first();

        $residents = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('nik')
            ->whereNotNull('current_address')
            ->get();

        if ($residents->isEmpty()) {
            return;
        }

        $this->seedVillageLetters($village, $residents, $operator, $verifier, $signer, $wargaUser);
    }

    /**
     * Seed sampel layanan persuratan untuk Desa Jampu (Soppeng).
     */
    private function seedJampu(): void
    {
        $village = Village::query()->where('code', '73.12.02.2005')->first()
            ?? Village::query()->where('name', 'like', '%Jampu%')->first();

        if (! $village) {
            return;
        }

        $operator = User::query()->where('username', 'operator_pelayanan')->first()
            ?? User::query()->where('username', 'operator_desa')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->first()
            ?? User::query()->first();

        $verifier = User::query()->where('username', 'kaur_tata_usaha')->first()
            ?? User::query()->where('username', 'sekretaris_desa')->first()
            ?? $operator;

        $signer = User::query()->where('username', 'kepala_desa')->first()
            ?? User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->whereHas('roles', fn ($q) => $q->where('code', 'kepala_desa'))->first()
            ?? $operator;

        $wargaUser = User::query()->where('username', 'masyarakat')->first();

        $residents = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->whereNotNull('nik')
            ->whereNotNull('current_address')
            ->get();

        if ($residents->isEmpty()) {
            return;
        }

        $this->seedVillageLetters($village, $residents, $operator, $verifier, $signer, $wargaUser);
    }

    /**
     * Generate 24 variasi surat keluar yang mencakup seluruh 22 katalog layanan.
     *
     * @param  Collection<int, Resident>  $residents
     */
    private function seedVillageLetters(
        Village $village,
        Collection $residents,
        User $operator,
        User $verifier,
        User $signer,
        ?User $citizenUser = null
    ): void {
        $definitions = [
            // 1. KELOMPOK SURAT YANG SUDAH SELESAI & BERPINDAH STATUS (NUMBERED / SIAP CETAK PDF)
            [
                'type' => 'BUSINESS',
                'status' => 'NUMBERED',
                'purpose' => 'Kelengkapan Berkas Pengajuan Kredit Usaha Rakyat (KUR) Mikro BRI Unit Pasar Sentral',
                'specifics' => [
                    'business_name' => 'Toko Sembako Berkah Mandiri',
                    'business_type' => 'Perdagangan Bahan Pokok & Sembako',
                    'business_address' => 'Jl. Pasar Sentral No. 12 RT 02 / RW 01',
                    'classification_code' => '500',
                ],
                'days_ago' => 12,
            ],
            [
                'type' => 'DOMICILE',
                'status' => 'NUMBERED',
                'purpose' => 'Persyaratan Pendaftaran Seleksi Calon Pegawai Negeri Sipil (CPNS) Tahun 2026',
                'specifics' => ['classification_code' => '470'],
                'days_ago' => 10,
                'is_citizen_order' => true,
            ],
            [
                'type' => 'SKTM',
                'status' => 'NUMBERED',
                'purpose' => 'Permohonan Keringanan Uang Kuliah Tunggal (UKT) / KIP Kuliah Universitas Hasanuddin',
                'specifics' => [
                    'economic_condition' => 'Keluarga berpenghasilan rendah dan terdaftar dalam Data Terpadu Kesejahteraan Sosial (DTKS)',
                    'supporting_reference' => 'Surat Pengantar RT/RW Nomor 014/RT.02/RW.01 dan Berita Acara Musyawarah Dusun',
                    'classification_code' => '460',
                ],
                'days_ago' => 8,
            ],
            [
                'type' => 'INCOME',
                'status' => 'NUMBERED',
                'purpose' => 'Pengajuan Fasilitas Likuiditas Pembiayaan Perumahan (KPR FLPP) BTN Syariah',
                'specifics' => [
                    'income_amount' => 'Rp 3.850.000 / bulan',
                    'classification_code' => '470',
                ],
                'days_ago' => 7,
            ],
            [
                'type' => 'SKCK',
                'status' => 'NUMBERED',
                'purpose' => 'Persyaratan Pendaftaran Rekrutmen Bersama BUMN PT Telkom Indonesia',
                'specifics' => ['classification_code' => '300'],
                'days_ago' => 6,
            ],
            [
                'type' => 'UNMARRIED',
                'status' => 'NUMBERED',
                'purpose' => 'Kelengkapan Berkas Pendaftaran Pernikahan di Kantor Urusan Agama (KUA)',
                'specifics' => ['classification_code' => '470'],
                'days_ago' => 5,
            ],
            [
                'type' => 'KTP_REQUEST',
                'status' => 'NUMBERED',
                'purpose' => 'Perekaman dan Penerbitan KTP Elektronik (KTP-el) Pemula Usia 17 Tahun di Dinas Dukcapil',
                'specifics' => ['classification_code' => '470'],
                'days_ago' => 5,
            ],
            [
                'type' => 'POWER_ATT_DOCS',
                'status' => 'NUMBERED',
                'purpose' => 'Pengambilan Ijazah dan Transkrip Nilai Asli di Kampus karena Pemilik Berada di Luar Kota',
                'specifics' => [
                    'attorney_name' => 'Nurul Hidayah',
                    'attorney_nik' => '7606045508920002',
                    'doc_type' => 'Ijazah dan Transkrip Nilai Akademik S1',
                    'classification_code' => '180',
                ],
                'days_ago' => 4,
            ],
            [
                'type' => 'STMT_RESPONSIBLE',
                'status' => 'NUMBERED',
                'purpose' => 'Kebenaran Dokumen Persyaratan Pembangunan Bantuan Stimulan Perumahan Swadaya (BSPS)',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 3,
            ],

            // 2. KELOMPOK SURAT YANG SUDAH DIDISTRIBUSIKAN / DISERAHKAN (DISTRIBUTED)
            [
                'type' => 'SKCK',
                'status' => 'DISTRIBUTED',
                'purpose' => 'Pengurusan Visa Kerja dan Paspor Tenaga Kerja Resmi Luar Negeri',
                'specifics' => ['classification_code' => '300'],
                'days_ago' => 9,
            ],

            // 3. KELOMPOK SEDANG DIPROSES: MENUNGGU TANDA TANGAN KEPALA DESA (PENDING_APPROVAL / VERIFIED)
            [
                'type' => 'LAND',
                'status' => 'PENDING_APPROVAL',
                'purpose' => 'Pendaftaran Tanah Sistematis Lengkap (PTSL) Kantor Pertanahan ATR/BPN',
                'specifics' => [
                    'land_location' => 'Blok Persawahan Blok B No. 14',
                    'land_area' => '1.250 m²',
                    'classification_code' => '590',
                ],
                'days_ago' => 2,
            ],
            [
                'type' => 'MOVEMENT_REQ',
                'status' => 'PENDING_APPROVAL',
                'purpose' => 'Pindah Tempat Tinggal Mengikuti Suami ke Kota Makassar, Sulawesi Selatan',
                'specifics' => ['classification_code' => '470'],
                'days_ago' => 2,
                'is_citizen_order' => true,
            ],
            [
                'type' => 'MARRIAGE_INTRO',
                'status' => 'PENDING_APPROVAL',
                'purpose' => 'Pendaftaran dan Pencatatan Pernikahan di KUA Kecamatan',
                'specifics' => [
                    'prospective_spouse_name' => 'Dewi Sartika, S.Pd.',
                    'classification_code' => '470',
                ],
                'days_ago' => 1,
            ],
            [
                'type' => 'POWER_ATT_LAND',
                'status' => 'PENDING_APPROVAL',
                'purpose' => 'Pengurusan Transaksi dan Balik Nama Sertifikat Hak Milik Sebidang Tanah Kebun Sawit',
                'specifics' => [
                    'attorney_name' => 'Faisal Baharuddin',
                    'land_location' => 'Blok Perkebunan Sawit Sertifikat HM No. 042',
                    'classification_code' => '180',
                ],
                'days_ago' => 1,
            ],

            // 4. KELOMPOK SEDANG DIPROSES: SEDANG DIVERIFIKASI OPERATOR / SEKDES (IN_REVIEW / PENDING)
            [
                'type' => 'DEATH_CERT',
                'status' => 'IN_REVIEW',
                'purpose' => 'Klaim Santunan Duka dan Jaminan Kematian BPJS Ketenagakerjaan',
                'specifics' => ['classification_code' => '470'],
                'days_ago' => 2,
            ],
            [
                'type' => 'HEIR',
                'status' => 'IN_REVIEW',
                'purpose' => 'Pengurusan Administrasi Tabungan dan Deposito Bank Peninggalan Almarhum',
                'specifics' => [
                    'heir_notes' => 'Almarhum meninggalkan 1 istri dan 3 orang anak kandung yang sah',
                    'classification_code' => '470',
                ],
                'days_ago' => 1,
            ],

            // 5. KELOMPOK ANTREAN BARU MASUK: MENUNGGU PEMERIKSAAN AWAL (IN_PRECHECK / PENDING)
            [
                'type' => 'LOSS',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Laporan Kehilangan untuk Pengurusan Buku Tabungan Bank BRI dan KTP-el Pengganti',
                'specifics' => [
                    'lost_item' => '1 (satu) buah Dompet berisi KTP-el, Kartu ATM BRI, dan SIM C',
                    'classification_code' => '300',
                ],
                'days_ago' => 1,
            ],
            [
                'type' => 'STMT_DOMICILE',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Pernyataan Tempat Tinggal Menetap untuk Pendaftaran Siswa Baru (PPDB Jalur Zonasi)',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 1,
            ],
            [
                'type' => 'STMT_POOR',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Pernyataan Keadaan Ekonomi Keluarga untuk Permohonan Bantuan Iuran BPJS Kesehatan (PBI)',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 0,
            ],
            [
                'type' => 'STMT_HEIR',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Pernyataan Kesepakatan Bersama Seluruh Ahli Waris atas Harta Warisan Keluarga',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 0,
            ],
            [
                'type' => 'STMT_COMMITMENT',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Kesanggupan Memelihara dan Tidak Memindahtangankan Bantuan Mesin Pompa Air Pertanian',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 0,
            ],
            [
                'type' => 'POWER_ATT_HEIR',
                'status' => 'IN_PRECHECK',
                'purpose' => 'Kuasa Bersama Ahli Waris untuk Penutupan Rekening Bank Almarhum',
                'specifics' => [
                    'attorney_name' => 'Hendra Wijaya',
                    'classification_code' => '180',
                ],
                'days_ago' => 0,
            ],

            // 6. KELOMPOK DRAFT PERMOHONAN (DRAFT)
            [
                'type' => 'STMT_UNMARRIED',
                'status' => 'DRAFT',
                'purpose' => 'Draft Pengajuan Pernyataan Belum Pernah Menikah untuk Lamaran Pekerjaan Swasta',
                'specifics' => ['classification_code' => '180'],
                'days_ago' => 0,
            ],

            // 7. KELOMPOK PERLU PERBAIKAN BERKAS (REVISION_REQUIRED / REJECTED)
            [
                'type' => 'BUSINESS',
                'status' => 'REVISION_REQUIRED',
                'purpose' => 'Pengajuan Pinjaman Modal Usaha Koperasi Simpan Pinjam Sejahtera',
                'specifics' => [
                    'business_name' => 'Bengkel Sepeda Motor Maju Jaya',
                    'classification_code' => '500',
                ],
                'revision_note' => 'Mohon lampirkan foto fisik tempat usaha dan surat rekomendasi RT/RW setempat sebelum diproses lebih lanjut.',
                'days_ago' => 3,
                'is_citizen_order' => true,
            ],
        ];

        $residentCount = $residents->count();

        foreach ($definitions as $index => $def) {
            $resident = $residents->get($index % $residentCount);
            if (! $resident) {
                continue;
            }

            // Jika permohonan mandiri warga, gunakan akun warga jika tersedia
            $creator = (! empty($def['is_citizen_order']) && $citizenUser)
                ? $citizenUser
                : $operator;

            $this->seedLetter(
                $village,
                $resident,
                $creator,
                $verifier,
                $signer,
                $def['type'],
                $def['status'],
                $def['purpose'],
                $def['specifics'] ?? [],
                $def['revision_note'] ?? null,
                $def['days_ago'] ?? 0
            );
        }
    }

    /**
     * Membuat satu surat lengkap dengan alur kerja, penomoran, dan tanda tangan QR jika selesai.
     */
    private function seedLetter(
        Village $village,
        Resident $resident,
        User $creator,
        User $verifier,
        User $signer,
        string $letterType,
        string $status,
        string $purpose,
        array $specifics = [],
        ?string $revisionNote = null,
        int $daysAgo = 0
    ): ?OutgoingLetter {
        $catalog = PublicServiceCatalog::find($letterType);
        $businessSuffix = ! empty($specifics['business_name']) ? ' ('.$specifics['business_name'].')' : '';
        $subject = ($catalog['name'] ?? 'Surat Pelayanan').$businessSuffix.' - '.$resident->full_name;
        if ($status !== 'NUMBERED') {
            $subject .= ' ['.$status.']';
        }

        // Skip jika sudah ada surat dengan tipe dan keperluan ini di desa bersangkutan
        $existing = OutgoingLetter::query()
            ->where('village_id', $village->id)
            ->where('letter_type', $letterType)
            ->where('resident_id', $resident->id)
            ->where('subject', $subject)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Siapkan payload data surat
        $input = [
            'letter_type' => $letterType,
            'resident_id' => $resident->id,
            'purpose' => $purpose,
            'subject' => $subject,
            ...$specifics,
        ];

        $payload = $letterType === 'SKTM'
            ? app(SktmLetterData::class)->prepare($village->id, $input)
            : app(PopulationLetterData::class)->prepare($village->id, $input);

        $workflowType = match ($letterType) {
            'SKTM' => 'sktm',
            'DOMICILE' => 'domicile',
            'KTP_REQUEST' => 'ktp_request',
            'KK_REQUEST' => 'kk_request',
            'BUSINESS' => 'business',
            'HEIR' => 'heir',
            'MARRIAGE_INTRO' => 'marriage_intro',
            default => 'outgoing',
        };

        $steps = app(LetterWorkflow::class)->definition($village->id, $workflowType);

        $createdAt = now()->subDays($daysAgo)->setHour(8)->setMinute(rand(10, 50));
        $uid = (string) Str::ulid();

        // 1. Buat record surat keluar
        $letter = OutgoingLetter::query()->create([
            'uid' => $uid,
            'village_id' => $village->id,
            'letter_type' => $letterType,
            'resident_id' => $resident->id,
            'sktm_details' => $payload['sktm_details'] ?? null,
            'recipient_name' => $resident->full_name,
            'recipient_institution' => $specifics['recipient_institution'] ?? null,
            'recipient_address' => $resident->current_address,
            'subject' => $subject,
            'body' => $payload['body'],
            'classification_code' => $specifics['classification_code'] ?? '470',
            'security_level' => 'NORMAL',
            'priority' => 'NORMAL',
            'status' => 'DRAFT',
            'created_by' => $creator->id,
            'signer_id' => $signer->id,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // 2. Buat versi awal naskah surat
        OutgoingLetterVersion::query()->create([
            'uid' => (string) Str::ulid(),
            'outgoing_letter_id' => $letter->id,
            'version_number' => 1,
            'stage' => 'DRAFT',
            'disk' => 'local',
            'path' => 'letters/versions/'.$uid.'.html',
            'original_name' => Str::slug($subject).'.html',
            'mime_type' => 'text/html',
            'size_bytes' => strlen($letter->body),
            'checksum' => hash('sha256', $letter->body),
            'created_by' => $creator->id,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        if ($status === 'DRAFT') {
            return $letter;
        }

        // 3. Masukkan ke Alur Surat Desa (Workflow Run)
        $history = [
            ['event' => 'Diajukan', 'actor' => $creator->name, 'at' => $createdAt->toIso8601String()],
        ];

        $run = LetterWorkflowRun::query()->create([
            'village_id' => $village->id,
            'letter_type' => $workflowType,
            'source_id' => $letter->id,
            'steps' => $steps,
            'history' => $history,
            'current_step' => 0,
            'state' => 'VERIFYING',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $letter->update(['status' => 'IN_PRECHECK']);

        if ($status === 'IN_PRECHECK') {
            return $letter;
        }

        // 4. Jika Perlu Perbaikan (Revision Required)
        if ($status === 'REVISION_REQUIRED') {
            $revisedAt = (clone $createdAt)->addHours(2);
            $history[] = ['event' => 'Perbaikan diminta', 'actor' => $verifier->name, 'at' => $revisedAt->toIso8601String(), 'note' => $revisionNote];
            $run->update(['history' => $history, 'updated_at' => $revisedAt]);
            $letter->update([
                'status' => 'REVISION_REQUIRED',
                'revision_requested_by' => $verifier->id,
                'revision_requested_at' => $revisedAt,
                'revision_note' => $revisionNote ?? 'Perlu kelengkapan berkas pendukung.',
                'updated_at' => $revisedAt,
            ]);

            return $letter;
        }

        // 5. Pemeriksaan Awal Disetujui (Maju ke IN_REVIEW atau PENDING_APPROVAL)
        $precheckedAt = (clone $createdAt)->addHours(2);
        $history[] = ['event' => 'Pemeriksaan awal selesai', 'actor' => $verifier->name, 'at' => $precheckedAt->toIso8601String()];
        $nextStep = min(1, count($steps) - 1);
        $nextState = count($steps) > 2 ? 'VERIFYING' : 'SIGNING';

        $run->update([
            'current_step' => $nextStep,
            'state' => $nextState,
            'history' => $history,
            'updated_at' => $precheckedAt,
        ]);

        $intermediateStatus = count($steps) > 2 ? 'IN_REVIEW' : 'PENDING_APPROVAL';
        $letter->update([
            'status' => $intermediateStatus,
            'prechecked_by' => $verifier->id,
            'prechecked_at' => $precheckedAt,
            'updated_at' => $precheckedAt,
        ]);

        if ($status === 'IN_REVIEW') {
            return $letter;
        }

        // 6. Verifikasi Selesai (Maju ke PENDING_APPROVAL)
        $reviewedAt = (clone $createdAt)->addHours(4);
        $history[] = ['event' => 'Verifikasi selesai', 'actor' => $verifier->name, 'at' => $reviewedAt->toIso8601String()];
        $run->update([
            'current_step' => count($steps) - 1,
            'state' => 'SIGNING',
            'history' => $history,
            'updated_at' => $reviewedAt,
        ]);

        $letter->update([
            'status' => 'PENDING_APPROVAL',
            'reviewed_by' => $verifier->id,
            'reviewed_at' => $reviewedAt,
            'updated_at' => $reviewedAt,
        ]);

        if ($status === 'PENDING_APPROVAL') {
            return $letter;
        }

        // 7. Penandatanganan Kepala Desa (SIGNED)
        $signedAt = (clone $createdAt)->addHours(6);
        $history[] = ['event' => 'Ditandatangani', 'actor' => $signer->name, 'at' => $signedAt->toIso8601String()];
        $letter->update([
            'status' => 'SIGNED',
            'approved_by' => $signer->id,
            'approved_at' => $signedAt,
            'signed_by' => $signer->id,
            'signed_at' => $signedAt,
            'updated_at' => $signedAt,
        ]);

        // 8. Penomoran Surat Resmi Otomatis (NUMBERED)
        app(IssueLetterNumber::class)->handle($signer, $letter);
        $letter->refresh();

        // 9. Generate QR Code Verifikasi dan Presentasi Surat Siap Cetak
        app(VillageLetterPresentation::class)->for($letter);

        // 10. Jika Sudah Diserahkan / Didistribusikan (DISTRIBUTED)
        if ($status === 'DISTRIBUTED') {
            $distAt = (clone $createdAt)->addHours(8);
            LetterDistribution::query()->create([
                'uid' => (string) Str::ulid(),
                'outgoing_letter_id' => $letter->id,
                'channel' => 'HAND_DELIVERY',
                'destination' => $resident->current_address ?: 'Loket Pelayanan Desa',
                'notes' => 'Surat telah diserahkan langsung kepada warga pemohon dan dicatat pada buku ekspedisi persuratan desa.',
                'proof_disk' => null,
                'proof_path' => null,
                'distributed_by' => $verifier->id,
                'distributed_at' => $distAt,
                'created_at' => $distAt,
                'updated_at' => $distAt,
            ]);

            $letter->update([
                'status' => 'DISTRIBUTED',
                'updated_at' => $distAt,
            ]);
        }

        return $letter->fresh();
    }
}
