@php
    $statusTones = [
        'BERLAKU' => 'emerald',
        'TIDAK_BERLAKU' => 'stone',
        'DICABUT' => 'rose',
        'DIUBAH' => 'amber',
    ];
    $formatBytes = static function (?int $bytes): string {
        if (! $bytes) {
            return '';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024)), 0, ',', '.').' KB';
    };
@endphp

<div class="space-y-5">
    <x-toast :notice="$notice" />

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18.5rem] lg:items-start">
        {{-- Kolom utama: Daftar Dokumen Hukum --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div class="min-w-0">
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                        JDIH Desa
                    </span>
                    <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">
                        Jaringan Dokumentasi &amp; Informasi Hukum
                    </h2>
                    <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">
                        Katalog produk hukum, metadata peraturan, status keberlakuan, serta arsip dokumen PDF/DOC yang dapat diunduh.
                    </p>
                </div>
                @if ($canManage)
                    <x-button wire:click="openCreate" class="shrink-0">
                        <x-icon name="file-plus" class="h-4 w-4" />
                        Tambah Dokumen
                    </x-button>
                @endif
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$documents->total()" :from="$documents->firstItem()" :to="$documents->lastItem()" noun="dokumen hukum" />
                <div class="flex w-full flex-wrap items-center gap-2 lg:w-auto lg:flex-nowrap">
                    <div class="w-full sm:w-56">
                        <x-filter.search
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari judul, nomor, subjek..."
                            label="Cari dokumen hukum"
                            loading-target="search"
                        />
                    </div>
                    <div class="w-full sm:w-40">
                        <x-filter.select wire:model.live="documentType" aria-label="Filter tipe dokumen">
                            <option value="">Semua tipe</option>
                            @foreach (\App\Models\JdihDocument::DOCUMENT_TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                    <div class="w-full sm:w-28">
                        <x-filter.select wire:model.live="yearFilter" aria-label="Filter tahun">
                            <option value="">Semua tahun</option>
                            @foreach ($availableYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                    <div class="w-full sm:w-36">
                        <x-filter.select wire:model.live="statusFilter" aria-label="Filter status">
                            <option value="">Semua status</option>
                            @foreach (\App\Models\JdihDocument::STATUSES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                </div>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-[0.1em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3">#</th>
                            <th class="px-5 py-3">Dokumen Hukum</th>
                            <th class="px-5 py-3">Tipe &amp; Bidang</th>
                            <th class="px-5 py-3">Penetapan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($documents as $item)
                            <tr class="odd:bg-white even:bg-stone-50/40 transition hover:bg-emerald-50/40">
                                <td class="px-5 py-4 text-xs font-semibold text-stone-400">
                                    {{ ($documents->firstItem() ?? 0) + $loop->index }}
                                </td>
                                <td class="px-5 py-4">
                                    <button type="button" wire:click="showDetail('{{ $item->uid }}')" class="text-left font-bold text-stone-800 transition hover:text-emerald-700">
                                        {{ $item->title }}
                                    </button>
                                    <p class="mt-0.5 text-xs text-stone-500">
                                        Nomor: <span class="font-semibold text-stone-700">{{ $item->regulation_number ?: '-' }}</span> · Tahun {{ $item->year }}
                                    </p>
                                    @if ($item->document_path)
                                        <a href="{{ route('jdih.document.show', $item->uid) }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline">
                                            <x-icon name="file" class="h-3.5 w-3.5" />
                                            {{ $item->document_name ?: 'Lihat Dokumen' }}
                                        </a>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-badge tone="sky">{{ $item->documentTypeLabel() }}</x-badge>
                                    @if ($item->legal_field)
                                        <p class="mt-1 text-xs text-stone-500">{{ $item->legal_field }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-stone-600">
                                    <p class="font-semibold text-stone-700">{{ $item->stipulated_at ? $item->stipulated_at->format('d-m-Y') : '—' }}</p>
                                    @if ($item->stipulated_place)
                                        <p class="text-stone-400">{{ $item->stipulated_place }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-badge :tone="$statusTones[$item->status] ?? 'stone'">{{ $item->statusLabel() }}</x-badge>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-button size="sm" variant="secondary" wire:click="showDetail('{{ $item->uid }}')">Detail</x-button>
                                        @if ($canManage && (auth()->user()->scope_type !== 'village' || (int) $item->village_id === (int) auth()->user()->scope_id))
                                            <x-button size="sm" variant="soft" wire:click="openEdit('{{ $item->uid }}')">Ubah</x-button>
                                            <x-button size="sm" variant="danger" wire:click="delete('{{ $item->uid }}')" wire:confirm="Hapus dokumen hukum ini?">Hapus</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto max-w-sm">
                                        <x-icon name="file" class="mx-auto h-10 w-10 text-stone-300" />
                                        <p class="mt-3 font-bold text-stone-700">Belum ada dokumen hukum</p>
                                        <p class="mt-1 text-sm text-stone-500">Tambahkan peraturan, keputusan, atau kajian hukum lengkap dengan berkas dokumennya.</p>
                                        @if ($canManage)
                                            <x-button class="mt-4" wire:click="openCreate">Tambah Dokumen</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4 text-sm text-stone-600">
                <span>Halaman {{ $documents->currentPage() }} dari {{ $documents->lastPage() }}</span>
                <div class="flex gap-2">
                    <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$documents->onFirstPage()">Sebelumnya</x-button>
                    <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="! $documents->hasMorePages()">Berikutnya</x-button>
                </div>
            </div>
        </section>

        {{-- Panel kanan: Kategori Tipe Dokumen (seperti JDIH) --}}
        <aside class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
            <div class="flex items-center justify-between gap-2 border-b border-stone-100 pb-3">
                <h3 class="text-sm font-bold uppercase tracking-wide text-stone-700">Tipe Dokumen</h3>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">{{ $totalDocuments }}</span>
            </div>
            <div class="mt-3 space-y-1.5">
                <button
                    type="button"
                    wire:click="$set('documentType', '')"
                    class="flex w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-semibold transition {{ $documentType === '' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100' }}"
                >
                    <span>Semua Tipe Dokumen</span>
                    <span class="rounded-md px-2 py-0.5 text-[11px] font-bold {{ $documentType === '' ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $totalDocuments }}</span>
                </button>
                @foreach (\App\Models\JdihDocument::DOCUMENT_TYPES as $key => $label)
                    @php($count = $typeCounts[$key] ?? 0)
                    <button
                        type="button"
                        wire:click="selectDocumentType('{{ $key }}')"
                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold transition {{ $documentType === $key ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100' }}"
                    >
                        <span class="truncate">{{ $label }}</span>
                        <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-bold {{ $documentType === $key ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </aside>
    </div>

    {{-- Modal Detail Metadata JDIH --}}
    @if ($detail)
        <x-modal maxWidth="max-w-4xl">
            <div class="max-h-[90vh] overflow-y-auto">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-stone-100 bg-white p-5 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge tone="sky">{{ $detail->documentTypeLabel() }}</x-badge>
                            <x-badge :tone="$statusTones[$detail->status] ?? 'stone'">{{ $detail->statusLabel() }}</x-badge>
                        </div>
                        <h3 class="mt-2 text-xl font-bold text-stone-900">{{ $detail->title }}</h3>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="closeDetail" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>

                <div class="space-y-5 p-5 sm:p-6">
                    <div class="overflow-hidden rounded-2xl border border-stone-200">
                        <dl class="divide-y divide-stone-100 text-sm">
                            @foreach ([
                                ['Judul', $detail->title],
                                ['Tipe Dokumen', $detail->documentTypeLabel()],
                                ['Nomor Peraturan', $detail->regulation_number ?: '-'],
                                ['Tahun', (string) $detail->year],
                                ['Tajuk Entri Utama', $detail->main_entry_heading ?: '-'],
                                ['Subjek Dokumen', $detail->subject ?: '-'],
                                ['Tempat Penetapan', $detail->stipulated_place ?: '-'],
                                ['Tanggal Penetapan', $detail->stipulated_at ? $detail->stipulated_at->format('d-m-Y') : '-'],
                                ['Tanggal Pengundangan', $detail->promulgated_at ? $detail->promulgated_at->format('d-m-Y') : '-'],
                                ['Tanggal Berlaku Efektif', $detail->effective_at ? $detail->effective_at->format('d-m-Y') : '-'],
                                ['Sumber', $detail->source ?: '-'],
                                ['Bahasa', $detail->language ?: 'Indonesia'],
                                ['Bidang Hukum', $detail->legal_field ?: '-'],
                                ['Lokasi', $detail->location ?: '-'],
                                ['Status', $detail->statusLabel()],
                            ] as [$label, $value])
                                <div class="grid gap-1 px-4 py-3 odd:bg-stone-50/60 even:bg-white sm:grid-cols-[13rem_1rem_minmax(0,1fr)] sm:items-start">
                                    <dt class="font-semibold text-stone-500">{{ $label }}</dt>
                                    <dd class="hidden font-semibold text-stone-400 sm:block">:</dd>
                                    <dd class="font-medium text-stone-800">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    @if ($detail->abstract)
                        <div class="rounded-2xl border border-stone-200 bg-stone-50/60 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Abstrak / Ringkasan</p>
                            <p class="mt-1.5 text-sm leading-6 text-stone-700">{{ $detail->abstract }}</p>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Dokumen Peraturan</p>
                            @if ($detail->document_path)
                                <p class="mt-1 truncate text-sm font-semibold text-stone-800">
                                    {{ $detail->document_name ?: 'Dokumen Terlampir' }}
                                    @if ($detail->document_size)
                                        <span class="text-xs font-normal text-stone-500">({{ $formatBytes($detail->document_size) }})</span>
                                    @endif
                                </p>
                            @else
                                <p class="mt-1 text-sm text-stone-500">Belum ada berkas dokumen yang diunggah.</p>
                            @endif
                        </div>
                        @if ($detail->document_path)
                            <a href="{{ route('jdih.document.show', $detail->uid) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                <x-icon name="file" class="h-4 w-4" />
                                Lihat / Unduh Dokumen
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </x-modal>
    @endif

    {{-- Modal Tambah / Edit Dokumen JDIH --}}
    @if ($formOpen)
        <x-modal maxWidth="max-w-4xl">
            <form wire:submit="save" class="max-h-[90vh] overflow-y-auto">
                <header class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-stone-100 bg-white p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-600">JDIH Desa</p>
                        <h3 class="mt-0.5 text-xl font-bold text-stone-900">{{ $editingUid ? 'Ubah Dokumen Hukum' : 'Tambah Dokumen Hukum' }}</h3>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeForm" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <label class="sm:col-span-2 text-sm font-bold text-stone-700">
                        Judul Dokumen
                        <x-input class="mt-1" wire:model="form.title" placeholder="Contoh: Peraturan Desa tentang Retribusi Kebersihan" />
                        @error('form.title') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tipe Dokumen
                        <x-select class="mt-1" wire:model="form.document_type">
                            @foreach (\App\Models\JdihDocument::DOCUMENT_TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                        @error('form.document_type') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Status
                        <x-select class="mt-1" wire:model="form.status">
                            @foreach (\App\Models\JdihDocument::STATUSES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                        @error('form.status') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Nomor Peraturan
                        <x-input class="mt-1" wire:model="form.regulation_number" placeholder="Contoh: 01/PERDES/2026 atau -" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tahun
                        <x-input type="number" min="1945" max="2100" class="mt-1" wire:model="form.year" />
                        @error('form.year') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="sm:col-span-2 text-sm font-bold text-stone-700">
                        Tajuk Entri Utama
                        <x-input class="mt-1" wire:model="form.main_entry_heading" placeholder="Contoh: Pemerintah Desa Tobadak" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Subjek Dokumen
                        <x-input class="mt-1" wire:model="form.subject" placeholder="Contoh: RETRIBUSI - KEBERSIHAN DESA" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Bidang Hukum
                        <x-input class="mt-1" wire:model="form.legal_field" placeholder="Contoh: Hukum Administrasi Desa" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tempat Penetapan
                        <x-input class="mt-1" wire:model="form.stipulated_place" placeholder="Contoh: Tobadak" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tanggal Penetapan
                        <x-input type="date" class="mt-1" wire:model="form.stipulated_at" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tanggal Pengundangan
                        <x-input type="date" class="mt-1" wire:model="form.promulgated_at" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Tanggal Berlaku Efektif
                        <x-input type="date" class="mt-1" wire:model="form.effective_at" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Sumber
                        <x-input class="mt-1" wire:model="form.source" placeholder="Contoh: Lembaran Desa / Policy Brief" />
                    </label>

                    <label class="text-sm font-bold text-stone-700">
                        Bahasa
                        <x-input class="mt-1" wire:model="form.language" />
                        @error('form.language') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="sm:col-span-2 text-sm font-bold text-stone-700">
                        Lokasi
                        <x-input class="mt-1" wire:model="form.location" placeholder="Contoh: Kantor Desa Tobadak" />
                    </label>

                    <label class="sm:col-span-2 text-sm font-bold text-stone-700">
                        Abstrak / Ringkasan (opsional)
                        <x-textarea class="mt-1" rows="3" wire:model="form.abstract" placeholder="Ringkasan pokok muatan peraturan..." />
                    </label>

                    <div class="sm:col-span-2 rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                        <label class="block text-sm font-bold text-stone-700">
                            Upload Dokumen Peraturan (PDF, DOC, DOCX · maks 10 MB)
                            <input
                                type="file"
                                wire:model="documentFile"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                class="mt-2 block w-full rounded-xl border border-stone-200 bg-white p-2.5 text-sm text-stone-700"
                            />
                        </label>
                        <div wire:loading wire:target="documentFile" class="mt-2 text-xs font-semibold text-emerald-700">
                            Mengunggah berkas...
                        </div>
                        @if ($existingDocumentName && ! $documentFile)
                            <p class="mt-2 text-xs text-stone-500">
                                Berkas saat ini: <span class="font-semibold text-stone-700">{{ $existingDocumentName }}</span> (unggah berkas baru untuk mengganti).
                            </p>
                        @endif
                        @error('documentFile') <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <footer class="sticky bottom-0 flex justify-end gap-2 border-t border-stone-100 bg-white p-5 sm:px-6">
                    <x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="save,documentFile">
                        {{ $editingUid ? 'Simpan Perubahan' : 'Simpan Dokumen' }}
                    </x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
