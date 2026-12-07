<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\OutOfSchoolChild;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OutOfSchoolChildrenDemoSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::query()->where('code', '73.12.02.2005')->first();
        if (! $village) {
            return;
        }

        $hamlets = Hamlet::query()->where('village_id', $village->id)->orderBy('id')->get();
        if ($hamlets->isEmpty()) {
            return;
        }

        $operatorId = User::query()->where('username', 'operator_desa')->value('id');
        $familyCard = FamilyCard::query()->where('village_id', $village->id)->first();

        $children = [
            [
                'nik' => '7312020101210011',
                'full_name' => 'Aisyah Putri Jampu',
                'gender' => 'FEMALE',
                'age' => 5,
                'education' => 'NONE',
                'father_name' => 'Penduduk Contoh Jampu',
                'mother_name' => 'Siti Aminah',
                'hamlet_index' => 0,
                'ats' => null,
            ],
            [
                'nik' => '7312020101180012',
                'full_name' => 'Muh. Rizky Pratama',
                'gender' => 'MALE',
                'age' => 8,
                'education' => 'NONE',
                'father_name' => 'Syamsuddin',
                'mother_name' => 'Hasnah',
                'hamlet_index' => 0,
                'ats' => [
                    'category' => 'NEVER_SCHOOLED',
                    'education_level' => 'SD',
                    'last_grade' => 'Belum Pernah Masuk Sekolah',
                    'last_school_name' => null,
                    'dropout_year' => null,
                    'reason' => 'FAMILY_ISSUE',
                    'reason_notes' => 'Usia masuk SD 6 tahun, namun hingga usia 8 tahun belum pernah didaftarkan ke SD.',
                    'follow_up_status' => 'HOME_VISIT',
                    'follow_up_plan' => 'RETURN_FORMAL',
                    'target_institution_name' => 'SD Negeri 12 Jampu',
                    'follow_up_notes' => 'Kunjungan rumah bersama Kepala Dusun untuk pendaftaran tahun ajaran berjalan.',
                ],
            ],
            [
                'nik' => '7312020101150013',
                'full_name' => 'Rahmat Hidayat',
                'gender' => 'MALE',
                'age' => 11,
                'education' => 'NONE',
                'father_name' => 'Baharuddin',
                'mother_name' => 'Nurlina',
                'hamlet_index' => 1,
                'ats' => [
                    'category' => 'DROPPED_OUT',
                    'education_level' => 'SD',
                    'last_grade' => 'Kelas 4 SD (Tidak Tamat)',
                    'last_school_name' => 'SD Negeri 12 Jampu',
                    'dropout_year' => (int) now()->subYear()->format('Y'),
                    'reason' => 'ECONOMIC',
                    'reason_notes' => 'Berhenti di kelas 4 SD karena orang tua pindah kerja musiman.',
                    'follow_up_status' => 'IDENTIFIED',
                    'follow_up_plan' => 'EDUCATION_AID',
                    'target_institution_name' => 'SD Negeri 12 Jampu',
                    'follow_up_notes' => 'Diarahkan menerima fasilitasi perlengkapan sekolah desa.',
                ],
            ],
            [
                'nik' => '7312020101120014',
                'full_name' => 'Andi Saputra',
                'gender' => 'MALE',
                'age' => 14,
                'education' => 'ELEMENTARY',
                'father_name' => 'Amirullah',
                'mother_name' => 'Rosmawati',
                'hamlet_index' => 1,
                'ats' => [
                    'category' => 'DROPPED_OUT',
                    'education_level' => 'SMP',
                    'last_grade' => 'Kelas 2 SMP / Kelas 8 (Tidak Tamat)',
                    'last_school_name' => 'SMP Negeri 1 Liliraja',
                    'dropout_year' => (int) now()->format('Y'),
                    'reason' => 'WORKING',
                    'reason_notes' => 'Putus sekolah saat kelas 2 SMP (tidak tamat) karena ikut membantu bekerja di kebun.',
                    'follow_up_status' => 'REFERRED_PKBM',
                    'follow_up_plan' => 'PKBM_PAKET_B',
                    'target_institution_name' => 'PKBM Harapan Desa Liliraja',
                    'follow_up_notes' => 'Sudah didaftarkan ke program kesetaraan Paket B agar jadwal belajar fleksibel.',
                ],
            ],
            [
                'nik' => '7312020101100015',
                'full_name' => 'Siti Nurhaliza',
                'gender' => 'FEMALE',
                'age' => 16,
                'education' => 'JUNIOR_HIGH',
                'father_name' => 'Darwis',
                'mother_name' => 'Fatmawati',
                'hamlet_index' => 2,
                'ats' => [
                    'category' => 'NOT_CONTINUING',
                    'education_level' => 'SMA_SMK',
                    'last_grade' => 'Tamat SMP (Tidak Melanjutkan SMA/SMK)',
                    'last_school_name' => 'SMP Negeri 1 Liliraja',
                    'dropout_year' => (int) now()->subYear()->format('Y'),
                    'reason' => 'ECONOMIC',
                    'reason_notes' => 'Sudah lulus SMP tetapi tidak melanjutkan ke jenjang SMA/SMK karena kendala biaya transportasi.',
                    'follow_up_status' => 'HOME_VISIT',
                    'follow_up_plan' => 'PKBM_PAKET_C',
                    'target_institution_name' => 'PKBM Harapan Desa Liliraja',
                    'follow_up_notes' => 'Pendampingan keluarga untuk masuk Paket C / SMK terdekat.',
                ],
            ],
            [
                'nik' => '7312020101110016',
                'full_name' => 'Fajar Ramadhan',
                'gender' => 'MALE',
                'age' => 15,
                'education' => 'ELEMENTARY',
                'father_name' => 'M. Tahir',
                'mother_name' => 'Murniati',
                'hamlet_index' => 2,
                'ats' => null,
            ],
        ];

        foreach ($children as $item) {
            $hamlet = $hamlets->get($item['hamlet_index']) ?? $hamlets->first();
            $rt = NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->first();
            $birthDate = today()->subYears($item['age'])->subMonths(2)->format('Y-m-d');

            $resident = Resident::withTrashed()->updateOrCreate(
                ['nik' => $item['nik']],
                [
                    'uid' => Resident::withTrashed()->where('nik', $item['nik'])->value('uid') ?? (string) Str::ulid(),
                    'family_card_number' => $familyCard?->number ?? '7312020101900000',
                    'family_card_id' => $familyCard?->id,
                    'full_name' => $item['full_name'],
                    'gender' => $item['gender'],
                    'blood_type' => 'O',
                    'birth_place' => 'Soppeng',
                    'birth_date' => $birthDate,
                    'religion' => 'ISLAM',
                    'citizenship' => 'INDONESIAN_CITIZEN',
                    'marital_status' => 'SINGLE',
                    'family_relationship' => 'CHILD',
                    'occupation' => 'Belum/Tidak Bekerja',
                    'education' => $item['education'],
                    'has_disability' => false,
                    'current_address' => $hamlet->name,
                    'village_id' => $village->id,
                    'hamlet_id' => $hamlet->id,
                    'neighborhood_unit_id' => $rt?->id,
                    'resident_status' => 'PERMANENT',
                    'life_status' => 'ALIVE',
                    'father_name' => $item['father_name'],
                    'mother_name' => $item['mother_name'],
                    'verification_status' => 'VERIFIED',
                    'verified_at' => now(),
                    'source_type' => 'MANUAL',
                    'archived_by' => null,
                ],
            );

            if ($resident->trashed()) {
                $resident->restore();
            }

            if ($item['ats']) {
                OutOfSchoolChild::query()->updateOrCreate(
                    ['resident_id' => $resident->id],
                    [
                        'uid' => OutOfSchoolChild::query()->where('resident_id', $resident->id)->value('uid') ?? (string) Str::ulid(),
                        'village_id' => $village->id,
                        'family_card_id' => $resident->family_card_id,
                        ...$item['ats'],
                        'assessed_at' => today()->subDays(5),
                        'followed_up_at' => now()->subDays(2),
                        'created_by' => $operatorId,
                        'updated_by' => $operatorId,
                    ],
                );
            }
        }
    }
}
