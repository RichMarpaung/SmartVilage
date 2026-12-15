<?php

namespace Database\Seeders;

use App\Models\AdministrativeAreaGeometry;
use App\Models\AgricultureLand;
use App\Models\CommunityUnit;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\District;
use App\Models\FamilyCard;
use App\Models\FamilyCardLocation;
use App\Models\Hamlet;
use App\Models\HealthFacility;
use App\Models\Institution;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\Role;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcel;
use App\Models\VillageLandParcelGeometry;
use App\Models\VillageProfileVersion;
use App\Models\VillageTaxObject;
use App\Models\VillageTaxObjectClassification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TobadakMappingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HealthOperatorRoleSeeder::class);

        $district = District::query()->where('code', '76.06.01')->firstOrFail();
        $village = Village::query()->where('code', '76.06.01.2003')->firstOrFail();

        // 1. Akun Operator & Perangkat Desa Tobadak + Operator Puskesmas Tobadak
        $accounts = $this->seedAccounts($district, $village);
        $operator = $accounts['operator_desa'];

        // 2. Profil Desa Tobadak + Koordinat Kantor Desa
        $this->seedVillageProfile($village, $operator);

        // 3. Struktur Dusun, RW, RT & Polygon Batas Lengkap (Desa -> Dusun -> RW -> RT)
        $areas = $this->seedAreasAndGeometries($village, $operator);

        // 4. Sebaran 24 Rumah KK + Kepala Keluarga & Anggota (padat & klaster untuk uji peta)
        $families = $this->seedFamiliesAndLocations($village, $areas, $operator);

        // 5. Akun Warga Desa Tobadak (terhubung ke KK pertama Tobadak)
        $this->seedCitizenAccount($families[0]['head']);

        // 6. Persil Tanah & Sengketa (4 polygon bidang tanah)
        $this->seedLandParcels($village, $areas, $families, $operator);

        // 7. Objek Pajak PBB-P2 (6 titik)
        $this->seedTaxObjects($village, $areas, $operator);

        // 8. Potensi Ekonomi / Lahan Pertanian (4 titik)
        $this->seedAgricultureLands($village);

        // 9. Fasilitas Kesehatan & Puskesmas Tobadak (4 titik)
        $this->seedHealthFacilities($village, $areas, $operator);

        // 10. Pengaduan Warga Tobadak (6 titik, termasuk darurat & rapat untuk uji klaster)
        $this->seedComplaints($village, $areas, $families, $operator);

        // 11. Pertanahan Desa Tobadak (Tanah Pemerintah / Kas Desa & Pemilik Luar Desa + Poligon GIS)
        $this->call(TobadakLandSeeder::class);

        // 12. Pemerintahan Desa Tobadak (Struktur Hirarki, Aparat & SK, BPD, Lembaga & Anggota, Riwayat)
        $this->call(VillageGovernmentDemoSeeder::class);

        // 13. Pembukuan Tambahan Desa (RAB, Pembangunan, BPD, Pelayanan & NTCR)
        $this->call(VillageBooksDemoSeeder::class);
    }

    /**
     * @return array<string, User>
     */
    private function seedAccounts(District $district, Village $village): array
    {
        $passwordHash = Hash::make('password');

        $puskesmasInst = Institution::query()->updateOrCreate(
            ['code' => 'PKM-TOBADAK'],
            [
                'uid' => Institution::query()->where('code', 'PKM-TOBADAK')->value('uid') ?? (string) Str::ulid(),
                'name' => 'UPTD Puskesmas Tobadak',
                'type' => 'HEALTH_FACILITY',
                'is_active' => true,
            ],
        );

        $defs = [
            'operator_desa' => [
                'role' => 'operator_desa',
                'username' => 'operator_tobadak',
                'email' => 'operator.tobadak@mamujutengah.test',
                'name' => 'Operator Desa Tobadak',
                'phone' => '082395880001',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'institution_id' => null,
            ],
            'kepala_desa' => [
                'role' => 'kepala_desa',
                'username' => 'kades_tobadak',
                'email' => 'kades.tobadak@mamujutengah.test',
                'name' => 'Kepala Desa Tobadak',
                'phone' => '082395880002',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'institution_id' => null,
            ],
            'kasi_kesejahteraan' => [
                'role' => 'kasi_kesejahteraan',
                'username' => 'kasikesra_tobadak',
                'email' => 'kasikesra.tobadak@mamujutengah.test',
                'name' => 'Kasi Kesejahteraan Tobadak',
                'phone' => '082395880003',
                'scope_type' => 'village',
                'scope_id' => $village->id,
                'institution_id' => null,
            ],
            'operator_puskesmas' => [
                'role' => 'operator_puskesmas',
                'username' => 'operator_puskesmas_tobadak',
                'email' => 'operator.puskesmas.tobadak@mamujutengah.test',
                'name' => 'Operator Puskesmas Tobadak',
                'phone' => '082395880004',
                'scope_type' => 'district',
                'scope_id' => $district->id,
                'institution_id' => $puskesmasInst->id,
            ],
        ];

        $result = [];
        foreach ($defs as $key => $def) {
            $role = Role::query()->where('code', $def['role'])->firstOrFail();
            $user = User::query()->updateOrCreate(
                ['email' => $def['email']],
                [
                    'uid' => User::query()->where('email', $def['email'])->value('uid') ?? (string) Str::ulid(),
                    'username' => $def['username'],
                    'name' => $def['name'],
                    'phone' => $def['phone'],
                    'password' => $passwordHash,
                    'scope_type' => $def['scope_type'],
                    'scope_id' => $def['scope_id'],
                    'institution_id' => $def['institution_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                ],
            );
            $user->roles()->sync([$role->id]);
            $result[$key] = $user;
        }

        return $result;
    }

    private function seedVillageProfile(Village $village, User $operator): void
    {
        $existing = VillageProfileVersion::query()
            ->where('village_id', $village->id)
            ->where('is_current', true)
            ->first();

        $payload = [
            'status' => 'ACTIVE',
            'local_code' => '7606012003',
            'office_address' => 'Jl. Poros Tobadak Km. 2, Dusun Tobadak Induk, Desa Tobadak, Kec. Tobadak',
            'phone' => '0426-2701234',
            'email' => 'pemdes.tobadak@mamujutengah.go.id',
            'website' => 'https://tobadak.mamujutengah.go.id',
            'vision' => 'Terwujudnya Desa Tobadak yang Maju, Mandiri, Sejahtera, dan Berbasis Pelayanan Digital Terpadu.',
            'missions' => [
                'Meningkatkan kualitas pelayanan administrasi desa berbasis digital dan transparan.',
                'Memperkuat tata kelola data kependudukan, pemetaan spasial, dan potensi ekonomi lokal.',
                'Meningkatkan akses layanan kesehatan masyarakat, Posyandu, dan pendidikan dasar.',
            ],
            'motto' => 'Tobadak Bersatu, Maju, dan Melayani',
            'anniversary_date' => '2004-08-17',
            'area_size' => 18.45,
            'area_unit' => 'KM2',
            'office_latitude' => -2.1476500,
            'office_longitude' => 119.3398500,
            'is_current' => true,
            'created_by' => $operator->id,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            VillageProfileVersion::query()->create(array_merge($payload, [
                'uid' => (string) Str::ulid(),
                'village_id' => $village->id,
                'version' => 1,
            ]));
        }
    }

    /**
     * @return array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>
     */
    private function seedAreasAndGeometries(Village $village, User $operator): array
    {
        // Batas Induk Desa Tobadak
        $this->saveAreaGeometry(
            villageId: $village->id,
            areaLevel: 'VILLAGE',
            coords: [
                [119.3280, -2.1380],
                [119.3540, -2.1380],
                [119.3560, -2.1590],
                [119.3290, -2.1590],
                [119.3280, -2.1380],
            ],
            userId: $operator->id,
            notes: 'Batas Wilayah Induk Desa Tobadak',
        );

        $hamletSpecs = [
            'induk' => [
                'name' => 'Dusun Tobadak Induk',
                'poly' => [
                    [119.3350, -2.1400],
                    [119.3445, -2.1400],
                    [119.3445, -2.1510],
                    [119.3350, -2.1510],
                    [119.3350, -2.1400],
                ],
                'rt1' => [
                    [119.3350, -2.1400],
                    [119.3445, -2.1400],
                    [119.3445, -2.1455],
                    [119.3350, -2.1455],
                    [119.3350, -2.1400],
                ],
                'rt2' => [
                    [119.3350, -2.1455],
                    [119.3445, -2.1455],
                    [119.3445, -2.1510],
                    [119.3350, -2.1510],
                    [119.3350, -2.1455],
                ],
            ],
            'timur' => [
                'name' => 'Dusun Tobadak Timur',
                'poly' => [
                    [119.3445, -2.1390],
                    [119.3545, -2.1390],
                    [119.3555, -2.1575],
                    [119.3445, -2.1575],
                    [119.3445, -2.1390],
                ],
                'rt1' => [
                    [119.3445, -2.1390],
                    [119.3545, -2.1390],
                    [119.3550, -2.1485],
                    [119.3445, -2.1485],
                    [119.3445, -2.1390],
                ],
                'rt2' => [
                    [119.3445, -2.1485],
                    [119.3550, -2.1485],
                    [119.3555, -2.1575],
                    [119.3445, -2.1575],
                    [119.3445, -2.1485],
                ],
            ],
            'sejahtera' => [
                'name' => 'Dusun Tobadak Sejahtera',
                'poly' => [
                    [119.3285, -2.1460],
                    [119.3350, -2.1460],
                    [119.3350, -2.1510],
                    [119.3445, -2.1510],
                    [119.3445, -2.1585],
                    [119.3292, -2.1585],
                    [119.3285, -2.1460],
                ],
                'rt1' => [
                    [119.3285, -2.1460],
                    [119.3350, -2.1460],
                    [119.3350, -2.1585],
                    [119.3292, -2.1585],
                    [119.3285, -2.1460],
                ],
                'rt2' => [
                    [119.3350, -2.1510],
                    [119.3445, -2.1510],
                    [119.3445, -2.1585],
                    [119.3350, -2.1585],
                    [119.3350, -2.1510],
                ],
            ],
        ];

        $result = [];
        foreach ($hamletSpecs as $key => $spec) {
            $hamlet = Hamlet::query()->firstOrCreate(
                ['village_id' => $village->id, 'name' => $spec['name']],
                ['uid' => (string) Str::ulid(), 'is_active' => true],
            );

            $rw = CommunityUnit::query()->firstOrCreate(
                ['hamlet_id' => $hamlet->id, 'number' => '001'],
                ['uid' => (string) Str::ulid(), 'name' => 'RW 001 '.$hamlet->name, 'is_active' => true],
            );

            $rt1 = NeighborhoodUnit::query()->firstOrCreate(
                ['hamlet_id' => $hamlet->id, 'rt' => '001', 'rw' => '001'],
                ['uid' => (string) Str::ulid(), 'community_unit_id' => $rw->id, 'is_active' => true],
            );
            if (! $rt1->community_unit_id) {
                $rt1->update(['community_unit_id' => $rw->id]);
            }

            $rt2 = NeighborhoodUnit::query()->firstOrCreate(
                ['hamlet_id' => $hamlet->id, 'rt' => '002', 'rw' => '001'],
                ['uid' => (string) Str::ulid(), 'community_unit_id' => $rw->id, 'is_active' => true],
            );
            if (! $rt2->community_unit_id) {
                $rt2->update(['community_unit_id' => $rw->id]);
            }

            $this->saveAreaGeometry($village->id, 'HAMLET', $spec['poly'], $operator->id, 'Batas '.$hamlet->name, $hamlet->id);
            $this->saveAreaGeometry($village->id, 'COMMUNITY', $spec['poly'], $operator->id, 'Batas RW 001 '.$hamlet->name, $hamlet->id, $rw->id);
            $this->saveAreaGeometry($village->id, 'NEIGHBORHOOD', $spec['rt1'], $operator->id, 'Batas RT 001 '.$hamlet->name, $hamlet->id, $rw->id, $rt1->id);
            $this->saveAreaGeometry($village->id, 'NEIGHBORHOOD', $spec['rt2'], $operator->id, 'Batas RT 002 '.$hamlet->name, $hamlet->id, $rw->id, $rt2->id);

            $result[$key] = ['hamlet' => $hamlet, 'rw' => $rw, 'rt1' => $rt1, 'rt2' => $rt2];
        }

        return $result;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $coords
     */
    private function saveAreaGeometry(
        int $villageId,
        string $areaLevel,
        array $coords,
        int $userId,
        string $notes,
        ?int $hamletId = null,
        ?int $communityUnitId = null,
        ?int $neighborhoodUnitId = null,
    ): void {
        $match = [
            'village_id' => $villageId,
            'area_level' => $areaLevel,
            'hamlet_id' => $hamletId,
            'community_unit_id' => $communityUnitId,
            'neighborhood_unit_id' => $neighborhoodUnitId,
            'is_current' => true,
        ];

        $existing = AdministrativeAreaGeometry::query()->where($match)->first();
        $geojson = [
            'type' => 'Polygon',
            'coordinates' => [$coords],
        ];
        $lats = collect($coords)->pluck(1);
        $lngs = collect($coords)->pluck(0);
        $centerLat = round((float) $lats->average(), 7);
        $centerLng = round((float) $lngs->average(), 7);
        $bounds = [
            'south' => round((float) $lats->min(), 7),
            'west' => round((float) $lngs->min(), 7),
            'north' => round((float) $lats->max(), 7),
            'east' => round((float) $lngs->max(), 7),
        ];

        if ($existing) {
            $existing->update([
                'geojson' => $geojson,
                'center_latitude' => $centerLat,
                'center_longitude' => $centerLng,
                'bounds' => $bounds,
                'source' => 'SEEDED',
                'notes' => $notes,
            ]);
        } else {
            AdministrativeAreaGeometry::query()->create(array_merge($match, [
                'uid' => (string) Str::ulid(),
                'geojson' => $geojson,
                'center_latitude' => $centerLat,
                'center_longitude' => $centerLng,
                'bounds' => $bounds,
                'source' => 'SEEDED',
                'version' => 1,
                'notes' => $notes,
                'created_by' => $userId,
            ]));
        }
    }

    /**
     * @param  array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>  $areas
     * @return array<int, array{card: FamilyCard, head: Resident}>
     */
    private function seedFamiliesAndLocations(Village $village, array $areas, User $operator): array
    {
        $rows = [
            // Dusun Tobadak Induk — permukiman padat di sekitar pusat desa (cocok tes cluster & spiderfy)
            ['induk', 'rt1', 'Ahmad Syarifuddin', 'Siti Rahmawati', 'Jl. Poros Tobadak No. 12', -2.14240, 119.33880],
            ['induk', 'rt1', 'Hendra Wijaya', 'Nurhayati', 'Jl. Poros Tobadak No. 14', -2.14258, 119.33905],
            ['induk', 'rt1', 'Muhammad Irfan', 'Kartini', 'Jl. Poros Tobadak No. 16', -2.14262, 119.33909],
            ['induk', 'rt1', 'Darwis Manggalatung', 'Hasnah', 'Jl. Pendidikan Tobadak No. 03', -2.14380, 119.34090],
            ['induk', 'rt1', 'Baharuddin Saleh', 'Murniati', 'Jl. Pendidikan Tobadak No. 07', -2.14415, 119.34135],
            ['induk', 'rt2', 'Samsul Bahri', 'Salmawati', 'Jl. Kantor Desa No. 02', -2.14690, 119.33920],
            ['induk', 'rt2', 'Rizaldy Rahman', 'Fitriani', 'Jl. Kantor Desa No. 05', -2.14715, 119.33945],
            ['induk', 'rt2', 'Arifuddin Latif', 'Rosmawati', 'Jl. Kantor Desa No. 09', -2.14720, 119.33948],
            ['induk', 'rt2', 'Mansyur Hakim', 'Jumriani', 'Jl. Pasar Tobadak No. 18', -2.14890, 119.34160],
            ['induk', 'rt2', 'Nasiruddin Taha', 'Nurlaila', 'Jl. Pasar Tobadak No. 21', -2.14940, 119.34220],

            // Dusun Tobadak Timur — sepanjang jalan tani & permukiman timur
            ['timur', 'rt1', 'Zulkifli Anwar', 'Marwah', 'Dusun Tobadak Timur RT 001 No. 04', -2.14220, 119.34720],
            ['timur', 'rt1', 'Firdaus Karim', 'Suryani', 'Dusun Tobadak Timur RT 001 No. 08', -2.14280, 119.34810],
            ['timur', 'rt1', 'Ruslan Effendi', 'Herawati', 'Dusun Tobadak Timur RT 001 No. 11', -2.14460, 119.35040],
            ['timur', 'rt1', 'Kaharuddin Musa', 'Nurmala', 'Dusun Tobadak Timur RT 001 No. 15', -2.14620, 119.35180],
            ['timur', 'rt2', 'Abdul Majid', 'Wahyuni', 'Dusun Tobadak Timur RT 002 No. 03', -2.15080, 119.34750],
            ['timur', 'rt2', 'Syahrul Ramadhan', 'Asriani', 'Dusun Tobadak Timur RT 002 No. 06', -2.15120, 119.34795],
            ['timur', 'rt2', 'Ilham Jaya', 'Yuliana', 'Dusun Tobadak Timur RT 002 No. 12', -2.15380, 119.35090],
            ['timur', 'rt2', 'Taufik Hidayat', 'Rahma', 'Dusun Tobadak Timur RT 002 No. 19', -2.15540, 119.35260],

            // Dusun Tobadak Sejahtera — kawasan selatan & barat
            ['sejahtera', 'rt1', 'Junaedi Akbar', 'Halimah', 'Dusun Tobadak Sejahtera RT 001 No. 02', -2.14920, 119.33160],
            ['sejahtera', 'rt1', 'Herman Saputra', 'Dewi Sartika', 'Dusun Tobadak Sejahtera RT 001 No. 05', -2.15010, 119.33240],
            ['sejahtera', 'rt1', 'Agus Salim', 'St. Aminah', 'Dusun Tobadak Sejahtera RT 001 No. 10', -2.15420, 119.33180],
            ['sejahtera', 'rt2', 'M. Yusuf Basri', 'Hasmawati', 'Dusun Tobadak Sejahtera RT 002 No. 01', -2.15310, 119.33790],
            ['sejahtera', 'rt2', 'Hamzah Kadir', 'Ramlah', 'Dusun Tobadak Sejahtera RT 002 No. 07', -2.15345, 119.33835],
            ['sejahtera', 'rt2', 'Sudirman Baco', 'Nurbaya', 'Dusun Tobadak Sejahtera RT 002 No. 14', -2.15610, 119.34120],
        ];

        $families = [];
        foreach ($rows as $idx => [$areaKey, $rtKey, $headName, $spouseName, $address, $lat, $lon]) {
            $seq = str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT);
            $kkNumber = '760601100320'.$seq;
            $area = $areas[$areaKey];
            $rt = $area[$rtKey];

            $card = FamilyCard::query()->updateOrCreate(
                ['number' => $kkNumber],
                [
                    'uid' => FamilyCard::query()->where('number', $kkNumber)->value('uid') ?? (string) Str::ulid(),
                    'address' => $address,
                    'postal_code' => '91563',
                    'village_id' => $village->id,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $rt->id,
                    'issued_date' => '2020-03-10',
                    'status' => 'ACTIVE',
                    'verification_status' => 'VERIFIED',
                    'verified_at' => now(),
                    'verified_by' => $operator->id,
                ],
            );

            $headNik = '760601010185'.$seq;
            $head = Resident::query()->updateOrCreate(
                ['nik' => $headNik],
                [
                    'uid' => Resident::query()->where('nik', $headNik)->value('uid') ?? (string) Str::ulid(),
                    'family_card_id' => $card->id,
                    'family_card_number' => $kkNumber,
                    'full_name' => $headName,
                    'gender' => 'MALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => sprintf('%04d-%02d-%02d', 1974 + ($idx % 18), 1 + ($idx % 12), 5 + ($idx % 20)),
                    'religion' => 'ISLAM',
                    'marital_status' => 'MARRIED',
                    'citizenship' => 'WNI',
                    'education' => $idx % 3 === 0 ? 'BACHELOR' : 'SENIOR_HIGH',
                    'occupation' => $idx % 2 === 0 ? 'Petani / Pekebun' : 'Wiraswasta',
                    'current_address' => $address,
                    'family_relationship' => 'HEAD',
                    'village_id' => $village->id,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $rt->id,
                    'bpjs_status' => $idx % 3 === 0 ? 'NON_PBI' : 'PBI',
                    'life_status' => 'ALIVE',
                    'verification_status' => 'VERIFIED',
                ],
            );

            $spouseNik = '760601450688'.$seq;
            Resident::query()->updateOrCreate(
                ['nik' => $spouseNik],
                [
                    'uid' => Resident::query()->where('nik', $spouseNik)->value('uid') ?? (string) Str::ulid(),
                    'family_card_id' => $card->id,
                    'family_card_number' => $kkNumber,
                    'full_name' => $spouseName,
                    'gender' => 'FEMALE',
                    'birth_place' => 'Mamuju Tengah',
                    'birth_date' => sprintf('%04d-%02d-%02d', 1978 + ($idx % 16), 1 + (($idx + 3) % 12), 8 + ($idx % 18)),
                    'religion' => 'ISLAM',
                    'marital_status' => 'MARRIED',
                    'citizenship' => 'WNI',
                    'education' => 'SENIOR_HIGH',
                    'occupation' => 'Ibu Rumah Tangga',
                    'current_address' => $address,
                    'family_relationship' => 'SPOUSE',
                    'village_id' => $village->id,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $rt->id,
                    'bpjs_status' => 'PBI',
                    'life_status' => 'ALIVE',
                    'verification_status' => 'VERIFIED',
                ],
            );

            $childNik = '760601120922'.$seq;
            Resident::query()->updateOrCreate(
                ['nik' => $childNik],
                [
                    'uid' => Resident::query()->where('nik', $childNik)->value('uid') ?? (string) Str::ulid(),
                    'family_card_id' => $card->id,
                    'family_card_number' => $kkNumber,
                    'full_name' => 'Ananda '.explode(' ', $headName)[0],
                    'gender' => $idx % 2 === 0 ? 'MALE' : 'FEMALE',
                    'birth_place' => 'Tobadak',
                    'birth_date' => now()->subMonths(14 + ($idx * 3))->toDateString(),
                    'religion' => 'ISLAM',
                    'marital_status' => 'SINGLE',
                    'citizenship' => 'WNI',
                    'education' => 'NONE',
                    'occupation' => 'Belum Bekerja',
                    'current_address' => $address,
                    'family_relationship' => 'CHILD',
                    'village_id' => $village->id,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $rt->id,
                    'bpjs_status' => 'PBI',
                    'life_status' => 'ALIVE',
                    'verification_status' => 'VERIFIED',
                ],
            );

            if ($card->head_resident_id !== $head->id) {
                $card->update(['head_resident_id' => $head->id]);
            }

            $existingLoc = FamilyCardLocation::query()
                ->where('family_card_id', $card->id)
                ->where('is_current', true)
                ->first();

            if ($existingLoc) {
                $existingLoc->update([
                    'village_id' => $village->id,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'accuracy_meters' => 5.0,
                    'source' => 'FIELD_SURVEY',
                    'notes' => 'Survei Pemetaan Rumah KK Desa Tobadak',
                ]);
            } else {
                FamilyCardLocation::query()->create([
                    'uid' => (string) Str::ulid(),
                    'family_card_id' => $card->id,
                    'village_id' => $village->id,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'accuracy_meters' => 5.0,
                    'source' => 'FIELD_SURVEY',
                    'notes' => 'Survei Pemetaan Rumah KK Desa Tobadak',
                    'is_current' => true,
                    'recorded_by' => $operator->id,
                    'recorded_at' => now(),
                ]);
            }

            $families[] = ['card' => $card, 'head' => $head];
        }

        return $families;
    }

    private function seedCitizenAccount(Resident $head): void
    {
        $role = Role::query()->where('code', 'masyarakat')->first();
        if (! $role) {
            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => 'warga.tobadak@mamujutengah.test'],
            [
                'uid' => User::query()->where('email', 'warga.tobadak@mamujutengah.test')->value('uid') ?? (string) Str::ulid(),
                'username' => 'warga_tobadak',
                'name' => $head->full_name,
                'phone' => '082395880099',
                'password' => Hash::make('password'),
                'resident_id' => $head->id,
                'is_active' => true,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ],
        );
        $user->roles()->sync([$role->id]);
    }

    /**
     * @param  array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>  $areas
     * @param  array<int, array{card: FamilyCard, head: Resident}>  $families
     */
    private function seedLandParcels(Village $village, array $areas, array $families, User $operator): void
    {
        $specs = [
            [
                'number' => 'TBD-001',
                'areaKey' => 'induk',
                'familyIdx' => 0,
                'areaSqm' => 1450.0,
                'cert' => 'SHM',
                'status' => 'VERIFIED',
                'issue' => 'CLEAR',
                'location' => 'Jl. Poros Tobadak, Dusun Tobadak Induk',
                'coords' => [[119.3372, -2.1415], [119.3385, -2.1415], [119.3385, -2.1426], [119.3372, -2.1426], [119.3372, -2.1415]],
                'clat' => -2.14205,
                'clon' => 119.33785,
            ],
            [
                'number' => 'TBD-002',
                'areaKey' => 'induk',
                'familyIdx' => 5,
                'areaSqm' => 2100.0,
                'cert' => 'SHM',
                'status' => 'VERIFIED',
                'issue' => 'CLEAR',
                'location' => 'Belakang Kantor Desa Tobadak',
                'coords' => [[119.3396, -2.1462], [119.3414, -2.1462], [119.3414, -2.1476], [119.3396, -2.1476], [119.3396, -2.1462]],
                'clat' => -2.14690,
                'clon' => 119.34050,
            ],
            [
                'number' => 'TBD-003',
                'areaKey' => 'timur',
                'familyIdx' => 10,
                'areaSqm' => 4800.0,
                'cert' => 'CERTIFIED',
                'status' => 'VERIFIED',
                'issue' => 'CLEAR',
                'location' => 'Lahan Kebun Sawit Dusun Tobadak Timur',
                'coords' => [[119.3468, -2.1430], [119.3492, -2.1430], [119.3492, -2.1450], [119.3468, -2.1450], [119.3468, -2.1430]],
                'clat' => -2.14400,
                'clon' => 119.34800,
            ],
            [
                'number' => 'TBD-004-SGK',
                'areaKey' => 'sejahtera',
                'familyIdx' => 18,
                'areaSqm' => 3250.0,
                'cert' => 'UNREGISTERED',
                'status' => 'DISPUTED',
                'issue' => 'DISPUTED',
                'location' => 'Batas Kebun Dusun Tobadak Sejahtera (Sengketa Batas)',
                'coords' => [[119.3308, -2.1512], [119.3330, -2.1512], [119.3330, -2.1530], [119.3308, -2.1530], [119.3308, -2.1512]],
                'clat' => -2.15210,
                'clon' => 119.33190,
            ],
        ];

        foreach ($specs as $s) {
            $area = $areas[$s['areaKey']];
            $owner = $families[$s['familyIdx']]['head'];

            $parcel = VillageLandParcel::query()->updateOrCreate(
                ['village_id' => $village->id, 'parcel_number' => $s['number']],
                [
                    'uid' => VillageLandParcel::query()->where('village_id', $village->id)->where('parcel_number', $s['number'])->value('uid') ?? (string) Str::ulid(),
                    'owner_type' => 'RESIDENT',
                    'resident_id' => $owner->id,
                    'owner_name' => $owner->full_name,
                    'total_area_sqm' => $s['areaSqm'],
                    'status' => $s['status'],
                    'version' => 1,
                    'hamlet_id' => $area['hamlet']->id,
                    'community_unit_id' => $area['rw']->id,
                    'neighborhood_unit_id' => $area['rt1']->id,
                    'location_text' => $s['location'],
                    'certification_status' => $s['cert'],
                    'issue_status' => $s['issue'],
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );

            $geom = VillageLandParcelGeometry::query()
                ->where('village_land_parcel_id', $parcel->id)
                ->where('is_current', true)
                ->first();

            $geojson = ['type' => 'Polygon', 'coordinates' => [$s['coords']]];
            $bounds = [
                'south' => min(array_column($s['coords'], 1)),
                'north' => max(array_column($s['coords'], 1)),
                'west' => min(array_column($s['coords'], 0)),
                'east' => max(array_column($s['coords'], 0)),
            ];

            if ($geom) {
                $geom->update([
                    'geojson' => $geojson,
                    'centroid_latitude' => $s['clat'],
                    'centroid_longitude' => $s['clon'],
                    'bounds' => $bounds,
                    'calculated_area_sqm' => $s['areaSqm'],
                ]);
            } else {
                VillageLandParcelGeometry::query()->create([
                    'uid' => (string) Str::ulid(),
                    'village_land_parcel_id' => $parcel->id,
                    'village_id' => $village->id,
                    'geojson' => $geojson,
                    'centroid_latitude' => $s['clat'],
                    'centroid_longitude' => $s['clon'],
                    'bounds' => $bounds,
                    'calculated_area_sqm' => $s['areaSqm'],
                    'declared_area_sqm' => $s['areaSqm'],
                    'method' => 'GPS_SURVEY',
                    'accuracy_meters' => 3.5,
                    'boundary_status' => 'VERIFIED',
                    'overlap_status' => 'NONE',
                    'version' => 1,
                    'is_current' => true,
                    'created_by' => $operator->id,
                    'verified_at' => now(),
                ]);
            }
        }
    }

    /**
     * @param  array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>  $areas
     */
    private function seedTaxObjects(Village $village, array $areas, User $operator): void
    {
        $classification = VillageTaxObjectClassification::query()->first()
            ?? VillageTaxObjectClassification::query()->create([
                'uid' => (string) Str::ulid(),
                'code' => 'PBB-RUMAH',
                'name' => 'Tanah & Bangunan Permukiman',
                'object_kind' => 'LAND_AND_BUILDING',
                'is_active' => true,
            ]);

        $objects = [
            ['76.06.010.003.001-0001.0', 'induk', 'Rumah & Kios Ahmad Syarifuddin', 'Jl. Poros Tobadak', 320, 120, -2.14245, 119.33890, 'VERIFIED'],
            ['76.06.010.003.001-0002.0', 'induk', 'Ruko Pasar Tobadak Blok A', 'Jl. Pasar Tobadak', 240, 180, -2.14865, 119.34145, 'VERIFIED'],
            ['76.06.010.003.001-0003.0', 'induk', 'Gudang Hasil Bumi Induk', 'Jl. Pasar Tobadak', 500, 260, -2.14925, 119.34205, 'PENDING'],
            ['76.06.010.003.002-0001.0', 'timur', 'Kebun Sawit Zulkifli Anwar', 'Dusun Tobadak Timur', 4200, 0, -2.14330, 119.34890, 'VERIFIED'],
            ['76.06.010.003.002-0002.0', 'timur', 'Rumah Tinggal Abdul Majid', 'Dusun Tobadak Timur RT 002', 350, 110, -2.15105, 119.34770, 'VERIFIED'],
            ['76.06.010.003.003-0001.0', 'sejahtera', 'Lahan Pekarangan Junaedi', 'Dusun Tobadak Sejahtera', 620, 95, -2.14980, 119.33210, 'PENDING'],
        ];

        foreach ($objects as [$nop, $areaKey, $name, $addr, $land, $bldg, $lat, $lon, $status]) {
            $area = $areas[$areaKey];
            VillageTaxObject::query()->updateOrCreate(
                ['village_id' => $village->id, 'object_number' => $nop],
                [
                    'uid' => VillageTaxObject::query()->where('village_id', $village->id)->where('object_number', $nop)->value('uid') ?? (string) Str::ulid(),
                    'classification_id' => $classification->id,
                    'name' => $name,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $area['rt1']->id,
                    'address_text' => $addr,
                    'land_area_sqm' => $land,
                    'building_area_sqm' => $bldg,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'verification_status' => $status,
                    'verified_by' => $status === 'VERIFIED' ? $operator->id : null,
                    'verified_at' => $status === 'VERIFIED' ? now() : null,
                    'version' => 1,
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }
    }

    private function seedAgricultureLands(Village $village): void
    {
        $lands = [
            ['AGR-TBD-01', 'Hamparan Sawah Irigasi Tobadak Induk', 35000, -2.14110, 119.33640, 'Sawah Irigasi Teknis'],
            ['AGR-TBD-02', 'Sentra Perkebunan Kelapa Sawit Timur', 62000, -2.14560, 119.35290, 'Kelapa Sawit Rakyat'],
            ['AGR-TBD-03', 'Kebun Kakao & Hortikultura Sejahtera', 28000, -2.15580, 119.33420, 'Kakao & Sayuran'],
            ['AGR-TBD-04', 'Lahan Jagung Hibrida Tobadak Selatan', 24000, -2.15660, 119.34260, 'Jagung Hibrida'],
        ];

        foreach ($lands as [$code, $name, $sqm, $lat, $lon, $notes]) {
            AgricultureLand::query()->updateOrCreate(
                ['village_id' => $village->id, 'code' => $code],
                [
                    'uid' => AgricultureLand::query()->where('village_id', $village->id)->where('code', $code)->value('uid') ?? (string) Str::ulid(),
                    'name' => $name,
                    'area_sqm' => $sqm,
                    'soil_type' => 'ALUVIAL',
                    'irrigation_type' => 'TEKNIS',
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'notes' => $notes,
                ],
            );
        }
    }

    /**
     * @param  array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>  $areas
     */
    private function seedHealthFacilities(Village $village, array $areas, User $operator): void
    {
        $puskesmasInst = Institution::query()->where('code', 'PKM-TOBADAK')->first();

        $facilities = [
            [
                'name' => 'UPTD Puskesmas Tobadak',
                'type' => 'PUSKESMAS',
                'areaKey' => 'induk',
                'address' => 'Jl. Poros Tobadak Km. 2, Dusun Tobadak Induk',
                'phone' => '0426-2701119',
                'hours' => '24 Jam (IGD & Rawat Inap)',
                'igd' => true,
                'bpjs' => true,
                'ambulance_count' => 2,
                'bed_count' => 12,
                'doctor_count' => 3,
                'midwife_count' => 5,
                'nurse_count' => 8,
                'has_inpatient' => true,
                'has_maternity' => true,
                'has_lab' => true,
                'has_pharmacy' => true,
                'available_services' => ['POLI_UMUM', 'POLI_GIGI', 'KIA_KB', 'IMUNISASI', 'GIZI_STUNTING', 'USG', 'OKSIGEN', 'VAKSINASI', 'HOME_VISIT'],
                'lat' => -2.14510,
                'lon' => 119.33960,
            ],
            [
                'name' => 'Pustu Tobadak Timur',
                'type' => 'PUSTU',
                'areaKey' => 'timur',
                'address' => 'Dusun Tobadak Timur RT 001',
                'phone' => '082395880111',
                'hours' => 'Senin–Sabtu 08:00–14:00',
                'igd' => false,
                'bpjs' => true,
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
                'lat' => -2.14780,
                'lon' => 119.34960,
            ],
            [
                'name' => 'Poskesdes Tobadak Sejahtera',
                'type' => 'POSKESDES',
                'areaKey' => 'sejahtera',
                'address' => 'Dusun Tobadak Sejahtera RT 001',
                'phone' => '082395880112',
                'hours' => 'Senin–Sabtu 08:00–13:00',
                'igd' => false,
                'bpjs' => true,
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
                'lat' => -2.15240,
                'lon' => 119.33380,
            ],
            [
                'name' => 'Posyandu Melati Tobadak Induk',
                'type' => 'POSYANDU',
                'areaKey' => 'induk',
                'address' => 'Balai Dusun Tobadak Induk RT 002',
                'phone' => '082395880113',
                'hours' => 'Tanggal 10 & 20 setiap bulan (08:00–12:00)',
                'igd' => false,
                'bpjs' => false,
                'ambulance_count' => 0,
                'bed_count' => 0,
                'doctor_count' => 0,
                'midwife_count' => 1,
                'nurse_count' => 0,
                'has_inpatient' => false,
                'has_maternity' => false,
                'has_lab' => false,
                'has_pharmacy' => false,
                'available_services' => ['IMUNISASI', 'GIZI_STUNTING', 'KIA_KB'],
                'lat' => -2.14815,
                'lon' => 119.34045,
            ],
        ];

        foreach ($facilities as $f) {
            HealthFacility::query()->updateOrCreate(
                ['village_id' => $village->id, 'name' => $f['name']],
                [
                    'uid' => HealthFacility::query()->where('village_id', $village->id)->where('name', $f['name'])->value('uid') ?? (string) Str::ulid(),
                    'hamlet_id' => $areas[$f['areaKey']]['hamlet']->id,
                    'institution_id' => $f['type'] === 'PUSKESMAS' ? $puskesmasInst?->id : null,
                    'facility_type' => $f['type'],
                    'address' => $f['address'],
                    'phone' => $f['phone'],
                    'operating_hours' => $f['hours'],
                    'has_igd' => $f['igd'],
                    'bpjs_partner' => $f['bpjs'],
                    'ambulance_count' => $f['ambulance_count'],
                    'bed_count' => $f['bed_count'],
                    'doctor_count' => $f['doctor_count'],
                    'midwife_count' => $f['midwife_count'],
                    'nurse_count' => $f['nurse_count'],
                    'has_inpatient' => $f['has_inpatient'],
                    'has_maternity' => $f['has_maternity'],
                    'has_lab' => $f['has_lab'],
                    'has_pharmacy' => $f['has_pharmacy'],
                    'available_services' => $f['available_services'],
                    'is_active' => true,
                    'latitude' => $f['lat'],
                    'longitude' => $f['lon'],
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }
    }

    /**
     * @param  array<string, array{hamlet: Hamlet, rw: CommunityUnit, rt1: NeighborhoodUnit, rt2: NeighborhoodUnit}>  $areas
     * @param  array<int, array{card: FamilyCard, head: Resident}>  $families
     */
    private function seedComplaints(Village $village, array $areas, array $families, User $operator): void
    {
        $category = ComplaintCategory::query()->first();
        if (! $category) {
            $category = ComplaintCategory::query()->create([
                'uid' => (string) Str::ulid(),
                'code' => 'INFRASTRUKTUR',
                'name' => 'Infrastruktur & Jalan Desa',
                'is_active' => true,
            ]);
        }

        $items = [
            ['PGD-TBD-2026-0001', 'induk', 'NORMAL', 'HIGH', 'Lampu Jalan Poros Tobadak Padam', 'Tiga titik lampu penerangan jalan di dekat pertigaan pasar padam sejak 3 hari lalu.', -2.14840, 119.34120],
            ['PGD-TBD-2026-0002', 'induk', 'NORMAL', 'MEDIUM', 'Saluran Drainase Pasar Tersumbat', 'Drainase sisi timur pasar meluap saat hujan deras dan menggenangi badan jalan.', -2.14858, 119.34138],
            ['PGD-TBD-2026-0003', 'induk', 'EMERGENCY', 'EMERGENCY', 'Pohon Tumbang Menutup Jalan Poros Tobadak', 'Pohon besar tumbang akibat angin kencang dan menghalangi akses kendaraan di Jl. Poros Tobadak.', -2.14310, 119.33930],
            ['PGD-TBD-2026-0004', 'timur', 'NORMAL', 'HIGH', 'Jembatan Kayu Tani Tobadak Timur Rusak', 'Papan jembatan akses pengangkutan hasil panen patah di bagian tengah.', -2.15020, 119.34860],
            ['PGD-TBD-2026-0005', 'sejahtera', 'EMERGENCY', 'EMERGENCY', 'Genangan Banjir di RT 001 Sejahtera', 'Luapan sungai kecil masuk ke pekarangan 5 rumah warga di Dusun Tobadak Sejahtera.', -2.15360, 119.33290],
            ['PGD-TBD-2026-0006', 'sejahtera', 'NORMAL', 'MEDIUM', 'Pipa Air Bersih Bocor di Simpang RT 002', 'Pipa distribusi air bersih mengalami kebocoran di pinggir jalan dusun.', -2.15410, 119.33880],
        ];

        foreach ($items as $idx => [$ticket, $areaKey, $urgency, $priority, $title, $desc, $lat, $lon]) {
            $area = $areas[$areaKey];
            $reporter = $families[$idx]['head'];

            Complaint::query()->updateOrCreate(
                ['ticket_number' => $ticket],
                [
                    'uid' => Complaint::query()->where('ticket_number', $ticket)->value('uid') ?? (string) Str::ulid(),
                    'village_id' => $village->id,
                    'reporter_resident_id' => $reporter->id,
                    'registered_by' => $operator->id,
                    'submission_channel' => 'WEB',
                    'type' => 'COMPLAINT',
                    'complaint_category_id' => $category->id,
                    'priority' => $priority,
                    'urgency' => $urgency,
                    'confidentiality' => 'PUBLIC',
                    'title' => $title,
                    'description' => $desc,
                    'hamlet_id' => $area['hamlet']->id,
                    'neighborhood_unit_id' => $area['rt1']->id,
                    'location_text' => $area['hamlet']->name.', Desa Tobadak',
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'verification_sla_hours' => 24,
                    'resolution_sla_hours' => 72,
                    'received_at' => now()->subHours(4 + $idx),
                    'submitted_at' => now()->subHours(4 + $idx),
                    'status' => 'VERIFIED',
                    'created_by' => $operator->id,
                    'updated_by' => $operator->id,
                ],
            );
        }
    }
}
