<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    {{ $group['category'] }}
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">{{ $group['name'] }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">{{ $group['description'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($printVillageId)
                    <x-button variant="secondary" :href="route('village-register-books.print', ['book' => $activeBook, 'village_id' => $printVillageId, 'year' => $year])" target="_blank">
                        <x-icon name="file" class="h-4 w-4" /> Cetak Buku
                    </x-button>
                @endif
                @if($canManage)
                    <x-button wire:click="openCreate">
                        <x-icon name="file-plus" class="h-4 w-4" /> Tambah Catatan
                    </x-button>
                @endif
            </div>
        </div>

        @if(count($group['books']) > 1)
            <div class="flex flex-wrap gap-2 border-t border-stone-100 bg-stone-50/60 px-5 py-3.5 sm:px-6">
                @foreach($group['books'] as $code => $meta)
                    <button type="button" wire:click="switchBook('{{ $code }}')" class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition {{ $activeBook === $code ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-stone-700 ring-1 ring-stone-200 hover:bg-emerald-50' }}">
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if($notice)
            <div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800 sm:px-6">{{ $notice }}</div>
        @endif

        @if($requiresVillageSelection)
            <x-filter.bar>
                <div class="w-full max-w-xl">
                    <x-searchable-select label="Desa" search-model="registerVillageSearch" select-action="selectRegisterVillage" :options="$registerVillageOptions" :search-value="$registerVillageSearch" :selected-value="$registerVillageId" placeholder="Ketik lalu pilih desa..." empty-text="Desa tidak ditemukan." />
                </div>
                <x-filter.summary :total="$total" :from="$from" :to="$to" noun="catatan" />
            </x-filter.bar>
        @else
            <x-filter.bar>
                <x-filter.summary :total="$total" :from="$from" :to="$to" noun="catatan" />
            </x-filter.bar>
        @endif

        <x-filter.bar class="!grid gap-3 sm:grid-cols-[minmax(14rem,1fr)_9rem_13rem]">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, uraian, pihak, atau lokasi..." label="Cari {{ $bookMeta['label'] }}" loading-target="search" />
            <label>
                <span class="mb-2 block text-sm font-bold text-stone-700">Tahun</span>
                <x-input type="number" min="2000" max="2100" wire:model.live.debounce.300ms="year" />
            </label>
            <x-filter.select wire:model.live="statusFilter" label="Status">
                <option value="">Semua status</option>
                @foreach($bookMeta['statuses'] as $val => $lbl)
                    <option value="{{ $val }}">{{ $lbl }}</option>
                @endforeach
            </x-filter.select>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-[64rem] w-full text-left">
                <thead>
                    <tr class="bg-stone-50/70">
                        <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-400">#</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Nomor &amp; Tanggal</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">{{ $bookMeta['title_label'] }}</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">{{ $bookMeta['subject_label'] }}</th>
                        @if($bookMeta['has_amount'] ?? false)
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Nilai (Rp)</th>
                        @endif
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr wire:key="reg-entry-{{ $row->uid }}" class="border-t border-stone-100 align-top odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $from + $loop->index }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <p class="text-sm font-bold text-stone-800">{{ $row->entry_number ?: '—' }}</p>
                                <p class="mt-0.5 text-xs text-stone-400">{{ $row->entry_date?->translatedFormat('d M Y') ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm font-semibold text-stone-800">{{ $row->title }}</p>
                                @if($row->location_text)<p class="mt-0.5 text-xs text-stone-400">{{ $row->location_text }}</p>@endif
                            </td>
                            <td class="px-5 py-3.5 text-sm text-stone-700">{{ $row->subject_name ?: '—' }}</td>
                            @if($bookMeta['has_amount'] ?? false)
                                <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm font-bold tabular-nums text-stone-800">
                                    {{ $row->amount !== null ? 'Rp '.number_format((float) $row->amount, 2, ',', '.') : '—' }}
                                </td>
                            @endif
                            <td class="px-5 py-3.5">
                                <x-badge tone="emerald">{{ $bookMeta['statuses'][$row->status] ?? $row->status }}</x-badge>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    <x-button variant="soft" size="sm" wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>
                                    @if($canManage)
                                        <x-button variant="soft" size="sm" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100">
                            <td colspan="{{ ($bookMeta['has_amount'] ?? false) ? 7 : 6 }}" class="px-5 py-16">
                                <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                    <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100"><x-icon name="folder" class="h-7 w-7" /></span>
                                    <p class="mt-4 text-base font-bold text-stone-800">Belum ada catatan di {{ $bookMeta['label'] }}</p>
                                    <p class="mt-1 text-sm text-stone-500">Tambahkan catatan baru untuk menyusun buku register resmi desa.</p>
                                    @if($canManage)
                                        <x-button wire:click="openCreate" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Catatan</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">Halaman {{ $page }} dari {{ $lastPage }}</p>
            <div class="flex gap-2">
                <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page <= 1">Sebelumnya</x-button>
                <x-button variant="secondary" size="sm" wire:click="nextPage({{ $lastPage }})" :disabled="$page >= $lastPage">Berikutnya</x-button>
            </div>
        </div>
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-3xl">
            <div>
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-600">{{ $bookMeta['label'] }}</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeDetail" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="max-h-[68vh] grid gap-3 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @foreach([
                        ['Nomor', $detail->entry_number ?: '—'],
                        ['Tanggal', $detail->entry_date?->translatedFormat('d F Y') ?? '—'],
                        [$bookMeta['subject_label'], $detail->subject_name ?: '—'],
                        ['Lokasi / Tempat', $detail->location_text ?: '—'],
                        ['Tahun Anggaran', (string) $detail->fiscal_year],
                        ['Status', $bookMeta['statuses'][$detail->status] ?? $detail->status],
                    ] as [$lbl, $val])
                        <div class="rounded-2xl bg-stone-50 p-4">
                            <p class="text-xs font-bold uppercase text-stone-400">{{ $lbl }}</p>
                            <p class="mt-1.5 text-sm font-semibold text-stone-800">{{ $val }}</p>
                        </div>
                    @endforeach
                    @if($bookMeta['has_amount'] ?? false)
                        <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2">
                            <p class="text-xs font-bold uppercase text-stone-400">Nilai / Nominal</p>
                            <p class="mt-1.5 text-base font-bold text-stone-900">{{ $detail->amount !== null ? 'Rp '.number_format((float) $detail->amount, 2, ',', '.') : '—' }}</p>
                        </div>
                    @endif
                    <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2">
                        <p class="text-xs font-bold uppercase text-stone-400">Keterangan / Catatan</p>
                        <p class="mt-1.5 whitespace-pre-line text-sm text-stone-700">{{ $detail->notes ?: 'Tidak ada keterangan tambahan.' }}</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2">
                        <p class="text-xs font-bold uppercase text-stone-400">Dokumen Pendukung</p>
                        @if($detail->documentUrl())
                            <a href="{{ $detail->documentUrl() }}" target="_blank" class="mt-2 inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                                <x-icon name="file" class="h-4 w-4" />
                                <span>{{ $detail->documentName() ?: 'Lihat / Unduh Dokumen' }}</span>
                            </a>
                        @else
                            <p class="mt-1.5 text-sm text-stone-500">Belum ada dokumen diunggah.</p>
                        @endif
                    </div>
                </div>
                <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 p-5 sm:px-6">
                    <div>
                        @if($canManage)
                            <x-button type="button" variant="danger" size="sm" wire:click="deleteEntry('{{ $detail->uid }}')">Hapus</x-button>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <x-button type="button" variant="secondary" wire:click="closeDetail">Tutup</x-button>
                        @if($canManage)
                            <x-button type="button" wire:click="openEdit('{{ $detail->uid }}')">Edit</x-button>
                        @endif
                    </div>
                </footer>
            </div>
        </x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">{{ $bookMeta['label'] }}</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Edit' : 'Tambah' }} Catatan Buku</h3>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeForm" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6">
                    @if($requiresVillageSelection && !$editingUid)
                        <x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama desa..." empty-text="Desa tidak ditemukan." />
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Nomor Register / Surat / SK</span><x-input wire:model="form.entry_number" placeholder="Opsional" /></label>
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Tanggal</span><x-input type="date" wire:model="form.entry_date" /></label>
                        <label class="sm:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-stone-700">{{ $bookMeta['title_label'] }}</span><x-input wire:model="form.title" /></label>
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">{{ $bookMeta['subject_label'] }}</span><x-input wire:model="form.subject_name" /></label>
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Lokasi / Tempat</span><x-input wire:model="form.location_text" placeholder="Opsional" /></label>
                        @if($bookMeta['has_amount'] ?? false)
                            <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Nilai / Nominal (Rp)</span><x-input type="number" min="0" step="0.01" wire:model="form.amount" /></label>
                        @endif
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Status</span><x-select wire:model="form.status">@foreach($bookMeta['statuses'] as $val => $lbl)<option value="{{ $val }}">{{ $lbl }}</option>@endforeach</x-select></label>
                        <label><span class="mb-1.5 block text-sm font-semibold text-stone-700">Tahun</span><x-input type="number" min="2000" max="2100" wire:model="form.fiscal_year" /></label>
                        <label class="sm:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Keterangan</span><x-textarea wire:model="form.notes" rows="3" /></label>
                        <div class="sm:col-span-2">
                            <span class="mb-1.5 block text-sm font-semibold text-stone-700">Dokumen Pendukung <span class="font-normal text-stone-400">(opsional, PDF / Gambar / Word / Excel, maks 5 MB)</span></span>
                            <input type="file" wire:model="documentFile" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-2.5 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-emerald-50 file:px-3.5 file:py-1.5 file:font-bold file:text-emerald-700 hover:file:bg-emerald-100">
                            <span wire:loading wire:target="documentFile" class="mt-1 block text-xs font-semibold text-emerald-700">Mengunggah dokumen...</span>
                            @if($editingUid && ($editDocTarget = $detail ?? $rows->firstWhere('uid', $editingUid)) && $editDocTarget->documentUrl())
                                <a href="{{ $editDocTarget->documentUrl() }}" target="_blank" class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline">
                                    <x-icon name="file" class="h-3.5 w-3.5" /> {{ $editDocTarget->documentName() ?: 'Lihat dokumen saat ini' }}
                                </a>
                            @endif
                            @error('documentFile')
                                <span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    @if($errors->any())
                        <p class="text-sm font-semibold text-rose-600">{{ $errors->first() }}</p>
                    @endif
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-5 sm:px-6">
                    <x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
