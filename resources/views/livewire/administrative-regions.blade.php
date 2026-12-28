<div class="space-y-5">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6"><div><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700">Administrasi Desa</span><h2 class="mt-2 text-2xl font-bold">Wilayah Administrasi</h2><p class="mt-1 text-sm text-stone-500">Hierarki resmi Desa → Dusun → RW → RT, dilengkapi statistik sebaran penduduk/KK dan polygon GIS.</p></div><div class="flex flex-wrap gap-2">@if($canExport && $printVillageUid)<x-button variant="secondary" :href="route('administrative-regions.print', $printVillageUid)" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak</x-button>@endif @if($canManage && $villageId)<x-button variant="soft" wire:click="openImportModal"><x-icon name="document-arrow-up" class="h-4 w-4" /> Impor Wilayah</x-button>@endif @if($canManage && in_array($tab, ['hamlets','rw','rt']) && $villageId)<x-button wire:click="openCreate"><x-icon name="plus" class="h-4 w-4" /> Tambah Data</x-button>@endif</div></div>
        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        @if($requiresVillageSelection)<x-filter.bar><div class="w-full max-w-xl"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Pilih desa..." /></div></x-filter.bar>@endif
        <div class="flex gap-1 overflow-x-auto border-t border-stone-100 px-4 pt-3 sm:px-6">@foreach(['summary'=>'Ringkasan','hamlets'=>'Dusun','rw'=>'RW','rt'=>'RT','map'=>'Batas & Polygon GIS'] as $key=>$label)@if($key !== 'map' || $canViewMap)<button type="button" wire:click="setTab('{{ $key }}')" class="shrink-0 rounded-t-xl px-4 py-2.5 text-sm font-bold {{ $tab === $key ? 'bg-emerald-600 text-white' : 'text-stone-500 hover:bg-stone-50' }}">{{ $label }}</button>@endif @endforeach</div>
        @if(!in_array($tab, ['summary','map']))<x-filter.bar><div class="min-w-[15rem] flex-1"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari data wilayah..." label="Cari" /></div><div class="w-full sm:w-48"><label class="mb-1.5 block text-xs font-bold uppercase text-stone-500">Status</label><x-select wire:model.live="status"><option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></x-select></div></x-filter.bar>@endif
        @if($tab === 'summary')
            <div class="space-y-5 border-t border-stone-100 p-5 sm:p-6">
                <div class="grid gap-4 sm:grid-cols-4">
                    @foreach(['hamlets'=>'Dusun','rw'=>'RW','rt'=>'RT'] as $key=>$label)
                        <article class="rounded-2xl bg-stone-50 p-5">
                            <p class="text-3xl font-bold text-emerald-700">{{ $summary[$key] }}</p>
                            <p class="mt-1 text-sm font-semibold text-stone-500">{{ $label }} aktif</p>
                        </article>
                    @endforeach
                    <article class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                        <p class="text-3xl font-bold text-emerald-800">{{ number_format($distribution['total_families'] ?? 0) }} <span class="text-base font-semibold">KK</span></p>
                        <p class="mt-1 text-sm font-semibold text-emerald-700">{{ number_format($distribution['total_residents'] ?? 0) }} penduduk aktif</p>
                    </article>
                </div>

                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-bold text-stone-900">Statistik Sebaran Penduduk &amp; KK per Wilayah</h3>
                            <p class="text-xs text-stone-500">Klik jumlah KK pada dusun atau RT untuk melihat daftar Kepala Keluarga dan anggota di wilayah tersebut.</p>
                        </div>
                    </div>

                    @forelse(($distribution['hamlets'] ?? []) as $hamletStat)
                        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/80 px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-stone-900">{{ $hamletStat['name'] }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $hamletStat['is_active'] ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-200 text-stone-600' }}">{{ $hamletStat['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
                                    <span class="text-xs text-stone-500">• {{ number_format($hamletStat['residents']) }} jiwa (L: {{ number_format($hamletStat['male']) }}, P: {{ number_format($hamletStat['female']) }})</span>
                                </div>
                                <button type="button" wire:click="openRegionFamilies('hamlet', {{ $hamletStat['id'] }})"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                    {{ number_format($hamletStat['families']) }} KK · Lihat Detail
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-white text-[11px] uppercase tracking-wide text-stone-400">
                                        <tr class="border-b border-stone-100">
                                            <th class="px-4 py-2.5">RW / RT</th>
                                            <th class="px-4 py-2.5">Jumlah KK</th>
                                            <th class="px-4 py-2.5">Jumlah Penduduk</th>
                                            <th class="px-4 py-2.5">Sebaran</th>
                                            <th class="px-4 py-2.5 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100">
                                        @forelse($hamletStat['rts'] as $rtStat)
                                            @php($pct = ($distribution['total_residents'] ?? 0) > 0 ? round(($rtStat['residents'] / $distribution['total_residents']) * 100, 1) : 0)
                                            <tr class="hover:bg-emerald-50/30">
                                                <td class="px-4 py-2.5 font-semibold text-stone-800">RW {{ $rtStat['rw_number'] }} / RT {{ $rtStat['rt'] }}</td>
                                                <td class="px-4 py-2.5">
                                                    <button type="button" wire:click="openRegionFamilies('rt', {{ $rtStat['id'] }})"
                                                            class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                                        {{ number_format($rtStat['families']) }} KK →
                                                    </button>
                                                </td>
                                                <td class="px-4 py-2.5 text-stone-700">
                                                    <strong>{{ number_format($rtStat['residents']) }}</strong> jiwa
                                                    <span class="text-xs text-stone-400">(L: {{ $rtStat['male'] }} · P: {{ $rtStat['female'] }})</span>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <div class="flex items-center gap-2">
                                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-stone-100">
                                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $pct) }}%"></div>
                                                        </div>
                                                        <span class="text-xs font-semibold text-stone-500">{{ $pct }}%</span>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-2.5 text-right">
                                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $rtStat['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $rtStat['is_active'] ? 'Aktif' : 'Nonaktif' }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-4 py-4 text-center text-xs text-stone-400">Belum ada RT pada dusun ini.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-6 text-center text-sm text-stone-500">Belum ada data dusun pada desa ini.</div>
                    @endforelse
                </div>

                <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4 text-sm text-sky-800"><strong>Alur sederhana:</strong> buat Dusun, lalu RW di dalam Dusun, kemudian RT di dalam RW.</div>
            </div>
        @elseif($tab === 'map')<div class="border-t border-stone-100 p-4 sm:p-6"><livewire:village-area-maps :village-id="$villageId" :key="'region-map-'.$villageId" /></div>
        @else<div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm"><thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">No.</th><th class="px-4 py-3">Nama / Nomor</th><th class="px-4 py-3">Induk</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($table['rows'] as $i=>$row)<tr class="odd:bg-white even:bg-stone-50/35 hover:bg-emerald-50/30"><td class="px-5 py-4 text-stone-400">{{ $table['from']+$i }}</td><td class="px-4 py-4 font-bold">{{ $tab === 'hamlets' ? $row->name : ($tab === 'rw' ? 'RW '.$row->number.($row->name ? ' · '.$row->name : '') : ($tab === 'rt' ? 'RT '.$row->rt : $row->name)) }}</td><td class="px-4 py-4 text-stone-500">{{ $tab === 'hamlets' ? 'Desa' : ($tab === 'rw' ? $row->hamlet?->name : ($tab === 'rt' ? 'RW '.($row->communityUnit?->number ?? $row->rw).' · '.$row->hamlet?->name : ($row->neighborhoodUnit ? 'RT '.$row->neighborhoodUnit->rt : ($row->communityUnit ? 'RW '.$row->communityUnit->number : ($row->hamlet?->name ?? 'Desa'))))) }}</td><td class="px-4 py-4 text-stone-500">{{ $tab === 'areas' ? ($areaTypes[$row->type] ?? $row->type) : strtoupper($tab === 'hamlets' ? 'Dusun' : $tab) }}</td><td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $row->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="px-5 py-4"><div class="flex justify-end gap-2"><x-button size="sm" variant="secondary" wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>@if($canManage)<x-button size="sm" variant="secondary" wire:click="openEdit('{{ $row->uid }}')">Ubah</x-button><x-button size="sm" variant="{{ $row->is_active ? 'warning' : 'primary' }}" wire:click="toggleStatus('{{ $row->uid }}')">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>@endif</div></td></tr>@empty<tr><td colspan="6" class="px-6 py-14 text-center"><x-icon name="map" class="mx-auto h-8 w-8 text-stone-300" /><p class="mt-3 font-bold text-stone-700">Belum ada data</p><p class="mt-1 text-sm text-stone-400">Tambahkan data pertama untuk hierarki wilayah ini.</p></td></tr>@endforelse</tbody></table></div>@if($table['total'])<div class="flex items-center justify-between border-t px-5 py-4 text-sm"><p class="text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page']>=$table['lastPage']">Berikutnya</x-button></div></div>@endif @endif
    </section>

    @if($detail)<x-modal><div class="flex items-start justify-between border-b p-5"><div><p class="text-xs font-bold uppercase text-emerald-700">Detail Wilayah</p><h3 class="mt-1 text-xl font-bold">{{ $tab === 'hamlets' ? $detail->name : ($tab === 'rw' ? 'RW '.$detail->number : ($tab === 'rt' ? 'RT '.$detail->rt : $detail->name)) }}</h3></div><button type="button" wire:click="$set('detailUid',null)"><x-icon name="close" /></button></div><dl class="grid gap-4 p-5 sm:grid-cols-2"><div><dt class="text-xs font-bold uppercase text-stone-400">Jenis</dt><dd class="mt-1 font-semibold">{{ $tab === 'areas' ? ($areaTypes[$detail->type] ?? $detail->type) : strtoupper($tab === 'hamlets' ? 'Dusun' : $tab) }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Status</dt><dd class="mt-1 font-semibold">{{ $detail->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div><div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-stone-400">Induk Wilayah</dt><dd class="mt-1">{{ $tab === 'hamlets' ? 'Desa' : ($tab === 'rw' ? $detail->hamlet?->name : ($tab === 'rt' ? 'RW '.($detail->communityUnit?->number ?? $detail->rw).' · '.$detail->hamlet?->name : ($detail->neighborhoodUnit ? 'RT '.$detail->neighborhoodUnit->rt : ($detail->communityUnit ? 'RW '.$detail->communityUnit->number : ($detail->hamlet?->name ?? 'Desa'))))) }}</dd></div>@if($tab === 'areas')<div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-stone-400">Keterangan</dt><dd class="mt-1 whitespace-pre-line">{{ $detail->description ?: '—' }}</dd></div>@endif</dl><div class="flex justify-end border-t p-5"><x-button variant="secondary" wire:click="$set('detailUid',null)">Tutup detail</x-button></div></x-modal>@endif

    @if($formOpen)<x-modal maxWidth="max-w-2xl"><form wire:submit="save"><div class="flex justify-between border-b p-5"><div><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Wilayah Administrasi</p><h3 class="mt-1 text-xl font-bold">{{ $editingUid ? 'Ubah' : 'Tambah' }} {{ ['hamlets'=>'Dusun','rw'=>'RW','rt'=>'RT','areas'=>'Area Alamat'][$tab] }}</h3></div><button type="button" wire:click="$set('formOpen',false)"><x-icon name="close" /></button></div><div class="max-h-[65vh] space-y-4 overflow-y-auto p-5">
        @if($tab === 'hamlets')<label class="block"><span class="mb-1 block text-sm font-bold">Nama Dusun</span><x-input wire:model="form.name" /></label>
        @elseif($tab === 'rw')<label class="block"><span class="mb-1 block text-sm font-bold">Dusun</span><x-select wire:model="form.hamlet_id"><option value="">Pilih dusun</option>@foreach($hamlets as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</x-select></label><label class="block"><span class="mb-1 block text-sm font-bold">Nomor RW</span><x-input wire:model="form.number" /></label><label class="block"><span class="mb-1 block text-sm font-bold">Nama (opsional)</span><x-input wire:model="form.name" /></label>
        @elseif($tab === 'rt')<label class="block"><span class="mb-1 block text-sm font-bold">RW</span><x-select wire:model="form.community_unit_id"><option value="">Pilih RW</option>@foreach($rws as $rw)<option value="{{ $rw->id }}">RW {{ $rw->number }} · {{ $rw->hamlet?->name }}</option>@endforeach</x-select></label><label class="block"><span class="mb-1 block text-sm font-bold">Nomor RT</span><x-input wire:model="form.number" /></label>
        @else<label class="block"><span class="mb-1 block text-sm font-bold">Jenis Area</span><x-select wire:model="form.type">@foreach($areaTypes as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label><label class="block"><span class="mb-1 block text-sm font-bold">Nama</span><x-input wire:model="form.name" /></label><div class="grid gap-3 sm:grid-cols-3"><label><span class="mb-1 block text-sm font-bold">Dusun</span><x-select wire:model="form.hamlet_id"><option value="">Tidak ditentukan</option>@foreach($hamlets as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</x-select></label><label><span class="mb-1 block text-sm font-bold">RW</span><x-select wire:model="form.community_unit_id"><option value="">Tidak ditentukan</option>@foreach($rws as $rw)<option value="{{ $rw->id }}">RW {{ $rw->number }}</option>@endforeach</x-select></label><label><span class="mb-1 block text-sm font-bold">RT</span><x-select wire:model="form.neighborhood_unit_id"><option value="">Tidak ditentukan</option>@foreach($rts as $rt)<option value="{{ $rt->id }}">RT {{ $rt->rt }} / RW {{ $rt->communityUnit?->number ?? $rt->rw }}</option>@endforeach</x-select></label></div><label class="block"><span class="mb-1 block text-sm font-bold">Keterangan</span><x-textarea wire:model="form.description" /></label>@endif
        <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.is_active" class="rounded border-stone-300 text-emerald-600"><span class="text-sm font-semibold">Aktif</span></label>@if($errors->any())<div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif</div><div class="flex justify-end gap-2 border-t p-5"><x-button type="button" variant="secondary" wire:click="$set('formOpen',false)">Batal</x-button><x-button type="submit">Simpan</x-button></div></form></x-modal>@endif

    @if($importModalOpen)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="executeImport">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Impor Massal Wilayah</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">Unggah Berkas Spreadsheet Wilayah</h3>
                        <p class="mt-1 text-sm text-stone-500">Unggah berkas Excel berisi susunan Dusun, RW, dan RT untuk diproses secara massal.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100">
                        <x-icon name="close" />
                    </button>
                </div>
                <div class="space-y-4 p-5 sm:p-6">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 text-sm text-emerald-900">
                        <p class="font-bold">Panduan Berkas Impor:</p>
                        <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs text-emerald-800">
                            <li>Format yang didukung: <strong>.xlsx</strong> atau <strong>.xls</strong>.</li>
                            <li>Kolom wajib: <strong>Nama Dusun</strong>.</li>
                            <li>Kolom opsional: <strong>Nomor RW</strong> dan <strong>Nomor RT</strong> (3 digit, cth: 001, 002).</li>
                        </ul>
                        <div class="mt-3">
                            <a href="{{ route('administrative-regions.import-template') }}" class="inline-flex items-center gap-1.5 font-bold text-emerald-700 underline hover:text-emerald-800 text-xs">
                                <x-icon name="file" class="h-3.5 w-3.5" /> Unduh Template Excel Wilayah
                            </a>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase text-stone-500">Pilih Berkas Excel</label>
                        <input type="file" wire:model="importFile" accept=".xlsx,.xls" class="block w-full text-sm text-stone-600 file:mr-4 file:rounded-xl file:border-0 file:bg-emerald-600 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-700 focus:outline-none" />
                        @error('importFile')
                            <p class="mt-1.5 text-xs font-bold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div wire:loading wire:target="importFile" class="text-xs font-semibold text-emerald-600">
                        Mengunggah berkas ke server...
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5 sm:p-6">
                    <x-button type="button" variant="secondary" wire:click="closeImportModal">Batal</x-button>
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="executeImport">
                        <span wire:loading.remove wire:target="executeImport">Mulai Impor</span>
                        <span wire:loading wire:target="executeImport">Memproses...</span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if($familyModal)
        <x-modal maxWidth="max-w-5xl">
            <div class="flex max-h-[88vh] flex-col">
                <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">{{ $familyModal['subtitle'] }}</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $familyModal['title'] }}</h3>
                        <p class="mt-1 text-xs font-semibold text-stone-500">{{ number_format($familyModal['total_families']) }} Kepala Keluarga • {{ number_format($familyModal['total_members']) }} Jiwa</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="closeRegionFamilies" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </div>
                <div class="border-b border-stone-100 px-5 py-3 sm:px-6">
                    <x-input wire:model.live.debounce.300ms="familyModalSearch" placeholder="Cari nomor KK, nama kepala keluarga, atau anggota..." />
                </div>
                <div class="flex-1 overflow-y-auto p-5 sm:px-6">
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                                <tr>
                                    <th class="px-4 py-3">No.</th>
                                    <th class="px-4 py-3">Nomor KK</th>
                                    <th class="px-4 py-3">Kepala Keluarga</th>
                                    <th class="px-4 py-3">Alamat</th>
                                    <th class="px-4 py-3">Anggota Keluarga</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @forelse($familyModal['families'] as $idx => $family)
                                    <tr class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/30">
                                        <td class="px-4 py-3 text-stone-400">{{ $idx + 1 }}</td>
                                        <td class="px-4 py-3 font-mono text-xs font-bold text-emerald-700">
                                            <a href="{{ url('/kependudukan/kartu-keluarga?family='.$family->uid) }}" class="hover:underline">{{ $family->number }}</a>
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-stone-800">{{ $family->head?->full_name ?? '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-stone-500">{{ $family->address ?: '—' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex whitespace-nowrap rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">{{ $family->members->count() }} jiwa</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ url('/kependudukan/kartu-keluarga?family='.$family->uid) }}"
                                               class="inline-flex whitespace-nowrap items-center gap-1 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                                Lihat Detail KK →
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-10 text-center text-sm text-stone-400">Tidak ada data Kartu Keluarga yang cocok pada wilayah ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex justify-end border-t border-stone-100 p-4 sm:px-6">
                    <x-button variant="secondary" wire:click="closeRegionFamilies">Tutup</x-button>
                </div>
            </div>
        </x-modal>
    @endif
</div>
