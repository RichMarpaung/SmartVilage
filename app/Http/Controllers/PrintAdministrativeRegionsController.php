<?php

namespace App\Http\Controllers;

use App\Models\AdministrativeAreaGeometry;
use App\Models\Resident;
use App\Models\Village;
use App\Models\VillageOfficialAssignment;
use App\Models\VillageProfileVersion;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PrintAdministrativeRegionsController extends Controller
{
    public function __invoke(Request $request, Village $village, AdministrationScope $scope): View
    {
        abort_unless($request->user()->hasPermission('wilayah_administrasi.export') && $scope->allowsVillage($request->user(), $village->id), 403);

        $village->load([
            'district.regency.province',
            'hamlets' => fn ($query) => $query->with([
                'communityUnits' => fn ($query) => $query->with([
                    'neighborhoodUnits' => fn ($query) => $query->orderBy('rt'),
                ])->orderBy('number'),
            ])->orderBy('name'),
            'administrativeAddressAreas.hamlet',
            'administrativeAddressAreas.communityUnit',
            'administrativeAddressAreas.neighborhoodUnit',
        ]);

        $profile = VillageProfileVersion::query()
            ->where('village_id', $village->id)
            ->where('is_current', true)
            ->orderByDesc('version')
            ->first();

        $activeOfficials = VillageOfficialAssignment::query()
            ->with('position')
            ->where('village_id', $village->id)
            ->where('status', 'ACTIVE')
            ->get();

        $villageHead = $activeOfficials->first(function (VillageOfficialAssignment $official): bool {
            return $official->position?->code === 'kepala_desa'
                || str_contains(mb_strtolower((string) $official->position_name), 'kepala desa');
        });

        $hamletHeads = $activeOfficials->whereNotNull('hamlet_id')->whereNull('community_unit_id')->whereNull('neighborhood_unit_id')->keyBy('hamlet_id');
        $rwHeads = $activeOfficials->whereNotNull('community_unit_id')->whereNull('neighborhood_unit_id')->keyBy('community_unit_id');
        $rtHeads = $activeOfficials->whereNotNull('neighborhood_unit_id')->keyBy('neighborhood_unit_id');

        $residentBase = Resident::query()
            ->where('village_id', $village->id)
            ->where('life_status', 'ALIVE')
            ->where(function ($query): void {
                $query->whereNull('resident_status')->orWhere('resident_status', '!=', 'MOVED');
            });

        $villageStats = [
            'residents' => (clone $residentBase)->count(),
            'male' => (clone $residentBase)->where('gender', 'MALE')->count(),
            'female' => (clone $residentBase)->where('gender', 'FEMALE')->count(),
            'families' => (clone $residentBase)->whereNotNull('family_card_number')->distinct('family_card_number')->count('family_card_number'),
        ];

        $hamletStats = $this->aggregateStatsByColumn(clone $residentBase, 'hamlet_id');
        $rtStats = $this->aggregateStatsByColumn(clone $residentBase, 'neighborhood_unit_id');

        $geometries = AdministrativeAreaGeometry::query()
            ->where('village_id', $village->id)
            ->where('is_current', true)
            ->get();

        $villageGeom = $geometries->firstWhere('area_level', 'VILLAGE');
        $hamletGeoms = $geometries->where('area_level', 'HAMLET')->keyBy('hamlet_id');
        $rwGeoms = $geometries->where('area_level', 'COMMUNITY')->keyBy('community_unit_id');
        $rtGeoms = $geometries->where('area_level', 'NEIGHBORHOOD')->keyBy('neighborhood_unit_id');
        $areaGeoms = $geometries->where('area_level', 'ADDRESS_AREA')->keyBy('administrative_address_area_id');

        $overviewSvg = $this->buildOverviewSvg($village, $villageGeom, $hamletGeoms);

        $hamletCards = $village->hamlets->map(function ($hamlet) use ($hamletHeads, $hamletStats, $hamletGeoms, $villageGeom, $rwHeads, $rtHeads, $rtStats, $rwGeoms, $rtGeoms): array {
            $geom = $hamletGeoms->get($hamlet->id);
            $stats = $hamletStats->get($hamlet->id, ['residents' => 0, 'male' => 0, 'female' => 0, 'families' => 0]);

            $rws = $hamlet->communityUnits->map(function ($rw) use ($rwHeads, $rtHeads, $rtStats, $rwGeoms, $rtGeoms, $geom): array {
                $rwGeom = $rwGeoms->get($rw->id);
                $rts = $rw->neighborhoodUnits->map(function ($rt) use ($rtHeads, $rtStats, $rtGeoms, $rwGeom, $geom): array {
                    $rtGeom = $rtGeoms->get($rt->id);
                    $statsRt = $rtStats->get($rt->id, ['residents' => 0, 'male' => 0, 'female' => 0, 'families' => 0]);

                    return [
                        'model' => $rt,
                        'head' => $rtHeads->get($rt->id),
                        'stats' => $statsRt,
                        'geometry' => $rtGeom,
                        'svg' => $this->buildSingleRegionSvg($rtGeom?->geojson, $rwGeom?->geojson ?? $geom?->geojson, '#0f766e', 88, 60),
                    ];
                });

                $rwStat = [
                    'residents' => $rts->sum(fn ($item) => $item['stats']['residents']),
                    'male' => $rts->sum(fn ($item) => $item['stats']['male']),
                    'female' => $rts->sum(fn ($item) => $item['stats']['female']),
                    'families' => $rts->sum(fn ($item) => $item['stats']['families']),
                ];

                return [
                    'model' => $rw,
                    'head' => $rwHeads->get($rw->id),
                    'stats' => $rwStat,
                    'geometry' => $rwGeom,
                    'svg' => $this->buildSingleRegionSvg($rwGeom?->geojson, $geom?->geojson, '#0284c7', 96, 64),
                    'rts' => $rts,
                ];
            });

            return [
                'model' => $hamlet,
                'head' => $hamletHeads->get($hamlet->id),
                'stats' => $stats,
                'rw_count' => $rws->count(),
                'rt_count' => $rws->sum(fn ($rw) => $rw['rts']->count()),
                'geometry' => $geom,
                'svg' => $this->buildSingleRegionSvg($geom?->geojson, $villageGeom?->geojson, '#15803d', 180, 120),
                'rws' => $rws,
            ];
        });

        $addressAreaRows = $village->administrativeAddressAreas->map(function ($area) use ($areaGeoms, $villageGeom): array {
            $geom = $areaGeoms->get($area->id);

            return [
                'model' => $area,
                'geometry' => $geom,
                'svg' => $this->buildSingleRegionSvg($geom?->geojson, $villageGeom?->geojson, '#7c3aed', 96, 64),
            ];
        });

        $summary = [
            'hamlets' => $village->hamlets->count(),
            'active_hamlets' => $village->hamlets->where('is_active', true)->count(),
            'rws' => $village->hamlets->sum(fn ($h) => $h->communityUnits->count()),
            'rts' => $village->hamlets->sum(fn ($h) => $h->communityUnits->sum(fn ($rw) => $rw->neighborhoodUnits->count())),
            'address_areas' => $village->administrativeAddressAreas->count(),
            'mapped_total' => $geometries->count(),
            'total_units' => 1 + $village->hamlets->count()
                + $village->hamlets->sum(fn ($h) => $h->communityUnits->count())
                + $village->hamlets->sum(fn ($h) => $h->communityUnits->sum(fn ($rw) => $rw->neighborhoodUnits->count()))
                + $village->administrativeAddressAreas->count(),
        ];

        return view('administrative-regions.print', compact(
            'village',
            'profile',
            'villageHead',
            'villageStats',
            'villageGeom',
            'overviewSvg',
            'hamletCards',
            'addressAreaRows',
            'summary',
        ));
    }

    private function aggregateStatsByColumn($query, string $column): Collection
    {
        return $query
            ->whereNotNull($column)
            ->selectRaw("{$column} as region_id, COUNT(*) as residents, SUM(CASE WHEN gender = 'MALE' THEN 1 ELSE 0 END) as male, SUM(CASE WHEN gender = 'FEMALE' THEN 1 ELSE 0 END) as female, COUNT(DISTINCT family_card_number) as families")
            ->groupBy($column)
            ->get()
            ->keyBy('region_id')
            ->map(fn ($row) => [
                'residents' => (int) $row->residents,
                'male' => (int) $row->male,
                'female' => (int) $row->female,
                'families' => (int) $row->families,
            ]);
    }

    private function buildOverviewSvg(Village $village, ?AdministrativeAreaGeometry $villageGeom, Collection $hamletGeoms): ?string
    {
        $layers = [];
        $allRings = [];

        if ($villageGeom?->geojson) {
            $rings = $this->extractRings($villageGeom->geojson);
            if ($rings !== []) {
                $layers[] = ['rings' => $rings, 'fill' => 'rgba(255, 255, 255, 0.06)', 'stroke' => '#ffffff', 'dash' => '5,3', 'width' => 2.0, 'label' => null];
                $allRings = array_merge($allRings, $rings);
            }
        }

        $palette = ['#4ade80', '#38bdf8', '#fbbf24', '#c084fc', '#fb7185', '#2dd4bf'];
        $idx = 0;

        foreach ($village->hamlets as $hamlet) {
            $geom = $hamletGeoms->get($hamlet->id);
            if (! $geom?->geojson) {
                continue;
            }
            $rings = $this->extractRings($geom->geojson);
            if ($rings === []) {
                continue;
            }
            $color = $palette[$idx % count($palette)];
            $idx++;
            $layers[] = [
                'rings' => $rings,
                'fill' => $color.'26',
                'stroke' => $color,
                'dash' => null,
                'width' => 1.5,
                'label' => $hamlet->name,
            ];
            $allRings = array_merge($allRings, $rings);
        }

        if ($allRings === []) {
            return null;
        }

        return $this->renderSvgLayers($layers, $allRings, 640, 220);
    }

    private function buildSingleRegionSvg(?array $geojson, ?array $parentGeojson, string $color, int $width, int $height): ?string
    {
        if (! $geojson) {
            return null;
        }

        $rings = $this->extractRings($geojson);
        if ($rings === []) {
            return null;
        }

        $layers = [];
        $allRings = $rings;

        if ($parentGeojson) {
            $parentRings = $this->extractRings($parentGeojson);
            if ($parentRings !== []) {
                $layers[] = [
                    'rings' => $parentRings,
                    'fill' => 'rgba(148, 163, 184, 0.10)',
                    'stroke' => '#94a3b8',
                    'dash' => '2,2',
                    'width' => 1,
                    'label' => null,
                ];
                $allRings = array_merge($allRings, $parentRings);
            }
        }

        $layers[] = [
            'rings' => $rings,
            'fill' => $color.'45',
            'stroke' => $color,
            'dash' => null,
            'width' => 2.0,
            'label' => null,
        ];

        return $this->renderSvgLayers($layers, $allRings, $width, $height);
    }

    private function extractRings(array $geojson): array
    {
        $type = $geojson['type'] ?? null;

        if ($type === 'FeatureCollection') {
            $rings = [];
            foreach ($geojson['features'] ?? [] as $feature) {
                if (is_array($feature)) {
                    $rings = array_merge($rings, $this->extractRings($feature));
                }
            }

            return $rings;
        }

        if ($type === 'Feature' && is_array($geojson['geometry'] ?? null)) {
            return $this->extractRings($geojson['geometry']);
        }

        if ($type === 'Polygon') {
            return array_values(array_filter($geojson['coordinates'] ?? [], fn ($ring) => is_array($ring) && count($ring) >= 3));
        }

        if ($type === 'MultiPolygon') {
            $rings = [];
            foreach ($geojson['coordinates'] ?? [] as $polygon) {
                foreach ($polygon as $ring) {
                    if (is_array($ring) && count($ring) >= 3) {
                        $rings[] = $ring;
                    }
                }
            }

            return $rings;
        }

        return [];
    }

    private function mercatorPoint(float $lng, float $lat, int $zoom): array
    {
        $clampedLat = max(-85.0511, min(85.0511, $lat));
        $worldSize = 256 * (1 << $zoom);
        $wx = (($lng + 180.0) / 360.0) * $worldSize;
        $sinLat = sin(deg2rad($clampedLat));
        $wy = (0.5 - log((1.0 + $sinLat) / (1.0 - $sinLat)) / (4.0 * M_PI)) * $worldSize;

        return [$wx, $wy];
    }

    private function renderSvgLayers(array $layers, array $allRings, int $width, int $height): string
    {
        $minLng = INF;
        $maxLng = -INF;
        $minLat = INF;
        $maxLat = -INF;

        foreach ($allRings as $ring) {
            foreach ($ring as $point) {
                if (! is_array($point) || count($point) < 2) {
                    continue;
                }
                $lng = (float) $point[0];
                $lat = (float) $point[1];
                $minLng = min($minLng, $lng);
                $maxLng = max($maxLng, $lng);
                $minLat = min($minLat, $lat);
                $maxLat = max($maxLat, $lat);
            }
        }

        if (! is_finite($minLng) || ! is_finite($minLat)) {
            return '';
        }

        $pad = 12;
        $innerW = max(10, $width - ($pad * 2));
        $innerH = max(10, $height - ($pad * 2));

        $zoom = 10;
        for ($z = 17; $z >= 10; $z--) {
            [$wx0, $wy0] = $this->mercatorPoint($minLng, $maxLat, $z);
            [$wx1, $wy1] = $this->mercatorPoint($maxLng, $minLat, $z);
            if (($wx1 - $wx0) <= $innerW * 1.15 && ($wy1 - $wy0) <= $innerH * 1.15) {
                $zoom = $z;
                break;
            }
        }

        [$minWx, $minWy] = $this->mercatorPoint($minLng, $maxLat, $zoom);
        [$maxWx, $maxWy] = $this->mercatorPoint($maxLng, $minLat, $zoom);

        $spanX = max($maxWx - $minWx, 1.0);
        $spanY = max($maxWy - $minWy, 1.0);
        $scale = min($innerW / $spanX, $innerH / $spanY);

        $centerWx = ($minWx + $maxWx) / 2.0;
        $centerWy = ($minWy + $maxWy) / 2.0;

        $project = function (float $lng, float $lat) use ($zoom, $width, $height, $centerWx, $centerWy, $scale): array {
            [$wx, $wy] = $this->mercatorPoint($lng, $lat, $zoom);
            $sx = ($width / 2.0) + (($wx - $centerWx) * $scale);
            $sy = ($height / 2.0) + (($wy - $centerWy) * $scale);

            return [round($sx, 1), round($sy, 1)];
        };

        $svgParts = ["<svg viewBox=\"0 0 {$width} {$height}\" width=\"{$width}\" height=\"{$height}\" xmlns=\"http://www.w3.org/2000/svg\" style=\"display:block;max-width:100%;height:auto;background:#1e293b;border:1px solid #94a3b8;border-radius:4px;\">"];

        // Render Esri World Imagery satellite tiles aligned to the Web Mercator viewport
        $viewMinWx = $centerWx - (($width / 2.0) / $scale);
        $viewMaxWx = $centerWx + (($width / 2.0) / $scale);
        $viewMinWy = $centerWy - (($height / 2.0) / $scale);
        $viewMaxWy = $centerWy + (($height / 2.0) / $scale);

        $maxTile = (1 << $zoom) - 1;
        $txStart = max(0, (int) floor($viewMinWx / 256.0));
        $txEnd = min($maxTile, (int) floor($viewMaxWx / 256.0));
        $tyStart = max(0, (int) floor($viewMinWy / 256.0));
        $tyEnd = min($maxTile, (int) floor($viewMaxWy / 256.0));

        if ((($txEnd - $txStart + 1) * ($tyEnd - $tyStart + 1)) <= 25) {
            $tileSvgSize = round(256.0 * $scale, 2) + 0.5;
            for ($tx = $txStart; $tx <= $txEnd; $tx++) {
                for ($ty = $tyStart; $ty <= $tyEnd; $ty++) {
                    $imgX = round(($width / 2.0) + ((($tx * 256.0) - $centerWx) * $scale), 2);
                    $imgY = round(($height / 2.0) + ((($ty * 256.0) - $centerWy) * $scale), 2);
                    $tileUrl = "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{$zoom}/{$ty}/{$tx}";
                    $svgParts[] = "<image href=\"{$tileUrl}\" x=\"{$imgX}\" y=\"{$imgY}\" width=\"{$tileSvgSize}\" height=\"{$tileSvgSize}\" preserveAspectRatio=\"none\" />";
                }
            }
        }

        foreach ($layers as $layer) {
            $pathData = [];
            $sumX = 0;
            $sumY = 0;
            $count = 0;

            foreach ($layer['rings'] as $ring) {
                $coords = [];
                foreach ($ring as $point) {
                    if (! is_array($point) || count($point) < 2) {
                        continue;
                    }
                    [$px, $py] = $project((float) $point[0], (float) $point[1]);
                    $coords[] = "{$px},{$py}";
                    $sumX += $px;
                    $sumY += $py;
                    $count++;
                }
                if (count($coords) >= 3) {
                    $pathData[] = 'M'.implode(' L', $coords).' Z';
                }
            }

            if ($pathData === []) {
                continue;
            }

            $d = implode(' ', $pathData);
            $dashAttr = $layer['dash'] ? ' stroke-dasharray="'.$layer['dash'].'"' : '';
            $svgParts[] = "<path d=\"{$d}\" fill=\"{$layer['fill']}\" stroke=\"{$layer['stroke']}\" stroke-width=\"{$layer['width']}\"{$dashAttr} />";

            if ($layer['label'] && $count > 0) {
                $cx = round($sumX / $count, 1);
                $cy = round($sumY / $count, 1);
                $label = e($layer['label']);
                $svgParts[] = "<text x=\"{$cx}\" y=\"{$cy}\" text-anchor=\"middle\" font-size=\"9.5\" font-weight=\"bold\" fill=\"#ffffff\" style=\"paint-order:stroke;stroke:#0f172a;stroke-width:3px;\">{$label}</text>";
            }
        }

        $svgParts[] = '</svg>';

        return implode('', $svgParts);
    }
}
