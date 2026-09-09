<?php

namespace App\Actions;

use App\Models\AdministrativeAddressArea;
use App\Models\AdministrativeAreaGeometry;
use App\Models\CommunityUnit;
use App\Models\Hamlet;
use App\Models\NeighborhoodUnit;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordAdministrativeAreaGeometry
{
    public function __construct(private readonly AdministrationScope $scope, private readonly RecordUserActivity $activity) {}

    public function handle(User $actor, array $data): AdministrativeAreaGeometry
    {
        abort_unless($actor->hasPermission('gis_wilayah.manage'), 403);
        $villageId = (int) $data['village_id'];
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);

        [$hamletId, $communityId, $neighborhoodId, $addressAreaId] = $this->resolveTarget($data['area_level'], (int) ($data['area_id'] ?? 0), $villageId);
        $geometry = $this->normalizeGeometry($data['geojson']);
        $parent = $this->parentGeometry($data['area_level'], $villageId, $hamletId, $communityId, $neighborhoodId);
        $outsideParent = $parent && collect($geometry['coordinates'][0])->contains(fn (array $point) => ! $this->pointInPolygon($point, $parent['coordinates'][0]));
        if ($outsideParent && blank($data['outside_parent_reason'] ?? null)) {
            throw ValidationException::withMessages(['outsideParentReason' => 'Sebagian batas berada di luar wilayah induk. Isi alasan konfirmasi untuk menyimpan.']);
        }

        $points = collect($geometry['coordinates'][0]);
        $lngs = $points->pluck(0);
        $lats = $points->pluck(1);
        $bounds = ['south' => $lats->min(), 'west' => $lngs->min(), 'north' => $lats->max(), 'east' => $lngs->max()];

        return DB::transaction(function () use ($actor, $data, $villageId, $hamletId, $communityId, $neighborhoodId, $addressAreaId, $geometry, $bounds, $lats, $lngs, $outsideParent): AdministrativeAreaGeometry {
            $base = AdministrativeAreaGeometry::query()->where('village_id', $villageId)->where('area_level', $data['area_level'])
                ->where('hamlet_id', $hamletId)->where('community_unit_id', $communityId)->where('neighborhood_unit_id', $neighborhoodId)->where('administrative_address_area_id', $addressAreaId);
            $version = ((int) (clone $base)->max('version')) + 1;
            (clone $base)->where('is_current', true)->update(['is_current' => false]);
            $record = AdministrativeAreaGeometry::query()->create([
                'village_id' => $villageId, 'hamlet_id' => $hamletId, 'community_unit_id' => $communityId, 'neighborhood_unit_id' => $neighborhoodId, 'administrative_address_area_id' => $addressAreaId,
                'area_level' => $data['area_level'], 'geojson' => $geometry,
                'center_latitude' => round((float) $lats->average(), 7), 'center_longitude' => round((float) $lngs->average(), 7),
                'bounds' => $bounds, 'version' => $version, 'is_current' => true, 'source' => 'MANUAL',
                'outside_parent_reason' => $outsideParent ? trim((string) $data['outside_parent_reason']) : null,
                'notes' => blank($data['notes'] ?? null) ? null : trim((string) $data['notes']), 'created_by' => $actor->id,
            ]);
            $this->activity->handle($actor, 'ADMINISTRATIVE_AREA_GEOMETRY_RECORDED', 'Batas wilayah dicatat secara manual melalui peta.', $record, null, ['area_level' => $record->area_level, 'version' => $version, 'outside_parent' => (bool) $outsideParent], $villageId);

            return $record;
        });
    }

    private function resolveTarget(string $level, int $areaId, int $villageId): array
    {
        if ($level === 'VILLAGE') {
            Village::query()->whereKey($villageId)->firstOrFail();

            return [null, null, null, null];
        }
        if ($level === 'HAMLET') {
            $hamlet = Hamlet::query()->whereKey($areaId)->where('village_id', $villageId)->firstOrFail();

            return [$hamlet->id, null, null, null];
        }
        if ($level === 'COMMUNITY') {
            $unit = CommunityUnit::query()->with('hamlet')->whereKey($areaId)->whereHas('hamlet', fn ($query) => $query->where('village_id', $villageId))->firstOrFail();

            return [$unit->hamlet_id, $unit->id, null, null];
        }
        if ($level === 'NEIGHBORHOOD') {
            $unit = NeighborhoodUnit::query()->with('hamlet')->whereKey($areaId)->whereHas('hamlet', fn ($query) => $query->where('village_id', $villageId))->firstOrFail();

            return [$unit->hamlet_id, $unit->community_unit_id, $unit->id, null];
        }
        if ($level === 'ADDRESS_AREA') {
            $area = AdministrativeAddressArea::query()->whereKey($areaId)->where('village_id', $villageId)->firstOrFail();

            return [$area->hamlet_id, $area->community_unit_id, $area->neighborhood_unit_id, $area->id];
        }
        abort(422, 'Tingkat wilayah tidak valid.');
    }

    private function normalizeGeometry(string|array $value): array
    {
        $geometry = is_string($value) ? json_decode($value, true) : $value;
        $ring = $geometry['coordinates'][0] ?? null;
        if (($geometry['type'] ?? null) !== 'Polygon' || ! is_array($ring) || count($ring) < 3 || count($ring) > 5000) {
            throw ValidationException::withMessages(['geometryGeoJson' => 'Gambar satu polygon batas wilayah dengan minimal tiga titik.']);
        }
        $ring = array_map(function ($point): array {
            if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1]) || $point[0] < -180 || $point[0] > 180 || $point[1] < -90 || $point[1] > 90) {
                throw ValidationException::withMessages(['geometryGeoJson' => 'Koordinat polygon tidak valid.']);
            }

            return [(float) $point[0], (float) $point[1]];
        }, $ring);
        if ($ring[0] === end($ring)) {
            array_pop($ring);
        }
        if (count(array_unique(array_map(fn (array $point) => implode(',', $point), $ring))) < 3 || $this->polygonArea($ring) < PHP_FLOAT_EPSILON) {
            throw ValidationException::withMessages(['geometryGeoJson' => 'Polygon harus memiliki minimal tiga titik berbeda dan membentuk area.']);
        }
        $ring[] = $ring[0];

        return ['type' => 'Polygon', 'coordinates' => [$ring]];
    }

    private function parentGeometry(string $level, int $villageId, ?int $hamletId, ?int $communityId, ?int $neighborhoodId): ?array
    {
        if ($level === 'VILLAGE') {
            return null;
        }
        $query = AdministrativeAreaGeometry::query()->where('village_id', $villageId)->where('is_current', true);
        if ($level === 'NEIGHBORHOOD' && $communityId) {
            $community = (clone $query)->where('area_level', 'COMMUNITY')->where('community_unit_id', $communityId)->value('geojson');
            if ($community) {
                return is_string($community) ? json_decode($community, true) : $community;
            }
        }
        if (in_array($level, ['COMMUNITY', 'NEIGHBORHOOD', 'ADDRESS_AREA'], true) && $hamletId) {
            $hamlet = (clone $query)->where('area_level', 'HAMLET')->where('hamlet_id', $hamletId)->value('geojson');
            if ($hamlet) {
                return is_string($hamlet) ? json_decode($hamlet, true) : $hamlet;
            }
        }
        $village = $query->where('area_level', 'VILLAGE')->value('geojson');

        return is_string($village) ? json_decode($village, true) : $village;
    }

    private function pointInPolygon(array $point, array $ring): bool
    {
        [$x, $y] = $point;
        $inside = false;
        $j = count($ring) - 1;
        foreach ($ring as $i => $vertex) {
            [$xi, $yi] = $vertex;
            [$xj, $yj] = $ring[$j];
            if ($this->pointOnSegment($x, $y, $xi, $yi, $xj, $yj)) {
                return true;
            }
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: PHP_FLOAT_EPSILON) + $xi)) {
                $inside = ! $inside;
            }
            $j = $i;
        }

        return $inside;
    }

    private function pointOnSegment(float $x, float $y, float $x1, float $y1, float $x2, float $y2): bool
    {
        $cross = ($y - $y1) * ($x2 - $x1) - ($x - $x1) * ($y2 - $y1);

        return abs($cross) < 0.0000000001
            && $x >= min($x1, $x2) && $x <= max($x1, $x2)
            && $y >= min($y1, $y2) && $y <= max($y1, $y2);
    }

    private function polygonArea(array $ring): float
    {
        $area = 0.0;
        $count = count($ring);
        for ($index = 0; $index < $count; $index++) {
            $next = ($index + 1) % $count;
            $area += $ring[$index][0] * $ring[$next][1] - $ring[$next][0] * $ring[$index][1];
        }

        return abs($area / 2);
    }
}
