<?php

namespace App\Http\Controllers;

use App\Models\Bumdes;
use App\Models\BumdesProduct;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BumdesShowcaseController extends Controller
{
    public function __invoke(Request $request): View
    {
        $selectedVillageUid = trim((string) $request->query('desa', ''));
        $selectedVillage = $selectedVillageUid !== ''
            ? Village::query()->with('district.regency')->where('uid', $selectedVillageUid)->first()
            : null;

        $activeBumdes = Bumdes::query()
            ->with('village:id,uid,name')
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $bumdesIds = $activeBumdes->pluck('id')->all();

        $products = BumdesProduct::query()
            ->with(['bumdes.village:id,uid,name', 'businessUnit:id,name,business_type'])
            ->whereIn('bumdes_id', $bumdesIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(250)
            ->get();

        $productsJson = $products->map(function (BumdesProduct $p): array {
            $b = $p->bumdes;
            $digits = preg_replace('/\D+/', '', (string) ($b->phone ?? ''));
            if ($digits !== '') {
                if (str_starts_with($digits, '0')) {
                    $digits = '62'.substr($digits, 1);
                } elseif (! str_starts_with($digits, '62')) {
                    $digits = '62'.$digits;
                }
            }
            $waMessage = "Halo {$b->name} (Desa {$b->village?->name}), saya tertarik dengan produk/jasa \"{$p->name}\" di Etalase BUMDes Mata KUAAT. Apakah masih tersedia?";
            $waUrl = $digits !== '' ? 'https://wa.me/'.$digits.'?text='.rawurlencode($waMessage) : null;

            return [
                'uid' => $p->uid,
                'code' => $p->code,
                'name' => $p->name,
                'type' => $p->type,
                'type_label' => $p->type === 'GOODS' ? 'Barang' : 'Jasa',
                'category' => $p->category ?: ($p->businessUnit?->name ?? 'Unit Usaha'),
                'unit' => $p->unit ?: 'unit',
                'price' => (float) $p->selling_price,
                'price_fmt' => 'Rp '.number_format((float) $p->selling_price, 0, ',', '.'),
                'in_stock' => $p->type === 'SERVICE' || (float) $p->current_stock > 0,
                'stock_fmt' => $p->type === 'SERVICE'
                    ? 'Layanan Aktif'
                    : number_format((float) $p->current_stock, 0, ',', '.').' '.($p->unit ?: 'unit'),
                'bumdes_name' => $b->name,
                'unit_name' => $p->businessUnit?->name ?? 'BUM Desa',
                'village_uid' => $b->village?->uid ?? '',
                'village_name' => $b->village?->name ?? '',
                'whatsapp_url' => $waUrl,
                'phone' => $b->phone ?: '',
                'address' => $b->address ?: '',
                'search_blob' => mb_strtolower(implode(' ', array_filter([
                    $p->name,
                    $p->code,
                    $p->category,
                    $b->name,
                    $p->businessUnit?->name,
                    $b->village?->name,
                ]))),
            ];
        })->values()->all();

        $villages = $activeBumdes->pluck('village')->filter()->unique('id')->sortBy('name')->values()
            ->map(fn ($v) => ['uid' => $v->uid, 'name' => $v->name])->all();

        return view('pages.bumdes-showcase', [
            'selectedVillage' => $selectedVillage,
            'initialVillageUid' => $selectedVillage?->uid ?? '',
            'productsJson' => $productsJson,
            'villages' => $villages,
            'bumdesCount' => $activeBumdes->count(),
            'productCount' => $products->count(),
        ]);
    }
}
