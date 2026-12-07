<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\UmkmBusiness;
use App\Models\UmkmProduct;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UmkmStorefrontController extends Controller
{
    public function __invoke(Request $request): View
    {
        $selectedVillageUid = trim((string) $request->query('desa', ''));
        $selectedVillage = $selectedVillageUid !== ''
            ? Village::query()->with('district.regency')->where('uid', $selectedVillageUid)->first()
            : null;

        $publishedBusinesses = UmkmBusiness::query()
            ->with([
                'village:id,uid,name',
                'category:id,name',
                'hamlet:id,name',
                'legalities' => fn ($q) => $q->whereIn('status', ['RECORDED', 'VERIFIED']),
            ])
            ->where('verification_status', 'APPROVED')
            ->where('operational_status', 'ACTIVE')
            ->where('is_published_in_storefront', true)
            ->orderBy('name')
            ->get();

        $businessIds = $publishedBusinesses->pluck('id')->all();

        $products = UmkmProduct::query()
            ->with(['business.village:id,uid,name', 'business.hamlet:id,name', 'business.category:id,name', 'business.legalities' => fn ($q) => $q->whereIn('status', ['RECORDED', 'VERIFIED']), 'category:id,name'])
            ->whereIn('umkm_business_id', $businessIds)
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $legalityBadges = [
            'NIB' => 'NIB',
            'HALAL' => 'Halal',
            'PIRT' => 'PIRT',
            'BPOM' => 'BPOM',
            'TRADEMARK' => 'Merek',
            'BUSINESS_LICENSE' => 'Izin Usaha',
        ];

        $productsJson = $products->map(function (UmkmProduct $p) use ($legalityBadges): array {
            $biz = $p->business;
            $badges = $biz->legalities
                ->pluck('type')
                ->unique()
                ->filter(fn ($t) => isset($legalityBadges[$t]))
                ->map(fn ($t) => $legalityBadges[$t])
                ->values()
                ->all();

            $waMessage = "Halo {$biz->name}, saya melihat produk \"{$p->name}\" di Etalase UMKM Desa {$biz->village?->name} (Mata KUAAT). Apakah produk ini tersedia?";
            $waUrl = $biz->whatsappUrl($waMessage);
            $mapsUrl = ($biz->latitude && $biz->longitude)
                ? "https://www.google.com/maps/search/?api=1&query={$biz->latitude},{$biz->longitude}"
                : null;

            return [
                'uid' => $p->uid,
                'code' => $p->code,
                'name' => $p->name,
                'type' => $p->type,
                'type_label' => $p->type === 'GOODS' ? 'Produk' : 'Jasa',
                'unit' => $p->unit,
                'price' => (float) $p->price,
                'price_fmt' => 'Rp '.number_format((float) $p->price, 0, ',', '.'),
                'stock_status' => $p->stock_status ?: 'AVAILABLE',
                'stock_label' => UmkmProduct::STOCK_STATUSES[$p->stock_status ?: 'AVAILABLE'] ?? 'Tersedia',
                'is_featured' => (bool) $p->is_featured,
                'description' => $p->description ?: '',
                'photo_url' => $p->photo_path ? route('umkm.media.show', ['type' => 'product', 'uid' => $p->uid]) : null,
                'category_id' => (string) $p->product_category_id,
                'category_name' => $p->category?->name ?? 'Umum',
                'business_uid' => $biz->uid,
                'business_name' => $biz->name,
                'business_tagline' => $biz->tagline ?: '',
                'business_sector' => $biz->category?->name ?? '',
                'business_scale' => ['MICRO' => 'Mikro', 'SMALL' => 'Kecil', 'MEDIUM' => 'Menengah'][$biz->scale] ?? $biz->scale,
                'business_address' => $biz->address,
                'business_hours' => $biz->operating_hours ?: '',
                'hamlet_name' => $biz->hamlet?->name ?? '',
                'village_uid' => $biz->village?->uid ?? '',
                'village_name' => $biz->village?->name ?? '',
                'legality_badges' => $badges,
                'whatsapp_url' => $waUrl,
                'instagram_url' => $biz->instagram_handle ? 'https://instagram.com/'.ltrim($biz->instagram_handle, '@') : null,
                'instagram_handle' => $biz->instagram_handle ? '@'.ltrim($biz->instagram_handle, '@') : null,
                'marketplace_url' => $biz->marketplace_url ?: null,
                'maps_url' => $mapsUrl,
                'search_blob' => mb_strtolower(implode(' ', [
                    $p->name, $p->description, $p->category?->name, $biz->name, $biz->tagline, $biz->village?->name, $biz->hamlet?->name,
                ])),
            ];
        })->values()->all();

        $villages = $publishedBusinesses
            ->pluck('village')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->map(fn (Village $v): array => ['uid' => $v->uid, 'name' => $v->name])
            ->values()
            ->all();

        $categories = ProductCategory::query()
            ->whereIn('id', $products->pluck('product_category_id')->unique()->all())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (ProductCategory $c): array => ['id' => (string) $c->id, 'name' => $c->name])
            ->values()
            ->all();

        return view('pages.umkm-storefront', [
            'selectedVillage' => $selectedVillage,
            'initialVillageUid' => $selectedVillage?->uid ?? '',
            'villages' => $villages,
            'categories' => $categories,
            'productsJson' => $productsJson,
            'businessCount' => $publishedBusinesses->count(),
            'productCount' => count($productsJson),
        ]);
    }
}
