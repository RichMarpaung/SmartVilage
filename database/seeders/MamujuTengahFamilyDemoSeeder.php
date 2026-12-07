<?php

namespace Database\Seeders;

use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MamujuTengahFamilyDemoSeeder extends Seeder
{
    public const FAMILIES_PER_VILLAGE = 5;

    /**
     * @var array<int, string>
     */
    private const BLOOD_TYPES = ['O', 'A', 'B', 'AB'];

    /**
     * @var array<int, string>
     */
    private const FAMILY_SURNAMES = [
        'Patta', 'Mappiasse', 'Lallo', 'Rauf', 'Kadir', 'Taufik', 'Natsir', 'Syarif',
        'Mandala', 'Baso', 'Sulaeman', 'Kamaruddin', 'Pasong', 'Toding', 'Wijaya',
        'Purnomo', 'Dharma', 'Muis', 'Baco', 'Sallang', 'Yusuf', 'Halim', 'Lamba',
        'Pabisa', 'Rahman', 'Hasan', 'Amirullah', 'Syamsuddin',
    ];

    /**
     * @var array<int, string>
     */
    private const MALE_GIVEN_NAMES = [
        'Arif', 'Hendra', 'Syahrul', 'Muh. Ilham', 'Irwan', 'Faisal', 'Baharuddin',
        'Ruslan', 'Zulkifli', 'Ridwan', 'Hasbi', 'Arman', 'Fajar', 'Nasrullah',
        'Sudirman', 'Lukman', 'Wahyu', 'Agus', 'Kurniawan', 'Rahmat', 'Akbar', 'Dedi',
    ];

    /**
     * @var array<int, string>
     */
    private const FEMALE_GIVEN_NAMES = [
        'Hasna', 'Nurlina', 'Siti Rahma', 'Kartika', 'Marlina', 'Herawati', 'Wahyuni',
        'Aisyah', 'Murniati', 'Yanti', 'Fitriani', 'Sri Wahyuni', 'Dewi', 'Nurhaliza',
        'Salmawati', 'Asriani', 'Kasmawati', 'Risma', 'Nabila', 'Indah', 'Putri', 'Sartika',
    ];

    /**
     * @var array<int, string>
     */
    private const STREET_PREFIXES = [
        'Jl. Poros Desa', 'Jl. Trans Sulawesi', 'Lorong Karya', 'Jl. Masjid Raya', 'Jl. Pendidikan',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('MamujuTengahFamilyDemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $this->call(MamujuTengahVillageSeeder::class);

        DB::transaction(function (): void {
            $districts = MamujuTengahVillageSeeder::districts();
            $villageCodes = collect($districts)
                ->flatMap(fn (array $district) => array_keys($district['villages']))
                ->values()
                ->all();

            $villagesByCode = Village::query()
                ->whereIn('code', $villageCodes)
                ->get()
                ->keyBy('code');

            $hamletsByVillage = Hamlet::query()
                ->whereIn('village_id', $villagesByCode->pluck('id'))
                ->orderBy('id')
                ->get()
                ->groupBy('village_id');

            $hamletIds = $hamletsByVillage->flatten()->pluck('id');
            $unitsByHamlet = NeighborhoodUnit::query()
                ->whereIn('hamlet_id', $hamletIds)
                ->orderBy('rw')
                ->orderBy('rt')
                ->get()
                ->groupBy('hamlet_id');

            $existingCards = FamilyCard::query()
                ->where('number', 'like', '7606%')
                ->get()
                ->keyBy('number');

            $existingResidents = Resident::withTrashed()
                ->where('nik', 'like', '7606%')
                ->get()
                ->keyBy('nik');

            $now = now();
            $villageSequence = 0;

            foreach ($districts as $districtData) {
                foreach ($districtData['villages'] as $villageCode => $villageName) {
                    $village = $villagesByCode->get($villageCode);
                    if (! $village) {
                        continue;
                    }

                    $hamlets = $hamletsByVillage->get($village->id) ?? collect();
                    if ($hamlets->isEmpty()) {
                        continue;
                    }

                    for ($familyIndex = 1; $familyIndex <= self::FAMILIES_PER_VILLAGE; $familyIndex++) {
                        $hamlet = $hamlets->get(($familyIndex - 1) % $hamlets->count()) ?? $hamlets->first();
                        $units = $unitsByHamlet->get($hamlet->id) ?? collect();
                        $unit = $units->get(($familyIndex - 1) % max(1, $units->count())) ?? $units->first();

                        $familyPayload = $this->buildFamilyDefinition(
                            villageCode: $villageCode,
                            villageName: $villageName,
                            districtName: $districtData['name'],
                            postalCode: $districtData['postal_code'],
                            hamletName: $hamlet->name,
                            villageSequence: $villageSequence,
                            familyIndex: $familyIndex,
                        );

                        $cardNumber = $familyPayload['number'];
                        $existingCard = $existingCards->get($cardNumber);

                        $cardData = [
                            'uid' => $existingCard?->uid ?? (string) Str::ulid(),
                            'number' => $cardNumber,
                            'address' => $familyPayload['address'],
                            'postal_code' => $familyPayload['postal_code'],
                            'village_id' => $village->id,
                            'hamlet_id' => $hamlet->id,
                            'neighborhood_unit_id' => $unit?->id,
                            'issued_date' => $familyPayload['issued_date'],
                            'status' => 'ACTIVE',
                        ];

                        if ($existingCard) {
                            $existingCard->fill($cardData)->save();
                            $card = $existingCard;
                        } else {
                            $card = FamilyCard::query()->create($cardData);
                            $existingCards->put($cardNumber, $card);
                        }

                        $headResidentId = null;

                        foreach ($familyPayload['members'] as $member) {
                            $existingResident = $existingResidents->get($member['nik']);
                            $photoKey = PopulationFamilyDemoSeeder::resolvePhotoKey(
                                gender: $member['gender'],
                                birthDate: $member['birth_date'],
                                familyRelationship: $member['family_relationship'],
                            );
                            $photoPath = PopulationFamilyDemoSeeder::seedResidentPhoto(
                                $member['nik'],
                                $photoKey,
                                $existingResident?->photo_path,
                            );

                            $residentAttributes = [
                                'uid' => $existingResident?->uid ?? (string) Str::ulid(),
                                'nik' => $member['nik'],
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
                                'current_address' => $card->address,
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
                                'verified_at' => $now,
                                'source_type' => 'MANUAL',
                                'archived_by' => null,
                                'deleted_at' => null,
                            ];

                            if ($existingResident) {
                                $existingResident->fill($residentAttributes)->save();
                                $resident = $existingResident;
                            } else {
                                $resident = Resident::query()->create($residentAttributes);
                                $existingResidents->put($member['nik'], $resident);
                            }

                            if ($resident->family_relationship === 'HEAD') {
                                $headResidentId = $resident->id;
                            }
                        }

                        if ($headResidentId !== null && (int) $card->head_resident_id !== (int) $headResidentId) {
                            $card->forceFill(['head_resident_id' => $headResidentId])->saveQuietly();
                        }
                    }

                    $villageSequence++;
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFamilyDefinition(
        string $villageCode,
        string $villageName,
        string $districtName,
        string $postalCode,
        string $hamletName,
        int $villageSequence,
        int $familyIndex,
    ): array {
        $districtTwo = substr($villageCode, 6, 2);
        $villageTwo = substr($villageCode, 11, 2);

        $issuedDates = [
            1 => '2018-05-14',
            2 => '2017-08-21',
            3 => '2021-03-11',
            4 => '2016-10-06',
            5 => '2015-11-25',
        ];
        $issuedDate = $issuedDates[$familyIndex];
        $issuedDmy = substr($issuedDate, 8, 2).substr($issuedDate, 5, 2).substr($issuedDate, 2, 2);
        $cardNumber = '7606'.$districtTwo.$villageTwo.$issuedDmy.'0'.$familyIndex;

        $surname = self::FAMILY_SURNAMES[($villageSequence * 3 + $familyIndex) % count(self::FAMILY_SURNAMES)];
        $fatherFirst = self::MALE_GIVEN_NAMES[($villageSequence * 5 + $familyIndex) % count(self::MALE_GIVEN_NAMES)];
        $motherFirst = self::FEMALE_GIVEN_NAMES[($villageSequence * 7 + $familyIndex) % count(self::FEMALE_GIVEN_NAMES)];

        $fatherName = $fatherFirst.' '.$surname;
        $motherName = $motherFirst.' '.$this->secondarySurname($villageSequence, $familyIndex);
        $grandFather = 'H. '.self::MALE_GIVEN_NAMES[($villageSequence + $familyIndex + 3) % count(self::MALE_GIVEN_NAMES)];
        $grandMother = 'Hj. '.self::FEMALE_GIVEN_NAMES[($villageSequence + $familyIndex + 5) % count(self::FEMALE_GIVEN_NAMES)];

        $religion = match (($villageSequence + $familyIndex) % 15) {
            13 => 'PROTESTANT',
            14 => 'HINDU',
            default => 'ISLAM',
        };

        $birthPlace = ($villageSequence + $familyIndex) % 3 === 0 ? 'Mamuju' : 'Mamuju Tengah';
        $houseNo = str_pad((string) ($familyIndex * 7 + ($villageSequence % 9) + 1), 2, '0', STR_PAD_LEFT);
        $street = self::STREET_PREFIXES[$familyIndex - 1];
        $address = "{$street} No. {$houseNo}, {$hamletName}, Desa {$villageName}, Kec. {$districtName}";

        $archetypes = [
            1 => [
                'head_year' => 1981, 'head_job' => 'Petani / Pekebun', 'head_edu' => 'SENIOR_HIGH',
                'wife_year' => 1984, 'wife_job' => 'Mengurus Rumah Tangga', 'wife_edu' => 'SENIOR_HIGH',
                'marriage' => '2007-06-12',
                'children' => [
                    ['gender' => 'MALE', 'year' => 2009, 'edu' => 'SENIOR_HIGH', 'job' => 'Pelajar / Mahasiswa'],
                    ['gender' => 'FEMALE', 'year' => 2016, 'edu' => 'ELEMENTARY', 'job' => 'Pelajar / Mahasiswa'],
                ],
                'parent' => null,
            ],
            2 => [
                'head_year' => 1978, 'head_job' => 'Pedagang / Wiraswasta', 'head_edu' => 'BACHELOR',
                'wife_year' => 1982, 'wife_job' => 'Pedagang UMKM', 'wife_edu' => 'DIPLOMA',
                'marriage' => '2004-04-18',
                'children' => [
                    ['gender' => 'FEMALE', 'year' => 2006, 'edu' => 'SENIOR_HIGH', 'job' => 'Pelajar / Mahasiswa'],
                    ['gender' => 'MALE', 'year' => 2014, 'edu' => 'ELEMENTARY', 'job' => 'Pelajar / Mahasiswa'],
                ],
                'parent' => ['gender' => 'FEMALE', 'year' => 1957],
            ],
            3 => [
                'head_year' => 1991, 'head_job' => 'Karyawan Swasta', 'head_edu' => 'SENIOR_HIGH',
                'wife_year' => 1993, 'wife_job' => 'Bidan / Tenaga Kesehatan', 'wife_edu' => 'DIPLOMA',
                'marriage' => '2017-09-09',
                'children' => [
                    ['gender' => 'MALE', 'year' => 2018, 'edu' => 'ELEMENTARY', 'job' => 'Pelajar / Mahasiswa'],
                    ['gender' => 'FEMALE', 'year' => 2022, 'edu' => 'NONE', 'job' => 'Belum / Tidak Bekerja'],
                ],
                'parent' => null,
            ],
            4 => [
                'head_year' => 1983, 'head_job' => 'Guru / Pegawai Negeri Sipil', 'head_edu' => 'BACHELOR',
                'wife_year' => 1986, 'wife_job' => 'Perawat / Tenaga Kesehatan', 'wife_edu' => 'BACHELOR',
                'marriage' => '2009-11-15',
                'children' => [
                    ['gender' => 'FEMALE', 'year' => 2011, 'edu' => 'JUNIOR_HIGH', 'job' => 'Pelajar / Mahasiswa'],
                    ['gender' => 'MALE', 'year' => 2015, 'edu' => 'ELEMENTARY', 'job' => 'Pelajar / Mahasiswa'],
                    ['gender' => 'FEMALE', 'year' => 2021, 'edu' => 'NONE', 'job' => 'Belum / Tidak Bekerja'],
                ],
                'parent' => null,
            ],
            5 => [
                'head_year' => 1974, 'head_job' => 'Petani Kelapa Sawit / Kakao', 'head_edu' => 'JUNIOR_HIGH',
                'wife_year' => 1977, 'wife_job' => 'Penjahit / Pengrajin', 'wife_edu' => 'SENIOR_HIGH',
                'marriage' => '2001-02-14',
                'children' => [
                    ['gender' => 'MALE', 'year' => 2003, 'edu' => 'BACHELOR', 'job' => 'Wiraswasta'],
                    ['gender' => 'FEMALE', 'year' => 2009, 'edu' => 'SENIOR_HIGH', 'job' => 'Pelajar / Mahasiswa'],
                ],
                'parent' => ['gender' => 'MALE', 'year' => 1952],
            ],
        ];

        $plan = $archetypes[$familyIndex];
        $members = [];

        $headDay = (($villageSequence + $familyIndex * 3) % 27) + 1;
        $headMonth = (($villageSequence + $familyIndex) % 12) + 1;
        $headBirthDate = sprintf('%04d-%02d-%02d', $plan['head_year'], $headMonth, $headDay);
        $headNik = $this->formatNik($districtTwo, $villageTwo, $familyIndex, 1, 'MALE', $headBirthDate);

        $wifeDay = (($villageSequence + $familyIndex * 5 + 4) % 27) + 1;
        $wifeMonth = (($villageSequence + $familyIndex + 3) % 12) + 1;
        $wifeBirthDate = sprintf('%04d-%02d-%02d', $plan['wife_year'], $wifeMonth, $wifeDay);
        $wifeNik = $this->formatNik($districtTwo, $villageTwo, $familyIndex, 2, 'FEMALE', $wifeBirthDate);

        $marriageCert = 'KUA-'.$districtTwo.$villageTwo.'/'.str_pad((string) $familyIndex, 3, '0', STR_PAD_LEFT).'/'.substr($plan['marriage'], 0, 4);
        $phonePrefix = '0852'.str_pad((string) (($villageSequence * 5 + $familyIndex) % 9000 + 1000), 4, '0', STR_PAD_LEFT);

        $members[] = [
            'nik' => $headNik,
            'full_name' => $fatherName,
            'nickname' => explode(' ', $fatherName)[0],
            'gender' => 'MALE',
            'blood_type' => self::BLOOD_TYPES[($villageSequence + $familyIndex) % 4],
            'birth_place' => $birthPlace,
            'birth_date' => $headBirthDate,
            'religion' => $religion,
            'marital_status' => 'MARRIED',
            'marriage_registration_status' => 'REGISTERED',
            'family_relationship' => 'HEAD',
            'occupation' => $plan['head_job'],
            'education' => $plan['head_edu'],
            'literacy_code' => 'LATIN',
            'stay_status' => 'OWN_HOUSE',
            'residing_since' => $plan['marriage'],
            'contact_phone' => $phonePrefix.'01',
            'father_name' => $grandFather,
            'mother_name' => $grandMother,
            'birth_certificate_number' => $this->formatBirthCert($districtTwo, $villageTwo, $familyIndex, 1, $headBirthDate, 'LT'),
            'has_marriage_certificate' => true,
            'marriage_certificate_number' => $marriageCert,
            'marriage_date' => $plan['marriage'],
        ];

        $members[] = [
            'nik' => $wifeNik,
            'full_name' => $motherName,
            'nickname' => explode(' ', $motherName)[0],
            'gender' => 'FEMALE',
            'blood_type' => self::BLOOD_TYPES[($villageSequence + $familyIndex + 1) % 4],
            'birth_place' => $birthPlace,
            'birth_date' => $wifeBirthDate,
            'religion' => $religion,
            'marital_status' => 'MARRIED',
            'marriage_registration_status' => 'REGISTERED',
            'family_relationship' => 'WIFE',
            'occupation' => $plan['wife_job'],
            'education' => $plan['wife_edu'],
            'literacy_code' => 'LATIN',
            'stay_status' => 'OWN_HOUSE',
            'residing_since' => $plan['marriage'],
            'contact_phone' => $phonePrefix.'02',
            'father_name' => 'Abdul '.$this->secondarySurname($villageSequence, $familyIndex + 2),
            'mother_name' => 'Siti '.self::FEMALE_GIVEN_NAMES[($villageSequence + $familyIndex + 2) % count(self::FEMALE_GIVEN_NAMES)],
            'birth_certificate_number' => $this->formatBirthCert($districtTwo, $villageTwo, $familyIndex, 2, $wifeBirthDate, 'LT'),
            'has_marriage_certificate' => true,
            'marriage_certificate_number' => $marriageCert,
            'marriage_date' => $plan['marriage'],
        ];

        $memberSeq = 3;
        foreach ($plan['children'] as $childOffset => $childPlan) {
            $childGender = $childPlan['gender'];
            $childFirst = $childGender === 'MALE'
                ? self::MALE_GIVEN_NAMES[($villageSequence + $familyIndex * 4 + $childOffset + 7) % count(self::MALE_GIVEN_NAMES)]
                : self::FEMALE_GIVEN_NAMES[($villageSequence + $familyIndex * 4 + $childOffset + 9) % count(self::FEMALE_GIVEN_NAMES)];

            $childDay = (($villageSequence + $familyIndex * 2 + $childOffset * 6) % 27) + 1;
            $childMonth = (($villageSequence + $childOffset * 4) % 12) + 1;
            $childBirthDate = sprintf('%04d-%02d-%02d', $childPlan['year'], $childMonth, $childDay);
            $childNik = $this->formatNik($districtTwo, $villageTwo, $familyIndex, $memberSeq, $childGender, $childBirthDate);

            $members[] = [
                'nik' => $childNik,
                'full_name' => $childFirst.' '.$surname,
                'nickname' => explode(' ', $childFirst)[0],
                'gender' => $childGender,
                'blood_type' => self::BLOOD_TYPES[($villageSequence + $memberSeq) % 4],
                'birth_place' => 'Mamuju Tengah',
                'birth_date' => $childBirthDate,
                'religion' => $religion,
                'marital_status' => 'SINGLE',
                'marriage_registration_status' => 'NOT_APPLICABLE',
                'family_relationship' => 'CHILD',
                'occupation' => $childPlan['job'],
                'education' => $childPlan['edu'],
                'literacy_code' => $childPlan['edu'] === 'NONE' ? 'NONE' : 'LATIN',
                'stay_status' => 'WITH_FAMILY',
                'residing_since' => $childBirthDate,
                'father_name' => $fatherName,
                'father_nik' => $headNik,
                'mother_name' => $motherName,
                'mother_nik' => $wifeNik,
                'birth_certificate_number' => $this->formatBirthCert($districtTwo, $villageTwo, $familyIndex, $memberSeq, $childBirthDate, 'LU'),
            ];

            $memberSeq++;
        }

        if ($plan['parent'] !== null) {
            $parentGender = $plan['parent']['gender'];
            $parentName = $parentGender === 'FEMALE'
                ? $grandMother.' '.$this->secondarySurname($villageSequence, $familyIndex + 4)
                : $grandFather.' '.$surname;
            $parentDay = (($villageSequence + $familyIndex + 10) % 27) + 1;
            $parentMonth = (($villageSequence + 7) % 12) + 1;
            $parentBirthDate = sprintf('%04d-%02d-%02d', $plan['parent']['year'], $parentMonth, $parentDay);
            $parentNik = $this->formatNik($districtTwo, $villageTwo, $familyIndex, $memberSeq, $parentGender, $parentBirthDate);

            $members[] = [
                'nik' => $parentNik,
                'full_name' => $parentName,
                'nickname' => $parentGender === 'FEMALE' ? 'Nenek' : 'Kakek',
                'gender' => $parentGender,
                'blood_type' => 'O',
                'birth_place' => 'Mamuju',
                'birth_date' => $parentBirthDate,
                'religion' => $religion,
                'marital_status' => 'WIDOWED',
                'marriage_registration_status' => 'REGISTERED',
                'family_relationship' => 'PARENT',
                'occupation' => 'Tidak / Belum Bekerja',
                'education' => 'ELEMENTARY',
                'literacy_code' => 'REGIONAL',
                'stay_status' => 'WITH_FAMILY',
                'residing_since' => $issuedDate,
                'father_name' => 'Almarhum '.$this->secondarySurname($villageSequence, $familyIndex + 8),
                'mother_name' => 'Almarhumah '.self::FEMALE_GIVEN_NAMES[($villageSequence + 11) % count(self::FEMALE_GIVEN_NAMES)],
                'birth_certificate_number' => $this->formatBirthCert($districtTwo, $villageTwo, $familyIndex, $memberSeq, $parentBirthDate, 'LT'),
            ];
        }

        return [
            'number' => $cardNumber,
            'address' => $address,
            'postal_code' => $postalCode,
            'issued_date' => $issuedDate,
            'members' => $members,
        ];
    }

    private function formatNik(
        string $districtTwo,
        string $villageTwo,
        int $familyIndex,
        int $memberSeq,
        string $gender,
        string $birthDate,
    ): string {
        $day = (int) substr($birthDate, 8, 2);
        if ($gender === 'FEMALE') {
            $day += 40;
        }
        $month = substr($birthDate, 5, 2);
        $year = substr($birthDate, 2, 2);

        return '7606'
            .$districtTwo
            .str_pad((string) $day, 2, '0', STR_PAD_LEFT)
            .$month
            .$year
            .$villageTwo
            .$familyIndex
            .$memberSeq;
    }

    private function formatBirthCert(
        string $districtTwo,
        string $villageTwo,
        int $familyIndex,
        int $memberSeq,
        string $birthDate,
        string $type,
    ): string {
        $dmyFull = substr($birthDate, 8, 2).substr($birthDate, 5, 2).substr($birthDate, 0, 4);

        return '7606'.$districtTwo.'-'.$type.'-'.$dmyFull.'-'.$villageTwo.$familyIndex.$memberSeq;
    }

    private function secondarySurname(int $villageSequence, int $offset): string
    {
        return self::FAMILY_SURNAMES[($villageSequence * 7 + $offset + 5) % count(self::FAMILY_SURNAMES)];
    }
}
