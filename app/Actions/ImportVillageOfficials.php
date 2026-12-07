<?php

namespace App\Actions;

use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\Position;
use App\Models\Resident;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Support\AdministrationScope;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportVillageOfficials
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
        private readonly ManageOfficialAccess $officialAccess,
    ) {}

    public function handle(User $actor, UploadedFile|string $file, ?int $targetVillageId = null): array
    {
        abort_unless(
            $actor->hasPermission('pemerintah_desa.manage') || $actor->hasPermission('aparatur_pemerintah_desa.manage'),
            403,
        );

        $villageId = $targetVillageId ?: ($actor->scope_type === 'village' ? (int) $actor->scope_id : null);
        if (! $villageId) {
            $villageId = Village::query()->value('id');
        }
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        $filePath = $file instanceof UploadedFile ? ($file->getRealPath() ?: $file->getPathname()) : $file;
        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        if ($highestRow < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel kosong atau tidak memiliki baris data aparatur.',
            ]);
        }

        // Detect header row (row 1 or row 2)
        $headerRow = 1;
        $headers = $this->extractHeaders($worksheet, 1);
        if (! isset($headers['jabatan']) && ! isset($headers['nama']) && ! isset($headers['nama_pejabat'])) {
            $headerRow = 2;
            $headers = $this->extractHeaders($worksheet, 2);
        }

        $jabatanCol = $headers['jabatan'] ?? $headers['kode_jabatan'] ?? $headers['posisi'] ?? null;
        $namaCol = $headers['nama_pejabat'] ?? $headers['nama_lengkap'] ?? $headers['nama'] ?? null;
        $nikCol = $headers['nik'] ?? $headers['nomor_nik'] ?? null;
        $skCol = $headers['nomor_sk'] ?? $headers['nomor_sk_pengangkatan'] ?? $headers['no_sk'] ?? null;

        if (! $jabatanCol || (! $namaCol && ! $nikCol)) {
            throw ValidationException::withMessages([
                'import_file' => 'Format file tidak sesuai. Kolom "Jabatan" dan "Nama Pejabat" / "NIK" wajib ada di baris judul.',
            ]);
        }

        // Cache positions
        $positions = Position::query()
            ->where('is_active', true)
            ->whereIn('organization_group', ['VILLAGE_GOVERNMENT', 'BPD'])
            ->get();

        // Cache hamlets for this village
        $hamlets = Hamlet::query()->where('village_id', $villageId)->get()->keyBy(fn ($h) => strtoupper(trim($h->name)));

        $imported = 0;
        $updated = 0;
        $rowsProcessed = 0;
        $errors = [];

        DB::transaction(function () use (
            $worksheet, $headerRow, $highestRow, $headers, $villageId, $actor,
            $positions, $hamlets,
            &$imported, &$updated, &$rowsProcessed, &$errors
        ) {
            for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
                $jabatanVal = trim((string) $worksheet->getCell([$headers['jabatan'] ?? $headers['kode_jabatan'] ?? $headers['posisi'], $row])->getValue());
                $namaVal = isset($headers['nama_pejabat']) || isset($headers['nama_lengkap']) || isset($headers['nama'])
                    ? trim((string) $worksheet->getCell([$headers['nama_pejabat'] ?? $headers['nama_lengkap'] ?? $headers['nama'], $row])->getValue())
                    : '';
                $nikVal = isset($headers['nik']) || isset($headers['nomor_nik'])
                    ? trim((string) $worksheet->getCell([$headers['nik'] ?? $headers['nomor_nik'], $row])->getValue())
                    : '';

                if ($jabatanVal === '' && $namaVal === '' && $nikVal === '') {
                    continue; // Skip blank rows
                }

                $rowsProcessed++;

                // Resolve position
                $position = $this->resolvePosition($jabatanVal, $positions);
                if (! $position) {
                    $errors[] = "Baris {$row}: Jabatan \"{$jabatanVal}\" tidak dikenali dalam sistem.";
                    continue;
                }

                // Resolve resident or external
                $resident = null;
                if ($nikVal !== '') {
                    $resident = Resident::query()
                        ->where('village_id', $villageId)
                        ->where('nik', $nikVal)
                        ->first();
                }

                if (! $resident && $namaVal === '') {
                    $errors[] = "Baris {$row}: Nama pejabat wajib diisi jika NIK tidak ditemukan di data penduduk desa.";
                    continue;
                }

                $sourceType = $resident ? 'RESIDENT' : 'EXTERNAL';
                $officialName = $resident ? $resident->full_name : $namaVal;

                // Additional fields
                $niap = $this->getCellValue($worksheet, $headers, ['niap', 'nomor_niap'], $row);
                $nip = $this->getCellValue($worksheet, $headers, ['nip', 'nomor_nip'], $row);
                $gender = $resident ? $resident->gender : ($this->getCellValue($worksheet, $headers, ['jenis_kelamin', 'jk', 'gender'], $row) ?: 'L');
                if ($gender) {
                    $gender = strtoupper(substr(trim($gender), 0, 1)) === 'P' ? 'P' : 'L';
                }
                $birthPlace = $resident ? $resident->birth_place : $this->getCellValue($worksheet, $headers, ['tempat_lahir'], $row);
                $birthDate = $resident ? $resident->birth_date?->format('Y-m-d') : $this->parseDateValue($this->getRawCell($worksheet, $headers, ['tanggal_lahir'], $row));
                $religion = $resident ? $resident->religion : ($this->getCellValue($worksheet, $headers, ['agama'], $row) ?: 'ISLAM');
                $rankGrade = $this->getCellValue($worksheet, $headers, ['pangkat_golongan', 'pangkat', 'golongan'], $row);
                $lastEducation = $resident ? $resident->education : ($this->getCellValue($worksheet, $headers, ['pendidikan_terakhir', 'pendidikan'], $row) ?: 'SLTA / SEDERAJAT');

                // Decisions
                $skNumber = $this->getCellValue($worksheet, $headers, ['nomor_sk', 'nomor_sk_pengangkatan', 'no_sk'], $row) ?: 'SK/DESA/'.date('Y').'/'.$row;
                $skDate = $this->parseDateValue($this->getRawCell($worksheet, $headers, ['tanggal_sk', 'tanggal_sk_pengangkatan'], $row)) ?: now()->format('Y-m-d');
                $startedAt = $this->parseDateValue($this->getRawCell($worksheet, $headers, ['tanggal_mulai', 'mulai_tugas', 'tmt_mulai'], $row)) ?: $skDate;

                // Status & Ending
                $endedAt = $this->parseDateValue($this->getRawCell($worksheet, $headers, ['tanggal_selesai', 'selesai_tugas', 'tmt_selesai'], $row));
                $dismissalSk = $this->getCellValue($worksheet, $headers, ['nomor_sk_pemberhentian', 'sk_pemberhentian'], $row);
                $dismissalDate = $this->parseDateValue($this->getRawCell($worksheet, $headers, ['tanggal_sk_pemberhentian'], $row));
                $rawStatus = strtoupper($this->getCellValue($worksheet, $headers, ['status', 'status_jabatan'], $row) ?: '');
                $status = ($rawStatus === 'ENDED' || $rawStatus === 'SELESAI' || $rawStatus === 'BERHENTI' || ! empty($endedAt)) ? 'ENDED' : 'ACTIVE';

                // Territory association (Dusun / RW / RT)
                $hamletId = null;
                $communityUnitId = null;
                $neighborhoodUnitId = null;

                if ($position->code === 'kepala_dusun') {
                    $dusunName = $this->getCellValue($worksheet, $headers, ['dusun', 'nama_dusun', 'wilayah'], $row);
                    if ($dusunName && isset($hamlets[strtoupper(trim($dusunName))])) {
                        $hamletId = $hamlets[strtoupper(trim($dusunName))]->id;
                    } elseif ($hamlets->isNotEmpty()) {
                        $hamletId = $hamlets->first()->id;
                    }
                }

                // Appointment type
                $rawAppType = strtoupper($this->getCellValue($worksheet, $headers, ['jenis_pengangkatan', 'tipe_pengangkatan'], $row) ?: 'DEFINITIVE');
                $appointmentType = in_array($rawAppType, ['ACTING', 'PLT', 'PLH'], true) ? $rawAppType : 'DEFINITIVE';
                $notes = $this->getCellValue($worksheet, $headers, ['keterangan', 'catatan'], $row);

                // Handle single holder constraint if active
                if ($status === 'ACTIVE' && ! $position->allows_multiple_holders) {
                    // Check if existing occupant exists
                    $existingActive = VillageOfficialAssignment::query()
                        ->where('village_id', $villageId)
                        ->where('position_id', $position->id)
                        ->where('status', 'ACTIVE')
                        ->first();

                    if ($existingActive) {
                        // If same resident or same official name, we can update it
                        if (($resident && $existingActive->resident_id === $resident->id) ||
                            (! $resident && strcasecmp($existingActive->official_name, $officialName) === 0)) {
                            $existingActive->update([
                                'niap' => $niap ?: $existingActive->niap,
                                'nip' => $nip ?: $existingActive->nip,
                                'appointment_decision_number' => $skNumber,
                                'appointment_decision_date' => $skDate,
                                'started_at' => $startedAt,
                                'notes' => $notes ?: $existingActive->notes,
                                'updated_by' => $actor->id,
                            ]);
                            $updated++;
                            continue;
                        }

                        // Otherwise, close out the previous occupant
                        $existingActive->update([
                            'status' => 'ENDED',
                            'ended_at' => Carbon::parse($startedAt)->subDay()->format('Y-m-d'),
                            'updated_by' => $actor->id,
                        ]);
                        $this->officialAccess->revoke($actor, $existingActive);
                    }
                }

                // Check for duplicate matching assignment
                $assignmentQuery = VillageOfficialAssignment::query()
                    ->where('village_id', $villageId)
                    ->where('position_id', $position->id);

                if ($resident) {
                    $assignmentQuery->where('resident_id', $resident->id);
                } else {
                    $assignmentQuery->where('official_name', $officialName);
                }

                if ($hamletId) {
                    $assignmentQuery->where('hamlet_id', $hamletId);
                }

                $existing = $assignmentQuery->first();

                $payload = [
                    'village_id' => $villageId,
                    'position_id' => $position->id,
                    'position_name' => $position->name,
                    'hamlet_id' => $hamletId,
                    'community_unit_id' => $communityUnitId,
                    'neighborhood_unit_id' => $neighborhoodUnitId,
                    'source_type' => $sourceType,
                    'resident_id' => $resident?->id,
                    'official_name' => $officialName,
                    'niap' => $niap ?: null,
                    'nip' => $nip ?: null,
                    'gender' => $gender,
                    'birth_place' => $birthPlace ?: null,
                    'birth_date' => $birthDate ?: null,
                    'religion' => $religion ?: null,
                    'rank_grade' => $rankGrade ?: null,
                    'last_education' => $lastEducation ?: null,
                    'appointment_type' => $appointmentType,
                    'appointment_decision_number' => $skNumber,
                    'appointment_decision_date' => $skDate,
                    'started_at' => $startedAt,
                    'dismissal_decision_number' => $dismissalSk ?: null,
                    'dismissal_decision_date' => $dismissalDate ?: null,
                    'ended_at' => $endedAt ?: null,
                    'status' => $status,
                    'external_reason' => $sourceType === 'EXTERNAL' ? 'Data diimpor melalui berkas massal aparatur desa.' : null,
                    'notes' => $notes ?: null,
                    'updated_by' => $actor->id,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    VillageOfficialAssignment::query()->create([
                        ...$payload,
                        'created_by' => $actor->id,
                    ]);
                    $imported++;
                }
            }

            $this->activity->handle(
                $actor,
                'VILLAGE_OFFICIALS_IMPORTED',
                "Impor massal aparatur desa: {$imported} data baru, {$updated} diperbarui.",
                null,
                null,
                ['imported' => $imported, 'updated' => $updated, 'rows_processed' => $rowsProcessed],
                $villageId
            );
        });

        return [
            'imported' => $imported,
            'updated' => $updated,
            'rows_processed' => $rowsProcessed,
            'errors' => $errors,
        ];
    }

    private function resolvePosition(string $search, $positions): ?Position
    {
        $normalized = strtolower(trim($search));

        // 1. Direct code match
        $found = $positions->first(fn ($p) => strtolower($p->code) === $normalized);
        if ($found) {
            return $found;
        }

        // 2. Direct name match
        $found = $positions->first(fn ($p) => strtolower($p->name) === $normalized);
        if ($found) {
            return $found;
        }

        // 3. Partial alias matching
        $aliases = [
            'kades' => 'kepala_desa',
            'kepala desa' => 'kepala_desa',
            'sekdes' => 'sekretaris_desa',
            'sekretaris desa' => 'sekretaris_desa',
            'kaur tu' => 'kaur_tata_usaha',
            'kaur tata usaha' => 'kaur_tata_usaha',
            'kaur keuangan' => 'kaur_keuangan',
            'bendahara desa' => 'kaur_keuangan',
            'bendahara' => 'kaur_keuangan',
            'kaur perencanaan' => 'kaur_perencanaan',
            'kasi pemerintahan' => 'kasi_pemerintahan',
            'kasi kesejahteraan' => 'kasi_kesejahteraan',
            'kasi kesra' => 'kasi_kesejahteraan',
            'kasi pelayanan' => 'kasi_pelayanan',
            'kadus' => 'kepala_dusun',
            'kepala dusun' => 'kepala_dusun',
            'ketua bpd' => 'ketua_bpd',
            'wakil ketua bpd' => 'wakil_ketua_bpd',
            'sekretaris bpd' => 'sekretaris_bpd',
            'anggota bpd' => 'anggota_bpd',
        ];

        if (isset($aliases[$normalized])) {
            $targetCode = $aliases[$normalized];

            return $positions->first(fn ($p) => $p->code === $targetCode);
        }

        return $positions->first(fn ($p) => str_contains(strtolower($p->name), $normalized) || str_contains($normalized, strtolower($p->name)));
    }

    private function extractHeaders($worksheet, int $row): array
    {
        $headers = [];
        for ($col = 1; $col <= 25; $col++) {
            $val = trim((string) $worksheet->getCell([$col, $row])->getValue());
            if ($val !== '') {
                $headers[$this->normalizeKey($val)] = $col;
            }
        }

        return $headers;
    }

    private function getCellValue($worksheet, array $headers, array $keys, int $row): string
    {
        foreach ($keys as $key) {
            if (isset($headers[$key])) {
                return trim((string) $worksheet->getCell([$headers[$key], $row])->getValue());
            }
        }

        return '';
    }

    private function getRawCell($worksheet, array $headers, array $keys, int $row): mixed
    {
        foreach ($keys as $key) {
            if (isset($headers[$key])) {
                return $worksheet->getCell([$headers[$key], $row])->getValue();
            }
        }

        return null;
    }

    private function parseDateValue(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(Date::excelToDateTimeObject($value))->format('Y-m-d');
            } catch (\Throwable) {
                // fallback
            }
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        try {
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $matches)) {
                return sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
            }

            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeKey(string $key): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim($key)));
    }
}
