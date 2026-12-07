<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageFinanceTransaction;
use App\Support\FinanceScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageFinanceSpjController extends Controller
{
    public function __invoke(Request $request, string $uid, FinanceScope $scope): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('keuangan_desa.view'), 403);

        $transaction = $scope->apply($user, VillageFinanceTransaction::query())
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless($transaction->spj_document_path && Storage::disk('local')->exists($transaction->spj_document_path), 404);

        return Storage::disk('local')->response($transaction->spj_document_path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
