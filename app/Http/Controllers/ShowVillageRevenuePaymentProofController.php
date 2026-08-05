<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VillageRevenuePayment;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowVillageRevenuePaymentProofController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope): BinaryFileResponse|StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('pajak_retribusi.view'), 403);
        $payment = VillageRevenuePayment::query()->with('bill')->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, (int) $payment->bill->village_id), 403);
        abort_unless($payment->proof_disk && $payment->proof_path && Storage::disk($payment->proof_disk)->exists($payment->proof_path), 404);

        return Storage::disk($payment->proof_disk)->download($payment->proof_path, $payment->proof_original_name ?: basename($payment->proof_path));
    }
}
