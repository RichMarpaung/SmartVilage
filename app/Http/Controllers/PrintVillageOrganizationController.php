<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageOrganization;
use App\Support\AdministrationScope;
use App\Support\VillageOfficerIdentity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageOrganizationController extends Controller
{
    public function printAll(Request $request, AdministrationScope $scope): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('lembaga_desa.view'), 403);

        $villageId = (int) ($request->integer('village_id') ?: ($user->scope_type === 'village' ? $user->scope_id : 0));
        abort_unless($villageId > 0 && $scope->allowsVillage($user, $villageId), 403);

        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $organizations = VillageOrganization::query()
            ->with(['landParcel:id,parcel_number,total_area_sqm'])
            ->withCount(['assignments as active_members_count' => fn ($q) => $q->where('status', 'ACTIVE')])
            ->where('village_id', $villageId)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $head = VillageOfficerIdentity::forRole($villageId, 'kepala_desa');
        $secretary = VillageOfficerIdentity::forRole($villageId, 'sekretaris_desa');

        return Pdf::loadView('village-organizations.print-all', [
            'village' => $village,
            'organizations' => $organizations,
            'types' => VillageOrganization::TYPES,
            'head' => $head,
            'secretary' => $secretary,
        ])->setPaper('a4', 'landscape')->stream('rekapitulasi-lembaga-'.str($village->name)->slug().'.pdf');
    }

    public function printProfile(Request $request, string $uid, AdministrationScope $scope): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('lembaga_desa.view'), 403);

        $organization = VillageOrganization::query()
            ->with([
                'village.district.regency.province',
                'landParcel:id,parcel_number,owner_type,total_area_sqm',
                'assignments' => fn ($q) => $q->where('status', 'ACTIVE')->orderBy('id'),
            ])
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless($scope->allowsVillage($user, $organization->village_id), 403);

        $head = VillageOfficerIdentity::forRole($organization->village_id, 'kepala_desa');

        return Pdf::loadView('village-organizations.print-profile', [
            'village' => $organization->village,
            'organization' => $organization,
            'types' => VillageOrganization::TYPES,
            'head' => $head,
        ])->setPaper('a4', 'portrait')->stream('profil-lembaga-'.str($organization->name)->slug().'.pdf');
    }
}
