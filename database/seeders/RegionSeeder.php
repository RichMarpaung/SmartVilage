<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Province;
use App\Models\Regency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegionSeeder extends Seeder
{
    /**
     * Seed province, regency, district, and village data from static CSV files.
     */
    public function run(): void
    {
        $now = now();

        Province::upsert(
            collect($this->readCsv(database_path('data/regions/provinces.csv')))
                ->map(fn ($row) => [
                    'uid' => (string) Str::ulid(),
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all(),
            ['code'],
            ['name', 'updated_at'],
        );

        $provinceIds = Province::pluck('id', 'code');
        $this->upsertCsvInChunks(
            database_path('data/regions/regencies.csv'),
            'regencies',
            fn ($row) => [
                'province_id' => $provinceIds[$row['province_code']],
                'uid' => (string) Str::ulid(),
                'code' => $row['code'],
                'name' => $row['name'],
                'type' => $row['type'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            ['code'],
            ['province_id', 'name', 'type', 'updated_at'],
        );

        $regencyIds = Regency::pluck('id', 'code');
        $this->upsertCsvInChunks(
            database_path('data/regions/districts.csv'),
            'districts',
            fn ($row) => [
                'regency_id' => $regencyIds[$row['regency_code']],
                'uid' => (string) Str::ulid(),
                'code' => $row['code'],
                'name' => $row['name'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            ['code'],
            ['regency_id', 'name', 'updated_at'],
        );

        $districtIds = District::pluck('id', 'code');
        $this->upsertCsvInChunks(
            database_path('data/regions/villages.csv'),
            'villages',
            fn ($row) => [
                'district_id' => $districtIds[$row['district_code']],
                'uid' => (string) Str::ulid(),
                'code' => $row['code'],
                'name' => $row['name'],
                'type' => $row['type'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            ['code'],
            ['district_id', 'name', 'type', 'updated_at'],
        );
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
    {
        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',', '"', '');

        $headers = [];
        $rows = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($index === 0) {
                $headers = array_map('trim', $row);

                continue;
            }

            $values = array_map(fn ($value) => trim((string) $value), $row);
            $rows[] = array_combine($headers, $values);
        }

        return $rows;
    }

    /**
     * @param  callable(array<string, string>): array<string, mixed>  $map
     * @param  array<int, string>  $uniqueBy
     * @param  array<int, string>  $update
     */
    private function upsertCsvInChunks(string $path, string $table, callable $map, array $uniqueBy, array $update): void
    {
        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',', '"', '');

        $headers = [];
        $chunk = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($index === 0) {
                $headers = array_map('trim', $row);

                continue;
            }

            $values = array_map(fn ($value) => trim((string) $value), $row);
            $chunk[] = $map(array_combine($headers, $values));

            if (count($chunk) === 1000) {
                DB::table($table)->upsert($chunk, $uniqueBy, $update);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            DB::table($table)->upsert($chunk, $uniqueBy, $update);
        }
    }
}
