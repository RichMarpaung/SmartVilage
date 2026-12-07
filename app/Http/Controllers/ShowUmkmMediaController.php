<?php

namespace App\Http\Controllers;

use App\Models\UmkmBusiness;
use App\Models\UmkmProduct;
use App\Support\UmkmScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowUmkmMediaController extends Controller
{
    public function __invoke(string $type, string $uid): StreamedResponse
    {
        abort_unless(in_array($type, ['product', 'logo'], true), 404);

        if ($type === 'product') {
            $product = UmkmProduct::query()->with('business')->where('uid', $uid)->firstOrFail();
            $business = $product->business;
            $path = $product->photo_path;
            $isPublic = $business
                && $business->verification_status === 'APPROVED'
                && $business->operational_status === 'ACTIVE'
                && (bool) $business->is_published_in_storefront
                && (bool) $product->is_active;
        } else {
            $business = UmkmBusiness::query()->where('uid', $uid)->firstOrFail();
            $path = $business->logo_path;
            $isPublic = $business->verification_status === 'APPROVED'
                && $business->operational_status === 'ACTIVE'
                && (bool) $business->is_published_in_storefront;
        }

        if (! $isPublic) {
            $user = auth()->user();
            abort_unless($user && $business && app(UmkmScope::class)->allowsBusiness($user, $business), 403);
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => $isPublic ? 'public, max-age=86400' : 'private, no-store',
        ]);
    }
}
