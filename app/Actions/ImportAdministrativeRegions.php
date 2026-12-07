<?php

namespace App\Actions;

use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportAdministrativeRegions
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    public function handle(User $actor, UploadedFile|string $file, ?int $targetVillageId = null): array
    {
        abort_unless($actor->hasPermission('wilayah_administrasi.manage'), 403);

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
                'import_file' => 'File Excel kosong atau tidak memiliki baris data.',
            ]);
        }

        // Detect header row
        $headerRow = 1;
        $headers = [];
        for ($col = 1; $col <= 20; $col++) {
            $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
            if ($val !== '') {
                $headers[$this->normalizeKey($val)] = $col;
            }
        }

        if (! isset($headers['dusun']) && ! isset($headers['nama_dusun'])) {
            $headerRow = 2;
            $headers = [];
            for ($col = 1; $col <= 20; $col++) {
                $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
                if ($val !== '') {
                    $headers[$this->normalizeKey($val)] = $col;
                }
            }
        }

        $dusunCol = $headers['nama_dusun'] ?? $headers['dusun'] ?? null;
        $rwCol = $headers['nomor_rw'] ?? $headers['rw'] ?? null;
        $rtCol = $headers['nomor_rt'] ?? $headers['rt'] ?? null;

        if (! $dusunCol) {
            throw ValidationException::withMessages([
                'import_file' => 'Kolom "Nama Dusun" wajib ada di baris kepala tabel (header).',
            ]);
        }

        $hamletCount = 0;
        $rwCount = 0;
        $rtCount = 0;
        $rowsProcessed = 0;

        DB::transaction(function () use (
            $worksheet, $headerRow, $highestRow, $villageId, $actor,
            $dusunCol, $rwCol, $rtCol,
            &$hamletCount, &$rwCount, &$rtCount, &$rowsProcessed
        ) {
            $hamlets = Hamlet::query()->where('village_id', $villageId)->get()->keyBy(fn ($h) => strtoupper(trim($h->name)));

            for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
                $dusunName = trim((string) $worksheet->getCell([$dusunCol, $row])->getValue());
                if ($dusunName === '') {
                    continue;
                }

                $rowsProcessed++;
                $dusunKey = strtoupper($dusunName);

                if (! isset($hamlets[$dusunKey])) {
                    $hamlet = Hamlet::query()->create([
                        'village_id' => $villageId,
                        'name' => $dusunName,
                        'is_active' => true,
                    ]);
                    $hamlets[$dusunKey] = $hamlet;
                    $hamletCount++;
                } else {
                    $hamlet = $hamlets[$dusunKey];
                }

                // Handle RW
                $communityUnit = null;
                if ($rwCol) {
                    $rwNumber = trim((string) $worksheet->getCell([$rwCol, $row])->getValue());
                    if ($rwNumber !== '') {
                        $rwFormatted = str_pad(ltrim($rwNumber, '0') ?: '0', 3, '0', STR_PAD_LEFT);
                        $communityUnit = CommunityUnit::query()->firstOrCreate(
                            ['hamlet_id' => $hamlet->id, 'number' => $rwFormatted],
                            ['is_active' => true]
                        );
                        if ($communityUnit->wasRecentlyCreated) {
                            $rwCount++;
                        }
                    }
                }

                // Handle RT
                if ($rtCol) {
                    $rtNumber = trim((string) $worksheet->getCell([$rtCol, $row])->getValue());
                    if ($rtNumber !== '') {
                        $rtFormatted = str_pad(ltrim($rtNumber, '0') ?: '0', 3, '0', STR_PAD_LEFT);
                        $rwString = $communityUnit ? $communityUnit->number : '000';
                        $rt = NeighborhoodUnit::query()->firstOrCreate(
                            [
                                'hamlet_id' => $hamlet->id,
                                'community_unit_id' => $communityUnit?->id,
                                'rt' => $rtFormatted,
                                'rw' => $rwString,
                            ],
                            ['is_active' => true]
                        );
                        if ($rt->wasRecentlyCreated) {
                            $rtCount++;
                        }
                    }
                }
            }

            $this->activity->handle(
                $actor,
                'ADMINISTRATIVE_REGIONS_IMPORTED',
                "Impor massal wilayah administrasi: {$hamletCount} dusun, {$rwCount} RW, {$rtCount} RT baru.",
                null,
                null,
                ['dusun' => $hamletCount, 'rw' => $rwCount, 'rt' => $rtCount, 'rows' => $rowsProcessed],
                $villageId
            );
        });

        return [
            'dusun_count' => $hamletCount,
            'rw_count' => $rwCount,
            'rt_count' => $rtCount,
            'rows_processed' => $rowsProcessed,
        ];
    }

    private function normalizeKey(string $key): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim($key)));
    }
}
