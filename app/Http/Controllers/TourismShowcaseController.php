<?php

namespace App\Http\Controllers;

use App\Models\TourismCategory;
use App\Models\TourismDestination;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TourismShowcaseController extends Controller
{
    public function __invoke(Request $request): View
    {
        $selectedVillageUid = trim((string) $request->query('desa', ''));
        $selectedVillage = $selectedVillageUid !== ''
            ? Village::query()->with('district.regency')->where('uid', $selectedVillageUid)->first()
            : null;

        $destinations = TourismDestination::query()
            ->with([
                'village:id,uid,name',
                'category:id,name',
                'attractions' => fn ($q) => $q->where('is_active', true)->orderBy('name'),
                'media' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->where('is_published', true)
            ->where('operational_status', 'ACTIVE')
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $attractionTypes = [
            'CULTURE' => 'Budaya',
            'ART' => 'Seni',
            'CRAFT' => 'Kerajinan',
            'AGRICULTURE' => 'Agrowisata',
            'FISHERY' => 'Bahari / Perikanan',
            'EDUCATION' => 'Edukasi',
            'OTHER' => 'Lainnya',
        ];

        $destinationsJson = $destinations->map(function (TourismDestination $d) use ($attractionTypes): array {
            $photos = $d->media->map(fn ($m) => [
                'url' => route('tourism.public-media.show', $m->uid),
                'caption' => $m->caption ?: $d->name,
            ])->values()->all();

            $attractions = $d->attractions->map(fn ($a) => [
                'name' => $a->name,
                'type_label' => $attractionTypes[$a->type] ?? $a->type,
                'description' => $a->description ?: '',
            ])->values()->all();

            $facilities = collect($d->facilities ?? [])
                ->map(fn ($code) => TourismDestination::FACILITIES[$code] ?? $code)
                ->values()
                ->all();

            $waMessage = "Halo pengelola {$d->name} (Desa {$d->village?->name}), saya melihat informasi wisata ini di Portal Wisata Mata KUAAT. Apakah destinasi buka hari ini?";

            return [
                'uid' => $d->uid,
                'code' => $d->code,
                'name' => $d->name,
                'tagline' => $d->tagline ?: '',
                'description' => $d->description ?: '',
                'address' => $d->address,
                'operating_hours' => $d->operating_hours ?: 'Sesuai jam kunjungan desa',
                'ticket_price' => (int) $d->ticket_price,
                'ticket_label' => $d->formattedTicketPrice(),
                'ticket_note' => $d->ticket_note ?: '',
                'is_free' => (int) $d->ticket_price <= 0,
                'is_featured' => (bool) $d->is_featured,
                'manager_name' => $d->manager_name ?: 'Pokdarwis Desa',
                'whatsapp_url' => $d->whatsappUrl($waMessage),
                'instagram_handle' => $d->instagram_handle ?: '',
                'maps_url' => ($d->latitude && $d->longitude)
                    ? "https://www.google.com/maps/search/?api=1&query={$d->latitude},{$d->longitude}"
                    : null,
                'category_id' => (string) $d->tourism_category_id,
                'category_name' => $d->category?->name ?? 'Wisata Desa',
                'village_uid' => $d->village?->uid ?? '',
                'village_name' => $d->village?->name ?? '',
                'cover_url' => $photos[0]['url'] ?? null,
                'photos' => $photos,
                'facilities' => $facilities,
                'attractions' => $attractions,
                'search_blob' => mb_strtolower(implode(' ', array_filter([
                    $d->name,
                    $d->tagline,
                    $d->description,
                    $d->address,
                    $d->category?->name,
                    $d->village?->name,
                    $d->manager_name,
                    implode(' ', $facilities),
                    collect($attractions)->pluck('name')->implode(' '),
                ]))),
            ];
        })->values()->all();

        $villages = $destinations->pluck('village')->filter()->unique('id')->sortBy('name')->values()
            ->map(fn ($v) => ['uid' => $v->uid, 'name' => $v->name])->all();

        $categories = TourismCategory::query()
            ->where('is_active', true)
            ->whereIn('id', $destinations->pluck('tourism_category_id')->unique()->filter())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name])
            ->values()
            ->all();

        return view('pages.tourism-showcase', [
            'selectedVillage' => $selectedVillage,
            'initialVillageUid' => $selectedVillage?->uid ?? '',
            'destinationsJson' => $destinationsJson,
            'villages' => $villages,
            'categories' => $categories,
            'destinationCount' => $destinations->count(),
            'attractionCount' => $destinations->sum(fn ($d) => $d->attractions->count()),
        ]);
    }
}
