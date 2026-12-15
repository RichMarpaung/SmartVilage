<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Village;
use App\Models\VillageProfileVersion;
use App\Models\VillageRegisterEntry;
use App\Support\AdministrationScope;
use App\Support\VillageLetterPresentation;
use App\Support\VillageOfficerIdentity;
use App\Support\VillageRegisterCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageRegisterBookController extends Controller
{
    public function __invoke(Request $request, string $book, AdministrationScope $scope): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $matchedGroup = null;
        $bookMeta = null;
        foreach (VillageRegisterCatalog::groups() as $group) {
            if (isset($group['books'][$book])) {
                $matchedGroup = $group;
                $bookMeta = $group['books'][$book];
                break;
            }
        }

        abort_unless($matchedGroup && $bookMeta && $user->hasPermission($matchedGroup['permission']), 403);

        $filters = $request->validate([
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $villageId = (int) $filters['village_id'];
        abort_unless($scope->allowsVillage($user, $villageId), 403);

        $village = Village::with('district.regency.province')->findOrFail($villageId);
        $year = (int) ($filters['year'] ?? now()->year);

        $entries = VillageRegisterEntry::query()
            ->where('village_id', $villageId)
            ->where('book_code', $book)
            ->where('fiscal_year', $year)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $head = VillageOfficerIdentity::forRole($villageId, 'kepala_desa');
        $secretary = VillageOfficerIdentity::forRole($villageId, 'sekretaris_desa');
        $isBpd = $matchedGroup['key'] === 'bpd_books';
        $bpdChair = $isBpd ? VillageOfficerIdentity::forRole($villageId, 'ketua_bpd') : null;
        $bpdSecretary = $isBpd ? VillageOfficerIdentity::forRole($villageId, 'sekretaris_bpd') : null;

        $profile = VillageProfileVersion::query()
            ->where('village_id', $villageId)
            ->where('is_current', true)
            ->orderByDesc('version')
            ->first();

        $logoDataUri = VillageLetterPresentation::image($profile?->logo_path, 'public')
            ?: VillageLetterPresentation::image($profile?->logo_path, 'local');

        if (! $logoDataUri && is_file(public_path('images/logo_mateng.png'))) {
            $logoDataUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/logo_mateng.png')));
        }

        return Pdf::loadView('village-register-books.print', [
            'village' => $village,
            'profile' => $profile,
            'logoDataUri' => $logoDataUri,
            'isBpd' => $isBpd,
            'group' => $matchedGroup,
            'bookMeta' => $bookMeta,
            'year' => $year,
            'entries' => $entries,
            'head' => $head,
            'secretary' => $secretary,
            'bpdChair' => $bpdChair,
            'bpdSecretary' => $bpdSecretary,
        ])->setPaper('a4', 'landscape')->stream(str($book)->lower()->slug().'-'.$year.'.pdf');
    }
}
