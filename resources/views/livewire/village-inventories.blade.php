@php
    $originFields = [
        ['self_funded_qty', 'Dibeli Sendiri', 'Jumlah barang/bangunan yang dibeli atau dibiayai sendiri oleh Pemerintah Desa.'],
        ['government_aid_qty', 'Bantuan Pemerintah', 'Jumlah yang diperoleh dari bantuan Pemerintah.'],
        ['province_aid_qty', 'Bantuan Provinsi', 'Jumlah yang diperoleh dari bantuan Pemerintah Provinsi.'],
        ['regency_aid_qty', 'Bantuan Kabupaten/Kota', 'Jumlah yang diperoleh dari bantuan Pemerintah Kabupaten/Kota.'],
        ['donation_qty', 'Sumbangan', 'Jumlah yang diperoleh dari sumbangan.'],
    ];
    $conditionFields = [
        ['beginning_good_qty', 'Awal Tahun · Baik', 'Jumlah berdasarkan keadaan awal tahun dalam kondisi baik.'],
        ['beginning_damaged_qty', 'Awal Tahun · Rusak', 'Jumlah berdasarkan keadaan awal tahun dalam kondisi rusak.'],
        ['ending_good_qty', 'Akhir Tahun · Baik', 'Jumlah berdasarkan keadaan akhir tahun dalam kondisi baik.'],
        ['ending_damaged_qty', 'Akhir Tahun · Rusak', 'Jumlah berdasarkan keadaan akhir tahun dalam kondisi rusak.'],
    ];
    $disposalFields = [
        ['disposed_damaged_qty', 'Dihapus karena Rusak', 'Jumlah barang/bangunan yang dihapus karena rusak.'],
        ['disposed_sold_qty', 'Dihapus karena Dijual', 'Jumlah barang/bangunan yang dihapus karena dijual.'],
        ['disposed_donated_qty', 'Dihapus karena Disumbangkan', 'Jumlah barang/bangunan yang dihapus karena disumbangkan.'],
    ];
@endphp

