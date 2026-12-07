<div>
    <section class="{{ $embedded ? 'border-t border-stone-100' : 'overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur' }}">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Administrasi Desa</span>
                <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Wilayah &amp; Peta Desa</h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">Catat batas desa, dusun, dan RT/RW secara manual di atas peta OpenStreetMap. Setiap perubahan disimpan sebagai versi baru dan tercatat di Audit Trail.</p>
            </div>
        </div>

        @if ($notice)
            <div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>
        @endif

        @if ($requiresVillageSelection)
            <x-filter.bar>
                <div class="w-full max-w-xl">
                    <x-searchable-select label="Desa yang dipetakan" search-model="registerVillageSearch" select-action="selectRegisterVillage" :options="$registerVillageOptions" :search-value="$registerVillageSearch" :selected-value="$registerVillageId" placeholder="Ketik lalu pilih desa..." empty-text="Desa tidak ditemukan." />
                </div>
            </x-filter.bar>
        @endif

        <x-filter.bar>
            @if ($registerVillageId)
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" />
                <span class="text-xs font-semibold text-stone-500">{{ $levels[$level] ?? 'Semua tingkat' }}</span>
            @else
                <span class="text-sm text-stone-500">Pilih desa untuk menampilkan daftar wilayah yang dapat dipetakan.</span>
            @endif
        </x-filter.bar>

        <x-filter.bar>
            <div class="min-w-[15rem] flex-1"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari desa, dusun, RT, atau RW..." label="Cari wilayah" loading-target="search" /></div>
            <div class="w-full sm:w-56">
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500" for="area-level">Tingkat wilayah</label>
                <x-select id="area-level" wire:model.live="level">
                    <option value="">Semua tingkat</option>
                    @foreach ($levels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </x-select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3 sm:px-6">No.</th><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Tingkat</th><th class="px-4 py-3">Wilayah induk</th><th class="px-4 py-3">Status peta</th><th class="px-4 py-3">Versi</th><th class="px-5 py-3 text-right sm:px-6">Aksi</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($table['rows'] as $index => $row)
                        <tr wire:key="area-row-{{ $row['key'] }}" class="transition odd:bg-stone-50/30 hover:bg-emerald-50/30">
                            <td class="px-5 py-4 tabular-nums text-stone-400 sm:px-6">{{ $table['from'] + $index }}</td>
                            <td class="px-4 py-4 font-bold text-stone-900">{{ $row['label'] }}</td>
                            <td class="px-4 py-4 text-stone-600">{{ $levels[$row['level']] }}</td>
                            <td class="px-4 py-4 text-stone-500">{{ $row['parent'] }}</td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $row['geometry'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $row['geometry'] ? 'Sudah dipetakan' : 'Belum dipetakan' }}</span></td>
                            <td class="px-4 py-4 tabular-nums text-stone-600">{{ $row['geometry']?->version ?? '—' }}</td>
                            <td class="px-5 py-4 sm:px-6"><div class="flex justify-end gap-2"><x-button size="sm" variant="secondary" wire:click="showDetail('{{ $row['key'] }}')">Detail</x-button>@if($canManage)<x-button size="sm" wire:click="openEditor('{{ $row['key'] }}')">{{ $row['geometry'] ? 'Perbarui' : 'Gambar Batas' }}</x-button>@endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-14 text-center"><div class="mx-auto max-w-md"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400"><x-icon name="map" class="h-6 w-6" /></div><p class="mt-3 font-bold text-stone-700">Wilayah belum tersedia</p><p class="mt-1 text-sm text-stone-400">Pilih desa atau ubah filter pencarian untuk menampilkan wilayah.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($table['total'])
            <div class="flex flex-col gap-3 border-t border-stone-100 px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-stone-500">Menampilkan {{ $table['from'] }}–{{ $table['to'] }} dari {{ $table['total'] }} wilayah</p>
                <div class="flex items-center gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button><span class="px-2 text-xs font-bold text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</span><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button></div>
            </div>
        @endif
    </section>

    @if ($detailRow)
        <x-modal maxWidth="max-w-5xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Detail Peta Wilayah</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detailRow['label'] }}</h3><p class="mt-1 text-sm text-stone-500">Induk: {{ $detailRow['parent'] }}</p></div>
                <button type="button" wire:click="$set('detailAreaKey', null)" class="text-stone-400"><x-icon name="close" /></button>
            </div>
            <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if ($detail)
                    @php
                        $detailMapOptions = \App\Support\MapConfiguration::options(auth()->user(), $registerVillageId, null, [
                            'geojson' => $detail->geojson,
                            'editable' => false,
                            'parentGeojson' => $detailParentInfo['geojson'] ?? null,
                            'parentLabel' => $detailParentInfo['label'] ?? null,
                            'siblingGeojsons' => $detailSiblingList ?? [],
                        ]);
                    @endphp
                    <div wire:key="area-map-detail-{{ $detail->uid }}" x-data="leafletAreaMap({{ Illuminate\Support\Js::from($detailMapOptions) }})" class="space-y-3">
                        @if ($detailParentInfo || !empty($detailSiblingList))
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 rounded-xl border border-stone-200 bg-stone-50/90 px-3.5 py-2 text-xs">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Panduan Batas:</span>
                                <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-800"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span> Batas Terpilih</span>
                                @if ($detailParentInfo)
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-blue-800"><span class="h-2.5 w-2.5 rounded-full bg-blue-500 ring-2 ring-blue-200"></span> Batas Induk: {{ $detailParentInfo['label'] }}</span>
                                    <button type="button" @click="fitParent()" class="ml-auto rounded-lg border border-blue-200 bg-white px-2 py-0.5 text-[11px] font-bold text-blue-700 hover:bg-blue-50 shadow-sm">🔍 Lihat Batas Induk</button>
                                @endif
                                @if (!empty($detailSiblingList))
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-amber-800"><span class="h-2.5 w-2.5 rounded-full bg-amber-500 ring-2 ring-amber-200"></span> Wilayah Lain Terdaftar</span>
                                @endif
                            </div>
                        @endif
                        <div class="overflow-hidden rounded-2xl border border-stone-200">
                            <div x-ref="map" wire:ignore class="h-[25rem] w-full bg-stone-100"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3"><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Versi aktif</p><p class="mt-1 font-bold">Versi {{ $detail->version }}</p></div><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Sumber</p><p class="mt-1 font-bold">Digambar manual</p></div><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Dicatat oleh</p><p class="mt-1 font-bold">{{ $detail->creator?->name ?? 'Sistem' }}</p></div></div>
                    @if ($detail->outside_parent_reason)<div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800"><p class="font-bold">Konfirmasi batas di luar induk</p><p class="mt-1">{{ $detail->outside_parent_reason }}</p></div>@endif
                @else
                    <div class="rounded-2xl border border-dashed border-stone-200 p-10 text-center"><p class="font-bold text-stone-700">Batas wilayah belum digambar</p><p class="mt-1 text-sm text-stone-400">Gunakan tombol Gambar Batas untuk mulai memetakan wilayah ini.</p></div>
                @endif
                <div><h4 class="font-bold text-stone-900">Riwayat versi</h4><div class="mt-3 space-y-2">@forelse($history as $item)<article class="rounded-xl border border-stone-100 p-3 text-sm"><div class="flex flex-wrap justify-between gap-2"><span class="font-bold">Versi {{ $item->version }} · {{ $item->is_current ? 'Aktif' : 'Arsip' }}</span><span class="text-xs text-stone-400">{{ \App\Support\LocalTime::format($item->created_at, 'd M Y, H:i') }}</span></div><p class="mt-1 text-xs text-stone-500">{{ $item->creator?->name ?? 'Sistem' }}{{ $item->notes ? ' · '.$item->notes : '' }}</p></article>@empty<p class="text-sm text-stone-400">Belum ada riwayat pemetaan.</p>@endforelse</div></div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="$set('detailAreaKey', null)">Tutup</x-button>@if($canManage)<x-button wire:click="openEditor('{{ $detailRow['key'] }}')">{{ $detail ? 'Perbarui Batas' : 'Gambar Batas' }}</x-button>@endif</div>
        </x-modal>
    @endif

    @if ($editorOpen && $editingAreaKey)
        @php
            $editingRow = $editorRow ?? ($table['rows']->firstWhere('key', $editingAreaKey) ?? null);
            $editorMapOptions = \App\Support\MapConfiguration::options(auth()->user(), $registerVillageId, null, [
                'geojson' => $geometryGeoJson,
                'editable' => true,
                'parentGeojson' => $editorParentInfo['geojson'] ?? null,
                'parentLabel' => $editorParentInfo['label'] ?? null,
                'siblingGeojsons' => $editorSiblingList ?? [],
            ]);
        @endphp
        <x-modal maxWidth="max-w-6xl">
            <form @submit.prevent="const mapHost = $el.querySelector('[data-area-map-editor]'); const freshGeo = mapHost && typeof mapHost._commitAndGetGeoJson === 'function' ? mapHost._commitAndGetGeoJson() : null; $wire.save(freshGeo);">
                <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Editor Peta Wilayah</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingRow['label'] ?? 'Batas wilayah' }}</h3>
                        <p class="mt-1 text-sm text-stone-500">
                            Klik alat polygon di kiri atas peta (di bawah tombol zoom <span class="font-bold">+ / −</span>), lalu klik titik-titik batas wilayah. Tutup polygon dengan mengklik titik awal.
                            @if ($editorParentInfo)
                                <span class="block mt-1 font-semibold text-blue-700">📌 Batas induk ({{ $editorParentInfo['label'] }}) ditampilkan dengan garis biru putus-putus dan arsiran biru sebagai acuan batas luar.</span>
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="$set('editorOpen', false)" class="text-stone-400 hover:text-stone-600"><x-icon name="close" /></button>
                </div>
                <div class="max-h-[72vh] space-y-4 overflow-y-auto p-5 sm:p-6">
                    <div data-area-map-editor wire:key="area-map-editor-{{ $editingAreaKey }}" x-data="leafletAreaMap({{ Illuminate\Support\Js::from($editorMapOptions) }})" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-stone-200 bg-stone-50/80 p-3">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="text-[11px] font-bold text-stone-500 uppercase tracking-wider mr-1">Fokus Cepat:</span>
                                <button type="button" @click="flyTo(-2.0558, 119.2941, 15)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Topoyo</button>
                                <button type="button" @click="flyTo(-2.0864, 119.3400, 15)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Tobadak</button>
                                <button type="button" @click="flyTo(-2.1481, 119.2312, 14)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Budong-Budong</button>
                                <button type="button" @click="flyTo(-2.2743, 119.2891, 14)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Pangale</button>
                                <button type="button" @click="flyTo(-1.8392, 119.4674, 14)" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Karossa</button>
                                @if ($editorParentInfo)
                                    <button type="button" @click="fitParent()" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 hover:bg-blue-100 hover:border-blue-300 transition shadow-sm" title="Posisikan peta ke batas induk">🔵 Fokus Induk ({{ $editorParentInfo['label'] }})</button>
                                @endif
                                <button type="button" @click="fitCurrent()" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 transition shadow-sm" title="Posisikan peta ke batas yang digambar">🟢 Fokus Batas</button>
                            </div>
                            <span class="text-xs text-stone-500 font-medium">Gunakan kotak cari di sudut peta untuk mencari jalan atau dusun spesifik.</span>
                        </div>

                        {{-- Panduan Batas Terdaftar (Legend Bar) --}}
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 rounded-xl border border-stone-200 bg-stone-50/90 px-3.5 py-2 text-xs">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Panduan Batas:</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-800">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span>
                                Sedang Digambar
                            </span>
                            @if ($editorParentInfo)
                                <span class="inline-flex items-center gap-1.5 font-semibold text-blue-800">
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-500 ring-2 ring-blue-200"></span>
                                    Batas Induk: {{ $editorParentInfo['label'] }}
                                </span>
                            @endif
                            @if (!empty($editorSiblingList))
                                <span class="inline-flex items-center gap-1.5 font-semibold text-amber-800">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500 ring-2 ring-amber-200"></span>
                                    Wilayah Lain Terdaftar ({{ count($editorSiblingList) }})
                                </span>
                            @endif
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-stone-200">
                            <div x-ref="map" wire:ignore class="h-[28rem] w-full bg-stone-100"></div>
                        </div>
                    </div>
                    @error('geometryGeoJson')<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror
                    <div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-1 block text-sm font-bold text-stone-700">Alasan jika melewati batas induk</span><x-textarea wire:model="outsideParentReason" rows="3" placeholder="Kosongkan jika seluruh batas berada di dalam wilayah induk." />@error('outsideParentReason')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold text-stone-700">Catatan versi</span><x-textarea wire:model="geometryNotes" rows="3" placeholder="Contoh: penyesuaian berdasarkan musyawarah desa." /></label></div>
                </div>
                <div class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center"><p class="flex-1 text-xs text-stone-400">Penyimpanan membuat versi baru; versi sebelumnya tetap tersedia dalam riwayat.</p><div class="flex justify-end gap-2"><x-button type="button" variant="secondary" wire:click="$set('editorOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save">Simpan Batas</x-button></div></div>
            </form>
        </x-modal>
    @endif
</div>
