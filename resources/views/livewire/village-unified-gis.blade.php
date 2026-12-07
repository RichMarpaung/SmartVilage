<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        {{-- Header & Scope Switcher --}}
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Modul 18 · WebGIS Terpadu</span>
                    @if ($village)
                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-700">Desa {{ $village->name }}</span>
                    @else
                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-700">Cakupan Wilayah Kabupaten</span>
                    @endif
                </div>
                <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Peta Spasial & WebGIS Multi-Layer Desa</h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">
                    Integrasi seluruh layer spasial desa dalam satu peta tematik: batas administrasi, persil tanah & sengketa, objek pajak PBB-P2, potensi ekonomi (UMKM/pertanian/perikanan/wisata), posyandu & pemantauan gizi, titik sebaran KK, serta pengaduan warga.
                </p>
            </div>

            @if ($canSelectVillage)
                <div class="flex flex-wrap items-center gap-2">
                    <div class="w-64">
                        <x-searchable-select
                            label="Pilih Desa"
                            search-model="villageSearch"
                            select-action="selectVillage"
                            :options="$villageOptions"
                            :search-value="$villageSearch"
                            :selected-value="$selectedVillageId"
                            placeholder="Cari desa..."
                            empty-text="Desa tidak ditemukan."
                        />
                    </div>
                    @if ($selectedVillageId)
                        <x-button size="sm" variant="secondary" wire:click="clearVillage">Semua Wilayah</x-button>
                    @endif
                </div>
            @endif
        </div>

        {{-- Spatial KPI Summary Bar --}}
        <div class="grid grid-cols-2 gap-3 border-t border-stone-100 bg-stone-50/50 p-4 sm:grid-cols-3 lg:grid-cols-6 sm:p-5">
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Persil Terpetakan</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($stats['total_parcels'], 0, ',', '.') }}</p>
                <p class="text-[0.7rem] text-emerald-600 font-semibold">Buku Tanah Desa</p>
            </div>
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Persil Sengketa</p>
                <p class="mt-1 text-xl font-bold {{ $stats['disputed_parcels'] > 0 ? 'text-rose-600' : 'text-stone-900' }}">
                    {{ number_format($stats['disputed_parcels'], 0, ',', '.') }}
                </p>
                <p class="text-[0.7rem] {{ $stats['disputed_parcels'] > 0 ? 'text-rose-600 font-bold' : 'text-stone-400' }}">
                    {{ $stats['disputed_parcels'] > 0 ? 'Perlu Mediasi' : 'Aman / Nihil' }}
                </p>
            </div>
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Objek Pajak PBB</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($stats['tax_objects'], 0, ',', '.') }}</p>
                <p class="text-[0.7rem] text-blue-600 font-semibold">Titik PBB-P2</p>
            </div>
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Lahan Pertanian</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($stats['agri_area_ha'], 1, ',', '.') }} Ha</p>
                <p class="text-[0.7rem] text-emerald-600 font-semibold">Komoditas & Kebun</p>
            </div>
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Unit Usaha UMKM</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($stats['umkm_count'], 0, ',', '.') }}</p>
                <p class="text-[0.7rem] text-amber-600 font-semibold">Sentra Ekonomi</p>
            </div>
            <div class="rounded-2xl border border-white bg-white p-3.5 shadow-sm">
                <p class="text-xs font-medium text-stone-500">Sebaran Rumah KK</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($stats['family_locations'], 0, ',', '.') }}</p>
                <p class="text-[0.7rem] text-teal-600 font-semibold">Geolokasi KK Aktif</p>
            </div>
        </div>

        {{-- Map View Container with Interactive Leaflet Controls --}}
        <div class="relative isolate z-0 border-t border-stone-100"
             x-data="villageUnifiedGisComponent({
                 layersData: {{ Illuminate\Support\Js::from($layers) }},
                 mapOptions: {{ Illuminate\Support\Js::from($mapOptions) }},
                 basemap: 'osm',
                 activeLayers: {
                     boundaries: true,
                     neighborhoods: true,
                     parcels: true,
                     tax: true,
                     umkm: true,
                     agriculture: true,
                     fishery: true,
                     tourism: true,
                     health: true,
                     complaints: true,
                     families: false,
                     facilities: true
                 }
             })"
             wire:ignore.self>

            {{-- Floating Layer & Basemap Control Panel (Side-by-side Layout) --}}
            <div class="absolute right-4 top-4 z-10 flex items-start gap-2.5">
                {{-- Basemap Selector Dropdown --}}
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open"
                            class="flex items-center gap-2 rounded-2xl border border-stone-200 bg-white/95 px-3.5 py-2 text-xs font-bold text-stone-800 shadow-md backdrop-blur transition hover:bg-white">
                        <x-icon name="map" class="h-4 w-4 text-emerald-600" />
                        <span x-text="basemap === 'osm' ? 'Peta Standar' : (basemap === 'satellite' ? 'Peta Satelit' : 'Peta Topografi')">Peta Standar</span>
                        <x-icon name="chevron-down" class="h-3 w-3 text-stone-400" />
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute left-0 mt-1 w-44 rounded-2xl border border-stone-100 bg-white p-1.5 shadow-xl">
                        <button type="button" @click="setBasemap('osm'); open = false;"
                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50"
                                :class="basemap === 'osm' ? 'bg-emerald-50 text-emerald-800' : ''">
                            <span>🗺️ Peta Standar (OSM)</span>
                        </button>
                        <button type="button" @click="setBasemap('satellite'); open = false;"
                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50"
                                :class="basemap === 'satellite' ? 'bg-emerald-50 text-emerald-800' : ''">
                            <span>🛰️ Citra Satelit</span>
                        </button>
                        <button type="button" @click="setBasemap('topo'); open = false;"
                                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50"
                                :class="basemap === 'topo' ? 'bg-emerald-50 text-emerald-800' : ''">
                            <span>⛰️ Topografi (Terrain)</span>
                        </button>
                    </div>
                </div>

                {{-- Layer Checkbox Toggle Card --}}
                <div x-data="{ expanded: true }" class="w-64 rounded-2xl border border-stone-200 bg-white/95 shadow-lg backdrop-blur">
                    <button type="button" @click="expanded = !expanded"
                            class="flex w-full items-center justify-between border-b border-stone-100 px-4 py-2.5 text-xs font-bold text-stone-800">
                        <span class="flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Layer Spasial Aktif
                        </span>
                        <span class="transition-transform inline-block" :class="expanded ? 'rotate-180' : ''">
                            <x-icon name="chevron-down" class="h-3 w-3 text-stone-400" />
                        </span>
                    </button>
                    <div x-show="expanded" class="space-y-1.5 p-3 text-xs max-h-[26rem] overflow-y-auto">
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="h-2.5 w-2.5 rounded-full bg-purple-600"></span>
                                Batas Desa & Dusun
                            </span>
                            <input type="checkbox" x-model="activeLayers.boundaries" @change="toggleLayer('boundaries', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                                Batas Lingkungan RT & RW
                            </span>
                            <input type="checkbox" x-model="activeLayers.neighborhoods" @change="toggleLayer('neighborhoods', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                Persil Tanah & Sengketa
                            </span>
                            <input type="checkbox" x-model="activeLayers.parcels" @change="toggleLayer('parcels', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-blue-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg></span>
                                Objek Pajak (PBB-P2)
                            </span>
                            <input type="checkbox" x-model="activeLayers.tax" @change="toggleLayer('tax', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <div class="my-1 border-t border-stone-100 pt-1.5">
                            <p class="px-2 pb-1 text-[0.62rem] font-bold uppercase tracking-wider text-stone-400">Ekonomi &amp; Potensi Desa</p>
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                                <span class="flex items-center gap-2 text-stone-700">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-500 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M2 7h20"/></svg></span>
                                    <span>UMKM Desa <span class="text-[0.65rem] text-stone-400">({{ count($layers['umkm'] ?? []) }})</span></span>
                                </span>
                                <input type="checkbox" x-model="activeLayers.umkm" @change="toggleLayer('umkm', $event.target.checked)" class="rounded border-stone-300 text-amber-500 focus:ring-amber-500">
                            </label>
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                                <span class="flex items-center gap-2 text-stone-700">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-green-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg></span>
                                    <span>Pertanian <span class="text-[0.65rem] text-stone-400">({{ count($layers['agriculture'] ?? []) }})</span></span>
                                </span>
                                <input type="checkbox" x-model="activeLayers.agriculture" @change="toggleLayer('agriculture', $event.target.checked)" class="rounded border-stone-300 text-green-600 focus:ring-green-500">
                            </label>
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                                <span class="flex items-center gap-2 text-stone-700">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-cyan-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 12c.94-3.46 4.94-6 8.5-6 3.56 0 6.06 2.54 7 6-.94 3.47-3.44 6-7 6s-7.56-2.53-8.5-6Z"/><path d="M18 12v.5"/><path d="M7 10.67C5 8 3 8 2 9c1 2 1 4 0 6 1 1 3 1 5-1.67"/></svg></span>
                                    <span>Perikanan <span class="text-[0.65rem] text-stone-400">({{ count($layers['fishery'] ?? []) }})</span></span>
                                </span>
                                <input type="checkbox" x-model="activeLayers.fishery" @change="toggleLayer('fishery', $event.target.checked)" class="rounded border-stone-300 text-cyan-600 focus:ring-cyan-500">
                            </label>
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                                <span class="flex items-center gap-2 text-stone-700">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-purple-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                                    <span>Pariwisata Desa <span class="text-[0.65rem] text-stone-400">({{ count($layers['tourism'] ?? []) }})</span></span>
                                </span>
                                <input type="checkbox" x-model="activeLayers.tourism" @change="toggleLayer('tourism', $event.target.checked)" class="rounded border-stone-300 text-purple-600 focus:ring-purple-500">
                            </label>
                        </div>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-pink-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/></svg></span>
                                Faskes, Posyandu &amp; Gizi
                            </span>
                            <input type="checkbox" x-model="activeLayers.health" @change="toggleLayer('health', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-rose-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
                                Pengaduan Warga
                            </span>
                            <input type="checkbox" x-model="activeLayers.complaints" @change="toggleLayer('complaints', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-teal-600 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7"/><path d="M5 9v11h14V9"/><path d="M9 20v-6h6v6"/></svg></span>
                                Sebaran Rumah KK
                            </span>
                            <input type="checkbox" x-model="activeLayers.families" @change="toggleLayer('families', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2 text-stone-700">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-700 text-white shadow-xs"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M3 10h18"/><path d="m12 3 9 5H3l9-5Z"/><path d="M5 10v11"/><path d="M9 10v11"/><path d="M15 10v11"/><path d="M19 10v11"/></svg></span>
                                Kantor Desa &amp; Fasum
                            </span>
                            <input type="checkbox" x-model="activeLayers.facilities" @change="toggleLayer('facilities', $event.target.checked)" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                        </label>
                    </div>
                </div>
            </div>

            {{-- Floating Quick Zoom Shortcuts (Bottom Left) --}}
            <div class="absolute bottom-4 left-4 z-10 flex flex-wrap items-center gap-1.5 rounded-2xl border border-stone-200 bg-white/90 p-1.5 shadow-md backdrop-blur">
                <span class="px-2 text-[0.65rem] font-bold uppercase tracking-wider text-stone-400">Pusat Wilayah:</span>
                <button type="button" @click="flyTo(-2.0308, 119.2882, 14)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-700">Topoyo</button>
                <button type="button" @click="flyTo(-2.1481, 119.3400, 13)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-700">Tobadak</button>
                <button type="button" @click="flyTo(-2.0917, 119.2333, 13)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-700">Budong-Budong</button>
                <button type="button" @click="flyTo(-2.2333, 119.2000, 13)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-700">Pangale</button>
                <button type="button" @click="flyTo(-1.8167, 119.4167, 13)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-700">Karossa</button>
                <button type="button" @click="fitAll()" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100">Fokus Semua</button>
            </div>

            {{-- Leaflet Map Canvas --}}
            <div x-ref="mapContainer" wire:ignore class="h-[36rem] w-full bg-stone-100 sm:h-[42rem]"></div>
        </div>

        {{-- Inspection Card (If an object is selected/inspected) --}}
        @if ($inspectType && ! empty($inspectData))
            <div class="border-t border-stone-100 bg-stone-50/70 p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 uppercase tracking-wider">{{ $inspectType }}</span>
                            <h4 class="text-lg font-bold text-stone-900">{{ $inspectTitle }}</h4>
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2 md:grid-cols-4">
                            @foreach ($inspectData as $label => $val)
                                <div class="rounded-xl bg-white p-3 border border-stone-100">
                                    <p class="text-[0.7rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</p>
                                    <p class="mt-0.5 font-bold text-stone-800 text-sm">{{ $val }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" wire:click="closeInspect" class="rounded-xl p-2 text-stone-400 hover:bg-stone-200/50">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </div>
            </div>
        @endif
    </section>
</div>
