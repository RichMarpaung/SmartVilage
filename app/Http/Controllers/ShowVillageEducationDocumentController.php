<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageEducationInstitution;
use App\Support\AdministrationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageEducationDocumentController extends Controller
{
    public function __invoke(Request $request, string $uid, AdministrationScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('profil_desa.view'), 403);

        $institution = VillageEducationInstitution::where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $institution->village_id), 403);
        abort_unless($institution->supporting_document_path && Storage::disk('local')->exists($institution->supporting_document_path), 404);

        $filename = $institution->supporting_document_name ?: ('dokumen-'.str($institution->name)->slug().'.pdf');

        return Storage::disk('local')->response($institution->supporting_document_path, $filename, [
            'Content-Type' => $institution->supporting_document_mime ?: 'application/pdf',
        ]);
    }
}
