<?php

namespace App\Http\Controllers;

use App\Actions\RecordUserActivity;
use App\Models\User;
use App\Models\VillageAsset;
use App\Support\FinanceScope;
use App\Support\QrCodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintVillageAssetLabelController extends Controller
{
    public function __invoke(
        string $uid,
        Request $request,
        FinanceScope $scope,
        QrCodeGenerator $qr,
        RecordUserActivity $activity,
    ): Response {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user?->hasPermission('aset_desa.view'), 403);

        $asset = VillageAsset::query()
            ->with(['village.district.regency', 'category', 'location'])
            ->where('uid', $uid)
            ->firstOrFail();

        abort_unless($scope->allowsVillage($user, (int) $asset->village_id), 403);

        $qrPayload = implode(' | ', [
            'SMART-VILLAGE-ASET',
            $asset->inventory_number,
            $asset->name,
            'Desa '.($asset->village?->name ?? ''),
            $asset->location?->name ?? '',
        ]);
        $qrSvgDataUri = $qr->svgDataUri($qrPayload);

        $activity->handle($user, 'VILLAGE_ASSET_LABEL_PRINTED', "Label QR aset {$asset->inventory_number} dicetak.", $asset, null, ['inventory_number' => $asset->inventory_number], (int) $asset->village_id);

        return Pdf::loadView('village-assets.label', compact('asset', 'qrSvgDataUri'))
            ->setPaper([0, 0, 283.46, 170.08], 'landscape') // 100mm x 60mm label
            ->stream('label-aset-'.str($asset->inventory_number)->slug().'.pdf');
    }
}
