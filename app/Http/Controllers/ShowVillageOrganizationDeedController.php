<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageOrganization;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageOrganizationDeedController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('lembaga_desa.view'), 403);

        $organization = VillageOrganization::where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $organization->village_id), 403);
        abort_unless($organization->deed_document_path && Storage::disk('local')->exists($organization->deed_document_path), 404);

        $filename = $organization->deed_document_name ?: ('akta-'.str($organization->name)->slug().'.pdf');

        return Storage::disk('local')->response($organization->deed_document_path, $filename, [
            'Content-Type' => $organization->deed_document_mime ?: 'application/pdf',
        ]);
    }
}