<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0"><span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Keuangan Desa</span><h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">Inventaris & Kekayaan Desa</h2><p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Kelola Buku Inventaris dan Kekayaan Desa sesuai Permendagri Nomor 47 Tahun 2016.</p></div>
            <div class="flex flex-wrap gap-2">
                @if($printVillageId)<x-button variant="secondary" :href="route('village-inventories.print', array_filter(['village_id' => $printVillageId, 'search' => $search]))" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak Buku</x-button>@elseif($requiresVillageSelection)<x-button variant="secondary" disabled title="Pilih desa terlebih dahulu"><x-icon name="file" class="h-4 w-4" /> Cetak Buku</x-button>@endif
                @if($canManage)<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Inventaris</x-button>@endif
            </div>
        </div>
        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800 sm:px-6">{{ $notice }}</div>@endif

        @if($requiresVillageSelection)
            <x-filter.bar><div class="w-full max-w-xl"><x-searchable-select label="Desa untuk Register dan Cetak" search-model="registerVillageSearch" select-action="selectRegisterVillage" :options="$registerVillageOptions" :search-value="$registerVillageSearch" :selected-value="$registerVillageId" placeholder="Ketik lalu pilih desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@if($registerVillageId)<p class="mt-2 text-xs font-semibold text-emerald-700">Register aktif: {{ $selectedRegisterVillageLabel }}</p>@else<p class="mt-2 text-xs text-amber-700">Pilih satu desa untuk menampilkan dan mencetak buku resmi.</p>@endif</div><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="jenis inventaris" /></x-filter.bar>
        @else
            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="jenis inventaris" /></x-filter.bar>
        @endif
        <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari jenis barang, bangunan, atau keterangan..." label="Cari inventaris desa" loading-target="search" /></x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,registerVillageSearch,selectRegisterVillage,nextPage,previousPage">
            <table class="min-w-[72rem] w-full text-left">
                <thead><tr class="bg-stone-50/70 text-left"><th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jenis Barang/Bangunan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Asal Barang</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Keadaan Awal Tahun</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Penghapusan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Keadaan Akhir Tahun</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th></tr></thead>
                <tbody>
                    @forelse($table['rows'] as $inventory)
                        <tr wire:key="inventory-{{ $inventory->uid }}" class="border-t border-stone-100 align-top transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>
                            <td class="max-w-xs px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $inventory->item_type }}</p>@if($inventory->notes)<p class="mt-1 line-clamp-2 text-xs leading-5 text-stone-400">{{ $inventory->notes }}</p>@endif</td>
                            <td class="px-5 py-3.5"><p class="text-lg font-bold tabular-nums text-stone-800">{{ number_format($inventory->originTotal(), 0, ',', '.') }}</p><p class="text-xs text-stone-400">total asal/perolehan</p></td>
                            <td class="px-5 py-3.5 text-xs leading-5 text-stone-600"><p><strong>Baik:</strong> {{ number_format($inventory->beginning_good_qty, 0, ',', '.') }}</p><p><strong>Rusak:</strong> {{ number_format($inventory->beginning_damaged_qty, 0, ',', '.') }}</p></td>
                            <td class="px-5 py-3.5"><p class="text-sm font-bold tabular-nums text-stone-800">{{ number_format($inventory->disposedTotal(), 0, ',', '.') }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $inventory->disposed_at?->translatedFormat('d F Y') ?? 'Tidak ada penghapusan' }}</p></td>
                            <td class="px-5 py-3.5 text-xs leading-5 text-stone-600"><p><strong>Baik:</strong> {{ number_format($inventory->ending_good_qty, 0, ',', '.') }}</p><p><strong>Rusak:</strong> {{ number_format($inventory->ending_damaged_qty, 0, ',', '.') }}</p></td>
                            <td class="px-5 py-3.5"><div class="flex justify-end gap-2"><x-button variant="soft" size="sm" wire:click="showDetail('{{ $inventory->uid }}')"><x-icon name="file" class="h-3.5 w-3.5" /> Detail</x-button>@if($canManage)<x-button variant="soft" size="sm" wire:click="openEdit('{{ $inventory->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button>@endif</div></td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100"><td colspan="7" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100"><x-icon :name="$search !== '' ? 'search' : 'folder'" class="h-7 w-7" /></span><p class="mt-4 text-base font-bold text-stone-800">{{ $search !== '' ? 'Tidak ada hasil' : 'Belum ada data' }}</p><p class="mt-1 text-sm text-stone-500">{{ $search !== '' ? 'Coba kata kunci lain.' : 'Belum ada inventaris dan kekayaan desa yang dicatat.' }}</p>@if($canManage && $search === '')<x-button wire:click="openCreate" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Inventaris</x-button>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6"><p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $table['page'] }}</span> dari <span class="tabular-nums">{{ $table['lastPage'] }}</span></p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button></div></div>
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-5xl"><div>
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-600">Inventaris & Kekayaan Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->item_type }}</h3><p class="mt-1 text-sm text-stone-500">Rincian lengkap seluruh kolom register.</p></div><x-button variant="ghost" size="sm" wire:click="$set('detailUid', null)" aria-label="Tutup detail" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6">
                @foreach([['Asal Barang/Bangunan',$originFields],['Keadaan Awal dan Akhir Tahun',$conditionFields],['Penghapusan Barang dan Bangunan',$disposalFields]] as [$heading,$fields])
                    <section class="overflow-hidden rounded-2xl border border-stone-100"><h4 class="bg-stone-50 px-4 py-3 text-sm font-bold text-stone-800">{{ $heading }}</h4><div class="grid gap-px bg-stone-100 sm:grid-cols-2 lg:grid-cols-3">@foreach($fields as [$field,$label])<div class="bg-white p-4"><p class="text-xs font-bold uppercase text-stone-400">{{ $label }}</p><p class="mt-2 text-xl font-bold tabular-nums text-stone-800">{{ number_format($detail->{$field}, 0, ',', '.') }}</p></div>@endforeach @if($heading === 'Penghapusan Barang dan Bangunan')<div class="bg-white p-4"><p class="text-xs font-bold uppercase text-stone-400">Tanggal Penghapusan</p><p class="mt-2 font-bold text-stone-800">{{ $detail->disposed_at?->translatedFormat('d F Y') ?? '—' }}</p></div>@endif</div></section>
                @endforeach
                <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-2 whitespace-pre-line text-sm text-stone-700">{{ $detail->notes ?: 'Tidak ada keterangan tambahan.' }}</p></div>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5 sm:px-6"><p class="text-xs text-stone-400">Terakhir diperbarui oleh {{ $detail->updater?->name ?? $detail->creator?->name ?? '—' }} pada {{ $detail->updated_at->translatedFormat('d F Y, H:i') }}.</p><div class="flex gap-2"><x-button variant="secondary" wire:click="$set('detailUid', null)">Tutup</x-button>@if($canManage)<x-button wire:click="openEdit('{{ $detail->uid }}')"><x-icon name="pencil" class="h-4 w-4" /> Edit Catatan</x-button>@endif</div></footer>
        </div></x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-5xl"><form wire:submit="save">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Buku Inventaris dan Kekayaan Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Edit' : 'Tambah' }} Catatan Inventaris</h3><p class="mt-1 text-sm text-stone-500">Isi jumlah barang atau bangunan sesuai keadaan register; gunakan 0 bila tidak ada.</p></div><x-button variant="ghost" size="sm" wire:click="$set('formOpen', false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
            <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if($requiresVillageSelection && !$editingUid)<div><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>@elseif($requiresVillageSelection)<label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Desa</span><x-input :value="$selectedVillageLabel" disabled /></label>@endif
                <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Barang/Bangunan</span><x-input wire:model="form.item_type" placeholder="Contoh: Komputer kantor, meja kerja, atau gedung kantor" /><span class="mt-1.5 block text-xs text-stone-400">Jenis inventaris dan kekayaan milik Pemerintah Desa.</span>@error('form.item_type')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                @foreach([['Asal Barang/Bangunan',$originFields],['Keadaan Awal dan Akhir Tahun',$conditionFields],['Penghapusan Barang dan Bangunan',$disposalFields]] as [$heading,$fields])
                    <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">{{ $heading }}</h4><p class="mt-1 text-xs leading-5 text-stone-400">Setiap kolom angka diisi dengan jumlah barang atau bangunan. Isi 0 apabila tidak ada.</p><div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($fields as [$field,$label,$description])<label><span class="mb-2 block text-sm font-semibold text-stone-700">{{ $label }} <span class="font-normal text-stone-400">(Jumlah)</span></span><x-input type="number" min="0" step="1" inputmode="numeric" wire:model="form.{{ $field }}" /><span class="mt-1.5 block text-xs leading-5 text-stone-400">{{ $description }}</span>@error('form.'.$field)<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endforeach @if($heading === 'Penghapusan Barang dan Bangunan')<label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Penghapusan</span><x-input type="date" wire:model="form.disposed_at" /><span class="mt-1.5 block text-xs leading-5 text-stone-400">Diisi dengan tanggal, bulan, dan tahun penghapusan.</span>@error('form.disposed_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endif</div></section>
                @endforeach
                <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan</span><x-textarea wire:model="form.notes" rows="3" placeholder="Catatan lain yang dianggap perlu" /><span class="mt-1.5 block text-xs leading-5 text-stone-400">Diisi dengan catatan-catatan lain yang dianggap perlu.</span>@error('form.notes')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            </div>
            <footer class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center sm:px-6"><div class="min-w-0 flex-1">@if($errors->any())<p class="text-sm font-semibold text-rose-600">Data belum tersimpan: {{ $errors->first() }}</p><p class="mt-1 text-xs text-stone-400">Periksa kolom bertanda merah, lalu coba kembali.</p>@else<p class="text-xs text-stone-400">Catatan perubahan akan disimpan dalam Audit Trail.</p>@endif</div><div class="flex shrink-0 justify-end gap-2"><x-button variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><x-icon name="check" class="h-4 w-4" /> Simpan Catatan</span><span wire:loading wire:target="save">Menyimpan...</span></x-button></div></footer>
        </form></x-modal>
    @endif
</div>
