@php
    $cycles = ['ONCE' => 'Sekali', 'MONTHLY' => 'Bulanan', 'QUARTERLY' => 'Triwulan', 'ANNUAL' => 'Tahunan'];
@endphp

<div class="space-y-5">
    @if ($notice)
        <div class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">
            <span>{{ $notice }}</span>
            <button type="button" wire:click="$set('notice', null)" class="text-xl">×</button>
        </div>
    @endif

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Master Data</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">Jenis Pungutan</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Kelola referensi pajak dan retribusi yang digunakan saat membuat tagihan. Jenis bawaan sistem berlaku umum dan tidak dapat diubah.</p>
            </div>
            @if ($canManage)
                <x-button wire:click="openCreate" class="shrink-0"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Jenis Lokal</x-button>
            @endif
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$types->total()" :from="$types->firstItem()" :to="$types->lastItem()" />
            <div class="grid w-full gap-2 sm:w-auto sm:grid-cols-[minmax(12rem,1fr)_10rem_10rem]">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, kode, atau desa..." label="Cari jenis pungutan" loading-target="search" />
                <x-select wire:model.live="category" aria-label="Filter kategori"><option value="">Semua kategori</option><option value="TAX">Pajak</option><option value="LEVY">Retribusi</option></x-select>
                <x-select wire:model.live="origin" aria-label="Filter cakupan"><option value="">Semua cakupan</option><option value="SYSTEM">Bawaan sistem</option><option value="LOCAL">Lokal desa</option></x-select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50/70 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                    <tr><th class="px-5 py-3">Jenis</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Siklus</th><th class="px-5 py-3">Cakupan</th><th class="px-5 py-3">Status</th>@if($canManage || $canConfigure || $canReviewMapping)<th class="px-5 py-3 text-right">Aksi</th>@endif</tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($types as $item)
                        <tr class="transition hover:bg-emerald-50/40">
                            <td class="px-5 py-4"><p class="font-bold text-stone-800">{{ $item->name }}</p><p class="mt-0.5 text-xs font-semibold text-stone-400">{{ $item->code }}</p>@if($item->description)<p class="mt-1 max-w-md text-xs text-stone-500">{{ $item->description }}</p>@endif</td>
                            <td class="px-5 py-4"><x-badge :tone="$item->category === 'TAX' ? 'sky' : 'amber'">{{ $item->category === 'TAX' ? 'Pajak' : 'Retribusi' }}</x-badge></td>
                            <td class="px-5 py-4 font-medium text-stone-600">{{ $cycles[$item->billing_cycle] ?? $item->billing_cycle }}</td>
                            <td class="px-5 py-4"><p class="font-semibold text-stone-700">{{ $item->is_system ? 'Semua desa' : ($item->village?->name ?? 'Desa lokal') }}</p><p class="text-xs text-stone-400">{{ $item->is_system ? 'Bawaan sistem' : 'Lokal desa' }}</p></td>
                            @php($setting = $item->settings->first())
                            <td class="px-5 py-4"><x-badge :tone="$item->is_active ? 'emerald' : 'stone'">{{ $item->is_active ? 'Katalog aktif' : 'Nonaktif' }}</x-badge>@if($activeVillageId)<p class="mt-1 text-xs font-semibold {{ $setting?->is_enabled && $setting?->review_status === 'APPROVED' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $setting?->is_enabled && $setting?->review_status === 'APPROVED' ? 'Aktif di desa' : 'Belum disetujui di desa' }}</p>@endif</td>
                            @if($canManage || $canConfigure || $canReviewMapping)
                                <td class="px-5 py-4"><div class="flex justify-end gap-2">@if($canConfigure || $canReviewMapping)<x-button variant="secondary" size="sm" wire:click="openConfiguration('{{ $item->uid }}')">Konfigurasi</x-button>@endif @if($canManage && !$item->is_system && $item->village_id)<x-button variant="soft" size="sm" wire:click="openEdit('{{ $item->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button><x-button variant="{{ $item->is_active ? 'danger' : 'secondary' }}" size="sm" wire:click="toggleStatus('{{ $item->uid }}')">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-button>@elseif(!$canConfigure && !$canReviewMapping)<span class="text-xs font-semibold text-stone-400">Bawaan sistem</span>@endif</div></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage || $canConfigure || $canReviewMapping ? 6 : 5 }}" class="px-6 py-14 text-center"><p class="font-bold text-stone-700">Jenis pungutan tidak ditemukan</p><p class="mt-1 text-sm text-stone-400">Ubah filter atau tambahkan jenis pungutan lokal.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($types->hasPages())<div class="border-t border-stone-100 p-5">{{ $types->links() }}</div>@endif
    </section>

    @if ($formOpen)
        <x-modal>
            <form wire:submit="save">
                <header class="flex items-center justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-emerald-600">Master Data</p><h3 class="mt-1 text-xl font-bold">{{ $editingUid ? 'Edit Jenis Pungutan' : 'Tambah Jenis Pungutan' }}</h3><p class="text-sm text-stone-500">Jenis lokal hanya tersedia pada desa yang dipilih.</p></div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeForm" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="sm:col-span-2"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$type['village_id']" placeholder="Cari nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('type.village_id')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    <label class="text-sm font-bold">Nama<x-input wire:model="type.name" class="mt-1" /></label>
                    <label class="text-sm font-bold">Kode<x-input wire:model="type.code" class="mt-1" placeholder="Contoh: AIR_DESA" /></label>
                    <label class="text-sm font-bold">Kategori<x-select wire:model="type.category" class="mt-1"><option value="TAX">Pajak</option><option value="LEVY">Retribusi</option></x-select></label>
                    <label class="text-sm font-bold">Siklus<x-select wire:model="type.billing_cycle" class="mt-1"><option value="ONCE">Sekali</option><option value="MONTHLY">Bulanan</option><option value="QUARTERLY">Triwulan</option><option value="ANNUAL">Tahunan</option></x-select></label>
                    <label class="sm:col-span-2 text-sm font-bold">Label Nomor Objek<x-input wire:model="type.object_number_label" class="mt-1" /></label>
                    <label class="sm:col-span-2 text-sm font-bold">Keterangan<x-input wire:model="type.description" class="mt-1" /></label>
                    @error('type.code')<p class="sm:col-span-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <footer class="flex justify-end gap-3 border-t border-stone-100 p-5 sm:px-6"><x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit">{{ $editingUid ? 'Simpan Perubahan' : 'Simpan Jenis' }}</x-button></footer>
            </form>
        </x-modal>
    @endif

    @if($configurationOpen && $configurationType)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="saveConfiguration" class="max-h-[90vh] overflow-y-auto">
                <header class="sticky top-0 z-10 flex items-center justify-between border-b border-stone-100 bg-white p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-wide text-emerald-600">Konfigurasi Desa</p><h3 class="mt-1 text-xl font-bold">{{ $configurationType->name }}</h3><p class="text-sm text-stone-500">Master global tidak otomatis memberi kewenangan pemungutan kepada desa.</p></div><x-button type="button" variant="ghost" wire:click="$set('configurationOpen',false)">Tutup</x-button></header>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    @if($configurationType->authority_type === 'VILLAGE_LEVY')
                        <label class="sm:col-span-2 text-sm font-bold">Peraturan Desa<x-select class="mt-1" wire:model="configuration.village_regulation_id"><option value="">Pilih dasar hukum</option>@foreach($regulations as $regulation)<option value="{{ $regulation->id }}">{{ $regulation->regulation_number }} · {{ $regulation->title }}</option>@endforeach</x-select></label>
                        <input type="hidden" wire:model="configuration.legal_basis_source">
                        <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" wire:model="configuration.is_payable_in_village" class="rounded border-stone-300 text-emerald-600"> Dapat dibayar di desa</label>
                    @else
                        <label class="sm:col-span-2 text-sm font-bold">Referensi Internal<x-input class="mt-1" wire:model="configuration.legal_basis_reference" /></label>
                        <label class="sm:col-span-2 text-sm font-bold">Alasan Referensi Manual<x-textarea class="mt-1" wire:model="configuration.manual_reference_reason" /></label>
                    @endif
                    <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" wire:model="configuration.is_enabled" class="rounded border-stone-300 text-emerald-600"> Aktifkan untuk desa</label>
                    <label class="sm:col-span-2 text-sm font-bold">Catatan Review<x-textarea class="mt-1" wire:model="configuration.review_notes" /></label>
                    @error('village_regulation_id')<p class="sm:col-span-2 text-sm text-rose-600">{{ $message }}</p>@enderror

                    @if($configurationType->authority_type === 'VILLAGE_LEVY')
                        <div class="sm:col-span-2 mt-2 rounded-2xl border border-stone-200 bg-stone-50 p-4">
                            <p class="text-sm font-bold text-stone-800">Mapping penerimaan APBDes</p>
                            <p class="mt-1 text-xs leading-5 text-stone-500">Mapping hanya membuat draft penerimaan setelah pembayaran diverifikasi. Pencatatan ke Buku Kas tetap mengikuti alur Keuangan Desa.</p>
                            @if($financeMapping)
                                <div class="mt-3 rounded-xl bg-white p-3 text-sm ring-1 ring-stone-200">
                                    <p class="font-semibold text-stone-800">{{ $financeMapping->fiscalYear->year }} · {{ $financeMapping->budgetLine->accountCode->code }} — {{ $financeMapping->budgetLine->accountCode->name }}</p>
                                    <p class="mt-1 text-xs {{ $financeMapping->approved_at ? 'text-emerald-700' : 'text-amber-700' }}">{{ $financeMapping->approved_at ? 'Disetujui oleh '.($financeMapping->approver?->name ?? 'pejabat berwenang') : 'Menunggu persetujuan Kepala Desa' }}</p>
                                </div>
                            @endif
                            @if($canConfigure)
                                <label class="mt-3 block text-sm font-bold">Akun penerimaan<x-select class="mt-1" wire:model="mappingBudgetLineId"><option value="">Pilih akun APBDes</option>@foreach($receiptBudgetLines as $line)<option value="{{ $line->id }}">{{ $line->budget->fiscalYear->year }} · {{ $line->accountCode->code }} — {{ $line->accountCode->name }}</option>@endforeach</x-select></label>
                                @error('mappingBudgetLineId')<p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
                                <x-button type="button" variant="secondary" size="sm" class="mt-3" wire:click="saveFinanceMapping">Simpan Usulan Mapping</x-button>
                            @endif
                            @if($canReviewMapping && $financeMapping && !$financeMapping->approved_at)
                                <x-button type="button" size="sm" class="mt-3" wire:click="approveFinanceMapping">Setujui Mapping</x-button>
                            @endif
                        </div>
                    @endif
                </div>
                <footer class="sticky bottom-0 flex justify-end gap-3 border-t border-stone-100 bg-white p-5 sm:px-6"><x-button type="button" variant="secondary" wire:click="$set('configurationOpen',false)">Tutup</x-button>@if($canConfigure)<x-button type="submit">Simpan Konfigurasi</x-button>@endif</footer>
            </form>
        </x-modal>
    @endif
</div>
