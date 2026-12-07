<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\FamilyDecileRecord;
use App\Models\FamilyResilienceRecord;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Resident;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ResidentIncomeSeeder extends Seeder
{
    /**
     * Jalankan database seeder untuk data pendapatan penduduk,
     * profil sosial ekonomi keluarga (DDK), dan desil kesejahteraan (P3KE).
     */
    public function run(): void
    {
        $adminUser = User::query()->where('username', 'operator_topoyo')->first()
            ?? User::query()->where('username', 'operator_desa')->first()
            ?? User::query()->first();

        $adminId = $adminUser?->id ?? 1;

        $this->command?->info('Menjalankan ResidentIncomeSeeder...');

        // 1. Update data pendapatan dan status pekerjaan seluruh penduduk
        $residentCount = 0;
        Resident::query()->orderBy('id')->chunk(200, function ($residents) use (&$residentCount) {
            foreach ($residents as $resident) {
                [$income, $status] = $this->determineResidentIncomeAndStatus($resident);
                $bpjsStatus = $this->determineBpjsStatus($resident, $income);

                $updateData = [
                    'monthly_income' => $income,
                    'employment_status' => $status,
                ];

                if (empty($resident->bpjs_status)) {
                    $updateData['bpjs_status'] = $bpjsStatus;
                }

                $resident->update($updateData);
                $residentCount++;
            }
        });

        $this->command?->info("Berhasil memperbarui data pendapatan untuk {$residentCount} penduduk.");

        // 2. Buat / update profil DDK (FamilySocioeconomicProfile), Decile (FamilyDecileRecord), dan Ketahanan Keluarga
        $familyCount = 0;
        $categoryCounts = [
            'PRA_SEJAHTERA' => 0,
            'SEJAHTERA_I' => 0,
            'SEJAHTERA_II' => 0,
            'SEJAHTERA_III' => 0,
            'SEJAHTERA_III_PLUS' => 0,
        ];
        $decileCounts = array_fill(1, 10, 0);

        FamilyCard::query()->with('members')->orderBy('id')->chunk(100, function ($cards) use ($adminId, &$familyCount, &$categoryCounts, &$decileCounts) {
            foreach ($cards as $card) {
                $familySize = max(1, $card->members->count());
                $familyIncome = (int) $card->members->sum('monthly_income');

                // Jika seluruh anggota tidak berpendapatan (lansia/keluarga rentan), beri estimasi pendapatan transfer/bantuan
                if ($familyIncome <= 0) {
                    $familyIncome = 600000 + (($card->id % 6) * 100000);
                }

                $expenseMultiplier = 0.75 + (($card->id % 15) * 0.01);
                $familyExpense = (int) round($familyIncome * $expenseMultiplier);

                [$welfareCategory, $decile] = $this->determineWelfareCategoryAndDecile($familyIncome, $familySize, $card->id);
                $categoryCounts[$welfareCategory] = ($categoryCounts[$welfareCategory] ?? 0) + 1;
                $decileCounts[$decile] = ($decileCounts[$decile] ?? 0) + 1;

                $profileData = $this->buildSocioeconomicProfileData($card, $familyIncome, $familyExpense, $welfareCategory, $adminId);
                FamilySocioeconomicProfile::updateOrCreate(
                    ['family_card_id' => $card->id, 'version' => 1],
                    $profileData
                );

                $decileData = $this->buildDecileRecordData($card, $decile, $adminId);
                FamilyDecileRecord::updateOrCreate(
                    ['family_card_id' => $card->id, 'source_period' => '2026'],
                    $decileData
                );

                $resilienceData = $this->buildResilienceRecordData($card, $welfareCategory, $adminId);
                FamilyResilienceRecord::updateOrCreate(
                    ['family_card_id' => $card->id],
                    $resilienceData
                );

                $familyCount++;
            }
        });

        $this->command?->info("Berhasil memperbarui profil DDK dan Desil P3KE untuk {$familyCount} keluarga.");
        $this->command?->info('Distribusi Kategori Kesejahteraan:');
        foreach ($categoryCounts as $cat => $cnt) {
            $this->command?->info(" - {$cat}: {$cnt} KK");
        }
        $this->command?->info('Distribusi Desil P3KE:');
        for ($i = 1; $i <= 10; $i++) {
            $this->command?->info(" - Desil {$i}: {$decileCounts[$i]} KK");
        }
    }

    /**
     * Hitung pendapatan dan status pekerjaan realistis berdasarkan umur, profesi, dan relasi keluarga.
     *
     * @return array{0: int, 1: string}
     */
    private function determineResidentIncomeAndStatus(Resident $resident): array
    {
        $age = $resident->birth_date ? Carbon::parse($resident->birth_date)->age : $this->estimateAgeFromRelationship($resident->family_relationship);
        $occ = (string) $resident->occupation;
        $rel = (string) $resident->family_relationship;
        $salt = abs(crc32($resident->nik ?: (string) $resident->id));

        // Anak di bawah 17 tahun
        if ($age < 17) {
            return [0, $age < 6 ? 'UNEMPLOYED' : 'STUDENT'];
        }

        // Pelajar atau Mahasiswa
        if (str_contains($occ, 'Pelajar') || str_contains($occ, 'Mahasiswa')) {
            return [0, 'STUDENT'];
        }

        // Mengurus Rumah Tangga
        if (str_contains($occ, 'Rumah Tangga')) {
            // ~20% ibu rumah tangga memiliki usaha rumahan / jualan sampingan
            if ($salt % 5 === 0) {
                $income = 500000 + (($salt % 8) * 100000); // Rp 500.000 - Rp 1.200.000
                return [$income, 'EMPLOYED'];
            }
            return [0, 'HOMEMAKER'];
        }

        // Pensiunan
        if (str_contains($occ, 'Pensiun')) {
            $income = 2000000 + (($salt % 15) * 100000); // Rp 2.000.000 - Rp 3.400.000
            return [$income, 'RETIRED'];
        }

        // Belum / Tidak Bekerja
        if (str_contains($occ, 'Tidak Bekerja') || str_contains($occ, 'Belum Bekerja')) {
            if ($age >= 65) {
                return [0, 'RETIRED'];
            }
            return [0, 'UNEMPLOYED'];
        }

        // Pegawai Negeri Sipil / Guru / Tenaga Pendidik
        if (str_contains($occ, 'Pegawai Negeri') || str_contains($occ, 'PNS') || str_contains($occ, 'Guru') || str_contains($occ, 'Pendidik')) {
            $income = 3200000 + (($salt % 25) * 100000); // Rp 3.200.000 - Rp 5.600.000
            return [$income, 'EMPLOYED'];
        }

        // Tenaga Kesehatan (Bidan, Perawat, Dokter)
        if (str_contains($occ, 'Bidan') || str_contains($occ, 'Perawat') || str_contains($occ, 'Kesehatan')) {
            $income = 2800000 + (($salt % 20) * 100000); // Rp 2.800.000 - Rp 4.700.000
            return [$income, 'EMPLOYED'];
        }

        // Karyawan Swasta
        if (str_contains($occ, 'Karyawan Swasta')) {
            $income = 2400000 + (($salt % 20) * 100000); // Rp 2.400.000 - Rp 4.300.000
            return [$income, 'EMPLOYED'];
        }

        // Pedagang / Wiraswasta / UMKM
        if (str_contains($occ, 'Wiraswasta') || str_contains($occ, 'Pedagang') || str_contains($occ, 'UMKM') || str_contains($occ, 'Hasil Bumi')) {
            $income = 1800000 + (($salt % 28) * 100000); // Rp 1.800.000 - Rp 4.500.000
            return [$income, 'EMPLOYED'];
        }

        // Petani Kelapa Sawit / Kakao
        if (str_contains($occ, 'Sawit') || str_contains($occ, 'Kakao')) {
            $income = 1700000 + (($salt % 22) * 100000); // Rp 1.700.000 - Rp 3.800.000
            return [$income, 'EMPLOYED'];
        }

        // Petani / Pekebun / Peternak / Nelayan / Pembudidaya Ikan
        if (str_contains($occ, 'Petani') || str_contains($occ, 'Pekebun') || str_contains($occ, 'Peternak') || str_contains($occ, 'Pembudidaya') || str_contains($occ, 'Nelayan')) {
            $income = 1200000 + (($salt % 14) * 100000); // Rp 1.200.000 - Rp 2.500.000
            return [$income, 'EMPLOYED'];
        }

        // Penjahit / Pengrajin
        if (str_contains($occ, 'Penjahit') || str_contains($occ, 'Pengrajin')) {
            $income = 1100000 + (($salt % 12) * 100000); // Rp 1.100.000 - Rp 2.200.000
            return [$income, 'EMPLOYED'];
        }

        // Buruh / Sopir / Ojek / Pengemudi
        if (str_contains($occ, 'Buruh') || str_contains($occ, 'Sopir') || str_contains($occ, 'Ojek') || str_contains($occ, 'Pengemudi')) {
            $income = 850000 + (($salt % 12) * 100000); // Rp 850.000 - Rp 1.950.000
            return [$income, 'EMPLOYED'];
        }

        // Lansia tanpa profesi khusus
        if ($age >= 65) {
            return [0, 'RETIRED'];
        }

        // Default untuk kepala keluarga & anggota produktif lainnya
        if ($rel === 'HEAD') {
            $income = 1600000 + (($salt % 12) * 100000); // Rp 1.600.000 - Rp 2.700.000
            return [$income, 'EMPLOYED'];
        }

        $income = 1000000 + (($salt % 10) * 100000); // Rp 1.000.000 - Rp 1.900.000
        return [$income, 'EMPLOYED'];
    }

    /**
     * Tentukan status kepesertaan BPJS Kesehatan (PBI / NON_PBI).
     */
    private function determineBpjsStatus(Resident $resident, int $income): string
    {
        if ($income <= 1500000) {
            return 'PBI';
        }

        return 'NON_PBI';
    }

    /**
     * Tentukan kategori kesejahteraan keluarga dan desil P3KE berdasarkan pendapatan total dan per kapita.
     *
     * @return array{0: string, 1: int}
     */
    private function determineWelfareCategoryAndDecile(int $familyIncome, int $familySize, int $cardId): array
    {
        $perCapita = (int) round($familyIncome / $familySize);

        if ($perCapita < 650000 || $familyIncome < 2000000) {
            $decile = ($perCapita < 450000 || $familyIncome < 1400000) ? 1 : 2;
            return ['PRA_SEJAHTERA', $decile];
        }

        if ($perCapita < 1100000 || $familyIncome < 3600000) {
            $decile = ($perCapita < 850000 || $familyIncome < 2800000) ? 3 : 4;
            return ['SEJAHTERA_I', $decile];
        }

        if ($perCapita < 1800000 && $familyIncome < 6500000) {
            $decile = ($perCapita < 1400000 || $familyIncome < 5000000) ? 5 : 6;
            return ['SEJAHTERA_II', $decile];
        }

        if ($perCapita < 2600000 && $familyIncome < 9000000) {
            $decile = ($perCapita < 2100000 || $familyIncome < 7600000) ? 7 : 8;
            return ['SEJAHTERA_III', $decile];
        }

        $decile = ($perCapita < 3500000 || $familyIncome < 11000000) ? 9 : 10;
        return ['SEJAHTERA_III_PLUS', $decile];
    }

    /**
     * Susun data profil sosial ekonomi keluarga (DDK).
     *
     * @return array<string, mixed>
     */
    private function buildSocioeconomicProfileData(FamilyCard $card, int $income, int $expense, string $welfareCategory, int $adminId): array
    {
        $existingUid = FamilySocioeconomicProfile::where('family_card_id', $card->id)->where('version', 1)->value('uid');
        $memberCount = $card->members->count() ?: 1;

        $housingByWelfare = match ($welfareCategory) {
            'PRA_SEJAHTERA' => [
                'house_type' => 'SEMI_PERMANEN',
                'building_area_sqm' => 36.00,
                'land_area_sqm' => 72.00,
                'room_count' => 2,
                'floor_material' => ($card->id % 2 === 0) ? 'SEMEN' : 'TANAH',
                'wall_material' => ($card->id % 2 === 0) ? 'KAYU' : 'BAMBU',
                'roof_material' => 'SENG',
                'drinking_water_source' => 'SUMUR_GALI',
                'sanitation' => 'SHARED',
                'latrine_type' => 'CEMPLUNG',
                'electricity_source' => 'PLN_METER',
                'electricity_power_va' => '450 VA',
                'has_internet' => false,
                'cooking_fuel' => 'KAYU_BAKAR',
                'waste_disposal_type' => 'DIBAKAR',
                'drainage_condition' => 'CUKUP',
                'has_house_asset' => true,
                'has_land_asset' => false,
                'has_vehicle_asset' => false,
                'has_business_asset' => false,
                'business_count' => 0,
                'has_bank_account' => false,
                'has_npwp' => false,
                'asset_notes' => 'Tidak memiliki kendaraan bermotor',
            ],
            'SEJAHTERA_I' => [
                'house_type' => 'SEMI_PERMANEN',
                'building_area_sqm' => 45.00,
                'land_area_sqm' => 90.00,
                'room_count' => 3,
                'floor_material' => 'SEMEN',
                'wall_material' => 'KAYU',
                'roof_material' => 'SENG',
                'drinking_water_source' => 'PROTECTED_WELL',
                'sanitation' => 'PRIVATE',
                'latrine_type' => 'LEHER_ANGSA',
                'electricity_source' => 'PLN_METER',
                'electricity_power_va' => '900 VA',
                'has_internet' => false,
                'cooking_fuel' => 'LPG_3KG',
                'waste_disposal_type' => 'DIBAKAR',
                'drainage_condition' => 'BAIK',
                'has_house_asset' => true,
                'has_land_asset' => false,
                'has_vehicle_asset' => true,
                'has_business_asset' => false,
                'business_count' => 0,
                'has_bank_account' => ($card->id % 2 === 0),
                'has_npwp' => false,
                'asset_notes' => '1 unit sepeda motor roda dua',
            ],
            'SEJAHTERA_II' => [
                'house_type' => 'RUMAH_TAPAK',
                'building_area_sqm' => 60.00,
                'land_area_sqm' => 120.00,
                'room_count' => 4,
                'floor_material' => 'KERAMIK',
                'wall_material' => 'TEMBOK',
                'roof_material' => 'SENG',
                'drinking_water_source' => 'PROTECTED_WELL',
                'sanitation' => 'PRIVATE',
                'latrine_type' => 'LEHER_ANGSA',
                'electricity_source' => 'PLN_METER',
                'electricity_power_va' => '900 VA',
                'has_internet' => ($card->id % 2 === 0),
                'cooking_fuel' => 'LPG_3KG',
                'waste_disposal_type' => 'DIANGKUT',
                'drainage_condition' => 'BAIK',
                'has_house_asset' => true,
                'has_land_asset' => ($card->id % 3 === 0),
                'has_vehicle_asset' => true,
                'has_business_asset' => ($card->id % 4 === 0),
                'business_count' => ($card->id % 4 === 0 ? 1 : 0),
                'has_bank_account' => true,
                'has_npwp' => ($card->id % 2 === 0),
                'asset_notes' => '1-2 unit sepeda motor',
            ],
            'SEJAHTERA_III' => [
                'house_type' => 'RUMAH_TAPAK',
                'building_area_sqm' => 90.00,
                'land_area_sqm' => 180.00,
                'room_count' => 5,
                'floor_material' => 'KERAMIK',
                'wall_material' => 'TEMBOK',
                'roof_material' => 'GENTENG',
                'drinking_water_source' => 'PDAM',
                'sanitation' => 'PRIVATE',
                'latrine_type' => 'LEHER_ANGSA',
                'electricity_source' => 'PLN_METER',
                'electricity_power_va' => '1300 VA',
                'has_internet' => true,
                'cooking_fuel' => 'LPG_3KG',
                'waste_disposal_type' => 'DIANGKUT',
                'drainage_condition' => 'BAIK',
                'has_house_asset' => true,
                'has_land_asset' => true,
                'has_vehicle_asset' => true,
                'has_business_asset' => ($card->id % 3 === 0),
                'business_count' => ($card->id % 3 === 0 ? 1 : 0),
                'has_bank_account' => true,
                'has_npwp' => true,
                'asset_notes' => 'Kendaraan bermotor dan lahan kebun',
            ],
            default => [
                'house_type' => 'RUMAH_TAPAK',
                'building_area_sqm' => 120.00,
                'land_area_sqm' => 250.00,
                'room_count' => 6,
                'floor_material' => 'KERAMIK',
                'wall_material' => 'TEMBOK',
                'roof_material' => 'GENTENG',
                'drinking_water_source' => 'PDAM',
                'sanitation' => 'PRIVATE',
                'latrine_type' => 'LEHER_ANGSA',
                'electricity_source' => 'PLN_METER',
                'electricity_power_va' => '2200 VA',
                'has_internet' => true,
                'cooking_fuel' => 'LPG_12KG',
                'waste_disposal_type' => 'DIANGKUT',
                'drainage_condition' => 'BAIK',
                'has_house_asset' => true,
                'has_land_asset' => true,
                'has_vehicle_asset' => true,
                'has_business_asset' => true,
                'business_count' => 1,
                'has_bank_account' => true,
                'has_npwp' => true,
                'asset_notes' => 'Mobil, sepeda motor, lahan kebun, dan tempat usaha',
            ],
        };

        return [
            'uid' => $existingUid ?? (string) Str::ulid(),
            'assessed_at' => Carbon::now()->subMonths(2)->format('Y-m-d'),
            'valid_until' => Carbon::now()->addMonths(10)->format('Y-m-d'),
            'source' => 'Pendataan Desa & P3KE',
            'enumerator_name' => 'Petugas Pendata DDK',
            'family_size' => $memberCount,
            'monthly_income' => $income,
            'monthly_expense' => $expense,
            'dwelling_status' => 'OWNED',
            'occupant_count' => $memberCount,
            'flood_risk' => 'TIDAK_RAWAN',
            'landslide_risk' => 'TIDAK_RAWAN',
            'welfare_category' => $welfareCategory,
            'social_assistance_notes' => $welfareCategory === 'PRA_SEJAHTERA' ? 'Prioritas bantuan pangan dan jaminan sosial' : '',
            'notes' => 'Profil DDK tervalidasi berbasis pemutakhiran data kependudukan.',
            'created_by' => $adminId,
            ...$housingByWelfare,
        ];
    }

    /**
     * Susun data desil P3KE keluarga.
     *
     * @return array<string, mixed>
     */
    private function buildDecileRecordData(FamilyCard $card, int $decile, int $adminId): array
    {
        $existingUid = FamilyDecileRecord::where('family_card_id', $card->id)->where('source_period', '2026')->value('uid');

        return [
            'uid' => $existingUid ?? (string) Str::ulid(),
            'value_type' => 'DECILE',
            'decile' => $decile,
            'source_type' => 'P3KE',
            'source_name' => 'Kemenko PMK',
            'reference_number' => 'P3KE/2026/TOP/' . str_pad((string) $card->id, 5, '0', STR_PAD_LEFT),
            'source_date' => '2026-01-15',
            'evidence_path' => 'decile/p3ke_verified_2026.pdf',
            'evidence_original_name' => 'SK_P3KE_2026.pdf',
            'evidence_mime' => 'application/pdf',
            'evidence_size' => 204800,
            'evidence_checksum' => hash('sha256', 'p3ke_verified_2026_' . $card->id),
            'notes' => "Pensasaran Percepatan Penghapusan Kemiskinan Ekstrem (P3KE) Desil {$decile}",
            'status' => 'VERIFIED',
            'recorded_by' => $adminId,
            'reviewed_by' => $adminId,
            'reviewed_at' => Carbon::now()->subMonths(1),
        ];
    }

    /**
     * Susun data ketahanan keluarga.
     *
     * @return array<string, mixed>
     */
    private function buildResilienceRecordData(FamilyCard $card, string $welfareCategory, int $adminId): array
    {
        $existingUid = FamilyResilienceRecord::where('family_card_id', $card->id)->value('uid');

        return [
            'uid' => $existingUid ?? (string) Str::ulid(),
            'welfare_category' => $welfareCategory,
            'joins_bkb' => ($card->id % 3 === 0),
            'joins_bkr' => ($card->id % 4 === 0),
            'joins_bkl' => ($card->id % 5 === 0),
            'joins_uppka' => ($card->id % 6 === 0),
            'joins_pik_r' => ($card->id % 7 === 0),
            'economic_resilience_status' => in_array($welfareCategory, ['PRA_SEJAHTERA', 'SEJAHTERA_I'], true) ? 'CUKUP' : 'BAIK',
            'social_resilience_status' => 'BAIK',
            'psychological_resilience_status' => 'BAIK',
            'environmental_resilience_status' => 'BAIK',
            'resilience_notes' => 'Ketahanan keluarga terpantau aktif dalam pembinaan desa.',
            'assessed_at' => Carbon::now()->subMonths(2)->format('Y-m-d'),
            'created_by' => $adminId,
        ];
    }

    /**
     * Estimasi umur berdasarkan hubungan keluarga jika tanggal lahir kosong.
     */
    private function estimateAgeFromRelationship(?string $relationship): int
    {
        return match ($relationship) {
            'HEAD', 'HUSBAND' => 45,
            'WIFE' => 42,
            'CHILD', 'ADOPTED_CHILD' => 15,
            'PARENT', 'PARENT_IN_LAW' => 70,
            'GRANDCHILD' => 6,
            default => 30,
        };
    }
}
