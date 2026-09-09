<?php

namespace App\Http\Controllers;

use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PrintVillageProfileController extends Controller
{
    public function __invoke(Request $request, Village $village, AdministrationScope $scope): View
    {
        abort_unless($request->user()->hasPermission('profil_desa.export') && $scope->allowsVillage($request->user(), $village->id), 403);
        $village->load(['district.regency.province', 'currentProfile']);

        return view('village-profile.print', compact('village'));
    }
}
