<?php

namespace Database\Seeders;

use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\Institution;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class HealthFacilityDemoSeeder extends Seeder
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

        $hamlet = Hamlet::query()->where('village_id', $village->id)->first();
        $puskesmasInst = Institution::query()->where('code', 'PKM-TOPOYO')->first();

        $baseLat = (float) ($village->latitude ?: -2.0558000);
        $baseLng = (float) ($village->longitude ?: 119.2941000);

        $samples = [
            [
                'name' => 'Puskesmas Topoyo',
                'facility_type' => 'PUSKESMAS',
                'institution_id' => $puskesmasInst?->id,
                'address' => 'Jl. Poros Topoyo, Desa '.$village->name,
                'phone' => '0812-4200-1119',
                'operating_hours' => '24 Jam (UGD & Rawat Inap)',
                'has_igd' => true,
                'bpjs_partner' => true,
                'ambulance_count' => 2,
                'bed_count' => 14,
                'doctor_count' => 3,
                'midwife_count' => 6,
                'nurse_count' => 9,
                'has_inpatient' => true,
                'has_maternity' => true,
                'has_lab' => true,
                'has_pharmacy' => true,
                'available_services' => ['POLI_UMUM', 'POLI_GIGI', 'KIA_KB', 'IMUNISASI', 'GIZI_STUNTING', 'USG', 'EKG', 'OKSIGEN', 'VAKSINASI', 'HOME_VISIT'],
                'latitude' => number_format($baseLat + 0.0012, 7, '.', ''),
                'longitude' => number_format($baseLng + 0.0015, 7, '.', ''),
                'notes' => 'Puskesmas induk kecamatan dengan layanan UGD, rawat inap, persalinan PONED, KIA/KB, gizi stunting, laboratorium, apotek, dan 2 unit ambulans.',
            ],
            [
                'name' => 'Pustu '.$village->name,
                'facility_type' => 'PUSTU',
                'institution_id' => null,
                'address' => 'Dusun '.($hamlet?->name ?? 'Utama').', Desa '.$village->name,
                'phone' => '0813-4200-2211',
                'operating_hours' => 'Senin–Sabtu 08:00–14:00',
                'has_igd' => false,
                'bpjs_partner' => true,
                'ambulance_count' => 0,
                'bed_count' => 2,
                'doctor_count' => 0,
                'midwife_count' => 1,
                'nurse_count' => 2,
                'has_inpatient' => false,
                'has_maternity' => false,
                'has_lab' => false,
                'has_pharmacy' => true,
                'available_services' => ['POLI_UMUM', 'KIA_KB', 'IMUNISASI', 'GIZI_STUNTING'],
                'latitude' => number_format($baseLat - 0.0021, 7, '.', ''),
                'longitude' => number_format($baseLng + 0.0028, 7, '.', ''),
                'notes' => 'Pelayanan kesehatan dasar tingkat dusun dan pos imunisasi.',
            ],
            [
                'name' => 'Poskesdes '.$village->name,
                'facility_type' => 'POSKESDES',
                'institution_id' => null,
                'address' => 'Kompleks Balai Desa '.$village->name,
                'phone' => '0821-4200-3300',
                'operating_hours' => 'Senin–Jumat 08:00–13:00',
                'has_igd' => false,
                'bpjs_partner' => true,
                'ambulance_count' => 0,
                'bed_count' => 1,
                'doctor_count' => 0,
                'midwife_count' => 1,
                'nurse_count' => 1,
                'has_inpatient' => false,
                'has_maternity' => true,
                'has_lab' => false,
                'has_pharmacy' => false,
                'available_services' => ['KIA_KB', 'IMUNISASI', 'GIZI_STUNTING', 'HOME_VISIT'],
                'latitude' => number_format($baseLat + 0.0004, 7, '.', ''),
                'longitude' => number_format($baseLng - 0.0019, 7, '.', ''),
                'notes' => 'Pos Kesehatan Desa didampingi Bidan Desa dan Kader Posyandu.',
            ],
        ];

        foreach ($samples as $item) {
            HealthFacility::query()->updateOrCreate(
                ['village_id' => $village->id, 'name' => $item['name']],
                [
                    ...$item,
                    'village_id' => $village->id,
                    'hamlet_id' => $hamlet?->id,
                    'is_active' => true,
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }
    }
}
