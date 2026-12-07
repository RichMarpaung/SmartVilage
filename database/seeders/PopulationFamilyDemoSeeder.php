<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PopulationFamilyDemoSeeder extends Seeder
{
    public const EXTERNAL_PHOTO_DIRECTORY = 'C:\\Users\\richr\\Documents\\SMART VILAGE\\foto temp';

    private const PHOTO_FILES = [
        'adult_male' => 'laki laki dewasa.jpg',
        'adult_female' => 'perempuan dewasa.avif',
        'teen_male' => 'laki laki remaja.png',
        'teen_female' => 'perempuan remaja.jpg',
        'child_male' => 'anak laki laki.png',
        'child_female' => 'anak perempuan.jpg',
        'elderly_male' => 'images.jpg',
        'elderly_female' => 'nenek.png',
    ];

    /**
     * @var array<string, array{0: string, 1: string}|null>
     */
    private static array $sourcePhotoCache = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('PopulationFamilyDemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $village = Village::query()->where('code', '73.12.02.2005')->firstOrFail();

        $hamlets = Hamlet::query()
            ->where('village_id', $village->id)
            ->with(['neighborhoodUnits' => fn ($query) => $query->orderBy('rw')->orderBy('rt')])
            ->get()
            ->keyBy('name');

        foreach ($this->families() as $family) {
            $hamlet = $hamlets->get($family['hamlet_name']) ?? $hamlets->firstOrFail();
            $unit = $hamlet->neighborhoodUnits
                ->first(fn (NeighborhoodUnit $rt) => $rt->rt === $family['rt'] && $rt->rw === $family['rw'])
                ?? $hamlet->neighborhoodUnits->first();

            $card = FamilyCard::query()->updateOrCreate(
                ['number' => $family['number']],
                [
                    'uid' => FamilyCard::query()->where('number', $family['number'])->value('uid') ?? (string) Str::ulid(),
                    'address' => $family['address'],
                    'postal_code' => '90865',
                    'village_id' => $village->id,
                    'hamlet_id' => $hamlet->id,
                    'neighborhood_unit_id' => $unit?->id,
                    'issued_date' => $family['issued_date'],
                    'status' => 'ACTIVE',
                ],
            );

            $headResidentId = null;

            foreach ($family['members'] as $member) {
                $existing = Resident::withTrashed()->where('nik', $member['nik'])->first();
                $photoKey = self::resolvePhotoKey(
                    gender: $member['gender'],
                    birthDate: $member['birth_date'],
                    familyRelationship: $member['family_relationship'],
                );
                $photoPath = self::seedResidentPhoto($member['nik'], $photoKey, $existing?->photo_path);

                $resident = Resident::withTrashed()->updateOrCreate(
                    ['nik' => $member['nik']],
                    [
                        'uid' => $existing?->uid ?? (string) Str::ulid(),
                        'family_card_number' => $card->number,
                        'family_card_id' => $card->id,
                        'full_name' => $member['full_name'],
                        'nickname' => $member['nickname'],
                        'photo_path' => $photoPath,
                        'gender' => $member['gender'],
                        'blood_type' => $member['blood_type'],
                        'birth_place' => $member['birth_place'],
                        'birth_date' => $member['birth_date'],
                        'religion' => $member['religion'],
                        'citizenship' => 'INDONESIAN_CITIZEN',
                        'marital_status' => $member['marital_status'],
                        'marriage_registration_status' => $member['marriage_registration_status'],
                        'family_relationship' => $member['family_relationship'],
                        'occupation' => $member['occupation'],
                        'education' => $member['education'],
                        'literacy_code' => $member['literacy_code'],
                        'has_disability' => false,
                        'current_address' => $family['address'],
                        'village_id' => $village->id,
                        'hamlet_id' => $hamlet->id,
                        'neighborhood_unit_id' => $unit?->id,
                        'resident_status' => 'PERMANENT',
                        'stay_status' => $member['stay_status'],
                        'residing_since' => $member['residing_since'],
                        'contact_phone' => $member['contact_phone'] ?? null,
                        'father_name' => $member['father_name'],
                        'father_nik' => $member['father_nik'] ?? null,
                        'mother_name' => $member['mother_name'],
                        'mother_nik' => $member['mother_nik'] ?? null,
                        'has_birth_certificate' => true,
                        'birth_certificate_number' => $member['birth_certificate_number'],
                        'has_marriage_certificate' => $member['has_marriage_certificate'] ?? false,
                        'marriage_certificate_number' => $member['marriage_certificate_number'] ?? null,
                        'marriage_date' => $member['marriage_date'] ?? null,
                        'life_status' => 'ALIVE',
                        'verification_status' => 'VERIFIED',
                        'verified_at' => now(),
                        'source_type' => 'MANUAL',
                        'archived_by' => null,
                    ],
                );

                if ($resident->trashed()) {
                    $resident->restore();
                }

                if ($resident->family_relationship === 'HEAD') {
                    $headResidentId = $resident->id;
                }
            }

            if ($headResidentId !== null) {
                $card->update(['head_resident_id' => $headResidentId]);
            }

            FamilyCard::reconcileHead($card->number);
        }

        $this->updateExistingResidentPhotos();
    }

    public function updateExistingResidentPhotos(): void
    {
        Resident::withTrashed()
            ->orderBy('id')
            ->get()
            ->each(function (Resident $resident): void {
                $photoKey = self::resolvePhotoKey(
                    gender: $resident->gender ?: 'MALE',
                    birthDate: $resident->birth_date?->format('Y-m-d'),
                    familyRelationship: $resident->family_relationship,
                );

                $photoPath = self::seedResidentPhoto($resident->nik, $photoKey, $resident->photo_path);

                if ($photoPath !== null && $resident->photo_path !== $photoPath) {
                    $resident->forceFill(['photo_path' => $photoPath])->saveQuietly();
                }
            });
    }

    public static function resolvePhotoKey(string $gender, ?string $birthDate, ?string $familyRelationship = null): string
    {
        $age = $birthDate ? Carbon::parse($birthDate)->age : 30;
        $isFemale = strtoupper($gender) === 'FEMALE';

        if ($age >= 60 || in_array($familyRelationship, ['PARENT', 'PARENT_IN_LAW'], true)) {
            return $isFemale ? 'elderly_female' : 'elderly_male';
        }

        if ($age <= 12) {
            return $isFemale ? 'child_female' : 'child_male';
        }

        if ($age <= 18) {
            return $isFemale ? 'teen_female' : 'teen_male';
        }

        return $isFemale ? 'adult_female' : 'adult_male';
    }

    public static function seedResidentPhoto(string $nik, string $photoKey, ?string $currentPhotoPath = null): ?string
    {
        $filename = self::PHOTO_FILES[$photoKey] ?? self::PHOTO_FILES['adult_male'];

        return self::seedResidentPhotoFile($nik, $filename, $currentPhotoPath);
    }

    public static function seedResidentPhotoFile(string $nik, string $filename, ?string $currentPhotoPath = null): ?string
    {
        $resolved = self::readCachedSourcePhoto($filename);

        if ($resolved === null) {
            return $currentPhotoPath;
        }

        [$extension, $contents] = $resolved;
        $targetPath = 'population/seed/'.$nik.'.'.$extension;

        if ($currentPhotoPath && $currentPhotoPath !== $targetPath && str_starts_with($currentPhotoPath, 'population/seed/')) {
            Storage::disk('local')->delete($currentPhotoPath);
        }

        Storage::disk('local')->put($targetPath, $contents);

        return $targetPath;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function readCachedSourcePhoto(string $filename): ?array
    {
        if (array_key_exists($filename, self::$sourcePhotoCache)) {
            return self::$sourcePhotoCache[$filename];
        }

        $candidates = [
            self::EXTERNAL_PHOTO_DIRECTORY.DIRECTORY_SEPARATOR.$filename,
            database_path('seeders/assets/resident-photos/'.$filename),
        ];

        foreach ($candidates as $path) {
            if (@is_file($path)) {
                $contents = @file_get_contents($path);
                if ($contents !== false && $contents !== '') {
                    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');

                    return self::$sourcePhotoCache[$filename] = [$extension, $contents];
                }
            }
        }

        return self::$sourcePhotoCache[$filename] = null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function families(): array
    {
        return [
            [
                'number' => '7312021005180001',
                'hamlet_name' => 'Dusun Jampu',
                'rt' => '001',
                'rw' => '001',
                'address' => 'Jl. Poros Jampu No. 12, Dusun Jampu',
                'issued_date' => '2018-05-10',
                'members' => [
                    [
                        'nik' => '7312021405820001',
                        'full_name' => 'H. Darwis Mallarangeng',
                        'nickname' => 'Darwis',
                        'gender' => 'MALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1982-05-14',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'HEAD',
                        'occupation' => 'Petani / Pekebun',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2010-06-01',
                        'contact_phone' => '081342100101',
                        'father_name' => 'Mallarangeng',
                        'mother_name' => 'Hj. Aminah',
                        'birth_certificate_number' => '7312-LT-14051982-0001',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-045/12/VI/2008',
                        'marriage_date' => '2008-06-15',
                    ],
                    [
                        'nik' => '7312026208850002',
                        'full_name' => 'Hj. Kartini Rahman',
                        'nickname' => 'Kartini',
                        'gender' => 'FEMALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1985-08-22',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'WIFE',
                        'occupation' => 'Mengurus Rumah Tangga',
                        'education' => 'BACHELOR',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2010-06-01',
                        'contact_phone' => '081342100102',
                        'father_name' => 'Abdul Rahman',
                        'mother_name' => 'Siti Fatimah',
                        'birth_certificate_number' => '7312-LT-22081985-0002',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-045/12/VI/2008',
                        'marriage_date' => '2008-06-15',
                    ],
                    [
                        'nik' => '7312021503090003',
                        'full_name' => 'Muhammad Farhan Darwis',
                        'nickname' => 'Farhan',
                        'gender' => 'MALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2009-03-15',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2009-03-15',
                        'father_name' => 'H. Darwis Mallarangeng',
                        'father_nik' => '7312021405820001',
                        'mother_name' => 'Hj. Kartini Rahman',
                        'mother_nik' => '7312026208850002',
                        'birth_certificate_number' => '7312-LU-15032009-0003',
                    ],
                    [
                        'nik' => '7312025207170004',
                        'full_name' => 'Nayla Az-Zahra Darwis',
                        'nickname' => 'Nayla',
                        'gender' => 'FEMALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2017-07-12',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2017-07-12',
                        'father_name' => 'H. Darwis Mallarangeng',
                        'father_nik' => '7312021405820001',
                        'mother_name' => 'Hj. Kartini Rahman',
                        'mother_nik' => '7312026208850002',
                        'birth_certificate_number' => '7312-LU-12072017-0004',
                    ],
                    [
                        'nik' => '7312025004580005',
                        'full_name' => 'Hj. Aminah Binti Lallo',
                        'nickname' => 'Nenek Aminah',
                        'gender' => 'FEMALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1958-04-10',
                        'religion' => 'ISLAM',
                        'marital_status' => 'WIDOWED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'PARENT',
                        'occupation' => 'Tidak / Belum Bekerja',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'REGIONAL',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2018-05-10',
                        'father_name' => 'Lallo',
                        'mother_name' => 'Besse',
                        'birth_certificate_number' => '7312-LT-10041958-0005',
                    ],
                ],
            ],
            [
                'number' => '7312021208160002',
                'hamlet_name' => 'Dusun Jampu',
                'rt' => '003',
                'rw' => '001',
                'address' => 'Lorong Masjid Taqwa No. 05, Dusun Jampu',
                'issued_date' => '2016-08-12',
                'members' => [
                    [
                        'nik' => '7312020811800001',
                        'full_name' => 'Herman Jaya Saputra',
                        'nickname' => 'Herman',
                        'gender' => 'MALE',
                        'blood_type' => 'B',
                        'birth_place' => 'Bone',
                        'birth_date' => '1980-11-08',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'HEAD',
                        'occupation' => 'Pedagang / Wiraswasta',
                        'education' => 'BACHELOR',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2009-02-01',
                        'contact_phone' => '081342100201',
                        'father_name' => 'H. Bustam',
                        'mother_name' => 'Rahma',
                        'birth_certificate_number' => '7312-LT-08111980-0001',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-088/02/III/2009',
                        'marriage_date' => '2009-03-14',
                    ],
                    [
                        'nik' => '7312024501840002',
                        'full_name' => 'Rahmawati Anwar',
                        'nickname' => 'Rahma',
                        'gender' => 'FEMALE',
                        'blood_type' => 'AB',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1984-01-05',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'WIFE',
                        'occupation' => 'Guru / Tenaga Pendidik',
                        'education' => 'BACHELOR',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2009-02-01',
                        'contact_phone' => '081342100202',
                        'father_name' => 'Anwar Hasan',
                        'mother_name' => 'Nurlia',
                        'birth_certificate_number' => '7312-LT-05011984-0002',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-088/02/III/2009',
                        'marriage_date' => '2009-03-14',
                    ],
                    [
                        'nik' => '7312025806100003',
                        'full_name' => 'Aulia Putri Herman',
                        'nickname' => 'Aulia',
                        'gender' => 'FEMALE',
                        'blood_type' => 'B',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2010-06-18',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2010-06-18',
                        'father_name' => 'Herman Jaya Saputra',
                        'father_nik' => '7312020811800001',
                        'mother_name' => 'Rahmawati Anwar',
                        'mother_nik' => '7312024501840002',
                        'birth_certificate_number' => '7312-LU-18062010-0003',
                    ],
                    [
                        'nik' => '7312021909190004',
                        'full_name' => 'Alif Pratama Herman',
                        'nickname' => 'Alif',
                        'gender' => 'MALE',
                        'blood_type' => 'B',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2019-09-19',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2019-09-19',
                        'father_name' => 'Herman Jaya Saputra',
                        'father_nik' => '7312020811800001',
                        'mother_name' => 'Rahmawati Anwar',
                        'mother_nik' => '7312024501840002',
                        'birth_certificate_number' => '7312-LU-19092019-0004',
                    ],
                ],
            ],
            [
                'number' => '7312021503140003',
                'hamlet_name' => 'Dusun Lenrang',
                'rt' => '001',
                'rw' => '001',
                'address' => 'Jl. Pendidikan No. 21, Dusun Lenrang',
                'issued_date' => '2014-03-15',
                'members' => [
                    [
                        'nik' => '7312022004780001',
                        'full_name' => 'Syamsul Bahri Taha',
                        'nickname' => 'Syamsul',
                        'gender' => 'MALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1978-04-20',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'HEAD',
                        'occupation' => 'Peternak / Pekebun',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2007-05-01',
                        'contact_phone' => '081342100301',
                        'father_name' => 'H. Taha',
                        'father_nik' => '7312020202550005',
                        'mother_name' => 'St. Mawar',
                        'birth_certificate_number' => '7312-LT-20041978-0001',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-021/05/VIII/2007',
                        'marriage_date' => '2007-08-19',
                    ],
                    [
                        'nik' => '7312025209830002',
                        'full_name' => 'Nurhayati Latif',
                        'nickname' => 'Nur',
                        'gender' => 'FEMALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Wajo',
                        'birth_date' => '1983-09-12',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'WIFE',
                        'occupation' => 'Penjahit / UMKM',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2007-08-25',
                        'contact_phone' => '081342100302',
                        'father_name' => 'Abdul Latif',
                        'mother_name' => 'Salma',
                        'birth_certificate_number' => '7312-LT-12091983-0002',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-021/05/VIII/2007',
                        'marriage_date' => '2007-08-19',
                    ],
                    [
                        'nik' => '7312021107110003',
                        'full_name' => 'Akbar Maulana Syamsul',
                        'nickname' => 'Akbar',
                        'gender' => 'MALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2011-07-11',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'JUNIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2011-07-11',
                        'father_name' => 'Syamsul Bahri Taha',
                        'father_nik' => '7312022004780001',
                        'mother_name' => 'Nurhayati Latif',
                        'mother_nik' => '7312025209830002',
                        'birth_certificate_number' => '7312-LU-11072011-0003',
                    ],
                    [
                        'nik' => '7312026402220004',
                        'full_name' => 'Humaira Azzahra Syamsul',
                        'nickname' => 'Humaira',
                        'gender' => 'FEMALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2022-02-24',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Belum / Tidak Bekerja',
                        'education' => 'NONE',
                        'literacy_code' => null,
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2022-02-24',
                        'father_name' => 'Syamsul Bahri Taha',
                        'father_nik' => '7312022004780001',
                        'mother_name' => 'Nurhayati Latif',
                        'mother_nik' => '7312025209830002',
                        'birth_certificate_number' => '7312-LU-24022022-0004',
                    ],
                    [
                        'nik' => '7312020202550005',
                        'full_name' => 'H. Taha Daeng Makkelo',
                        'nickname' => 'Kakek Taha',
                        'gender' => 'MALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1955-02-02',
                        'religion' => 'ISLAM',
                        'marital_status' => 'WIDOWED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'PARENT',
                        'occupation' => 'Pensiunan / Petani',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'REGIONAL',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2014-03-15',
                        'father_name' => 'Makkelo',
                        'mother_name' => 'I Baji',
                        'birth_certificate_number' => '7312-LT-02021955-0005',
                    ],
                ],
            ],
            [
                'number' => '7312022007190004',
                'hamlet_name' => 'Dusun Lenrang',
                'rt' => '004',
                'rw' => '002',
                'address' => 'Kompleks Pasar Tani No. 08, Dusun Lenrang',
                'issued_date' => '2019-07-20',
                'members' => [
                    [
                        'nik' => '7312022710880001',
                        'full_name' => 'Muhammad Yusuf Hidayat',
                        'nickname' => 'Yusuf',
                        'gender' => 'MALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Makassar',
                        'birth_date' => '1988-10-27',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'HEAD',
                        'occupation' => 'Karyawan Swasta',
                        'education' => 'DIPLOMA',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2015-01-10',
                        'contact_phone' => '081342100401',
                        'father_name' => 'Hidayatullah',
                        'mother_name' => 'Mariana',
                        'birth_certificate_number' => '7312-LT-27101988-0001',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-119/04/II/2015',
                        'marriage_date' => '2015-02-20',
                    ],
                    [
                        'nik' => '7312026103910002',
                        'full_name' => 'Fitriani Syarifuddin',
                        'nickname' => 'Fitri',
                        'gender' => 'FEMALE',
                        'blood_type' => 'B',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1991-03-21',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'WIFE',
                        'occupation' => 'Bidan / Tenaga Kesehatan',
                        'education' => 'DIPLOMA',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2015-03-01',
                        'contact_phone' => '081342100402',
                        'father_name' => 'Syarifuddin',
                        'mother_name' => 'Halimah',
                        'birth_certificate_number' => '7312-LT-21031991-0002',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-119/04/II/2015',
                        'marriage_date' => '2015-02-20',
                    ],
                    [
                        'nik' => '7312020604160003',
                        'full_name' => 'Zaki Ramadhan Yusuf',
                        'nickname' => 'Zaki',
                        'gender' => 'MALE',
                        'blood_type' => 'O',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2016-04-06',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2016-04-06',
                        'father_name' => 'Muhammad Yusuf Hidayat',
                        'father_nik' => '7312022710880001',
                        'mother_name' => 'Fitriani Syarifuddin',
                        'mother_nik' => '7312026103910002',
                        'birth_certificate_number' => '7312-LU-06042016-0003',
                    ],
                    [
                        'nik' => '7312024908220004',
                        'full_name' => 'Keyla Safitri Yusuf',
                        'nickname' => 'Keyla',
                        'gender' => 'FEMALE',
                        'blood_type' => 'B',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2022-08-09',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Belum / Tidak Bekerja',
                        'education' => 'NONE',
                        'literacy_code' => null,
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2022-08-09',
                        'father_name' => 'Muhammad Yusuf Hidayat',
                        'father_nik' => '7312022710880001',
                        'mother_name' => 'Fitriani Syarifuddin',
                        'mother_nik' => '7312026103910002',
                        'birth_certificate_number' => '7312-LU-09082022-0004',
                    ],
                ],
            ],
            [
                'number' => '7312022511150005',
                'hamlet_name' => 'Dusun Lonrong',
                'rt' => '002',
                'rw' => '001',
                'address' => 'Jl. Sawitto Lonrong No. 17, Dusun Lonrong',
                'issued_date' => '2015-11-25',
                'members' => [
                    [
                        'nik' => '7312020309790001',
                        'full_name' => 'Burhanuddin Rauf',
                        'nickname' => 'Burhan',
                        'gender' => 'MALE',
                        'blood_type' => 'AB',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '1979-09-03',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'HEAD',
                        'occupation' => 'Pembudidaya Ikan / Petani',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2006-09-01',
                        'contact_phone' => '081342100501',
                        'father_name' => 'Abdul Rauf',
                        'mother_name' => 'Hadijah',
                        'birth_certificate_number' => '7312-LT-03091979-0001',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-034/07/IX/2006',
                        'marriage_date' => '2006-09-22',
                    ],
                    [
                        'nik' => '7312025412820002',
                        'full_name' => 'Marlina Daud',
                        'nickname' => 'Marlina',
                        'gender' => 'FEMALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Sidrap',
                        'birth_date' => '1982-12-14',
                        'religion' => 'ISLAM',
                        'marital_status' => 'MARRIED',
                        'marriage_registration_status' => 'REGISTERED',
                        'family_relationship' => 'WIFE',
                        'occupation' => 'Pedagang Hasil Bumi',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'OWN_HOUSE',
                        'residing_since' => '2006-09-22',
                        'contact_phone' => '081342100502',
                        'father_name' => 'Daud',
                        'mother_name' => 'Nuria',
                        'birth_certificate_number' => '7312-LT-14121982-0002',
                        'has_marriage_certificate' => true,
                        'marriage_certificate_number' => 'KUA-034/07/IX/2006',
                        'marriage_date' => '2006-09-22',
                    ],
                    [
                        'nik' => '7312025901080003',
                        'full_name' => 'Nadia Putri Burhanuddin',
                        'nickname' => 'Nadia',
                        'gender' => 'FEMALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2008-01-19',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'SENIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2008-01-19',
                        'father_name' => 'Burhanuddin Rauf',
                        'father_nik' => '7312020309790001',
                        'mother_name' => 'Marlina Daud',
                        'mother_nik' => '7312025412820002',
                        'birth_certificate_number' => '7312-LU-19012008-0003',
                    ],
                    [
                        'nik' => '7312021705130004',
                        'full_name' => 'Reza Aditya Burhanuddin',
                        'nickname' => 'Reza',
                        'gender' => 'MALE',
                        'blood_type' => 'AB',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2013-05-17',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'JUNIOR_HIGH',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2013-05-17',
                        'father_name' => 'Burhanuddin Rauf',
                        'father_nik' => '7312020309790001',
                        'mother_name' => 'Marlina Daud',
                        'mother_nik' => '7312025412820002',
                        'birth_certificate_number' => '7312-LU-17052013-0004',
                    ],
                    [
                        'nik' => '7312022211180005',
                        'full_name' => 'Raka Maulana Burhanuddin',
                        'nickname' => 'Raka',
                        'gender' => 'MALE',
                        'blood_type' => 'A',
                        'birth_place' => 'Soppeng',
                        'birth_date' => '2018-11-22',
                        'religion' => 'ISLAM',
                        'marital_status' => 'SINGLE',
                        'marriage_registration_status' => 'NOT_APPLICABLE',
                        'family_relationship' => 'CHILD',
                        'occupation' => 'Pelajar / Mahasiswa',
                        'education' => 'ELEMENTARY',
                        'literacy_code' => 'LATIN',
                        'stay_status' => 'WITH_FAMILY',
                        'residing_since' => '2018-11-22',
                        'father_name' => 'Burhanuddin Rauf',
                        'father_nik' => '7312020309790001',
                        'mother_name' => 'Marlina Daud',
                        'mother_nik' => '7312025412820002',
                        'birth_certificate_number' => '7312-LU-22112018-0005',
                    ],
                ],
            ],
        ];
    }
}
