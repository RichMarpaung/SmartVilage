<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageLandParcelGeometry;
use App\Support\AdministrationScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VillageLandMapController extends Controller
{
    public function __invoke(Request $request, AdministrationScope $scope): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('tanah_di_desa.view'), 403);
        $query = VillageLandParcelGeometry::query()->where('is_current', true)->whereIn('village_id', $scope->apply($actor, Village::query(), 'villages.id')->select('villages.id'));
        if (! $actor->hasPermission('tanah_di_desa.view_map_detail')) {
            return response()->json(['mode' => 'aggregate', 'villages' => $query->selectRaw('village_id,count(*) total,sum(calculated_area_sqm) area_sqm')->groupBy('village_id')->get()]);
        }
        $b = $request->validate(['south' => ['required', 'numeric', 'between:-90,90'], 'north' => ['required', 'numeric', 'between:-90,90'], 'west' => ['required', 'numeric', 'between:-180,180'], 'east' => ['required', 'numeric', 'between:-180,180']]);
        abort_if($b['south'] > $b['north'] || $b['west'] > $b['east'], 422, 'Bounding box tidak valid.');
        $rows = $query->with('parcel')->whereBetween('centroid_latitude', [$b['south'], $b['north']])->whereBetween('centroid_longitude', [$b['west'], $b['east']])->limit(2000)->get();

        return response()->json(['mode' => 'detail', 'type' => 'FeatureCollection', 'features' => $rows->map(fn ($g) => ['type' => 'Feature', 'geometry' => $g->geojson, 'properties' => ['uid' => $g->parcel->uid, 'parcel_number' => $g->parcel->parcel_number, 'status' => $g->parcel->status, 'issue_status' => $g->parcel->issue_status, 'area_sqm' => $g->calculated_area_sqm]])->values()]);
    }
}
