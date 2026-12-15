<?php

namespace App\Http\Controllers;

use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\VillageProfileReportBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PrintVillageProfileController extends Controller
{
    public function __invoke(Request $request, Village $village, AdministrationScope $scope, VillageProfileReportBuilder $builder): View
    {
        abort_unless($request->user()->hasPermission('profil_desa.export') && $scope->allowsVillage($request->user(), $village->id), 403);
        $village->load(['district.regency.province', 'currentProfile']);
        $report = $builder->build($village);

        return view('village-profile.print', compact('village', 'report'));
    }
}
