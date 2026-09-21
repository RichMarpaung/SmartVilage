<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageLandParcel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CitizenLandParcelController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasPermission('tanah_di_desa.view') && $actor->resident_id, 403);
        $rows = VillageLandParcel::query()->whereHas('ownerships', fn ($q) => $q->where('owner_type', 'RESIDENT')->where('resident_id', $actor->resident_id))->get(['uid', 'parcel_number', 'field_number', 'total_area_sqm', 'status', 'certification_status', 'issue_status']);

        return response()->json(['notice' => 'Informasi inventaris internal desa, bukan bukti hak resmi.', 'data' => $rows]);
    }
}
