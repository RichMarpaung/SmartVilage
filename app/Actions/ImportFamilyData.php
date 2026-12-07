<?php

namespace App\Actions;

use App\Models\FamilyCard;
use App\Models\FamilyPlanningRecord;
use App\Models\FamilyResilienceRecord;
use App\Models\FamilySocioeconomicProfile;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportFamilyData
{
    public function handle(User $actor, UploadedFile|string $file, ?int $targetVillageId = null): array
    {
        abort_unless($actor->hasPermission('population.create'), 403);

        $villageId = $this->resolveVillageId($actor, $targetVillageId);
        $filePath = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        if ($highestRow < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel kosong atau tidak memiliki baris data.',
            ]);
        }

        $headerRow = 1;
        $headers = [];
        for ($col = 1; $col <= 60; $col++) {
            $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
            if ($val !== '') {
                $headers[$this->normalizeKey($val)] = $col;
            }
        }

        // If row 1 did not contain 'nomor_kk', check row 2
        if (! isset($headers['nomor_kk']) && ! isset($headers['no_kk'])) {
            $headerRow = 2;
            $headers = [];
            for ($col = 1; $col <= 60; $col++) {
                $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
                if ($val !== '') {
                    $headers[$this->normalizeKey($val)] = $col;
                }
            }
        }

        $kkCol = $headers['nomor_kk'] ?? $headers['no_kk'] ?? null;
        $nikCol = $headers['nik'] ?? $headers['nomor_nik'] ?? null;

        if (! $kkCol || ! $nikCol) {
            throw ValidationException::withMessages([
                'import_file' => 'Kolom Nomor KK dan NIK wajib ada di baris kepala tabel (header).',
            ]);
        }

        $startRow = $headerRow + 1;
        $groupedRows = [];
        $validationErrors = [];

        for ($row = $startRow; $row <= $highestRow; $row++) {
            $kkRaw = trim((string) $worksheet->getCell([$kkCol, $row])->getValue());
            $nikRaw = trim((string) $worksheet->getCell([$nikCol, $row])->getValue());

            if ($kkRaw === '' && $nikRaw === '') {
                continue;
            }

            $kk = preg_replace('/\D/', '', $kkRaw);
            $nik = preg_replace('/\D/', '', $nikRaw);

            if (strlen($kk) !== 16) {
                $validationErrors[] = "Baris {$row}: Nomor KK '{$kkRaw}' tidak valid (harus 16 digit).";
            }
            if (strlen($nik) !== 16) {
                $validationErrors[] = "Baris {$row}: NIK '{$nikRaw}' tidak valid (harus 16 digit).";
            }

            $rowData = [];
            foreach ($headers as $key => $colIndex) {
                $cellVal = $worksheet->getCell([$colIndex, $row])->getValue();
                $rowData[$key] = is_string($cellVal) ? trim($cellVal) : $cellVal;
            }
            $rowData['_row_index'] = $row;
            $rowData['kk_clean'] = $kk;
            $rowData['nik_clean'] = $nik;

            $groupedRows[$kk][] = $rowData;
        }

        if (! empty($validationErrors)) {
            throw ValidationException::withMessages([
                'import_file' => implode(' | ', array_slice($validationErrors, 0, 5)).(count($validationErrors) > 5 ? ' ... dan '.(count($validationErrors) - 5).' kesalahan lainnya.' : ''),
            ]);
        }

        if (empty($groupedRows)) {
            throw ValidationException::withMessages([
                'import_file' => 'Tidak ditemukan data keluarga yang valid untuk diimpor.',
            ]);
        }

        $importedFamilies = 0;
        $updatedFamilies = 0;
        $importedResidents = 0;
        $updatedResidents = 0;

        DB::transaction(function () use (
            $groupedRows, $villageId, $actor,
            &$importedFamilies, &$updatedFamilies, &$importedResidents, &$updatedResidents
        ) {
            foreach ($groupedRows as $kkNumber => $members) {
                $firstRow = $members[0];

                // 1. Resolve Hamlet & NeighborhoodUnit if provided
                $dusunName = $firstRow['dusun'] ?? $firstRow['nama_dusun'] ?? null;
                $hamletId = null;
                if ($dusunName) {
                    $hamlet = Hamlet::firstOrCreate(
                        ['village_id' => $villageId, 'name' => mb_strtoupper($dusunName)],
                        ['uid' => (string) Str::ulid()]
                    );
                    $hamletId = $hamlet->id;
                }

                $rt = isset($firstRow['rt']) ? str_pad(preg_replace('/\D/', '', (string) $firstRow['rt']), 3, '0', STR_PAD_LEFT) : null;
                $rw = isset($firstRow['rw']) ? str_pad(preg_replace('/\D/', '', (string) $firstRow['rw']), 3, '0', STR_PAD_LEFT) : null;
                $neighborhoodUnitId = null;
                if ($hamletId && $rt && $rw) {
                    $nu = NeighborhoodUnit::firstOrCreate(
                        ['hamlet_id' => $hamletId, 'rt' => $rt, 'rw' => $rw],
                        ['uid' => (string) Str::ulid()]
                    );
                    $neighborhoodUnitId = $nu->id;
                }

                $address = $firstRow['alamat'] ?? $firstRow['alamat_ktp'] ?? 'Desa '.Village::find($villageId)?->name;
                $postalCode = $firstRow['kode_pos'] ?? null;
                $issuedDate = $this->parseDate($firstRow['tanggal_terbit_kk'] ?? $firstRow['tanggal_terbit'] ?? null);

                // 2. Find or Create FamilyCard
                $card = FamilyCard::query()->where('number', $kkNumber)->first();
                if ($card) {
                    $card->update([
                        'address' => $address,
                        'postal_code' => $postalCode ?: $card->postal_code,
                        'village_id' => $villageId,
                        'hamlet_id' => $hamletId ?: $card->hamlet_id,
                        'neighborhood_unit_id' => $neighborhoodUnitId ?: $card->neighborhood_unit_id,
                        'issued_date' => $issuedDate ?: $card->issued_date,
                        'registered_at' => $card->registered_at ?: now()->toDateString(),
                        'surveyor_name' => $card->surveyor_name ?: $actor->name,
                        'status' => 'ACTIVE',
                    ]);
                    $updatedFamilies++;
                } else {
                    $card = FamilyCard::create([
                        'uid' => (string) Str::ulid(),
                        'number' => $kkNumber,
                        'address' => $address,
                        'postal_code' => $postalCode,
                        'village_id' => $villageId,
                        'hamlet_id' => $hamletId,
                        'neighborhood_unit_id' => $neighborhoodUnitId,
                        'issued_date' => $issuedDate ?: now()->toDateString(),
                        'registered_at' => now()->toDateString(),
                        'surveyor_name' => $actor->name,
                        'verification_status' => 'VERIFIED',
                        'verified_at' => now(),
                        'verified_by' => $actor->id,
                        'status' => 'ACTIVE',
                    ]);
                    $importedFamilies++;
                }

                $headResidentId = null;

                // 3. Process Members
                foreach ($members as $mRow) {
                    $nik = $mRow['nik_clean'];
                    $name = mb_strtoupper($mRow['nama_lengkap'] ?? $mRow['nama'] ?? 'PENDUDUK '.$nik);
                    $relRaw = mb_strtoupper($mRow['hubungan_keluarga'] ?? $mRow['shdk'] ?? $mRow['hubungan'] ?? 'OTHER');
                    $rel = $this->normalizeRelationship($relRaw);
                    $genderRaw = mb_strtoupper($mRow['jenis_kelamin'] ?? $mRow['jk'] ?? 'L');
                    $gender = str_starts_with($genderRaw, 'P') || $genderRaw === 'PEREMPUAN' || $genderRaw === 'WANITA' ? 'P' : 'L';
                    $birthPlace = $mRow['tempat_lahir'] ?? 'Mamuju Tengah';
                    $birthDate = $this->parseDate($mRow['tanggal_lahir'] ?? null) ?? '1990-01-01';
                    $religion = mb_strtoupper($mRow['agama'] ?? 'ISLAM');
                    $marital = $this->normalizeMaritalStatus($mRow['status_perkawinan'] ?? $mRow['status_kawin'] ?? 'BELUM KAWIN');
                    $occupation = $mRow['pekerjaan'] ?? 'BELUM/TIDAK BEKERJA';
                    $education = $mRow['pendidikan'] ?? 'TAMAT SD / SEDERAJAT';
                    $eduStatus = $this->normalizeEducationStatus($mRow['status_pendidikan'] ?? null);
                    $monthlyIncome = isset($mRow['penghasilan_bulanan']) ? (int) preg_replace('/\D/', '', (string) $mRow['penghasilan_bulanan']) : null;
                    $phone = $mRow['nomor_hp'] ?? $mRow['telepon'] ?? null;
                    $bloodType = mb_strtoupper($mRow['golongan_darah'] ?? $mRow['gol_darah'] ?? 'TIDAK TAHU');
                    $bpjsNumber = $mRow['nomor_bpjs'] ?? $mRow['no_bpjs'] ?? null;
                    $bpjsStatus = $this->normalizeBpjsStatus($mRow['status_bpjs'] ?? null, $bpjsNumber);
                    $chronicDisease = $mRow['penyakit_kronis'] ?? null;
                    $healthcareFacility = $mRow['faskes_rujukan'] ?? $mRow['faskes'] ?? null;
                    $hasDisability = in_array(mb_strtoupper((string) ($mRow['disabilitas'] ?? '')), ['YA', '1', 'TRUE', 'ADA'], true);
                    $disabilityDesc = $hasDisability ? ($mRow['jenis_disabilitas'] ?? 'Disabilitas Fisik/Sensorik') : null;
                    $npwp = $mRow['npwp'] ?? $mRow['nomor_npwp'] ?? null;

                    $resident = Resident::query()->where('nik', $nik)->first();
                    $residentData = [
                        'family_card_number' => $card->number,
                        'family_card_id' => $card->id,
                        'full_name' => $name,
                        'gender' => $gender,
                        'birth_place' => $birthPlace,
                        'birth_date' => $birthDate,
                        'religion' => $religion,
                        'marital_status' => $marital,
                        'family_relationship' => $rel,
                        'occupation' => $occupation,
                        'education' => $education,
                        'education_status' => $eduStatus,
                        'monthly_income' => $monthlyIncome,
                        'contact_phone' => $phone,
                        'blood_type' => $bloodType,
                        'bpjs_number' => $bpjsNumber,
                        'bpjs_status' => $bpjsStatus,
                        'chronic_disease' => $chronicDisease,
                        'healthcare_facility' => $healthcareFacility,
                        'has_disability' => $hasDisability,
                        'disability_description' => $disabilityDesc,
                        'npwp_number' => $npwp,
                        'current_address' => $address,
                        'village_id' => $villageId,
                        'hamlet_id' => $hamletId,
                        'neighborhood_unit_id' => $neighborhoodUnitId,
                        'resident_status' => 'tetap',
                        'verification_status' => 'VERIFIED',
                        'verified_at' => now(),
                        'verified_by' => $actor->id,
                    ];

                    if ($resident) {
                        $resident->update($residentData);
                        $updatedResidents++;
                    } else {
                        $residentData['uid'] = (string) Str::ulid();
                        $residentData['nik'] = $nik;
                        $resident = Resident::create($residentData);
                        $importedResidents++;
                    }

                    if ($rel === 'HEAD') {
                        $headResidentId = $resident->id;
                    }
                }

                if ($headResidentId) {
                    $card->update(['head_resident_id' => $headResidentId]);
                }

                // 4. Housing & Socioeconomic Profile
                $dwellingStatus = $firstRow['status_rumah'] ?? $firstRow['kepemilikan_rumah'] ?? 'MILIK_SENDIRI';
                $houseType = $firstRow['jenis_rumah'] ?? null;
                $buildingArea = isset($firstRow['luas_bangunan']) ? (float) $firstRow['luas_bangunan'] : null;
                $landArea = isset($firstRow['luas_tanah']) ? (float) $firstRow['luas_tanah'] : null;
                $roomCount = isset($firstRow['jumlah_kamar']) ? (int) $firstRow['jumlah_kamar'] : null;
                $waterSource = $firstRow['sumber_air'] ?? 'SUMUR_TERLINDUNG';
                $latrineType = $firstRow['sanitasi'] ?? $firstRow['jamban'] ?? 'SENDIRI';
                $electric = $firstRow['daya_listrik'] ?? '900 VA';
                $hasInternet = in_array(mb_strtoupper((string) ($firstRow['internet'] ?? '')), ['YA', '1', 'TRUE', 'ADA'], true);
                $welfare = $this->normalizeWelfareCategory($firstRow['kategori_sejahtera'] ?? null);

                $latestProfile = $card->socioeconomicProfiles()->latest('version')->first();
                $profileVersion = ($latestProfile?->version ?? 0) + 1;

                FamilySocioeconomicProfile::create([
                    'uid' => (string) Str::ulid(),
                    'family_card_id' => $card->id,
                    'version' => $profileVersion,
                    'assessed_at' => now()->toDateString(),
                    'source' => 'IMPOR_EXCEL_DDK',
                    'enumerator_name' => $actor->name,
                    'family_size' => count($members),
                    'dwelling_status' => $dwellingStatus,
                    'house_type' => $houseType,
                    'building_area_sqm' => $buildingArea,
                    'land_area_sqm' => $landArea,
                    'room_count' => $roomCount,
                    'occupant_count' => count($members),
                    'drinking_water_source' => $waterSource,
                    'sanitation' => $latrineType,
                    'latrine_type' => $latrineType,
                    'electricity_source' => 'PLN',
                    'electricity_power_va' => $electric,
                    'has_internet' => $hasInternet,
                    'welfare_category' => $welfare,
                    'created_by' => $actor->id,
                ]);

                // 5. Family Planning (KB) Record
                $isPus = in_array(mb_strtoupper((string) ($firstRow['status_pus'] ?? $firstRow['pus'] ?? '')), ['YA', '1', 'TRUE'], true);
                $isAcceptor = in_array(mb_strtoupper((string) ($firstRow['peserta_kb'] ?? '')), ['YA', '1', 'TRUE'], true);
                $contraceptive = $firstRow['jenis_kontrasepsi'] ?? ($isAcceptor ? 'SUNTIK' : null);

                if ($isPus || $isAcceptor || $contraceptive) {
                    FamilyPlanningRecord::create([
                        'uid' => (string) Str::ulid(),
                        'family_card_id' => $card->id,
                        'is_pus' => $isPus,
                        'is_acceptor' => $isAcceptor,
                        'contraceptive_type' => $contraceptive,
                        'assessed_at' => now()->toDateString(),
                        'living_children_count' => count(array_filter($members, fn ($m) => $this->normalizeRelationship($m['hubungan_keluarga'] ?? '') === 'CHILD')),
                        'created_by' => $actor->id,
                    ]);
                }

                // 6. Family Resilience Record
                $joinsBkb = in_array(mb_strtoupper((string) ($firstRow['ikut_bkb'] ?? '')), ['YA', '1', 'TRUE'], true);
                $joinsBkr = in_array(mb_strtoupper((string) ($firstRow['ikut_bkr'] ?? '')), ['YA', '1', 'TRUE'], true);
                $joinsBkl = in_array(mb_strtoupper((string) ($firstRow['ikut_bkl'] ?? '')), ['YA', '1', 'TRUE'], true);
                $joinsUppka = in_array(mb_strtoupper((string) ($firstRow['ikut_uppka'] ?? '')), ['YA', '1', 'TRUE'], true);
                $joinsPikr = in_array(mb_strtoupper((string) ($firstRow['ikut_pik_r'] ?? '')), ['YA', '1', 'TRUE'], true);

                if ($welfare || $joinsBkb || $joinsBkr || $joinsBkl || $joinsUppka || $joinsPikr) {
                    FamilyResilienceRecord::create([
                        'uid' => (string) Str::ulid(),
                        'family_card_id' => $card->id,
                        'welfare_category' => $welfare ?: 'SEJAHTERA_I',
                        'joins_bkb' => $joinsBkb,
                        'joins_bkr' => $joinsBkr,
                        'joins_bkl' => $joinsBkl,
                        'joins_uppka' => $joinsUppka,
                        'joins_pik_r' => $joinsPikr,
                        'assessed_at' => now()->toDateString(),
                        'created_by' => $actor->id,
                    ]);
                }
            }

            app(RecordUserActivity::class)->handle(
                $actor,
                'DDK_EXCEL_IMPORTED',
                "Impor massal DDK: {$importedFamilies} KK baru, {$updatedFamilies} KK diperbarui, {$importedResidents} penduduk baru, {$updatedResidents} penduduk diperbarui.",
                Village::find($villageId),
                after: [
                    'imported_families' => $importedFamilies,
                    'updated_families' => $updatedFamilies,
                    'imported_residents' => $importedResidents,
                    'updated_residents' => $updatedResidents,
                ],
                villageId: $villageId
            );
        });

        return [
            'success' => true,
            'imported_families' => $importedFamilies,
            'updated_families' => $updatedFamilies,
            'imported_residents' => $importedResidents,
            'updated_residents' => $updatedResidents,
        ];
    }

    private function resolveVillageId(User $actor, ?int $targetVillageId): int
    {
        if ($actor->scope_type === 'village' && $actor->scope_id) {
            return (int) $actor->scope_id;
        }

        if ($targetVillageId) {
            $village = Village::findOrFail($targetVillageId);
            if ($actor->scope_type === 'district' && (int) $village->district_id !== (int) $actor->scope_id) {
                abort(403, 'Akses di luar wilayah kecamatan.');
            }

            return $village->id;
        }

        // Fallback to first accessible village
        $fallback = Village::query()->first();
        abort_unless($fallback, 422, 'Tidak ada data desa terdaftar.');

        return $fallback->id;
    }

    private function normalizeKey(string $key): string
    {
        $clean = strtolower(trim($key));
        $clean = preg_replace('/[^a-z0-9_]/', '_', $clean);

        return trim(preg_replace('/_+/', '_', $clean), '_');
    }

    private function normalizeRelationship(string $value): string
    {
        $val = mb_strtoupper(trim($value));
        if (str_contains($val, 'KEPALA') || $val === 'HEAD') {
            return 'HEAD';
        }
        if (str_contains($val, 'SUAMI') || $val === 'HUSBAND') {
            return 'HUSBAND';
        }
        if (str_contains($val, 'ISTRI') || $val === 'WIFE') {
            return 'WIFE';
        }
        if (str_contains($val, 'ANAK') || $val === 'CHILD') {
            return 'CHILD';
        }
        if (str_contains($val, 'MENANTU') || $val === 'IN_LAW') {
            return 'IN_LAW';
        }
        if (str_contains($val, 'CUCU') || $val === 'GRANDCHILD') {
            return 'GRANDCHILD';
        }
        if (str_contains($val, 'ORANG TUA') || str_contains($val, 'AYAH') || str_contains($val, 'IBU') || $val === 'PARENT') {
            return 'PARENT';
        }
        if (str_contains($val, 'MERTUA') || $val === 'PARENT_IN_LAW') {
            return 'PARENT_IN_LAW';
        }
        if (str_contains($val, 'FAMILI') || $val === 'OTHER_FAMILY') {
            return 'OTHER_FAMILY';
        }
        if (str_contains($val, 'PEMBANTU') || $val === 'MAID') {
            return 'MAID';
        }

        return 'OTHER';
    }

    private function normalizeMaritalStatus(string $value): string
    {
        $val = mb_strtoupper(trim($value));
        if (str_contains($val, 'BELUM') || $val === 'SINGLE') {
            return 'BELUM KAWIN';
        }
        if (str_contains($val, 'CERAI HIDUP') || $val === 'DIVORCED') {
            return 'CERAI HIDUP';
        }
        if (str_contains($val, 'CERAI MATI') || $val === 'WIDOWED') {
            return 'CERAI MATI';
        }
        if (str_contains($val, 'KAWIN') || $val === 'MARRIED') {
            return 'KAWIN';
        }

        return 'BELUM KAWIN';
    }

    private function normalizeEducationStatus(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        $val = mb_strtoupper(trim($value));
        if (str_contains($val, 'BELUM') || str_contains($val, 'TIDAK')) {
            return 'BELUM_SEKOLAH';
        }
        if (str_contains($val, 'SEDANG') || str_contains($val, 'AKTIF')) {
            return 'SEDANG_SEKOLAH';
        }
        if (str_contains($val, 'PUTUS')) {
            return 'PUTUS_SEKOLAH';
        }
        if (str_contains($val, 'TAMAT') || str_contains($val, 'LULUS')) {
            return 'TAMAT';
        }

        return 'TAMAT';
    }

    private function normalizeBpjsStatus(?string $value, ?string $number): ?string
    {
        if (! $number && ! $value) {
            return 'NONE';
        }
        if (! $value) {
            return 'ACTIVE';
        }
        $val = mb_strtoupper(trim($value));
        if (str_contains($val, 'PBI')) {
            return 'PBI';
        }
        if (str_contains($val, 'AKTIF') || $val === 'ACTIVE') {
            return 'ACTIVE';
        }
        if (str_contains($val, 'TIDAK AKTIF') || $val === 'INACTIVE') {
            return 'INACTIVE';
        }

        return 'ACTIVE';
    }

    private function normalizeWelfareCategory(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        $val = mb_strtoupper(trim($value));
        if (str_contains($val, 'PRA')) {
            return 'PRA_SEJAHTERA';
        }
        if (str_contains($val, 'III PLUS') || str_contains($val, '3+')) {
            return 'SEJAHTERA_III_PLUS';
        }
        if (str_contains($val, 'III') || str_contains($val, '3')) {
            return 'SEJAHTERA_III';
        }
        if (str_contains($val, 'II') || str_contains($val, '2')) {
            return 'SEJAHTERA_II';
        }
        if (str_contains($val, 'I') || str_contains($val, '1')) {
            return 'SEJAHTERA_I';
        }

        return 'SEJAHTERA_I';
    }

    private function parseDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Throwable) {
                // fall through
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
