<?php

namespace App\Http\Controllers;

use App\Models\OutgoingLetter;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;

class PrintOutgoingLetterController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('surat_keluar.view'), 403);
        $letter = OutgoingLetter::query()->with(['village.district.regency.province', 'signer'])->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, $letter->village_id), 403);

        return view('outgoing-letters.print', compact('letter'));
    }
}
