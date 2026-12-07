<?php

namespace App\Support;

use App\Models\AdministrativeAreaGeometry;
use App\Models\FamilyCardLocation;
use App\Models\RegionalAreaGeometry;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use Illuminate\Support\Facades\DB;

class MapConfiguration
{
    /**
     * Known center coordinates for districts in Mamuju Tengah.
     */
    public const DISTRICT_COORDINATES = [
        'TOPOYO' => ['latitude' => -2.0558, 'longitude' => 119.2941, 'zoom' => 15],
        'TOBADAK' => ['latitude' => -2.0864, 'longitude' => 119.3400, 'zoom' => 15],
        'BUDONG-BUDONG' => ['latitude' => -2.1481, 'longitude' => 119.2312, 'zoom' => 14],
        'PANGALE' => ['latitude' => -2.2743, 'longitude' => 119.2891, 'zoom' => 14],
        'KAROSSA' => ['latitude' => -1.8392, 'longitude' => 119.4674, 'zoom' => 14],
    ];

    /**
     * Known center coordinates for regencies.
     */
    public const REGENCY_COORDINATES = [
        'MAMUJU TENGAH' => ['latitude' => -2.0864, 'longitude' => 119.3175, 'zoom' => 13],
        'MAMUJU' => ['latitude' => -2.6788, 'longitude' => 118.8827, 'zoom' => 13],
    ];

    /**
     * Quick location presets for UI and map shortcuts.
     */
    public static function presets(): array
    {
        return [
            ['name' => 'Topoyo', 'latitude' => -2.0558, 'longitude' => 119.2941, 'zoom' => 15],
            ['name' => 'Tobadak', 'latitude' => -2.0864, 'longitude' => 119.3400, 'zoom' => 15],
            ['name' => 'Budong-Budong', 'latitude' => -2.1481, 'longitude' => 119.2312, 'zoom' => 14],
            ['name' => 'Pangale', 'latitude' => -2.2743, 'longitude' => 119.2891, 'zoom' => 14],
            ['name' => 'Karossa', 'latitude' => -1.8392, 'longitude' => 119.4674, 'zoom' => 14],
            ['name' => 'Mamuju Tengah (Pusat)', 'latitude' => -2.0864, 'longitude' => 119.3175, 'zoom' => 13],
        ];
    }

