<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageTaxObject;
use App\Support\VillageTaxScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VillageTaxMapController extends Controller
{
    public function __invoke(Request $request, VillageTaxScope $scope): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('pajak_retribusi.view'), 403);
        $query = $scope->apply($actor, VillageTaxObject::query())->whereNotNull('latitude')->whereNotNull('longitude');
        if (! $actor->hasPermission('pajak_retribusi.view_map_detail')) {
            return response()->json(['mode' => 'aggregate', 'villages' => $query->selectRaw('village_id, count(*) as total')->groupBy('village_id')->get()->map(fn ($row) => ['village_id' => $row->village_id, 'total' => (int) $row->total])]);
        }
        $bounds = $request->validate(['south' => ['required', 'numeric', 'between:-90,90'], 'north' => ['required', 'numeric', 'between:-90,90'], 'west' => ['required', 'numeric', 'between:-180,180'], 'east' => ['required', 'numeric', 'between:-180,180']]);
        abort_if($bounds['south'] > $bounds['north'] || $bounds['west'] > $bounds['east'], 422, 'Bounding box tidak valid.');
        $objects = $query->with('classification')->whereBetween('latitude', [$bounds['south'], $bounds['north']])->whereBetween('longitude', [$bounds['west'], $bounds['east']])->limit(2000)->get();

        return response()->json(['mode' => 'detail', 'type' => 'FeatureCollection', 'features' => $objects->map(fn (VillageTaxObject $object) => [
            'type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [(float) $object->longitude, (float) $object->latitude]],
            'properties' => ['uid' => $object->uid, 'object_number' => $object->object_number, 'name' => $object->name, 'classification' => $object->classification->name, 'status' => $object->verification_status],
        ])->values()]);
    }
}
