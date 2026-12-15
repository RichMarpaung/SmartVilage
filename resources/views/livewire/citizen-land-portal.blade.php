<div class="space-y-6">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    Informasi Pertanahan Warga
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">
                    Pertanahan Desa {{ $village?->name ?? '' }}
                </h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">
                    Lihat informasi bidang tanah milik pemerintah desa maupun milik warga beserta nama pemilik dan peta indikatif GIS desa.
                </p>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl bg-stone-50 p-4">
                <p class="text-xs font-semibold text-stone-500">Total Bidang Tanah</p>
                <p class="mt-1 text-2xl font-bold text-stone-900">{{ number_format($stats['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-amber-50/70 p-4 ring-1 ring-amber-100">
                <p class="text-xs font-semibold text-amber-800">Milik Pemerintah Desa</p>
                <p class="mt-1 text-2xl font-bold text-amber-900">{{ number_format($stats['government'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-50/70 p-4 ring-1 ring-emerald-100">
                <p class="text-xs font-semibold text-emerald-800">Milik Warga / Orang</p>
                <p class="mt-1 text-2xl font-bold text-emerald-900">{{ number_format($stats['citizen'], 0, ',', '.') }}</p>
            </div>
        </div>
    </section>

    @if ($mapOptions)
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-base font-bold text-stone-900">Peta GIS Pertanahan Desa</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Oranye/emas: Tanah Milik Pemerintah Desa · Hijau: Tanah Milik Warga / Orang</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (['ALL' => 'Semua Bidang', 'GOVERNMENT' => 'Milik Pemerintah Desa', 'CITIZEN' => 'Milik Warga / Orang'] as $filterKey => $filterLabel)
                        <button type="button" wire:click="$set('ownerFilter', '{{ $filterKey }}')" class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $ownerFilter === $filterKey ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/80' }}">
                            {{ $filterLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div wire:key="citizen-land-gis-{{ $ownerFilter }}-{{ $mapRefreshKey }}"
                 x-data="leafletAreaMap({{ Illuminate\Support\Js::from($mapOptions) }})">
                <div x-ref="map" wire:ignore class="h-80 w-full bg-stone-100"></div>
            </div>
        </section>
    @endif

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <x-filter.bar>
            <x-filter.summary :total="$total" :from="$from" :to="$to" noun="bidang tanah" />
        </x-filter.bar>
        <x-filter.bar>
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor persil, nama pemilik, atau lokasi..." label="Cari Bidang Tanah" loading-target="search" />
            <x-filter.select wire:model.live="ownerFilter" label="Kepemilikan">
                <option value="ALL">Semua Kepemilikan</option>
                <option value="CITIZEN">Milik Warga / Orang</option>
                <option value="GOVERNMENT">Milik Pemerintah Desa</option>
            </x-filter.select>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-[58rem] w-full text-left">
                <thead>
                    <tr class="bg-stone-50/70">
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">#</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Nomor Persil &amp; Lokasi</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Pemilik</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Luas</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Status Hak &amp; Penggunaan</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $land)
                        @php
                            $isGov = in_array($land->owner_type, ['VILLAGE_GOVERNMENT', 'STATE'], true) || $land->cashLand !== null;
                        @endphp
                        <tr wire:key="citizen-land-{{ $land->uid }}" class="border-t border-stone-100 align-top odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold text-stone-400">{{ $from + $loop->index }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-stone-800">{{ $land->parcel_number ?: 'Persil #'.$land->id }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">{{ $land->location_text ?: 'Lokasi belum dirinci' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-stone-800">{{ $land->owner_name }}</p>
                                <div class="mt-1">
                                    <x-badge :tone="$isGov ? 'amber' : 'emerald'">
                                        {{ $isGov ? 'Milik Pemerintah Desa' : 'Milik Warga / Orang' }}
                                    </x-badge>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-sm font-bold text-stone-800">
                                {{ number_format((float) $land->total_area_sqm, 2, ',', '.') }} m²
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-600">
                                <p>{{ $land->rights->map(fn ($r) => $rightTypes[$r->right_type] ?? $r->right_type)->join(', ') ?: '—' }}</p>
                                <p class="mt-0.5 text-stone-400">{{ $land->uses->map(fn ($u) => $useTypes[$u->use_type] ?? $u->use_type)->join(', ') ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <x-button variant="soft" size="sm" wire:click="showDetail('{{ $land->uid }}')">Detail</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-stone-500">
                                Belum ada data bidang tanah yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4">
            <p class="text-sm text-stone-500">Halaman {{ $page }} dari {{ $lastPage }}</p>
            <div class="flex gap-2">
                <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page <= 1">Sebelumnya</x-button>
                <x-button variant="secondary" size="sm" wire:click="nextPage({{ $lastPage }})" :disabled="$page >= $lastPage">Berikutnya</x-button>
            </div>
        </div>
    </section>

    @if ($detail)
        @php
            $detailGov = in_array($detail->owner_type, ['VILLAGE_GOVERNMENT', 'STATE'], true) || $detail->cashLand !== null;
        @endphp
        <x-modal maxWidth="max-w-4xl">
            <div>
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-600">Informasi Persil Desa</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->owner_name }}</h3>
                        <p class="mt-1 text-sm text-stone-500">{{ $detail->parcel_number ?: 'Persil #'.$detail->id }} · {{ $detailGov ? 'Milik Pemerintah Desa' : 'Milik Warga / Orang' }} · {{ number_format((float) $detail->total_area_sqm, 2, ',', '.') }} m²</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="closeDetail" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6">
                    <div class="rounded-2xl bg-stone-50 p-4 text-sm text-stone-700">
                        <p class="text-xs font-bold uppercase text-stone-400">Lokasi Bidang</p>
                        <p class="mt-1 font-medium">{{ $detail->location_text ?: 'Lokasi belum dirinci.' }}</p>
                    </div>
                    @if ($currentGeom = $detail->geometries->first())
                        <section class="overflow-hidden rounded-2xl border border-stone-100">
                            <div class="p-4">
                                <h4 class="font-bold text-stone-800">Peta Bidang Tanah (Indikatif)</h4>
                            </div>
                            <div wire:key="citizen-detail-map-{{ $currentGeom->uid }}"
                                 x-data="leafletAreaMap({{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), $detail->village_id, $detail->location_text, ['geojson' => $currentGeom->geojson, 'editable' => false])) }})">
                                <div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100"></div>
                            </div>
                        </section>
                    @endif
                </div>
                <footer class="flex justify-end border-t border-stone-100 p-5">
                    <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
                </footer>
            </div>
        </x-modal>
    @endif
</div>
