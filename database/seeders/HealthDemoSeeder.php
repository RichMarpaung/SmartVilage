<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\PuskesmasVisit;
use App\Models\Resident;
use App\Models\ResidentDiseaseRecord;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class HealthDemoSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::query()->where('name', 'like', '%Topoyo%')->first()
            ?? Village::query()->first();

        if (! $village) {
            return;
        }

        $operator = User::query()->where('scope_type', 'village')->where('scope_id', $village->id)->first()
            ?? User::query()->first();

        if (! $operator) {
            return;
        }

        $puskesmas = Institution::query()->firstOrCreate(
            ['code' => 'PKM-TOPOYO'],
            ['name' => 'Puskesmas Topoyo', 'type' => 'HEALTH_FACILITY', 'is_active' => true],
        );

        $residents = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->orderBy('id')
            ->limit(6)
            ->get();

        if ($residents->count() < 3) {
            return;
        }

        $diseaseSamples = [
            [
                'resident' => $residents[0],
                'disease_category' => 'CHRONIC',
                'disease_name' => 'Hipertensi (Tekanan Darah Tinggi)',
                'icd_code' => 'I10',
                'severity' => 'MODERATE',
                'status' => 'UNDER_TREATMENT',
                'diagnosed_at' => now()->subDays(25)->toDateString(),
                'is_contagious' => false,
                'is_outbreak_alert' => false,
                'symptoms' => 'Pusing berulang dan tekanan darah 150/95 mmHg.',
                'treatment_notes' => 'Kontrol rutin bulanan dan obat Amlodipine di Puskesmas Topoyo.',
            ],
            [
                'resident' => $residents[1],
                'disease_category' => 'INFECTIOUS',
                'disease_name' => 'ISPA (Infeksi Saluran Pernapasan Akut)',
                'icd_code' => 'J06',
                'severity' => 'MILD',
                'status' => 'ACTIVE',
                'diagnosed_at' => now()->subDays(4)->toDateString(),
                'is_contagious' => true,
                'is_outbreak_alert' => false,
                'symptoms' => 'Batuk, pilek, dan demam ringan 37.8°C.',
                'treatment_notes' => 'Diberikan obat rawat jalan dan anjuran istirahat.',
            ],
            [
                'resident' => $residents[2],
                'disease_category' => 'OUTBREAK',
                'disease_name' => 'Demam Berdarah Dengue (DBD)',
                'icd_code' => 'A91',
                'severity' => 'SEVERE',
                'status' => 'REFERRED',
                'diagnosed_at' => now()->subDays(2)->toDateString(),
                'is_contagious' => true,
                'is_outbreak_alert' => true,
                'symptoms' => 'Demam tinggi mendadak 3 hari, nyeri sendi, bintik merah.',
                'treatment_notes' => 'Dirujuk ke RSUD Mamuju Tengah dan dilakukan fogging sekitar rumah.',
            ],
        ];

        foreach ($diseaseSamples as $sample) {
            $resident = $sample['resident'];
            ResidentDiseaseRecord::query()->firstOrCreate(
                [
                    'resident_id' => $resident->id,
                    'disease_name' => $sample['disease_name'],
                ],
                [
                    'village_id' => $village->id,
                    'institution_id' => $puskesmas->id,
                    'facility_source' => 'REFERENCE',
                    'disease_category' => $sample['disease_category'],
                    'icd_code' => $sample['icd_code'],
                    'severity' => $sample['severity'],
                    'status' => $sample['status'],
                    'diagnosed_at' => $sample['diagnosed_at'],
                    'is_contagious' => $sample['is_contagious'],
                    'is_outbreak_alert' => $sample['is_outbreak_alert'],
                    'symptoms' => $sample['symptoms'],
                    'treatment_notes' => $sample['treatment_notes'],
                    'sync_to_resident' => true,
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }

        $visitSamples = [
            [
                'resident' => $residents[0],
                'visit_date' => now()->subDays(6)->toDateString(),
                'service_unit' => 'POSBINDU_LANSIA',
                'funding_type' => 'BPJS_PBI',
                'complaint' => 'Kontrol rutin tekanan darah tinggi dan pengambilan obat bulanan.',
                'diagnosis' => 'Hipertensi Terkontrol',
                'treatment' => 'Amlodipine 5mg 1x1 dan edukasi diet rendah garam.',
                'blood_pressure' => '135/85',
                'body_temperature_c' => 36.6,
                'referral_status' => 'FOLLOW_UP',
                'follow_up_date' => now()->addDays(24)->toDateString(),
                'officer_name' => 'dr. Nurul Hidayah',
            ],
            [
                'resident' => $residents[2],
                'visit_date' => now()->subDays(2)->toDateString(),
                'service_unit' => 'UGD',
                'funding_type' => 'BPJS_PBI',
                'complaint' => 'Demam tinggi mendadak, mual, dan trombosit menurun.',
                'diagnosis' => 'Suspek DBD Grade II',
                'treatment' => 'Infus RL dan rujukan segera ke RSUD.',
                'blood_pressure' => '100/70',
                'body_temperature_c' => 39.2,
                'referral_status' => 'REFERRED_HOSPITAL',
                'referral_target' => 'RSUD Mamuju Tengah',
                'officer_name' => 'dr. Rahmatullah',
            ],
        ];

        foreach ($visitSamples as $sample) {
            $resident = $sample['resident'];
            PuskesmasVisit::query()->firstOrCreate(
                [
                    'resident_id' => $resident->id,
                    'visit_date' => $sample['visit_date'],
                    'service_unit' => $sample['service_unit'],
                ],
                [
                    'village_id' => $village->id,
                    'institution_id' => $puskesmas->id,
                    'facility_source' => 'REFERENCE',
                    'funding_type' => $sample['funding_type'],
                    'complaint' => $sample['complaint'],
                    'diagnosis' => $sample['diagnosis'],
                    'treatment' => $sample['treatment'],
                    'blood_pressure' => $sample['blood_pressure'],
                    'body_temperature_c' => $sample['body_temperature_c'],
                    'referral_status' => $sample['referral_status'],
                    'referral_target' => $sample['referral_target'] ?? null,
                    'follow_up_date' => $sample['follow_up_date'] ?? null,
                    'officer_name' => $sample['officer_name'],
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }
    }
}