    /**
     * Resolves default map options based on user village, district, or regency scope.
     *
     * @param  User|null  $user
     * @param  Village|int|null  $village
     * @param  string|null  $address
     * @param  array  $extra
     * @return array
     */
    public static function options(?User $user = null, mixed $village = null, ?string $address = null, array $extra = []): array
    {
        $resolvedVillage = self::resolveVillage($user, $village);
        $coords = self::resolveCoordinates($user, $resolvedVillage);

        $addressParts = [];
        if ($address) {
            $addressParts[] = trim($address);
        }
        if ($resolvedVillage) {
            $addressParts[] = "Desa {$resolvedVillage->name}";
            if ($resolvedVillage->district) {
                $addressParts[] = "Kec. {$resolvedVillage->district->name}";
                if ($resolvedVillage->district->regency) {
                    $regencyType = ucfirst($resolvedVillage->district->regency->type ?? 'Kabupaten');
                    $addressParts[] = "{$regencyType} {$resolvedVillage->district->regency->name}";
                }
            }
        } elseif ($user?->scope_type === 'district' && $user->scope_id) {
            $district = DB::table('districts')->where('id', $user->scope_id)->first();
            if ($district) {
                $addressParts[] = "Kecamatan {$district->name}";
            }
        } elseif ($user?->scope_type === 'regency' && $user->scope_id) {
            $regency = DB::table('regencies')->where('id', $user->scope_id)->first();
            if ($regency) {
                $addressParts[] = "{$regency->name}";
            }
        }

        $defaultAddress = implode(', ', array_filter(array_unique($addressParts)));

        return array_merge([
            'tileUrl' => config('administration.maps.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
            'attribution' => config('administration.maps.attribution', '&copy; OpenStreetMap contributors'),
            'defaultLatitude' => (float) ($coords['latitude'] ?? config('administration.maps.default_latitude', -2.0864)),
            'defaultLongitude' => (float) ($coords['longitude'] ?? config('administration.maps.default_longitude', 119.3175)),
            'defaultZoom' => (int) ($coords['zoom'] ?? config('administration.maps.default_zoom', 13)),
            'defaultAddress' => $defaultAddress ?: 'Mamuju Tengah, Sulawesi Barat',
            'selectionZoom' => 16,
            'presets' => self::presets(),
        ], $extra);
    }

    private static function resolveVillage(?User $user, mixed $village): ?Village
    {
        if ($village instanceof Village) {
            return $village->relationLoaded('district.regency') ? $village : $village->load('district.regency');
        }

        if (is_numeric($village) && $village > 0) {
            return Village::with('district.regency')->find($village);
        }

        if ($user) {
            if ($user->scope_type === 'village' && $user->scope_id) {
                return Village::with('district.regency')->find($user->scope_id);
            }

            if ($user->resident?->familyCard?->village_id) {
                return Village::with('district.regency')->find($user->resident->familyCard->village_id);
            }
        }

        // Fallback to first available village in Mamuju Tengah if in single-village/local mode
        return Village::with('district.regency')
            ->whereHas('district.regency', function ($q) {
                $q->where('name', 'like', '%MAMUJU TENGAH%');
            })
            ->first();
    }

    private static function resolveCoordinates(?User $user, ?Village $village): array
    {
        if ($village) {
            // 1. Check current approved village profile office coordinates
            $profile = VillageProfileVersion::query()
                ->where('village_id', $village->id)
                ->where('is_current', true)
                ->whereNotNull('office_latitude')
                ->whereNotNull('office_longitude')
                ->first();

            if ($profile && is_numeric($profile->office_latitude) && is_numeric($profile->office_longitude)) {
                return [
                    'latitude' => (float) $profile->office_latitude,
                    'longitude' => (float) $profile->office_longitude,
                    'zoom' => 15,
                ];
            }

            // 2. Check administrative area geometry
            $areaGeo = AdministrativeAreaGeometry::query()
                ->where('village_id', $village->id)
                ->where('is_current', true)
                ->whereNotNull('center_latitude')
                ->whereNotNull('center_longitude')
                ->first();

            if ($areaGeo && is_numeric($areaGeo->center_latitude) && is_numeric($areaGeo->center_longitude)) {
                return [
                    'latitude' => (float) $areaGeo->center_latitude,
                    'longitude' => (float) $areaGeo->center_longitude,
                    'zoom' => 14,
                ];
            }

            // 3. Check centroid of existing family card locations in the village
            $avgCoords = FamilyCardLocation::query()
                ->join('family_cards', 'family_card_locations.family_card_id', '=', 'family_cards.id')
                ->where('family_cards.village_id', $village->id)
                ->where('family_card_locations.is_current', true)
                ->selectRaw('AVG(family_card_locations.latitude) as avg_lat, AVG(family_card_locations.longitude) as avg_lng')
                ->first();

            if ($avgCoords && $avgCoords->avg_lat !== null && $avgCoords->avg_lng !== null) {
                return [
                    'latitude' => (float) $avgCoords->avg_lat,
                    'longitude' => (float) $avgCoords->avg_lng,
                    'zoom' => 15,
                ];
            }

            // 4. Check regional area geometry for district / regency
            if ($village->district_id) {
                $regionalGeo = RegionalAreaGeometry::query()
                    ->where('district_id', $village->district_id)
                    ->where('is_current', true)
                    ->first();

                if ($regionalGeo) {
                    return [
                        'latitude' => (float) $regionalGeo->center_latitude,
                        'longitude' => (float) $regionalGeo->center_longitude,
                        'zoom' => 13,
                    ];
                }
            }
            // 5. Check known district coordinates if district is known
            $districtName = strtoupper($village->district?->name ?? '');
            if ($districtName && isset(self::DISTRICT_COORDINATES[$districtName])) {
                return self::DISTRICT_COORDINATES[$districtName];
            }

            // 6. Check village name if it matches a known district center
            $villageName = strtoupper($village->name ?? '');
            if ($villageName && isset(self::DISTRICT_COORDINATES[$villageName])) {
                return self::DISTRICT_COORDINATES[$villageName];
            }
        }

        // 7. Check user scope
        if ($user) {
            if ($user->scope_type === 'district' && $user->scope_id) {
                $district = DB::table('districts')->where('id', $user->scope_id)->first();
                if ($district && isset(self::DISTRICT_COORDINATES[strtoupper($district->name)])) {
                    return self::DISTRICT_COORDINATES[strtoupper($district->name)];
                }
            }

            if ($user->scope_type === 'regency' && $user->scope_id) {
                $regency = DB::table('regencies')->where('id', $user->scope_id)->first();
                if ($regency && isset(self::REGENCY_COORDINATES[strtoupper($regency->name)])) {
                    return self::REGENCY_COORDINATES[strtoupper($regency->name)];
                }
            }
        }

        // Default fallback to configured values (defaults to Mamuju Tengah)
        return [
            'latitude' => (float) config('administration.maps.default_latitude', -2.0864),
            'longitude' => (float) config('administration.maps.default_longitude', 119.3175),
            'zoom' => (int) config('administration.maps.default_zoom', 13),
        ];
    }
}
