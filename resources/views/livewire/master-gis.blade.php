<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Master · GIS</span>
                <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Peta Batas Wilayah</h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">Batas provinsi, kabupaten/kota, dan kecamatan bersumber dari GeoJSON yang ditinjau superadmin. Desa mengelola batasnya melalui peta wilayah desa.</p>
            </div>
        </div>

        @if ($notice)<div class="border-t border-emerald-100 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif

        <div class="flex flex-wrap gap-2 border-t border-stone-100 px-5 py-4 sm:px-6">
            @foreach ($tabs as $key => $label)
                @if ($key !== 'village' && ! auth()->user()->hasPermission('master_data.view')) @continue @endif
                <x-button size="sm" :variant="$tab === $key ? 'primary' : 'secondary'" wire:click="setTab('{{ $key }}')">{{ $label }}</x-button>
            @endforeach
        </div>

        @if ($tab === 'village')
            <div>
                @if ($canViewVillage)
                    <livewire:village-area-maps :embedded="true" :key="'master-gis-village'" />
                @else
                    <div class="border-t border-stone-100 p-8 text-center text-sm text-stone-500">Anda belum memiliki izin untuk melihat batas desa. Minta akses GIS Wilayah kepada administrator.</div>
                @endif
            </div>
        @else
            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
            <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama atau kode wilayah..." label="Cari wilayah" loading-target="search" wrapper-class="w-full sm:w-80" /></x-filter.bar>
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full text-sm">
                    <thead class="bg-stone-50/70 text-left text-xs font-bold uppercase tracking-[.12em] text-stone-500"><tr>
                        <th class="px-5 py-3 sm:px-6">#</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">{{ $tabs[$tab] }}</th><th class="px-4 py-3">Induk</th><th class="px-4 py-3">Status peta</th><th class="px-4 py-3">Sumber</th><th class="px-5 py-3 text-right sm:px-6">Aksi</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($table['rows'] as $row)
                            @php($item = $row['region'])
                            @php($geometry = $row['geometry'])
                            <tr wire:key="master-gis-{{ $tab }}-{{ $item->id }}" class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-stone-400 sm:px-6">{{ $table['from'] + $loop->index }}</td>
                                <td class="px-4 py-3.5 font-mono text-xs text-stone-600">{{ $item->code }}</td>
                                <td class="px-4 py-3.5 font-bold text-stone-900">{{ $item->name }}</td>
                                <td class="px-4 py-3.5 text-stone-500">{{ $tab === 'province' ? 'Indonesia' : ($tab === 'regency' ? ($item->province?->name ?? '—') : ($item->regency?->name ?? '—')) }}</td>
                                <td class="px-4 py-3.5"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $geometry ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $geometry ? 'Sudah dipetakan' : 'Belum dipetakan' }}</span></td>
                                <td class="px-4 py-3.5 text-stone-500">{{ $geometry?->source_name ?? '—' }}</td>
                                <td class="px-5 py-3.5 sm:px-6"><div class="flex justify-end gap-2"><x-button size="sm" variant="secondary" wire:click="showDetail({{ $item->id }})">Detail</x-button>@if($canImport)<x-button size="sm" wire:click="openImport({{ $item->id }})">Impor GeoJSON</x-button>@endif</div></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="border-t border-stone-100 px-6 py-14 text-center"><div class="mx-auto max-w-sm"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-500"><x-icon name="map" class="h-6 w-6" /></div><p class="mt-3 font-bold text-stone-800">Wilayah tidak ditemukan</p><p class="mt-1 text-sm text-stone-500">Ubah pencarian atau tambahkan wilayah di Master Data terlebih dahulu.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6"><p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button></div></div>
        @endif
    </section>

    @if ($region && ! $importOpen)
        <x-modal maxWidth="max-w-5xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Detail GIS {{ $tabs[$tab] }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $region->name }}</h3><p class="mt-1 text-sm text-stone-500">Kode wilayah {{ $region->code }}</p></div><button type="button" wire:click="closeDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if ($currentGeometry)
                    <div wire:key="regional-gis-map-{{ $currentGeometry->uid }}" x-data="leafletAreaMap({ geojson: {{ Illuminate\Support\Js::from($currentGeometry->geojson) }}, editable: false, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[26rem] w-full bg-stone-100"></div></div>
                    <div class="grid gap-3 sm:grid-cols-3"><div class="rounded-xl bg-stone-50 p-4"><p class="text-xs text-stone-500">Versi aktif</p><p class="mt-1 font-bold">{{ $currentGeometry->version }}</p></div><div class="rounded-xl bg-stone-50 p-4"><p class="text-xs text-stone-500">Status batas</p><p class="mt-1 font-bold">{{ ['DEFINITIVE' => 'Definitif', 'INDICATIVE' => 'Indikatif', 'UNKNOWN' => 'Belum diketahui'][$currentGeometry->boundary_status] ?? 'Belum diketahui' }}</p></div><div class="rounded-xl bg-stone-50 p-4"><p class="text-xs text-stone-500">Diimpor oleh</p><p class="mt-1 font-bold">{{ $currentGeometry->creator?->name ?? 'Sistem' }}</p></div></div>
                    <p class="text-sm text-stone-600">Sumber: <a class="font-semibold text-emerald-700 underline" href="{{ $currentGeometry->source_url }}" target="_blank" rel="noopener noreferrer">{{ $currentGeometry->source_name }}</a> · Edisi {{ $currentGeometry->source_version }}</p>
                @else
                    <div class="rounded-2xl border border-dashed border-stone-200 p-10 text-center"><p class="font-bold text-stone-700">Batas belum tersedia</p><p class="mt-1 text-sm text-stone-500">Superadmin dapat mengimpor GeoJSON dari sumber resmi.</p></div>
                @endif
                <div><h4 class="font-bold text-stone-900">Riwayat versi</h4><div class="mt-3 space-y-2">@forelse($history as $item)<article class="rounded-xl border border-stone-100 p-3 text-sm"><div class="flex justify-between gap-2"><span class="font-bold">Versi {{ $item->version }} · {{ $item->is_current ? 'Aktif' : 'Arsip' }}</span><span class="text-xs text-stone-400">{{ \App\Support\LocalTime::format($item->created_at, 'd M Y, H:i') }}</span></div><p class="mt-1 text-xs text-stone-500">{{ $item->source_name }} · {{ $item->source_version }} · {{ $item->creator?->name ?? 'Sistem' }}</p></article>@empty<p class="text-sm text-stone-500">Belum ada riwayat impor.</p>@endforelse</div></div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>@if($canImport)<x-button wire:click="openImport({{ $region->id }})">Impor Versi Baru</x-button>@endif</div>
        </x-modal>
    @endif

    @if ($region && $importOpen && $canImport)
        <x-modal maxWidth="max-w-5xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Impor Batas Wilayah</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $region->name }}</h3><p class="mt-1 text-sm text-stone-500">Unggah GeoJSON WGS84 (EPSG:4326). Jika berisi banyak fitur, sistem memilih kode {{ $region->code }}.</p></div><button type="button" wire:click="$set('importOpen', false)" class="text-stone-400"><x-icon name="close" /></button></div>
            <form wire:submit="saveImport">
                <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4 text-sm text-sky-800">Gunakan data dari portal resmi dan periksa bentuk serta status batas sebelum mengaktifkan versi baru. Format didukung: Polygon, MultiPolygon, Feature, atau FeatureCollection.</div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="sm:col-span-2"><span class="mb-1.5 block text-sm font-bold text-stone-700">Berkas GeoJSON</span><input type="file" wire:model="geojsonFile" accept=".geojson,.json,application/geo+json,application/json" class="block w-full rounded-xl border border-stone-200 bg-white p-3 text-sm text-stone-700 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:font-bold file:text-emerald-700"><span class="mt-1 block text-xs text-stone-500">Maksimal 10 MB. Untuk dataset besar, ekspor satu wilayah terlebih dahulu.</span>@error('geojsonFile')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-1.5 block text-sm font-bold text-stone-700">Nama sumber</span><x-input wire:model="sourceName" placeholder="Contoh: Badan Informasi Geospasial" />@error('sourceName')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-1.5 block text-sm font-bold text-stone-700">Edisi / versi sumber</span><x-input wire:model="sourceVersion" placeholder="Contoh: Juni 2026" />@error('sourceVersion')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                        <label class="sm:col-span-2"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tautan sumber resmi</span><x-input wire:model="sourceUrl" type="url" placeholder="https://data.go.id/dataset/..." />@error('sourceUrl')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-1.5 block text-sm font-bold text-stone-700">Status batas menurut sumber</span><x-select wire:model="boundaryStatus"><option value="UNKNOWN">Belum diketahui</option><option value="DEFINITIVE">Definitif</option><option value="INDICATIVE">Indikatif</option></x-select>@error('boundaryStatus')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                    </div>
                    <div class="border-t border-stone-100 pt-5"><x-button type="button" variant="secondary" wire:click="previewImport" wire:loading.attr="disabled" wire:target="geojsonFile,previewImport">Pratinjau Batas</x-button></div>
                    @if ($previewGeometry)
                        <div wire:key="regional-gis-preview-{{ $tab }}-{{ $region->id }}-{{ md5(json_encode($previewGeometry)) }}" x-data="leafletAreaMap({ geojson: {{ Illuminate\Support\Js::from($previewGeometry) }}, editable: false, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[25rem] w-full bg-stone-100"></div></div>
                        <p class="text-sm font-semibold text-emerald-700">Periksa bentuk batas pada peta. Peta menyesuaikan tampilan secara otomatis.</p>
                    @endif
                    @error('preview')<p class="text-sm font-semibold text-rose-600">Tampilkan pratinjau sebelum menyimpan.</p>@enderror
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('importOpen', false)">Batal</x-button><x-button type="submit" :disabled="! $previewGeometry" wire:loading.attr="disabled" wire:target="saveImport">Simpan Versi Baru</x-button></div>
            </form>
        </x-modal>
    @endif
</div>
