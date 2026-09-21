<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageRevenuePayment;
use App\Support\AdministrationScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ShowVillageRevenuePaymentProofController extends Controller
{
    public function __invoke(string $uid, AdministrationScope $scope, RecordUserActivity $activity): Response
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasPermission('pajak_retribusi.download'), 403);
        $payment = VillageRevenuePayment::query()->with(['bill', 'currentEvidence'])->where('uid', $uid)->firstOrFail();
        abort_unless($scope->allowsVillage($user, (int) $payment->bill->village_id), 403);
        $evidence = $payment->currentEvidence;
        abort_unless($evidence && Storage::disk($evidence->disk)->exists($evidence->path), 404);

        $content = Storage::disk($evidence->disk)->get($evidence->path);
        abort_unless(hash_equals($evidence->checksum, hash('sha256', $content)), 500, 'Integritas bukti pembayaran tidak cocok.');
        $name = str_replace(["\r", "\n", '"'], '', basename($evidence->original_name));
        $activity->handle($user, 'VILLAGE_REVENUE_PAYMENT_EVIDENCE_DOWNLOADED', 'Bukti pembayaran Pajak & Retribusi diunduh.', $payment, null, ['evidence_uid' => $evidence->uid], (int) $payment->bill->village_id);

        return response($content, 200, [
            'Content-Type' => $evidence->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
