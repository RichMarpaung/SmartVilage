<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Administrasi Desa</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">Buku Peraturan di Desa</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Buku Peraturan di Desa sesuai Permendagri Nomor 47 Tahun 2016.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($printVillageId)
                    <x-button variant="secondary" :href="route('village-regulations.print', array_filter(['village_id' => $printVillageId, 'type' => $type, 'search' => $search]))" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak Buku</x-button>
                @elseif($requiresVillageSelection)
                    <x-button variant="secondary" disabled title="Pilih desa terlebih dahulu"><x-icon name="file" class="h-4 w-4" /> Cetak Buku</x-button>
                @endif
                @if($canManage)<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Peraturan</x-button>@endif
            </div>
        </div>

        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800 sm:px-6">{{ $notice }}</div>@endif

        @if($requiresVillageSelection)
            <x-filter.bar>
                <div class="w-full max-w-xl"><x-searchable-select label="Desa untuk Register dan Cetak" search-model="registerVillageSearch" select-action="selectRegisterVillage" :options="$registerVillageOptions" :search-value="$registerVillageSearch" :selected-value="$registerVillageId" placeholder="Ketik lalu pilih desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@if($registerVillageId)<p class="mt-2 text-xs font-semibold text-emerald-700">Register aktif: {{ $selectedRegisterVillageLabel }}</p>@else<p class="mt-2 text-xs text-amber-700">Pilih satu desa untuk menampilkan dan mencetak buku register resmi.</p>@endif</div>
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="peraturan" />
            </x-filter.bar>
        @else
            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="peraturan" /></x-filter.bar>
        @endif

        <x-filter.bar class="!grid gap-3 sm:grid-cols-[minmax(16rem,1fr)_18rem]">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, tentang, atau uraian..." label="Cari peraturan desa" loading-target="search" />
            <x-filter.select wire:model.live="type" label="Filter jenis peraturan">
                <option value="">Semua jenis peraturan</option>
                @foreach($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </x-filter.select>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,type,registerVillageSearch,selectRegisterVillage,nextPage,previousPage">
            <table class="min-w-[72rem] w-full text-left">
                <thead>
                    <tr class="bg-stone-50/70 text-left">
                        <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jenis Peraturan</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Nomor / Ditetapkan</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Tentang</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Kesepakatan</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pengundangan</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($table['rows'] as $regulation)
                        <tr wire:key="regulation-{{ $regulation->uid }}" class="border-t border-stone-100 align-top transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">{{ $regulation->typeLabel() }}</span></td>
                            <td class="px-5 py-3.5"><p class="whitespace-nowrap text-sm font-bold text-stone-800">{{ $regulation->regulation_number }}</p><p class="mt-0.5 text-xs font-medium text-stone-400">{{ $regulation->stipulated_at->translatedFormat('d F Y') }}</p></td>
                            <td class="max-w-sm px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $regulation->title }}</p><p class="mt-0.5 line-clamp-2 text-xs leading-5 text-stone-500">{{ $regulation->summary }}</p></td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-stone-700">{{ $regulation->agreement_at?->translatedFormat('d F Y') ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-xs leading-5 text-stone-600">
                                @if($regulation->village_gazette_number)<p><strong>Lembaran Desa:</strong> {{ $regulation->village_gazette_number }}</p>@endif
                                @if($regulation->village_news_number)<p><strong>Berita Desa:</strong> {{ $regulation->village_news_number }}</p>@endif
                                @if(!$regulation->village_gazette_number && !$regulation->village_news_number)<span class="text-stone-400">Belum dicatat</span>@endif
                            </td>
                            <td class="px-5 py-3.5"><div class="flex justify-end gap-2"><x-button variant="soft" size="sm" wire:click="showDetail('{{ $regulation->uid }}')"><x-icon name="file" class="h-3.5 w-3.5" /> Detail</x-button>@if($canManage)<x-button variant="soft" size="sm" wire:click="openEdit('{{ $regulation->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button>@endif</div></td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100"><td colspan="7" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100"><x-icon :name="$search !== '' ? 'search' : 'file'" class="h-7 w-7" /></span><p class="mt-4 text-base font-bold text-stone-800">{{ $search !== '' ? 'Tidak ada hasil' : 'Belum ada data' }}</p><p class="mt-1 text-sm text-stone-500">{{ $search !== '' ? 'Coba kata kunci atau filter lain.' : 'Belum ada peraturan yang dicatat pada register ini.' }}</p>@if($canManage && $search === '')<x-button wire:click="openCreate" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Peraturan</x-button>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $table['page'] }}</span> dari <span class="tabular-nums">{{ $table['lastPage'] }}</span></p>
            <div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button></div>
        </div>
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-4xl">
            <div>
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-600">{{ $detail->typeLabel() }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3><p class="mt-1 text-sm text-stone-500">Nomor {{ $detail->regulation_number }} · ditetapkan {{ $detail->stipulated_at->translatedFormat('d F Y') }}</p></div>
                    <x-button variant="ghost" size="sm" wire:click="$set('detailUid', null)" aria-label="Tutup detail" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="grid max-h-[68vh] gap-3 overflow-y-auto p-5 md:grid-cols-2 xl:grid-cols-3 sm:p-6">
                    <div class="rounded-2xl bg-stone-50 p-4 md:col-span-2 xl:col-span-3"><p class="text-xs font-bold uppercase text-stone-400">Uraian singkat</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-stone-700">{{ $detail->summary }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Kesepakatan Pemerintah Desa & BPD</p><p class="mt-2 font-semibold text-stone-800">{{ $detail->agreement_at?->translatedFormat('d F Y') ?? 'Tidak berlaku' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Dilaporkan kepada Bupati/Wali Kota</p><p class="mt-2 font-semibold text-stone-800">{{ $detail->reported_number ?: 'Belum dicatat' }}</p><p class="mt-1 text-xs text-stone-500">{{ $detail->reported_at?->translatedFormat('d F Y') ?? '—' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Lembaran Desa</p><p class="mt-2 font-semibold text-stone-800">{{ $detail->village_gazette_number ?: 'Belum dicatat' }}</p><p class="mt-1 text-xs text-stone-500">{{ $detail->village_gazette_promulgated_at?->translatedFormat('d F Y') ?? '—' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Berita Desa</p><p class="mt-2 font-semibold text-stone-800">{{ $detail->village_news_number ?: 'Belum dicatat' }}</p><p class="mt-1 text-xs text-stone-500">{{ $detail->village_news_promulgated_at?->translatedFormat('d F Y') ?? '—' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4 md:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-2 whitespace-pre-line text-sm text-stone-700">{{ $detail->notes ?: 'Tidak ada keterangan tambahan.' }}</p></div>
                </div>
                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5 sm:px-6"><p class="text-xs text-stone-400">Terakhir diperbarui oleh {{ $detail->updater?->name ?? $detail->creator?->name ?? '—' }} pada {{ $detail->updated_at->translatedFormat('d F Y, H:i') }}.</p><div class="flex gap-2"><x-button variant="secondary" wire:click="$set('detailUid', null)">Tutup</x-button>@if($canManage)<x-button wire:click="openEdit('{{ $detail->uid }}')"><x-icon name="pencil" class="h-4 w-4" /> Edit Catatan</x-button>@endif</div></footer>
            </div>
        </x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-4xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Buku Peraturan di Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Edit' : 'Tambah' }} Catatan Peraturan</h3><p class="mt-1 text-sm text-stone-500">Isi setiap kolom sesuai register resmi Permendagri Nomor 47 Tahun 2016.</p></div>
                    <x-button variant="ghost" size="sm" wire:click="$set('formOpen', false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>

                <div class="grid max-h-[68vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @if($requiresVillageSelection && !$editingUid)
                        <div class="sm:col-span-2"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    @elseif($requiresVillageSelection)
                        <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Desa</span><x-input :value="$selectedVillageLabel" disabled /></label>
                    @endif

                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Peraturan di Desa</span><x-select wire:model.live="form.regulation_type">@foreach($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select><span class="mt-1.5 block text-xs text-stone-400">Peraturan Desa, Peraturan Bersama Kepala Desa, atau Peraturan Kepala Desa.</span>@error('form.regulation_type')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Peraturan</span><x-input wire:model="form.regulation_number" placeholder="Contoh: 3 Tahun 2026" />@error('form.regulation_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Ditetapkan</span><x-input type="date" wire:model="form.stipulated_at" />@error('form.stipulated_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @if(data_get($form, 'regulation_type') === 'VILLAGE_REGULATION')
                        <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Kesepakatan</span><x-input type="date" wire:model="form.agreement_at" /><span class="mt-1.5 block text-xs text-stone-400">Tanggal kesepakatan Pemerintah Desa dan BPD; khusus Peraturan Desa.</span>@error('form.agreement_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @endif
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Tentang</span><x-input wire:model="form.title" placeholder="Judul atau penamaan peraturan" /><span class="mt-1.5 block text-xs text-stone-400">Isi dengan judul/penamaan peraturan yang telah ditetapkan.</span>@error('form.title')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Uraian Singkat</span><x-textarea wire:model="form.summary" rows="4" placeholder="Materi pokok peraturan secara jelas dan singkat" /><span class="mt-1.5 block text-xs text-stone-400">Jelaskan secara singkat materi pokok peraturan yang telah ditetapkan.</span>@error('form.summary')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>

                    <div class="rounded-2xl border border-stone-100 p-4 sm:col-span-2"><h4 class="font-bold text-stone-800">Nomor dan Tanggal Dilaporkan</h4><p class="mt-1 text-xs text-stone-400">Nomor surat pengantar serta tanggal pelaporan kepada Bupati/Wali Kota.</p><div class="mt-4 grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-semibold text-stone-700">Nomor Surat Pengantar</span><x-input wire:model="form.reported_number" />@error('form.reported_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Pelaporan</span><x-input type="date" wire:model="form.reported_at" />@error('form.reported_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></div>

                    <div class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Diundangkan dalam Lembaran Desa</h4><p class="mt-1 text-xs text-stone-400">Isi tanggal dan nomor sesuai pengundangan.</p><div class="mt-4 space-y-4"><label><span class="mb-2 block text-sm font-semibold text-stone-700">Nomor Lembaran Desa</span><x-input wire:model="form.village_gazette_number" />@error('form.village_gazette_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Diundangkan</span><x-input type="date" wire:model="form.village_gazette_promulgated_at" />@error('form.village_gazette_promulgated_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></div>
                    <div class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Diundangkan dalam Berita Desa</h4><p class="mt-1 text-xs text-stone-400">Isi tanggal dan nomor sesuai pengundangan.</p><div class="mt-4 space-y-4"><label><span class="mb-2 block text-sm font-semibold text-stone-700">Nomor Berita Desa</span><x-input wire:model="form.village_news_number" />@error('form.village_news_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Diundangkan</span><x-input type="date" wire:model="form.village_news_promulgated_at" />@error('form.village_news_promulgated_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></div>
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan</span><x-textarea wire:model="form.notes" rows="3" placeholder="Catatan lain yang dianggap perlu" />@error('form.notes')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>

                <footer class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center sm:px-6">
                    <div class="min-w-0 flex-1">
                        @if($errors->any())
                            <p class="text-sm font-semibold text-rose-600">Data belum tersimpan: {{ $errors->first() }}</p>
                            <p class="mt-1 text-xs text-stone-400">Periksa kolom bertanda merah, lalu coba simpan kembali.</p>
                        @else
                            <p class="text-xs text-stone-400">Catatan perubahan akan disimpan dalam Audit Trail.</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 justify-end gap-2"><x-button variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><x-icon name="check" class="h-4 w-4" /> Simpan Catatan</span><span wire:loading wire:target="save">Menyimpan...</span></x-button></div>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
