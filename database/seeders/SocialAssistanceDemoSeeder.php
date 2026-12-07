<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Resident;
use App\Models\SocialAssistanceApplication;
use App\Models\SocialAssistanceApplicationEvent;
use App\Models\SocialAssistanceDistribution;
use App\Models\SocialAssistanceProgram;
use App\Models\User;
use App\Models\Village;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SocialAssistanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedTopoyo();
            $this->seedJampu();
        });
    }

    /**
     * Seed program bansos dan data penerima untuk Desa Topoyo (termasuk warga_topoyo).
     */
    private function seedTopoyo(): void
    {
        $village = Village::query()->where('code', '76.06.04.2002')->first()
            ?? Village::query()->where('name', 'like', '%Topoyo%')->first();

        if (! $village) {
            return;
        }

        // Dapatkan user aktor di Desa Topoyo
        $operator = User::query()->where('username', 'operator_topoyo')->first()
            ?? User::query()->where('username', 'operator_desa')->first()
            ?? User::query()->first();

        $kasikesra = User::query()->where('username', 'kasikesra_topoyo')->first()
            ?? User::query()->where('username', 'sekdes_topoyo')->first()
            ?? $operator;

        $kades = User::query()->where('username', 'kades_topoyo')->first()
            ?? User::query()->where('username', 'kepala_desa')->first()
            ?? $operator;

        if (! $operator) {
            return;
        }

        // Cari warga_topoyo (Ardiansyah Topoyo)
        $wargaUser = User::query()->where('username', 'warga_topoyo')->first();
        $wargaResident = $wargaUser?->resident
            ?? Resident::query()->where('nik', '7606041205840001')->first()
            ?? Resident::query()->where('village_id', $village->id)->first();

        $wargaFamily = $wargaResident?->familyCard
            ?? FamilyCard::query()->where('village_id', $village->id)->first();

        // 1. Program BLT Dana Desa (BLT-DD) 2026
        $bltProgram = SocialAssistanceProgram::query()->updateOrCreate(
            ['village_id' => $village->id, 'code' => 'BLT-DD-TPY-2026'],
            [
                'name' => 'Bantuan Langsung Tunai Dana Desa (BLT-DD)',
                'category' => 'BLT_DD',
                'source_level' => 'VILLAGE',
                'source_name' => 'APBDes Desa Topoyo (Dana Desa)',
                'benefit_type' => 'CASH',
                'distribution_unit' => 'Bulan',
                'default_benefit_value' => 300000,
                'recipient_quota' => 45,
                'period_label' => 'Tahun Anggaran 2026',
                'starts_at' => Carbon::parse('2026-01-01'),
                'ends_at' => Carbon::parse('2026-12-31'),
                'application_opens_at' => Carbon::parse('2026-01-01'),
                'application_closes_at' => Carbon::parse('2026-12-31'),
                'eligibility_notes' => 'Keluarga penerima manfaat (KPM) berstatus desil 1-3 DTKS/DDK dan tidak menerima bantuan ganda.',
                'requires_musdes' => true,
                'required_special_category' => 'POVERTY',
                'status' => 'OPEN',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]
        );

        // 2. Program Keluarga Harapan (PKH) 2026
        $pkhProgram = SocialAssistanceProgram::query()->updateOrCreate(
            ['village_id' => $village->id, 'code' => 'PKH-TPY-2026'],
            [
                'name' => 'Program Keluarga Harapan (PKH)',
                'category' => 'PKH',
                'source_level' => 'CENTRAL',
                'source_name' => 'Kementerian Sosial Republik Indonesia',
                'benefit_type' => 'CASH',
                'distribution_unit' => 'Tahap (Triwulan)',
                'default_benefit_value' => 750000,
                'recipient_quota' => 60,
                'period_label' => 'Tahun 2026',
                'starts_at' => Carbon::parse('2026-01-01'),
                'ends_at' => Carbon::parse('2026-12-31'),
                'application_opens_at' => Carbon::parse('2026-01-01'),
                'application_closes_at' => Carbon::parse('2026-12-31'),
                'eligibility_notes' => 'Keluarga sangat miskin dengan komponen ibu hamil, balita, anak sekolah, disabilitas berat, atau lansia.',
                'requires_musdes' => false,
                'required_special_category' => 'POVERTY',
                'status' => 'OPEN',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]
        );

        // 3. Bantuan Pangan Non-Tunai (BPNT / Sembako) 2026
        $bpntProgram = SocialAssistanceProgram::query()->updateOrCreate(
            ['village_id' => $village->id, 'code' => 'BPNT-TPY-2026'],
            [
                'name' => 'Bantuan Pangan Non-Tunai (BPNT / Sembako)',
                'category' => 'FOOD',
                'source_level' => 'CENTRAL',
                'source_name' => 'Kementerian Sosial Republik Indonesia',
                'benefit_type' => 'CASH',
                'distribution_unit' => 'Bulan',
                'default_benefit_value' => 200000,
                'recipient_quota' => 80,
                'period_label' => 'Tahun 2026',
                'starts_at' => Carbon::parse('2026-01-01'),
                'ends_at' => Carbon::parse('2026-12-31'),
                'application_opens_at' => Carbon::parse('2026-01-01'),
                'application_closes_at' => Carbon::parse('2026-12-31'),
                'eligibility_notes' => 'Penyaluran dana bantuan pangan sembako melalui rekening KKS / PT Pos Indonesia.',
                'requires_musdes' => false,
                'required_special_category' => 'POVERTY',
                'status' => 'OPEN',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]
        );

        // 4. Cadangan Pangan Pemerintah (Beras 10 Kg)
        $berasProgram = SocialAssistanceProgram::query()->updateOrCreate(
            ['village_id' => $village->id, 'code' => 'CPP-BERAS-TPY-2026'],
            [
                'name' => 'Bantuan Pangan Beras CPP (10 Kg)',
                'category' => 'FOOD',
                'source_level' => 'CENTRAL',
                'source_name' => 'Badan Pangan Nasional & Perum BULOG',
                'benefit_type' => 'GOODS',
                'distribution_unit' => 'Paket 10 Kg',
                'default_benefit_value' => 150000,
                'recipient_quota' => 120,
                'period_label' => 'Tahun 2026',
                'starts_at' => Carbon::parse('2026-01-01'),
                'ends_at' => Carbon::parse('2026-12-31'),
                'application_opens_at' => Carbon::parse('2026-01-01'),
                'application_closes_at' => Carbon::parse('2026-12-31'),
                'eligibility_notes' => 'Bantuan pangan beras medium 10 kg alokasi keluarga berpenghasilan rendah penerima P3KE.',
                'requires_musdes' => false,
                'required_special_category' => null,
                'status' => 'OPEN',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]
        );

        // Jika data warga Topoyo ada, buatkan data kepesertaan bansos lengkap
        if ($wargaResident && $wargaFamily) {
            // A. Permohonan BLT-DD untuk warga_topoyo (Status: PARTIALLY_DISTRIBUTED, 3x cair @ 300.000)
            $bltApp = $this->createOrUpdateApplication(
                program: $bltProgram,
                familyCard: $wargaFamily,
                resident: $wargaResident,
                requestedValue: 3600000,
                approvedValue: 3600000,
                status: 'PARTIALLY_DISTRIBUTED',
                operator: $operator,
                verifier: $kasikesra,
                decider: $kades,
                decisionRef: 'SK-KADES/04/TPY/I/2026',
                decisionNotes: 'Ditetapkan sebagai KPM BLT-DD Tahun 2026 melalui Musdes Khusus.'
            );

            // Penyaluran BLT-DD Bulan 1 (Januari 2026)
            $this->createOrUpdateDistribution(
                application: $bltApp,
                sequenceNumber: 1,
                scheduledFor: '2026-01-20',
                distributedAt: '2026-01-20',
                value: 300000,
                method: 'CASH',
                location: 'Balai Desa Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'KW-BLT/TPY/2026/01/018',
                notes: 'Penyaluran BLT-DD alokasi Januari 2026 tunai di Balai Desa Topoyo.',
                distributor: $kasikesra
            );

            // Penyaluran BLT-DD Bulan 2 (Februari 2026)
            $this->createOrUpdateDistribution(
                application: $bltApp,
                sequenceNumber: 2,
                scheduledFor: '2026-02-20',
                distributedAt: '2026-02-20',
                value: 300000,
                method: 'CASH',
                location: 'Balai Desa Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'KW-BLT/TPY/2026/02/018',
                notes: 'Penyaluran BLT-DD alokasi Februari 2026 tunai di Balai Desa Topoyo.',
                distributor: $kasikesra
            );

            // Penyaluran BLT-DD Bulan 3 (Maret 2026)
            $this->createOrUpdateDistribution(
                application: $bltApp,
                sequenceNumber: 3,
                scheduledFor: '2026-03-20',
                distributedAt: '2026-03-20',
                value: 300000,
                method: 'CASH',
                location: 'Balai Desa Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'KW-BLT/TPY/2026/03/018',
                notes: 'Penyaluran BLT-DD alokasi Maret 2026 tunai di Balai Desa Topoyo.',
                distributor: $kasikesra
            );

            // B. Permohonan PKH untuk warga_topoyo (Status: PARTIALLY_DISTRIBUTED, 1x cair @ 750.000)
            $pkhApp = $this->createOrUpdateApplication(
                program: $pkhProgram,
                familyCard: $wargaFamily,
                resident: $wargaResident,
                requestedValue: 3000000,
                approvedValue: 3000000,
                status: 'PARTIALLY_DISTRIBUTED',
                operator: $operator,
                verifier: $kasikesra,
                decider: $kades,
                decisionRef: 'KEMENSOS/PKH/TPY/2026/I',
                decisionNotes: 'Penerima PKH Kategori Komponen Pendidikan Anak Sekolah dan Lansia.'
            );

            $this->createOrUpdateDistribution(
                application: $pkhApp,
                sequenceNumber: 1,
                scheduledFor: '2026-02-15',
                distributedAt: '2026-02-15',
                value: 750000,
                method: 'TRANSFER',
                location: 'Bank Himbara / BRI Unit Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'TRF-PKH/2026/T1/0045',
                notes: 'Penyaluran PKH Tahap 1 Tahun 2026 melalui rekening Kartu Keluarga Sejahtera (KKS).',
                distributor: $kasikesra
            );

            // C. Permohonan BPNT untuk warga_topoyo (Status: PARTIALLY_DISTRIBUTED, 1x cair @ 600.000 Triwulan 1)
            $bpntApp = $this->createOrUpdateApplication(
                program: $bpntProgram,
                familyCard: $wargaFamily,
                resident: $wargaResident,
                requestedValue: 2400000,
                approvedValue: 2400000,
                status: 'PARTIALLY_DISTRIBUTED',
                operator: $operator,
                verifier: $kasikesra,
                decider: $kades,
                decisionRef: 'KEMENSOS/BPNT/TPY/2026',
                decisionNotes: 'Penerima BPNT Sembako alokasi reguler.'
            );

            $this->createOrUpdateDistribution(
                application: $bpntApp,
                sequenceNumber: 1,
                scheduledFor: '2026-03-10',
                distributedAt: '2026-03-10',
                value: 600000,
                method: 'TRANSFER',
                location: 'Agen BRILink Desa Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'BPNT-SEMBAKO/2026/TW1/021',
                notes: 'Penyaluran bantuan sembako Triwulan 1 (Januari - Maret 2026) Rp 600.000.',
                distributor: $kasikesra
            );

            // D. Bantuan Beras CPP 10 Kg (Status: DISTRIBUTED, 1x cair @ 150.000)
            $berasApp = $this->createOrUpdateApplication(
                program: $berasProgram,
                familyCard: $wargaFamily,
                resident: $wargaResident,
                requestedValue: 150000,
                approvedValue: 150000,
                status: 'DISTRIBUTED',
                operator: $operator,
                verifier: $kasikesra,
                decider: $kades,
                decisionRef: 'BAPANAS/CPP/TPY/2026/01',
                decisionNotes: 'Penerima Bantuan Pangan Beras Cadangan Pemerintah 10 Kg.'
            );

            $this->createOrUpdateDistribution(
                application: $berasApp,
                sequenceNumber: 1,
                scheduledFor: '2026-03-15',
                distributedAt: '2026-03-15',
                value: 150000,
                method: 'GOODS_PICKUP',
                location: 'Kantor Desa Topoyo',
                receiver: $wargaResident,
                receiptNumber: 'BA-CPP/TPY/2026/03/089',
                notes: 'Penyerahan 1 karung beras medium 10 kg program CPP Badan Pangan Nasional.',
                distributor: $kasikesra
            );
        }

        // Tambahkan juga beberapa KPM keluarga lain di Topoyo untuk kelengkapan data operator
        $otherFamilies = FamilyCard::query()
            ->where('village_id', $village->id)
            ->when($wargaFamily, fn ($q) => $q->where('id', '!=', $wargaFamily->id))
            ->with('head')
            ->take(3)
            ->get();

        foreach ($otherFamilies as $index => $otherFamily) {
            $head = $otherFamily->head ?? Resident::query()->where('family_card_id', $otherFamily->id)->first();
            if (! $head) {
                continue;
            }

            $app = $this->createOrUpdateApplication(
                program: $bltProgram,
                familyCard: $otherFamily,
                resident: $head,
                requestedValue: 3600000,
                approvedValue: 3600000,
                status: $index === 0 ? 'PARTIALLY_DISTRIBUTED' : 'APPROVED',
                operator: $operator,
                verifier: $kasikesra,
                decider: $kades,
                decisionRef: 'SK-KADES/04/TPY/I/2026',
                decisionNotes: 'KPM BLT-DD Desa Topoyo 2026.'
            );

            if ($index === 0) {
                $this->createOrUpdateDistribution(
                    application: $app,
                    sequenceNumber: 1,
                    scheduledFor: '2026-01-20',
                    distributedAt: '2026-01-20',
                    value: 300000,
                    method: 'CASH',
                    location: 'Balai Desa Topoyo',
                    receiver: $head,
                    receiptNumber: 'KW-BLT/TPY/2026/01/'.str_pad((string) ($index + 20), 3, '0', STR_PAD_LEFT),
                    notes: 'Penyaluran BLT-DD tunai tahap 1.',
                    distributor: $kasikesra
                );
            }
        }
    }

    /**
     * Seed program bansos dan penerima untuk Desa Jampu (akun generic 'masyarakat').
     */
    private function seedJampu(): void
    {
        $village = Village::query()->where('code', '73.12.02.2005')->first()
            ?? Village::query()->where('name', 'like', '%Jampu%')->first();

        if (! $village) {
            return;
        }

        $operator = User::query()->where('username', 'operator_desa')->first()
            ?? User::query()->first();

        $sekdes = User::query()->where('username', 'sekretaris_desa')->first()
            ?? $operator;

        $kades = User::query()->where('username', 'kepala_desa')->first()
            ?? $operator;

        $citizenUser = User::query()->where('username', 'masyarakat')->first();
        $citizenResident = $citizenUser?->resident
            ?? Resident::query()->where('nik', '7312020101900001')->first()
            ?? Resident::query()->where('village_id', $village->id)->first();

        $citizenFamily = $citizenResident?->familyCard
            ?? FamilyCard::query()->where('village_id', $village->id)->first();

        if (! $operator || ! $citizenResident || ! $citizenFamily) {
            return;
        }

        $bltProgram = SocialAssistanceProgram::query()->updateOrCreate(
            ['village_id' => $village->id, 'code' => 'BLT-DD-JMP-2026'],
            [
                'name' => 'Bantuan Langsung Tunai Dana Desa (BLT-DD) Desa Jampu',
                'category' => 'BLT_DD',
                'source_level' => 'VILLAGE',
                'source_name' => 'APBDes Desa Jampu',
                'benefit_type' => 'CASH',
                'distribution_unit' => 'Bulan',
                'default_benefit_value' => 300000,
                'recipient_quota' => 30,
                'period_label' => 'Tahun 2026',
                'starts_at' => Carbon::parse('2026-01-01'),
                'ends_at' => Carbon::parse('2026-12-31'),
                'application_opens_at' => Carbon::parse('2026-01-01'),
                'application_closes_at' => Carbon::parse('2026-12-31'),
                'eligibility_notes' => 'Keluarga miskin ekstrem hasil Musdes Khusus.',
                'requires_musdes' => true,
                'required_special_category' => 'POVERTY',
                'status' => 'OPEN',
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]
        );

        $app = $this->createOrUpdateApplication(
            program: $bltProgram,
            familyCard: $citizenFamily,
            resident: $citizenResident,
            requestedValue: 3600000,
            approvedValue: 3600000,
            status: 'PARTIALLY_DISTRIBUTED',
            operator: $operator,
            verifier: $sekdes,
            decider: $kades,
            decisionRef: 'SK-KADES/02/JMP/2026',
            decisionNotes: 'Ditetapkan sebagai penerima BLT-DD Desa Jampu 2026.'
        );

        $this->createOrUpdateDistribution(
            application: $app,
            sequenceNumber: 1,
            scheduledFor: '2026-01-25',
            distributedAt: '2026-01-25',
            value: 300000,
            method: 'CASH',
            location: 'Kantor Desa Jampu',
            receiver: $citizenResident,
            receiptNumber: 'KW-BLT/JMP/2026/01/001',
            notes: 'Penyaluran tunai alokasi Januari 2026.',
            distributor: $operator
        );
    }

    private function createOrUpdateApplication(
        SocialAssistanceProgram $program,
        FamilyCard $familyCard,
        Resident $resident,
        float $requestedValue,
        float $approvedValue,
        string $status,
        User $operator,
        User $verifier,
        User $decider,
        string $decisionRef,
        string $decisionNotes
    ): SocialAssistanceApplication {
        $recipientKey = 'FAMILY:'.$familyCard->id;

        $application = SocialAssistanceApplication::query()->where([
            'social_assistance_program_id' => $program->id,
            'active_recipient_key' => $recipientKey,
        ])->first();

        $snapshot = [
            'nik' => $resident->nik,
            'full_name' => $resident->full_name,
            'family_card_number' => $familyCard->number,
            'address' => $resident->current_address ?? $familyCard->address,
            'phone' => $resident->phone_number,
        ];

        if (! $application) {
            $application = SocialAssistanceApplication::query()->create([
                'social_assistance_program_id' => $program->id,
                'family_card_id' => $familyCard->id,
                'recipient_type' => 'FAMILY',
                'resident_id' => $resident->id,
                'recipient_key' => $recipientKey,
                'active_recipient_key' => $recipientKey,
                'source' => 'VILLAGE_DATA',
                'requested_value' => $requestedValue,
                'approved_value' => $approvedValue,
                'status' => $status,
                'submitted_by' => $operator->id,
                'submitted_at' => Carbon::parse('2026-01-10 09:00:00'),
                'verified_by' => $verifier->id,
                'verified_at' => Carbon::parse('2026-01-12 14:00:00'),
                'verification_notes' => 'Data keluarga dan profil kelayakan telah diverifikasi cocok dengan data kependudukan.',
                'decided_by' => $decider->id,
                'decided_at' => Carbon::parse('2026-01-15 10:00:00'),
                'decision_notes' => $decisionNotes,
                'decision_method' => 'DECREE',
                'decision_reference' => $decisionRef,
                'decision_date' => Carbon::parse('2026-01-15'),
                'identity_snapshot' => $snapshot,
                'created_by' => $operator->id,
                'updated_by' => $operator->id,
            ]);

            // Catat riwayat events permohonan
            $this->recordApplicationEvent($application, null, 'DRAFT', 'SUBMIT', 'Pengajuan data calon penerima bantuan', $operator, '2026-01-10 09:00:00');
            $this->recordApplicationEvent($application, 'DRAFT', 'VERIFIED', 'VERIFY', 'Pemeriksaan berkas dan data kependudukan', $verifier, '2026-01-12 14:00:00');
            $this->recordApplicationEvent($application, 'VERIFIED', 'APPROVED', 'APPROVE', 'Penetapan Surat Keputusan KPM Bantuan Sosial', $decider, '2026-01-15 10:00:00');
        } else {
            $application->update([
                'requested_value' => $requestedValue,
                'approved_value' => $approvedValue,
                'status' => $status,
                'decision_reference' => $decisionRef,
                'decision_notes' => $decisionNotes,
                'identity_snapshot' => $snapshot,
            ]);
        }

        return $application;
    }

    private function createOrUpdateDistribution(
        SocialAssistanceApplication $application,
        int $sequenceNumber,
        string $scheduledFor,
        string $distributedAt,
        float $value,
        string $method,
        string $location,
        Resident $receiver,
        string $receiptNumber,
        string $notes,
        User $distributor
    ): SocialAssistanceDistribution {
        return SocialAssistanceDistribution::query()->updateOrCreate(
            [
                'social_assistance_application_id' => $application->id,
                'sequence_number' => $sequenceNumber,
            ],
            [
                'scheduled_for' => Carbon::parse($scheduledFor),
                'distributed_at' => Carbon::parse($distributedAt),
                'value' => $value,
                'method' => $method,
                'location' => $location,
                'received_by_resident_id' => $receiver->id,
                'receipt_number' => $receiptNumber,
                'evidence_disk' => 'local',
                'evidence_path' => 'distributions/'.Str::slug($receiptNumber).'.pdf',
                'evidence_original_name' => $receiptNumber.'.pdf',
                'evidence_mime' => 'application/pdf',
                'evidence_size' => 102400,
                'evidence_checksum' => hash('sha256', $receiptNumber),
                'notes' => $notes,
                'distributed_by' => $distributor->id,
            ]
        );
    }

    private function recordApplicationEvent(
        SocialAssistanceApplication $application,
        ?string $fromStatus,
        string $toStatus,
        string $action,
        string $notes,
        User $actor,
        string $occurredAt
    ): void {
        SocialAssistanceApplicationEvent::query()->create([
            'social_assistance_application_id' => $application->id,
            'actor_id' => $actor->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'notes' => $notes,
            'metadata' => ['seeder' => true],
            'occurred_at' => Carbon::parse($occurredAt),
        ]);
    }
}
