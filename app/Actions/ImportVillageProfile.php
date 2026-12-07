<?php

namespace App\Actions;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportVillageProfile
{
    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly ManageVillageProfile $profileManager,
    ) {}

    public function handle(User $actor, UploadedFile|string $file, ?int $targetVillageId = null): array
    {
        abort_unless($actor->hasPermission('profil_desa.manage'), 403);

        $villageId = $targetVillageId ?: ($actor->scope_type === 'village' ? (int) $actor->scope_id : null);
        if (! $villageId) {
            $villageId = Village::query()->value('id');
        }
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        $village = Village::query()->findOrFail($villageId);

        $filePath = $file instanceof UploadedFile ? ($file->getRealPath() ?: $file->getPathname()) : $file;
        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        if ($highestRow < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel kosong atau tidak memiliki baris data profil.',
            ]);
        }

        $payload = [];

        // Check if layout is Key-Value (Column A = Parameter Name, Column B = Value)
        $isKeyValue = false;
        $firstCell = $this->normalizeKey((string) $worksheet->getCell([1, 1])->getValue());
        if (in_array($firstCell, ['parameter', 'kolom', 'bidang', 'informasi', 'nama_parameter'], true)) {
            $isKeyValue = true;
        } else {
            // Also detect if Col A contains recognized parameter names
            for ($r = 1; $r <= min(6, $highestRow); $r++) {
                $cellA = $this->normalizeKey((string) $worksheet->getCell([1, $r])->getValue());
                if (in_array($cellA, ['alamat_kantor', 'telepon', 'email', 'visi', 'misi', 'moto', 'hari_jadi'], true)) {
                    $isKeyValue = true;
                    break;
                }
            }
        }

        if ($isKeyValue) {
            for ($row = 1; $row <= $highestRow; $row++) {
                $key = $this->normalizeKey((string) $worksheet->getCell([1, $row])->getValue());
                $cellVal = $worksheet->getCell([2, $row]);
                $val = $cellVal->getValue();

                if ($cellVal->getDataType() === 'n' && Date::isDateTime($cellVal)) {
                    $val = Carbon::instance(Date::excelToDateTimeObject($val))->toDateString();
                } else {
                    $val = trim((string) $val);
                }

                $this->assignPayloadKey($payload, $key, $val);
            }
        } else {
            // Tabular format (Header in row 1 or 2, data in next row)
            $headerRow = 1;
            $headers = [];
            for ($col = 1; $col <= 25; $col++) {
                $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
                if ($val !== '') {
                    $headers[$this->normalizeKey($val)] = $col;
                }
            }

            if (! isset($headers['alamat_kantor']) && ! isset($headers['telepon']) && ! isset($headers['visi'])) {
                $headerRow = 2;
                $headers = [];
                for ($col = 1; $col <= 25; $col++) {
                    $val = trim((string) $worksheet->getCell([$col, $headerRow])->getValue());
                    if ($val !== '') {
                        $headers[$this->normalizeKey($val)] = $col;
                    }
                }
            }

            $dataRow = $headerRow + 1;
            foreach ($headers as $key => $colIndex) {
                $cell = $worksheet->getCell([$colIndex, $dataRow]);
                $val = $cell->getValue();
                if ($cell->getDataType() === 'n' && Date::isDateTime($cell)) {
                    $val = Carbon::instance(Date::excelToDateTimeObject($val))->toDateString();
                } else {
                    $val = trim((string) $val);
                }
                $this->assignPayloadKey($payload, $key, $val);
            }
        }

        // Validate that we found at least some meaningful fields
        if (empty($payload)) {
            throw ValidationException::withMessages([
                'import_file' => 'Tidak ditemukan parameter profil desa yang valid dalam file Excel. Silakan gunakan template resmi.',
            ]);
        }

        // Clean & normalize payload
        if (isset($payload['missions_text']) && ! isset($payload['missions'])) {
            $missions = array_filter(array_map('trim', preg_split('/\r\n|\r|\n|;/', (string) $payload['missions_text'])));
            $payload['missions'] = array_values($missions);
            unset($payload['missions_text']);
        } elseif (isset($payload['missions']) && is_string($payload['missions'])) {
            $missions = array_filter(array_map('trim', preg_split('/\r\n|\r|\n|;/', $payload['missions'])));
            $payload['missions'] = array_values($missions);
        }

        if (isset($payload['anniversary_date']) && ! empty($payload['anniversary_date'])) {
            try {
                $payload['anniversary_date'] = Carbon::parse($payload['anniversary_date'])->toDateString();
            } catch (\Throwable) {
                $payload['anniversary_date'] = null;
            }
        }

        if (isset($payload['area_unit'])) {
            $unit = strtoupper(trim((string) $payload['area_unit']));
            $payload['area_unit'] = in_array($unit, ['KM2', 'HA', 'M2'], true) ? $unit : 'KM2';
        } else {
            $payload['area_unit'] = 'KM2';
        }

        // Save active profile version
        $newVersion = $this->profileManager->save($actor, $villageId, $payload);

        return [
            'village_name' => $village->name,
            'version' => $newVersion->version,
            'fields_updated' => count($payload),
            'updated_keys' => array_keys($payload),
        ];
    }

    private function assignPayloadKey(array &$payload, string $normalizedKey, mixed $value): void
    {
        if ($value === '' || $value === null) {
            return;
        }

        $map = [
            'local_code' => 'local_code',
            'kode_lokal' => 'local_code',
            'kode_desa_lokal' => 'local_code',

            'office_address' => 'office_address',
            'alamat_kantor' => 'office_address',
            'alamat' => 'office_address',

            'phone' => 'phone',
            'telepon' => 'phone',
            'nomor_telepon' => 'phone',
            'no_telp' => 'phone',

            'email' => 'email',
            'alamat_email' => 'email',

            'website' => 'website',
            'situs_web' => 'website',

            'motto' => 'motto',
            'moto' => 'motto',
            'semboyan' => 'motto',

            'vision' => 'vision',
            'visi' => 'vision',

            'missions' => 'missions',
            'misi' => 'missions',
            'missions_text' => 'missions',

            'anniversary_date' => 'anniversary_date',
            'hari_jadi' => 'anniversary_date',
            'tanggal_hari_jadi' => 'anniversary_date',

            'area_size' => 'area_size',
            'luas_wilayah' => 'area_size',
            'luas' => 'area_size',

            'area_unit' => 'area_unit',
            'satuan_luas' => 'area_unit',
            'satuan' => 'area_unit',

            'office_latitude' => 'office_latitude',
            'latitude_kantor' => 'office_latitude',
            'latitude' => 'office_latitude',
            'lat' => 'office_latitude',

            'office_longitude' => 'office_longitude',
            'longitude_kantor' => 'office_longitude',
            'longitude' => 'office_longitude',
            'long' => 'office_longitude',
            'lng' => 'office_longitude',
        ];

        if (isset($map[$normalizedKey])) {
            $dest = $map[$normalizedKey];
            if (in_array($dest, ['area_size', 'office_latitude', 'office_longitude'], true)) {
                $num = filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                if (is_numeric($num)) {
                    $payload[$dest] = (float) $num;
                }
            } else {
                $payload[$dest] = $value;
            }
        }
    }

    private function normalizeKey(string $key): string
    {
        $key = strtolower(trim($key));
        $key = preg_replace('/[^a-z0-9]+/i', '_', $key);

        return trim($key, '_');
    }
}
