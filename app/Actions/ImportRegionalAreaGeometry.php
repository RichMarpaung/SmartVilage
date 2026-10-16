<?php

namespace App\Actions;

use App\Models\District;
use App\Models\Province;
use App\Models\Regency;
use App\Models\RegionalAreaGeometry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportRegionalAreaGeometry
{
    public function __construct(private readonly RecordUserActivity $activity) {}

    /** @return array{geometry: array, bounds: array} */
    public function preview(Model $region, string $contents): array
    {
        $this->level($region);
        if (strlen($contents) > 10 * 1024 * 1024) {
            throw $this->invalid('Berkas GeoJSON maksimal 10 MB.');
        }

        try {
            $document = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw $this->invalid('Isi berkas bukan JSON yang valid.');
        }
        if (! is_array($document)) {
            throw $this->invalid('Isi berkas GeoJSON tidak valid.');
        }
        $crs = $document['crs']['properties']['name'] ?? null;
        if ($crs && ! in_array(strtoupper((string) $crs), ['EPSG:4326', 'URN:OGC:DEF:CRS:OGC:1.3:CRS84', 'CRS84'], true)) {
            throw $this->invalid('Koordinat harus memakai WGS84 (EPSG:4326).');
        }

        $geometry = match ($document['type'] ?? null) {
            'FeatureCollection' => $this->findFeature($document['features'] ?? null, $region),
            'Feature' => $this->featureGeometry($document, $region, false),
            'Polygon', 'MultiPolygon' => $document,
            default => throw $this->invalid('Gunakan GeoJSON Polygon, MultiPolygon, Feature, atau FeatureCollection.'),
        };

        $points = [];
        $polygonGroups = ($geometry['type'] ?? null) === 'Polygon' ? [$geometry['coordinates'] ?? null] : ($geometry['coordinates'] ?? null);
        if (! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true) || ! is_array($polygonGroups) || $polygonGroups === []) {
            throw $this->invalid('Batas wilayah harus berupa Polygon atau MultiPolygon.');
        }
        foreach ($polygonGroups as $rings) {
            if (! is_array($rings) || $rings === []) {
                throw $this->invalid('Polygon tidak memiliki cincin batas.');
            }
            foreach ($rings as $ring) {
                if (! is_array($ring) || count($ring) < 4 || $ring[0] != end($ring)) {
                    throw $this->invalid('Setiap cincin polygon harus tertutup dan memiliki minimal empat titik.');
                }
                foreach ($ring as $point) {
                    if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1]) || $point[0] < -180 || $point[0] > 180 || $point[1] < -90 || $point[1] > 90) {
                        throw $this->invalid('Koordinat batas wilayah tidak valid.');
                    }
                    $points[] = [(float) $point[0], (float) $point[1]];
                    if (count($points) > 200000) {
                        throw $this->invalid('Polygon terlalu rinci; sederhanakan sampai 200.000 titik.');
                    }
                }
            }
        }
        $longitudes = array_column($points, 0);
        $latitudes = array_column($points, 1);

        return ['geometry' => $geometry, 'bounds' => [
            'south' => min($latitudes), 'west' => min($longitudes),
            'north' => max($latitudes), 'east' => max($longitudes),
        ]];
    }

    public function handle(User $actor, Model $region, string $contents, array $source): RegionalAreaGeometry
    {
        abort_unless($actor->activeRoleCode() === 'super_admin', 403);
        $level = $this->level($region);
        $preview = $this->preview($region, $contents);

        return DB::transaction(function () use ($actor, $region, $level, $preview, $source): RegionalAreaGeometry {
            $region = $region::query()->lockForUpdate()->findOrFail($region->getKey());
            $key = match ($level) {
                'PROVINCE' => 'province_id', 'REGENCY' => 'regency_id', 'DISTRICT' => 'district_id',
            };
            $query = RegionalAreaGeometry::query()->where('area_level', $level)->where($key, $region->getKey());
            $version = ((int) (clone $query)->max('version')) + 1;
            (clone $query)->where('is_current', true)->update(['is_current' => false]);
            $record = RegionalAreaGeometry::query()->create([
                'area_level' => $level, $key => $region->getKey(),
                'geojson' => $preview['geometry'], 'bounds' => $preview['bounds'],
                'version' => $version, 'is_current' => true,
                'source_name' => trim($source['name']), 'source_url' => trim($source['url']),
                'source_version' => trim($source['version']), 'boundary_status' => $source['status'],
                'created_by' => $actor->getKey(),
            ]);
            $this->activity->handle($actor, 'REGIONAL_AREA_GEOMETRY_IMPORTED', 'Batas GIS '.strtolower($level).' diimpor sebagai versi '.$version.'.', $record, null, [
                'area_level' => $level, 'region_code' => $region->code, 'source_url' => $record->source_url,
                'source_version' => $record->source_version, 'version' => $version,
            ]);

            return $record;
        });
    }

    private function level(Model $region): string
    {
        return match (true) {
            $region instanceof Province => 'PROVINCE',
            $region instanceof Regency => 'REGENCY',
            $region instanceof District => 'DISTRICT',
            default => throw new \InvalidArgumentException('Jenis wilayah GIS tidak valid.'),
        };
    }

    private function findFeature(mixed $features, Model $region): array
    {
        if (! is_array($features)) {
            throw $this->invalid('Daftar fitur GeoJSON tidak valid.');
        }
        $matches = [];
        foreach ($features as $feature) {
            if (is_array($feature) && $this->matchesCode($feature['properties'] ?? [], (string) $region->code)) {
                $matches[] = $feature;
            }
        }
        if (count($matches) !== 1) {
            throw $this->invalid(count($matches) ? 'Ada beberapa fitur dengan kode wilayah yang sama.' : 'Kode wilayah '.$region->code.' tidak ditemukan dalam GeoJSON.');
        }

        return $this->featureGeometry($matches[0], $region, true);
    }

    private function featureGeometry(array $feature, Model $region, bool $codeMatched): array
    {
        if (($feature['type'] ?? null) !== 'Feature') {
            throw $this->invalid('Fitur GeoJSON tidak valid.');
        }
        if (! $codeMatched && is_array($feature['properties'] ?? null) && $this->hasCode($feature['properties']) && ! $this->matchesCode($feature['properties'], (string) $region->code)) {
            throw $this->invalid('Kode wilayah pada fitur tidak cocok dengan '.$region->code.'.');
        }

        $geometry = $feature['geometry'] ?? null;
        if (! is_array($geometry)) {
            throw $this->invalid('Fitur tidak memiliki polygon.');
        }

        return $geometry;
    }

    private function hasCode(array $properties): bool
    {
        foreach ($properties as $key => $value) {
            if (preg_match('/(^|_)(kode|code|kd)(_|$)/i', (string) $key)) {
                return true;
            }
        }

        return false;
    }

    private function matchesCode(mixed $properties, string $code): bool
    {
        if (! is_array($properties)) {
            return false;
        }
        $expected = preg_replace('/\D/', '', $code);
        foreach ($properties as $key => $value) {
            if (preg_match('/(^|_)(kode|code|kd)(_|$)/i', (string) $key) && is_scalar($value) && preg_replace('/\D/', '', (string) $value) === $expected) {
                return true;
            }
        }

        return false;
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['geojsonFile' => $message]);
    }
}
