<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageOrganization;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageOrganizationLogoController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $organization = VillageOrganization::where('uid', $uid)->firstOrFail();
        $canView = $user->hasPermission('lembaga_desa.view')
            || ($organization->type === 'FARMER_GROUP' && $user->hasPermission('pertanian.view'))
            || (in_array($organization->type, ['FISHER_GROUP', 'AQUACULTURE_GROUP'], true) && $user->hasPermission('perikanan.view'));
        abort_unless($canView && $scope->allowsVillage($user, $organization->village_id), 403);
        abort_unless($organization->logo_path && Storage::disk('local')->exists($organization->logo_path), 404);

        return Storage::disk('local')->response($organization->logo_path, 'logo-'.str($organization->name)->slug(), [
            'Content-Type' => $organization->logo_mime ?: 'image/png',
        ]);
    }
}
