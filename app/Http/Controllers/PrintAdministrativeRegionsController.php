<?php

namespace App\Http\Controllers;

use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PrintAdministrativeRegionsController extends Controller
{
    public function __invoke(Request $request, Village $village, AdministrationScope $scope): View
    {
        abort_unless($request->user()->hasPermission('wilayah_administrasi.export') && $scope->allowsVillage($request->user(), $village->id), 403);

        $village->load([
            'district.regency.province',
            'hamlets' => fn ($query) => $query->with([
                'communityUnits' => fn ($query) => $query->with('neighborhoodUnits')->orderBy('number'),
            ])->orderBy('name'),
            'administrativeAddressAreas.hamlet',
            'administrativeAddressAreas.communityUnit',
            'administrativeAddressAreas.neighborhoodUnit',
        ]);

        return view('administrative-regions.print', compact('village'));
    }
}
