<?php

namespace Database\Seeders;

use App\Models\CommunityUnit;
use App\Models\ComplaintCategory;
use App\Models\ComplaintRoutingRule;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\Hamlet;
use App\Models\Institution;
use App\Models\InstitutionDivision;
use App\Models\NeighborhoodUnit;
use App\Models\Regency;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class MamujuTengahOpdSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('MamujuTengahOpdSeeder hanya boleh dijalankan di lingkungan local atau testing.');
        }

        $this->call([
            ComplaintAgencyRoleSeeder::class,
            ComplaintInstitutionSeeder::class,
        ]);

        DB::transaction(function (): void {
            $mamujuTengah = Regency::query()->where('code', '76.06')->firstOrFail();
            $districtTopoyo = District::query()->where('code', '76.06.04')->firstOrFail();
            $villageTopoyo = Village::query()->where('code', '76.06.04.2002')->firstOrFail();

            [$hamletTopoyo, $rtTopoyo] = $this->ensureTopoyoArea($villageTopoyo);
            $citizens = $this->ensureTopoyoResidents($villageTopoyo, $hamletTopoyo, $rtTopoyo);
            $coordinator = $this->ensureMamujuTengahGovernanceAccounts($mamujuTengah, $districtTopoyo, $villageTopoyo, $citizens[0]);

            $operatorRole = Role::query()->where('code', 'operator_dinas')->firstOrFail();
            $staffRole = Role::query()->where('code', 'petugas_dinas')->firstOrFail();
            $passwordHash = Hash::make('password');

            $operatorsByCode = [];

            foreach (ComplaintInstitutionSeeder::mamujuTengahOpds() as $index => $opd) {
                $institution = Institution::query()->where('code', $opd['code'])->firstOrFail();
                $short = $opd['short'];

                $operatorUsername = 'operator_'.$short;
                $operatorUser = User::query()->updateOrCreate(
                    ['username' => $operatorUsername],
                    [
                        'uid' => User::query()->where('username', $operatorUsername)->value('uid') ?? (string) Str::ulid(),
                        'name' => 'Operator '.$opd['name'],
                        'email' => 'operator.'.$short.'@mamujutengah.test',
                        'phone' => '08219510'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                        'password' => $passwordHash,
                        'scope_type' => 'regency',
                        'scope_id' => $mamujuTengah->id,
                        'institution_id' => $institution->id,
                        'institution_division_id' => null,
                        'is_active' => true,
                        'email_verified_at' => now(),
                        'phone_verified_at' => now(),
                    ],
                );
                $operatorUser->roles()->sync([$operatorRole->id]);
                $operatorsByCode[$opd['code']] = [
                    'user' => $operatorUser,
                    'institution' => $institution,
                ];

                $divisions = InstitutionDivision::query()
                    ->where('institution_id', $institution->id)
                    ->orderBy('id')
                    ->get();

                foreach ($divisions as $divIndex => $division) {
                    $staffUsername = 'bidang_'.$short.'_'.$division->code;
                    $staffUser = User::query()->updateOrCreate(
                        ['username' => $staffUsername],
                        [
                            'uid' => User::query()->where('username', $staffUsername)->value('uid') ?? (string) Str::ulid(),
                            'name' => 'Petugas '.$division->name.' ('.strtoupper($short).')',
                            'email' => 'bidang.'.$short.'.'.$division->code.'@mamujutengah.test',
                            'phone' => '08229520'.str_pad((string) ($index * 10 + $divIndex + 1), 4, '0', STR_PAD_LEFT),
                            'password' => $passwordHash,
                            'scope_type' => 'regency',
                            'scope_id' => $mamujuTengah->id,
                            'institution_id' => $institution->id,
                            'institution_division_id' => $division->id,
                            'is_active' => true,
                            'email_verified_at' => now(),
                            'phone_verified_at' => now(),
                        ],
                    );
                    $staffUser->roles()->sync([$staffRole->id]);
                }
            }

            $categories = $this->ensureCategories($coordinator->id);
            $this->configureTopoyoRouting($villageTopoyo, $categories, $operatorsByCode, $coordinator->id);
        });
    }

    /**
     * @return array{0: Hamlet, 1: NeighborhoodUnit}
     */
    private function ensureTopoyoArea(Village $village): array
    {
        $hamlets = [
            'Dusun Topoyo' => ['001', '002'],
            'Dusun Tabolang' => ['001', '002'],
            'Dusun Bambamanurung' => ['001', '002'],
        ];

        $firstHamlet = null;
        $firstUnit = null;

        foreach ($hamlets as $name => $rts) {
            $hamlet = Hamlet::query()->updateOrCreate(
                ['village_id' => $village->id, 'name' => $name],
                ['uid' => Hamlet::query()->where('village_id', $village->id)->where('name', $name)->value('uid') ?? (string) Str::ulid()],
            );
            $firstHamlet ??= $hamlet;

            $unit = null;

            $communityUnit = CommunityUnit::query()->updateOrCreate(
                ['hamlet_id' => $hamlet->id, 'number' => '001'],
                [
                    'uid' => CommunityUnit::query()->where('hamlet_id', $hamlet->id)->where('number', '001')->value('uid') ?? (string) Str::ulid(),
                    'name' => 'RW 001 '.$hamlet->name,
                    'is_active' => true,
                ],
            );

            foreach ($rts as $rtNumber) {
                $unit = NeighborhoodUnit::query()->updateOrCreate(
                    ['hamlet_id' => $hamlet->id, 'rt' => $rtNumber, 'rw' => '001'],
                    [
                        'uid' => NeighborhoodUnit::query()->where('hamlet_id', $hamlet->id)->where('rt', $rtNumber)->where('rw', '001')->value('uid') ?? (string) Str::ulid(),
                        'community_unit_id' => $communityUnit->id,
                        'is_active' => true,
                    ],
                );
                $firstUnit ??= $unit;
            }
        }

        return [$firstHamlet, $firstUnit];
    }

    /**
     * @return array<int, Resident>
     */
    private function ensureTopoyoResidents(Village $village, Hamlet $hamlet, NeighborhoodUnit $unit): array
    {
        $cardNumber = '7606041005180001';
        $card = FamilyCard::query()->updateOrCreate(
            ['number' => $cardNumber],
            [
                'uid' => FamilyCard::query()->where('number', $cardNumber)->value('uid') ?? (string) Str::ulid(),
                'address' => 'Jl. Trans Sulawesi Km. 1, Dusun Topoyo',
                'postal_code' => '91563',
                'village_id' => $village->id,
                'hamlet_id' => $hamlet->id,
                'neighborhood_unit_id' => $unit->id,
                'issued_date' => '2018-05-10',
                'status' => 'ACTIVE',
            ],
        );

        $members = [
            [
                'nik' => '7606041205840001',
                'full_name' => 'Ardiansyah Topoyo',
                'gender' => 'MALE',
                'birth_date' => '1984-05-12',
                'marital_status' => 'MARRIED',
                'family_relationship' => 'HEAD',
                'occupation' => 'Petani / Wiraswasta',
                'education' => 'SENIOR_HIGH',
                'photo_file' => 'laki laki dewasa.jpg',
            ],
            [
                'nik' => '7606045508870002',
                'full_name' => 'Hasnawati Topoyo',
                'gender' => 'FEMALE',
                'birth_date' => '1987-08-15',
                'marital_status' => 'MARRIED',
                'family_relationship' => 'WIFE',
                'occupation' => 'Pedagang UMKM',
                'education' => 'BACHELOR',
                'photo_file' => 'perempuan dewasa.avif',
            ],
        ];

        $saved = [];

        foreach ($members as $member) {
            $photoPath = PopulationFamilyDemoSeeder::seedResidentPhotoFile($member['nik'], $member['photo_file']);
            $resident = Resident::withTrashed()->updateOrCreate(
                ['nik' => $member['nik']],
                [
                    'uid' => Resident::withTrashed()->where('nik', $member['nik'])->value('uid') ?? (string) Str::ulid(),
                    'family_card_number' => $card->number,
                    'family_card_id' => $card->id,
                    'full_name' => $member['full_name'],
                    'photo_path' => $photoPath,
                    'gender' => $member['gender'],
                    'blood_type' => 'O',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => $member['birth_date'],
                    'religion' => 'ISLAM',
                    'citizenship' => 'INDONESIAN_CITIZEN',
                    'marital_status' => $member['marital_status'],
                    'marriage_registration_status' => 'REGISTERED',
                    'family_relationship' => $member['family_relationship'],
                    'occupation' => $member['occupation'],
                    'education' => $member['education'],
                    'literacy_code' => 'LATIN',
                    'current_address' => $card->address,
                    'village_id' => $village->id,
                    'hamlet_id' => $hamlet->id,
                    'neighborhood_unit_id' => $unit->id,
                    'resident_status' => 'PERMANENT',
                    'stay_status' => 'OWN_HOUSE',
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
            $saved[] = $resident;
        }

        $card->update(['head_resident_id' => $saved[0]->id]);

        return $saved;
    }

    private function ensureMamujuTengahGovernanceAccounts(Regency $regency, District $district, Village $village, Resident $citizenResident): User
    {
        $accounts = [
            [
                'username' => 'admin_mamuju_tengah',
                'name' => 'Admin Kabupaten Mamuju Tengah',
                'email' => 'admin.kabupaten@mamujutengah.test',
                'phone' => '082195000001',
                'role' => 'admin_kabupaten',
                'scope_type' => 'regency',
                'scope_id' => $regency->id,
                'resident_id' => null,
            ],
            [
                'username' => 'sekdes_topoyo',
                'name' => 'Sekretaris Desa Topoyo',
                'email' => 'sekdes.topoyo@mamujutengah.test',
                'phone' => '082195000002',
                'role' => 'sekretaris_desa',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'resident_id' => null,
            ],
            [
                'username' => 'operator_topoyo',
                'name' => 'Operator Desa Topoyo',
                'email' => 'operator.topoyo@mamujutengah.test',
                'phone' => '082195000003',
                'role' => 'operator_desa',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'resident_id' => null,
            ],
            [
                'username' => 'warga_topoyo',
                'name' => 'Warga Desa Topoyo',
                'email' => 'warga.topoyo@mamujutengah.test',
                'phone' => '082195000004',
                'role' => 'masyarakat',
                'scope_type' => null,
                'scope_id' => null,
                'resident_id' => $citizenResident->id,
            ],
        ];

        $coordinator = null;
        $passwordHash = Hash::make('password');

        foreach ($accounts as $data) {
            $role = Role::query()->where('code', $data['role'])->firstOrFail();
            $user = User::query()->updateOrCreate(
                ['username' => $data['username']],
                [
                    'uid' => User::query()->where('username', $data['username'])->value('uid') ?? (string) Str::ulid(),
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'password' => $passwordHash,
                    'scope_type' => $data['scope_type'],
                    'scope_id' => $data['scope_id'],
                    'resident_id' => $data['resident_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                ],
            );
            $user->roles()->sync([$role->id]);

            if ($data['username'] === 'sekdes_topoyo') {
                $coordinator = $user;
            }
        }

        return $coordinator ?? User::query()->where('username', 'sekretaris_desa')->firstOrFail();
    }

    /**
     * @return Collection<string, ComplaintCategory>
     */
    private function ensureCategories(int $actorId)
    {
        $extraCategories = [
            ['code' => 'PERUMAHAN_PERMUKIMAN', 'name' => 'Perumahan, Permukiman & Pertanahan', 'default_priority' => 'NORMAL', 'requires_location' => true, 'verification_sla_hours' => 24, 'resolution_sla_hours' => 120],
            ['code' => 'PERIZINAN_INVESTASI', 'name' => 'Perizinan & Penanaman Modal (DPMPTSP)', 'default_priority' => 'NORMAL', 'requires_location' => false, 'verification_sla_hours' => 24, 'resolution_sla_hours' => 96],
            ['code' => 'KEPENDUDUKAN_CAPIL', 'name' => 'Kependudukan & Pencatatan Sipil', 'default_priority' => 'NORMAL', 'requires_location' => false, 'verification_sla_hours' => 12, 'resolution_sla_hours' => 72],
            ['code' => 'KOMINFO_JARINGAN', 'name' => 'Jaringan Telekomunikasi & Informasi Publik', 'default_priority' => 'NORMAL', 'requires_location' => true, 'verification_sla_hours' => 24, 'resolution_sla_hours' => 96],
            ['code' => 'PERLINDUNGAN_ANAK_KB', 'name' => 'Perlindungan Anak, Perempuan & KB', 'default_priority' => 'HIGH', 'requires_location' => false, 'verification_sla_hours' => 6, 'resolution_sla_hours' => 48],
            ['code' => 'PERPUSTAKAAN_KEARSIPAN', 'name' => 'Perpustakaan & Kearsipan Desa', 'default_priority' => 'NORMAL', 'requires_location' => false, 'verification_sla_hours' => 24, 'resolution_sla_hours' => 120],
            ['code' => 'KETENAGAKERJAAN', 'name' => 'Tenaga Kerja & Transmigrasi', 'default_priority' => 'NORMAL', 'requires_location' => false, 'verification_sla_hours' => 24, 'resolution_sla_hours' => 120],
        ];

        foreach ($extraCategories as $category) {
            ComplaintCategory::query()->updateOrCreate(
                ['village_id' => null, 'code' => $category['code']],
                [
                    'uid' => ComplaintCategory::query()->whereNull('village_id')->where('code', $category['code'])->value('uid') ?? (string) Str::ulid(),
                    'name' => $category['name'],
                    'description' => 'Kategori pengaduan layanan perangkat daerah Kabupaten Mamuju Tengah.',
                    'default_priority' => $category['default_priority'],
                    'verification_sla_hours' => $category['verification_sla_hours'],
                    'resolution_sla_hours' => $category['resolution_sla_hours'],
                    'requires_location' => $category['requires_location'],
                    'requires_resolution_evidence' => false,
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ],
            );
        }

        return ComplaintCategory::query()->whereNull('village_id')->get()->keyBy('code');
    }

    /**
     * Map every category in Desa Topoyo (Mamuju Tengah) to the single Operator Dinas of its OPD.
     *
     * @param  Collection<string, ComplaintCategory>  $categories
     * @param  array<string, array{user: User, institution: Institution}>  $operatorsByCode
     */
    private function configureTopoyoRouting(Village $village, $categories, array $operatorsByCode, int $updatedById): void
    {
        $mappings = [
            ['INFRASTRUKTUR', 'NORMAL', 720, 7200, ['dinas_pupr']],
            ['AIR_BERSIH', 'NORMAL', 480, 4320, ['dinas_pupr']],
            ['POSYANDU', 'NORMAL', 480, 4320, ['dinas_kesehatan']],
            ['STUNTING', 'NORMAL', 240, 2880, ['dinas_kesehatan']],
            ['PENDIDIKAN', 'NORMAL', 720, 5760, ['dinas_pendidikan_kebudayaan']],
            ['PERTANIAN', 'NORMAL', 720, 5760, ['dinas_ketahanan_pangan_pertanian']],
            ['PERIZINAN_INVESTASI', 'NORMAL', 720, 4320, ['dinas_pmptsp']],
            ['UMKM', 'NORMAL', 720, 5760, ['dinas_pmptsp']],
            ['ADMINISTRASI_DESA', 'NORMAL', 720, 4320, ['dinas_pmd']],
            ['PELAYANAN_PUBLIK', 'NORMAL', 480, 4320, ['dinas_pmd']],
            ['BANTUAN_SOSIAL', 'NORMAL', 480, 4320, ['dinas_sosial']],
            ['LINGKUNGAN', 'NORMAL', 480, 4320, ['dinas_lingkungan_hidup']],
            ['SAMPAH', 'NORMAL', 240, 2880, ['dinas_lingkungan_hidup']],
            ['PERUMAHAN_PERMUKIMAN', 'NORMAL', 720, 7200, ['dinas_perkimtan']],
            ['PARIWISATA', 'NORMAL', 720, 5760, ['dinas_pora']],
            ['KEAMANAN', 'NORMAL', 120, 1440, ['dinas_perhubungan']],
            ['PERIKANAN', 'NORMAL', 720, 5760, ['dinas_perikanan']],
            ['KEPENDUDUKAN_CAPIL', 'NORMAL', 480, 2880, ['dinas_dukcapil']],
            ['KOMINFO_JARINGAN', 'NORMAL', 480, 4320, ['dinas_kominfopers']],
            ['PERLINDUNGAN_ANAK_KB', 'NORMAL', 180, 2880, ['dinas_p3ap2kb']],
            ['PERPUSTAKAAN_KEARSIPAN', 'NORMAL', 720, 5760, ['dinas_perpustakaan_kearsipan']],
            ['KETENAGAKERJAAN', 'NORMAL', 720, 5760, ['dinas_transnaker']],
            ['LAINNYA', 'NORMAL', 720, 4320, ['dinas_pmd']],
            ['KECELAKAAN', 'EMERGENCY', 10, 180, ['dinas_perhubungan', 'dinas_kesehatan']],
            ['KEBAKARAN', 'EMERGENCY', 5, 120, ['dinas_perkimtan', 'dinas_kesehatan']],
        ];

        foreach ($mappings as [$catCode, $urgency, $responseMinutes, $resolutionMinutes, $opdCodes]) {
            $category = $categories->get($catCode);
            if (! $category) {
                continue;
            }

            $rule = ComplaintRoutingRule::query()->updateOrCreate(
                [
                    'village_id' => $village->id,
                    'complaint_category_id' => $category->id,
                    'urgency' => $urgency,
                ],
                [
                    'uid' => ComplaintRoutingRule::query()
                        ->where('village_id', $village->id)
                        ->where('complaint_category_id', $category->id)
                        ->where('urgency', $urgency)
                        ->value('uid') ?? (string) Str::ulid(),
                    'response_sla_minutes' => $responseMinutes,
                    'resolution_sla_minutes' => $resolutionMinutes,
                    'is_active' => true,
                    'updated_by' => $updatedById,
                ],
            );

            $rule->recipients()->delete();
            foreach ($opdCodes as $opdCode) {
                if (isset($operatorsByCode[$opdCode])) {
                    $rule->recipients()->create([
                        'user_id' => $operatorsByCode[$opdCode]['user']->id,
                        'institution_id' => $operatorsByCode[$opdCode]['institution']->id,
                    ]);
                }
            }
        }
    }
}
