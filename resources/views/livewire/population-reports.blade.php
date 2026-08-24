<div class="space-y-6">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <header class="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Laporan Kependudukan</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Tampilkan rekap data sesuai cakupan wilayah, jenis laporan, dan periode yang dibutuhkan.</p>
            </div>

            @if($canExport)
                <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:justify-end">
                    <x-button variant="soft" :href="$printUrl" target="_blank" class="whitespace-nowrap"><x-icon name="file" class="h-4 w-4" /> Cetak</x-button>
                    <x-button :href="$downloadUrl" class="whitespace-nowrap"><x-icon name="download" class="h-4 w-4" /> Unduh CSV</x-button>
                    <x-button variant="soft" wire:click="queueExport('csv')" class="whitespace-nowrap"><x-icon name="clock" class="h-4 w-4" /> Antrekan CSV</x-button>
                    <x-button variant="soft" wire:click="queueExport('xlsx')" class="whitespace-nowrap"><x-icon name="chart" class="h-4 w-4" /> Antrekan Excel</x-button>
                </div>
            @endif
        </header>

        @if($exportNotice)<div class="mx-5 mb-4 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 sm:mx-6">{{ $exportNotice }}</div>@endif
        @if($canExport && $exports->isNotEmpty())
            <div class="mx-5 mb-5 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:mx-6">
                <div class="flex flex-wrap items-center justify-between gap-2"><div><h3 class="text-sm font-bold text-stone-800">Ekspor Privat Terbaru</h3><p class="mt-0.5 text-xs text-stone-500">Berkas kedaluwarsa dan dihapus otomatis setelah 7 hari.</p></div><span class="text-xs font-semibold text-stone-400">Worker queue diperlukan di produksi</span></div>
                <div class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach($exports as $export)
                        <article class="rounded-xl bg-white p-3 ring-1 ring-stone-100"><div class="flex items-center justify-between gap-2"><span class="text-xs font-bold text-stone-700">{{ strtoupper($export->format) }} · {{ $export->filters['type'] ?? '-' }}</span><x-workflow-status :status="$export->status" context="export" compact /></div><p class="mt-2 text-xs text-stone-400">{{ $export->row_count !== null ? number_format($export->row_count, 0, ',', '.').' baris' : 'Menunggu proses' }}</p>@if($export->status === 'COMPLETED' && $export->expires_at?->isFuture())<a href="{{ route('report-exports.download', $export->uid) }}" class="mt-2 inline-flex text-xs font-bold text-emerald-700 hover:underline">Unduh berkas privat</a>@elseif($export->status === 'FAILED')<p class="mt-2 line-clamp-2 text-xs text-rose-600">{{ $export->error_message }}</p>@endif</article>
                    @endforeach
                </div>
            </div>
        @endif

        @unless($canExport)
            <div class="mx-5 mb-5 flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:mx-6">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-white text-amber-600"><x-icon name="lock" class="h-4 w-4" /></span>
                <div><p class="font-bold">Ekspor laporan tidak tersedia</p><p class="mt-0.5 text-xs leading-5 text-amber-800">Akun ini hanya dapat melihat laporan. Hubungi administrator jika Anda memerlukan akses cetak atau unduh.</p></div>
            </div>
        @endunless

        <div class="border-t border-stone-100 bg-stone-50/55 p-5 sm:p-6">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-[minmax(15rem,1.15fr)_minmax(10rem,0.7fr)_minmax(10rem,0.7fr)_minmax(15rem,1fr)]">
                <label class="block min-w-0">
                    <span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Jenis Laporan</span>
                    <x-select wire:model.live="type">
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-select>
                </label>

                <label class="block min-w-0">
                    <span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Dari Tanggal</span>
                    <x-input type="date" wire:model.live="periodStart" />
                </label>

                <label class="block min-w-0">
                    <span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Sampai Tanggal</span>
                    <x-input type="date" wire:model.live="periodEnd" />
                </label>

                <label class="block min-w-0">
                    <span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Pencarian</span>
                    <span class="relative block">
                        <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-stone-400" />
                        <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari NIK, nama, nomor KK..." class="pl-11 pr-10" />
                        <span wire:loading wire:target="search" class="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></span>
                    </span>
                </label>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-stone-200/70 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="baris laporan" />
                <button type="button" wire:click="resetFilters" class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold text-stone-500 transition hover:bg-white hover:text-emerald-700"><x-icon name="refresh" class="h-3.5 w-3.5" /> Atur Ulang Filter</button>
            </div>

            @if($table['total'] > $pdfRowLimit)
                <div class="mt-4 rounded-2xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm text-sky-800"><strong>Data besar:</strong> PDF dibatasi {{ number_format($pdfRowLimit, 0, ',', '.') }} baris. Gunakan Antrekan CSV atau Antrekan Excel untuk seluruh {{ number_format($table['total'], 0, ',', '.') }} baris.</div>
            @endif

            @if($errors->any())
                <div class="mt-4 flex items-center gap-2 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700"><x-icon name="alert" class="h-4 w-4 shrink-0" /> {{ $errors->first() }}</div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[72rem] w-full">
                <thead>
                    <tr class="border-y border-stone-100 bg-white text-left">
                        @foreach($headers as $header)
                            <th class="whitespace-nowrap px-5 py-3.5 text-xs font-bold uppercase tracking-[0.08em] text-stone-500">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($table['rows'] as $row)
                        <tr class="border-b border-stone-100 transition hover:bg-emerald-50/40">
                            @foreach($row as $cell)
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-stone-700">{{ $cell === null || $cell === '' ? '-' : $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ max(1, count($headers)) }}" class="px-5 py-16 text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-stone-100 text-stone-500"><x-icon name="file" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-700">Tidak ada data laporan</p><p class="mt-1 text-sm text-stone-400">Ubah periode atau pencarian untuk melihat data lain.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($table['lastPage'] > 1)
            <footer class="flex flex-col gap-3 border-t border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-stone-500">Halaman <span class="font-bold text-stone-700">{{ $table['page'] }}</span> dari {{ $table['lastPage'] }}</p>
                <div class="flex gap-2"><x-button variant="soft" size="sm" wire:click="previousPage" :disabled="$table['page'] === 1">Sebelumnya</x-button><x-button variant="soft" size="sm" wire:click="nextPage" :disabled="$table['page'] === $table['lastPage']">Berikutnya</x-button></div>
            </footer>
        @endif
    </section>
</div>
