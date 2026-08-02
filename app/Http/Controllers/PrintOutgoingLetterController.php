<?php

namespace App\Http\Controllers;

use App\Models\OutgoingLetter;
use App\Models\User;
use App\Support\AdministrationScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PrintOutgoingLetterController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): Response
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('surat_keluar.view'), 403);
        $letter = OutgoingLetter::query()->with(['village.district.regency.province', 'signer'])->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $letter->village_id), 403);

        return Pdf::loadView('outgoing-letters.print', compact('letter'))
            ->setPaper('a4')
            ->stream("surat-keluar-{$letter->uid}.pdf");
    }
}
