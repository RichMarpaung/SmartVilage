@php
    $showcaseUrl = isset($village) && $village
        ? route('tourism.showcase', ['desa' => $village->uid])
        : route('tourism.showcase');
    $statusLabels = [
        'ACTIVE' => ['Buka / Aktif', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'TEMPORARILY_CLOSED' => ['Tutup Sementara', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'INACTIVE' => ['Tidak Aktif', 'bg-stone-100 text-stone-700 ring-stone-200'],
    ];
    $attractionTypeLabels = [
        'CULTURE' => 'Budaya',
        'ART' => 'Seni',
        'CRAFT' => 'Kerajinan',
        'AGRICULTURE' => 'Agrowisata / Pertanian',
        'FISHERY' => 'Bahari / Perikanan',
        'EDUCATION' => 'Edukasi',
        'OTHER' => 'Lainnya',
    ];
    $sourceTypeLabels = [
        'GUEST_BOOK' => 'Buku Kunjungan',
        'MANUAL_COUNTER' => 'Penghitung Manual',
        'OTHER' => 'Lainnya',
    ];
@endphp

<div class="space-y-6">
    <x-toast :message="$notice" :key="$flash" />

    @if(auth()->user()?->scope_type !== 'village')
        <section class="rounded-3xl border border-stone-100 bg-white p-5 shadow-sm">
            <x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa..." />
        </section>
    @endif

    @if(!$villageId)
        <section class="rounded-3xl border border-stone-100 bg-white p-12 text-center shadow-sm">
            <x-icon name="map" class="mx-auto h-10 w-10 text-emerald-500" />
            <h3 class="mt-4 text-lg font-bold">Pilih desa</h3>
            <p class="mt-1 text-sm text-stone-500">Pilih desa untuk melihat data pariwisata sesuai wilayah akses Anda.</p>
        </section>
    @elseif($section === 'tourism_dashboard')
        {{-- Banner Sektor Pariwisata Desa --}}
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-teal-900 to-sky-950 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-teal-100 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-teal-300 shadow-[0_0_8px_2px] shadow-teal-300/60"></span>
                        Pesona Wisata Desa{{ isset($village) && $village ? ' · '.$village->name : '' }}
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Pusat Data Pariwisata &amp; Rekreasi Desa</h2>
                    <p class="mt-1 text-xs text-teal-100/80 sm:text-sm">Pantau arus kunjungan wisatawan domestik dan mancanegara, fasilitas destinasi, atraksi budaya lokal, serta publikasi portal wisata.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-teal-200">Destinasi Terbuka</p>
                        <p class="text-xl font-bold">{{ $stats['destinations'] }} Lokasi</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-teal-200">Kunjungan Bulan Ini</p>
                        <p class="text-xl font-bold">{{ number_format($stats['total'], 0, ',', '.') }} Orang</p>
                    </div>
                    <a href="{{ $showcaseUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-2xl bg-amber-400 px-4 py-3 text-xs font-extrabold text-emerald-950 shadow-md transition hover:bg-amber-300">
                        <x-icon name="globe" class="h-4 w-4" />
                        <span>Lihat Portal Wisata Publik &rarr;</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Kartu Metrik Wisata --}}
        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Destinasi Aktif</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="map" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['destinations'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Objek wisata resmi terdaftar</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Atraksi Budaya / Rekreasi</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"><x-icon name="spark" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['attractions'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Pertunjukan &amp; wahana rekreasi</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Wisatawan Domestik</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="users" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-sky-800 tabular-nums">{{ number_format($stats['domestic'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Pengunjung lokal &amp; nusantara</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Wisatawan Mancanegara</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"><x-icon name="globe" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-amber-700 tabular-nums">{{ number_format($stats['international'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Pengunjung internasional / turis asing</p>
            </article>
        </section>

        {{-- Destinasi Terpopuler & Komposisi Kunjungan --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
            <section class="overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between border-b border-stone-100 p-5">
                    <div>
                        <h3 class="font-bold text-stone-900">Destinasi Terbanyak Dikunjungi</h3>
                        <p class="text-xs text-stone-500">Peringkat destinasi dengan kunjungan tertinggi bulan berjalan</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">Leaderboard</span>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse($stats['popular'] as $rank => $destination)
                        <div class="flex items-center justify-between px-5 py-3.5 transition hover:bg-stone-50/50">
                            <div class="flex items-center gap-3.5">
                                <span class="grid h-8 w-8 place-items-center rounded-xl text-xs font-extrabold {{ $rank === 0 ? 'bg-amber-100 text-amber-800 ring-1 ring-amber-300' : ($rank === 1 ? 'bg-stone-200 text-stone-700' : ($rank === 2 ? 'bg-amber-50 text-amber-900' : 'bg-stone-100 text-stone-400')) }}">
                                    {{ $rank + 1 }}
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-stone-800">{{ $destination['name'] }}</p>
                                    <p class="text-xs text-stone-400">Total rekap buku tamu &amp; penghitung manual</p>
                                </div>
                            </div>
                            <span class="text-base font-extrabold tabular-nums text-emerald-700">{{ number_format($destination['total'], 0, ',', '.') }} <span class="text-xs font-normal text-stone-400">wisatawan</span></span>
                        </div>
                    @empty
                        <p class="p-5 text-center text-sm text-stone-500">Belum ada rekapitulasi kunjungan bulan ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-[1.75rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <h3 class="font-bold text-stone-900">Komposisi Pengunjung</h3>
                <p class="text-xs text-stone-500">Perbandingan asal wisatawan terdata</p>

                @php
                    $totalWisata = max(1, $stats['total']);
                    $domPct = round(($stats['domestic'] / $totalWisata) * 100, 1);
                    $manPct = round(($stats['international'] / $totalWisata) * 100, 1);
                    $unclassPct = round(($stats['unclassified'] / $totalWisata) * 100, 1);
                @endphp

                <div class="mt-5 space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-semibold">
                            <span class="text-sky-700">Domestik ({{ $domPct }}%)</span>
                            <span class="text-stone-800">{{ number_format($stats['domestic'], 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full bg-sky-500" style="width: {{ $domPct }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs font-semibold">
                            <span class="text-amber-700">Mancanegara ({{ $manPct }}%)</span>
                            <span class="text-stone-800">{{ number_format($stats['international'], 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full bg-amber-500" style="width: {{ $manPct }}%"></div>
                        </div>
                    </div>
                    @if($stats['unclassified'] > 0)
                        <div>
                            <div class="flex justify-between text-xs font-semibold">
                                <span class="text-stone-500">Belum Terklasifikasi ({{ $unclassPct }}%)</span>
                                <span class="text-stone-800">{{ number_format($stats['unclassified'], 0, ',', '.') }}</span>
                            </div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full bg-stone-400" style="width: {{ $unclassPct }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 rounded-2xl bg-stone-50/80 p-3.5 text-xs text-stone-500">
                    <p class="font-semibold text-stone-700">Periode Aktif:</p>
                    <p class="mt-0.5">{{ \App\Support\LocalTime::now()->startOfMonth()->format('d/m/Y') }} sampai {{ \App\Support\LocalTime::now()->format('d/m/Y') }}</p>
                </div>
            </section>
        </div>
    @elseif($section === 'tourism_reports')
        <section class="overflow-hidden rounded-3xl border border-stone-100 bg-white shadow-sm">
            <div class="p-6">
                <h3 class="text-lg font-bold text-stone-900">Laporan Kunjungan Pariwisata</h3>
                <p class="mt-1 text-sm text-stone-500">Kategori pada laporan mengikuti kategori destinasi saat laporan dibuat. Rentang maksimal 366 hari.</p>
                <form method="GET" class="mt-5 grid gap-4 sm:grid-cols-3" action="{{ route('tourism.report.print') }}" target="_blank">
                    <input type="hidden" name="village_id" value="{{ $villageId }}">
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Mulai</span><x-input type="date" name="start" value="{{ \App\Support\LocalTime::now()->startOfMonth()->toDateString() }}" max="{{ $today }}" /></label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Sampai</span><x-input type="date" name="end" value="{{ $today }}" max="{{ $today }}" /></label>
                    <div class="flex items-end gap-2">
                        <x-button type="submit">Cetak PDF</x-button>
                        <x-button type="submit" variant="secondary" formaction="{{ route('tourism.report.download') }}">Unduh CSV</x-button>
                    </div>
                </form>
            </div>
        </section>
    @else
        <section class="overflow-hidden rounded-3xl border border-stone-100 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Pariwisata Desa</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ ['tourism_destinations' => 'Destinasi Wisata', 'tourism_attractions' => 'Atraksi Wisata', 'tourism_visits' => 'Rekap Kunjungan', 'tourism_audit' => 'Audit Pariwisata'][$section] }}</h3>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($section === 'tourism_destinations')
                        <a href="{{ $showcaseUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                            <x-icon name="globe" class="h-4 w-4" />
                            <span>Portal Publik</span>
                        </a>
                    @endif
                    @if($canManage && $section !== 'tourism_audit')
                        <x-button wire:click="openCreate">Tambah Data</x-button>
                    @endif
                </div>
            </div>

            <x-filter.bar>
                <x-filter.summary :from="$table['from']" :to="$table['to']" :total="$table['total']" />
                <x-filter.search wire:model.live.debounce.400ms="search" placeholder="Cari data..." />
                @if(in_array($section, ['tourism_destinations', 'tourism_attractions']))
                    <x-filter.select wire:model.live="archiveFilter">
                        <option value="active">Aktif</option>
                        <option value="archived">Diarsipkan</option>
                        <option value="all">Semua</option>
                    </x-filter.select>
                @endif
                @if($section === 'tourism_destinations')
                    <x-filter.select wire:model.live="statusFilter">
                        <option value="">Semua status</option>
                        <option value="ACTIVE">Buka / Aktif</option>
                        <option value="TEMPORARILY_CLOSED">Tutup sementara</option>
                        <option value="INACTIVE">Tidak aktif</option>
                    </x-filter.select>
                @elseif($section === 'tourism_visits')
                    <x-filter.select wire:model.live="statusFilter">
                        <option value="">Semua status</option>
                        <option value="RECORDED">Tercatat</option>
                        <option value="CANCELLED">Dibatalkan</option>
                    </x-filter.select>
                @endif
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="px-5 py-3 text-xs font-bold uppercase text-stone-400">#</th>
                            @foreach(match($section) {
                                'tourism_destinations' => ['Destinasi', 'Kategori & Tarif', 'Lokasi & Publikasi', 'Status'],
                                'tourism_attractions' => ['Atraksi', 'Destinasi', 'Jenis', 'Status'],
                                'tourism_visits' => ['Tanggal', 'Destinasi', 'Komposisi', 'Total / Status'],
                                default => ['Waktu', 'Aktivitas', 'Pelaksana', 'Keterangan']
                            } as $heading)
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.1em] text-stone-500">{{ $heading }}</th>
                            @endforeach
                            @if($section !== 'tourism_audit')
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-stone-500">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($table['rows'] as $row)
                            <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3 text-sm text-stone-400">{{ $table['from'] + $loop->index }}</td>
                                @if($section === 'tourism_destinations')
                                    @php
                                        [$stLabel, $stBadge] = $row->trashed()
                                            ? ['Diarsipkan', 'bg-rose-50 text-rose-700 ring-rose-200']
                                            : ($statusLabels[$row->operational_status] ?? [$row->operational_status, 'bg-stone-100 text-stone-700 ring-stone-200']);
                                    @endphp
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <strong class="text-stone-900">{{ $row->name }}</strong>
                                            @if($row->is_featured)
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Unggulan</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-stone-400">{{ $row->code }}@if($row->manager_name) · {{ $row->manager_name }}@endif</p>
                                    </td>
                                    <td class="px-5 py-3 text-sm">
                                        <p class="font-semibold text-stone-800">{{ $row->category->name }}</p>
                                        <p class="text-xs font-bold text-emerald-700">Tiket: {{ $row->formattedTicketPrice() }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-sm">
                                        <p class="line-clamp-1 text-stone-700">{{ $row->address }}</p>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-stone-400">
                                            <span>{{ $row->latitude }}, {{ $row->longitude }}</span>
                                            @if($row->is_published && !$row->trashed() && $row->operational_status === 'ACTIVE')
                                                <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Tampil di Portal</span>
                                            @else
                                                <span class="rounded bg-stone-100 px-1.5 py-0.5 text-[10px] font-semibold text-stone-500">Internal</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-sm">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $stBadge }}">{{ $stLabel }}</span>
                                    </td>
                                @elseif($section === 'tourism_attractions')
                                    <td class="px-5 py-3"><strong class="text-stone-900">{{ $row->name }}</strong><p class="text-xs text-stone-400">{{ $row->code }}</p></td>
                                    <td class="px-5 py-3 text-sm text-stone-700">{{ $row->destination->name }}</td>
                                    <td class="px-5 py-3 text-sm text-stone-700">{{ $attractionTypeLabels[$row->type] ?? str($row->type)->replace('_', ' ')->title() }}</td>
                                    <td class="px-5 py-3 text-sm">{{ $row->trashed() ? 'Diarsipkan' : ($row->is_active ? 'Aktif' : 'Tidak aktif') }}</td>
                                @elseif($section === 'tourism_visits')
                                    <td class="px-5 py-3 text-sm font-bold text-stone-900">{{ $row->visit_date->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 text-sm text-stone-700">{{ $row->destination->name }}</td>
                                    <td class="px-5 py-3 text-sm text-stone-700">{{ $row->domestic_count }} domestik · {{ $row->international_count }} mancanegara<p class="text-xs text-amber-700">{{ $row->unclassified_count }} belum terklasifikasi</p></td>
                                    <td class="px-5 py-3 text-sm"><strong>{{ number_format($row->total(), 0, ',', '.') }}</strong><p class="text-xs {{ $row->status === 'CANCELLED' ? 'text-rose-600' : 'text-emerald-700' }}">{{ $row->status === 'CANCELLED' ? 'Dibatalkan' : 'Tercatat' }}</p></td>
                                @else
                                    <td class="px-5 py-3 text-sm text-stone-600">{{ \App\Support\LocalTime::format($row->occurred_at) }}</td>
                                    <td class="px-5 py-3 text-sm font-bold text-stone-900">{{ str($row->action)->replace('_', ' ')->title() }}</td>
                                    <td class="px-5 py-3 text-sm text-stone-700">{{ $row->actor?->name ?? 'Sistem' }}</td>
                                    <td class="px-5 py-3 text-sm text-stone-500">{{ $row->description }}</td>
                                @endif

                                @if($section !== 'tourism_audit')
                                    <td class="px-5 py-3">
                                        <div class="flex justify-end gap-2">
                                            <x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">Detail</x-button>
                                            @if($canManage && (!($row instanceof \App\Models\TourismDailyVisit) || $row->status === 'RECORDED') && (!method_exists($row, 'trashed') || !$row->trashed()))
                                                <x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Ubah</x-button>
                                            @endif
                                            @if($canManage && $section === 'tourism_destinations')
                                                <x-button size="sm" variant="{{ $row->trashed() ? 'soft' : 'danger' }}" wire:click="openMutation('{{ $row->trashed() ? 'restore_destination' : 'archive_destination' }}', '{{ $row->uid }}')">{{ $row->trashed() ? 'Pulihkan' : 'Arsipkan' }}</x-button>
                                            @elseif($canManage && $section === 'tourism_attractions')
                                                <x-button size="sm" variant="{{ $row->trashed() ? 'soft' : 'danger' }}" wire:click="openMutation('{{ $row->trashed() ? 'restore_attraction' : 'archive_attraction' }}', '{{ $row->uid }}')">{{ $row->trashed() ? 'Pulihkan' : 'Arsipkan' }}</x-button>
                                            @elseif($canManage && $section === 'tourism_visits')
                                                @if($row->status === 'RECORDED')
                                                    <x-button size="sm" variant="soft" wire:click="openMutation('move_visit', '{{ $row->uid }}', {{ $row->lock_version }})">Koreksi Tujuan</x-button>
                                                @endif
                                                <x-button size="sm" variant="{{ $row->status === 'CANCELLED' ? 'soft' : 'danger' }}" wire:click="openMutation('{{ $row->status === 'CANCELLED' ? 'reactivate_visit' : 'cancel_visit' }}', '{{ $row->uid }}', {{ $row->lock_version }})">{{ $row->status === 'CANCELLED' ? 'Aktifkan' : 'Batalkan' }}</x-button>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="border-t border-stone-100 px-5 py-16 text-center">
                                    <x-icon name="map" class="mx-auto h-10 w-10 text-emerald-400" />
                                    <h4 class="mt-3 font-bold">{{ $search ? 'Tidak ada hasil' : 'Belum ada data' }}</h4>
                                    <p class="mt-1 text-sm text-stone-500">{{ $search ? 'Coba kata kunci atau filter lain.' : 'Tambahkan data pertama untuk desa ini.' }}</p>
                                    @if($canManage && !$search && $section !== 'tourism_audit')
                                        <x-button class="mt-4" wire:click="openCreate">Tambah Data</x-button>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4">
                <p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p>
                <div class="flex gap-2">
                    <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button>
                    <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button>
                </div>
            </div>
        </section>
    @endif

    {{-- Modal Form Tambah / Ubah --}}
    @if($formOpen)
        <x-modal max-width="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex items-start justify-between border-b p-5">
                <div>
                    <p class="text-xs font-bold uppercase text-emerald-700">{{ $editingUid ? 'Ubah' : 'Tambah' }} data</p>
                    <h3 class="text-xl font-bold">{{ ['destination' => 'Destinasi Wisata', 'attraction' => 'Atraksi Wisata', 'visit' => 'Rekap Kunjungan'][$formType] }}</h3>
                </div>
                <button type="button" wire:click="closeForm"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if($formType === 'destination')
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode *</span><x-input wire:model="form.code" placeholder="DST-01" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Destinasi *</span><x-input wire:model="form.name" placeholder="Contoh: Pantai Tobadak Indah" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Tagline / Slogan Singkat</span><x-input wire:model="form.tagline" placeholder="Contoh: Pesona pasir putih dan matahari terbenam di pesisir desa" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori *</span><x-select wire:model="form.tourism_category_id"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Operasional *</span><x-select wire:model="form.operational_status">@foreach(\App\Models\TourismDestination::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</x-select></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi</span><x-textarea wire:model="form.description" rows="3" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat / Lokasi *</span><x-textarea wire:model="form.address" rows="2" /></label>

                            {{-- Koordinat Peta WebGIS --}}
                            <div class="sm:col-span-2 space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Titik Koordinat Destinasi (WebGIS &amp; Portal Wisata)</p>
                                    <p class="mt-0.5 text-xs text-stone-500">Klik peta atau geser pin untuk menentukan titik lokasi destinasi secara akurat.</p>
                                </div>
                                @if($mapPickerOptions)
                                    <div wire:key="tourism-coord-picker-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from($mapPickerOptions) }}, latitude: $wire.entangle('form.latitude'), longitude: $wire.entangle('form.longitude') })" class="overflow-hidden rounded-2xl border border-stone-200">
                                        <div x-ref="map" wire:ignore class="h-60 w-full bg-stone-100"></div>
                                    </div>
                                @endif
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label><span class="mb-1 block text-xs font-bold text-stone-700">Latitude *</span><x-input type="number" step="0.0000001" min="-90" max="90" wire:model="form.latitude" placeholder="-2.1476500" /></label>
                                    <label><span class="mb-1 block text-xs font-bold text-stone-700">Longitude *</span><x-input type="number" step="0.0000001" min="-180" max="180" wire:model="form.longitude" placeholder="119.3398500" /></label>
                                </div>
                            </div>

                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jam Operasional</span><x-input wire:model="form.operating_hours" placeholder="Setiap hari 07.00–17.30 WITA" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tarif Tiket Masuk (Rp, isi 0 jika Gratis)</span><x-input type="number" min="0" wire:model="form.ticket_price" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan Tiket / Parkir</span><x-input wire:model="form.ticket_note" placeholder="Contoh: Anak di bawah 5 tahun gratis · Parkir motor Rp 3.000" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pengelola / Pokdarwis</span><x-input wire:model="form.manager_name" placeholder="Contoh: Pokdarwis Bahari Tobadak" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor WhatsApp Informasi</span><x-input wire:model="form.whatsapp_number" placeholder="0812xxxxxxxx" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Akun Instagram (Opsional)</span><x-input wire:model="form.instagram_handle" placeholder="wisata.tobadak" /></label>
                            <div class="flex flex-col justify-end gap-2">
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/50 px-3.5 py-2.5">
                                    <input type="checkbox" wire:model="form.is_published" class="h-4 w-4 rounded border-emerald-300 text-emerald-600">
                                    <span class="text-xs font-bold text-emerald-900">Tampilkan di Portal Wisata Publik</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50/50 px-3.5 py-2.5">
                                    <input type="checkbox" wire:model="form.is_featured" class="h-4 w-4 rounded border-amber-300 text-amber-600">
                                    <span class="text-xs font-bold text-amber-900">Tandai sebagai Destinasi Unggulan</span>
                                </label>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block">
                                    <span class="mb-2 block text-sm font-bold text-stone-700">Foto Sampul Wisata (1 Foto Utama)</span>
                                    <x-input type="file" wire:model="coverPhoto" accept=".jpg,.jpeg,.png,.webp" />
                                </label>
                                <span wire:loading wire:target="coverPhoto" class="mt-1 block text-xs font-medium text-emerald-700">Mengunggah foto sampul...</span>
                                @if($coverPhoto && str_starts_with((string) $coverPhoto->getMimeType(), 'image/'))
                                    <img src="{{ $coverPhoto->temporaryUrl() }}" alt="Pratinjau sampul" class="mt-2 h-36 w-full max-w-md rounded-2xl border border-stone-200 object-cover">
                                @elseif($editingUid && !empty($form['cover_photo_path']))
                                    <img src="{{ route('tourism.cover.show', $editingUid) }}" alt="Sampul saat ini" class="mt-2 h-36 w-full max-w-md rounded-2xl border border-stone-200 object-cover">
                                @endif
                            </div>
                            <fieldset class="sm:col-span-2">
                                <legend class="text-sm font-bold text-stone-700">Fasilitas Tersedia</legend>
                                <div class="mt-2 flex flex-wrap gap-3">
                                    @foreach(\App\Models\TourismDestination::FACILITIES as $value => $label)
                                        <label class="flex items-center gap-2 rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-1.5 text-sm">
                                            <input type="checkbox" wire:model="form.facilities" value="{{ $value }}" class="rounded border-stone-300 text-emerald-600">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alasan jika mirip dengan destinasi existing</span><x-textarea wire:model="form.duplicate_reason" rows="2" /></label>
                        @elseif($formType === 'attraction')
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Destinasi *</span><x-select wire:model="form.tourism_destination_id"><option value="">Pilih destinasi</option>@foreach($destinationOptions as $destination)<option value="{{ $destination->id }}">{{ $destination->name }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode *</span><x-input wire:model="form.code" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Atraksi *</span><x-input wire:model="form.name" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis *</span><x-select wire:model="form.type">@foreach($attractionTypeLabels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                            <label class="flex items-center gap-2 pt-8"><input type="checkbox" wire:model="form.is_active" class="rounded border-stone-300 text-emerald-600"> Atraksi aktif</label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi</span><x-textarea wire:model="form.description" rows="3" /></label>
                        @else
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Destinasi *</span><x-select wire:model="form.tourism_destination_id" :disabled="(bool) $editingUid"><option value="">Pilih destinasi</option>@foreach($destinationOptions as $destination)<option value="{{ $destination->id }}">{{ $destination->name }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal *</span><x-input type="date" wire:model="form.visit_date" max="{{ $today }}" :disabled="(bool) $editingUid" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Sumber *</span><x-select wire:model="form.source_type">@foreach($sourceTypeLabels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Wisatawan Domestik *</span><x-input type="number" min="0" wire:model="form.domestic_count" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Wisatawan Mancanegara *</span><x-input type="number" min="0" wire:model="form.international_count" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Belum Terklasifikasi *</span><x-input type="number" min="0" wire:model="form.unclassified_count" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Rujukan Pencatatan *</span><x-input wire:model="form.source_note" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea wire:model="form.notes" rows="2" /></label>
                            @if($editingUid)
                                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alasan Koreksi *</span><x-textarea wire:model="form.correction_reason" rows="2" /></label>
                            @endif
                        @endif
                        <div class="sm:col-span-2">
                            @foreach($errors->all() as $message)
                                <p class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t bg-white p-5">
                    <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Modal Detail --}}
    @if($detail)
        <x-modal max-width="max-w-4xl" class="max-h-[calc(100vh-2rem)] overflow-y-auto">
            @if($detail instanceof \App\Models\TourismDestination)
                @php
                    $coverFallbackMedia = !$detail->cover_photo_path ? $detail->media->first(fn ($m) => !$m->trashed()) : null;
                    $coverUrl = $detail->cover_photo_path
                        ? route('tourism.cover.show', $detail->uid)
                        : ($coverFallbackMedia ? route('tourism.media.show', $coverFallbackMedia->uid) : null);
                @endphp
                <div class="relative h-56 w-full overflow-hidden rounded-t-[1.6rem] bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900">
                    @if($coverUrl)
                        <img src="{{ $coverUrl }}" alt="Foto sampul {{ $detail->name }}" class="h-full w-full object-cover">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-stone-950/75 via-stone-950/20 to-transparent"></div>
                    @else
                        <div class="flex h-full w-full flex-col items-center justify-center text-emerald-100/80">
                            <x-icon name="map" class="h-10 w-10 text-emerald-200/70" />
                            <p class="mt-2 text-xs font-semibold">Foto sampul wisata belum diunggah</p>
                        </div>
                    @endif
                    <button type="button" wire:click="closeDetail" aria-label="Tutup"
                            class="absolute right-4 top-4 grid h-9 w-9 cursor-pointer place-items-center rounded-full bg-stone-950/50 text-white backdrop-blur transition hover:bg-stone-950/75">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                    <div class="absolute bottom-4 left-5 right-5 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="inline-flex rounded-full bg-emerald-500/90 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                {{ $detail->category?->name ?? 'Pariwisata Desa' }}
                            </span>
                            <h3 class="mt-1.5 text-xl font-bold text-white drop-shadow sm:text-2xl">{{ $detail->name }}</h3>
                            @if($detail->tagline)
                                <p class="mt-0.5 text-xs text-stone-100/90 drop-shadow">{{ $detail->tagline }}</p>
                            @endif
                        </div>
                        @if($canManage && !$detail->trashed())
                            <button type="button" wire:click="openCoverModal"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-white/90 px-3 py-1.5 text-xs font-bold text-stone-800 shadow transition hover:bg-white">
                                <x-icon name="pencil" class="h-3.5 w-3.5" /> {{ $detail->cover_photo_path ? 'Ganti Sampul' : 'Unggah Sampul' }}
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <div class="flex items-start justify-between border-b p-5">
                    <div>
                        <p class="text-xs font-bold uppercase text-emerald-700">Detail Pariwisata</p>
                        <h3 class="text-xl font-bold text-stone-900">{{ $detail->name ?? $detail->destination?->name }}</h3>
                    </div>
                    <button type="button" wire:click="closeDetail"><x-icon name="close" class="h-5 w-5" /></button>
                </div>
            @endif

            @if($detail instanceof \App\Models\TourismDestination)
                <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Kode &amp; Kategori</p><p class="mt-1 text-sm font-bold text-stone-900">{{ $detail->code }} · {{ $detail->category?->name ?? '—' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Status &amp; Publikasi</p><p class="mt-1 text-sm font-bold text-stone-900">{{ $detail->trashed() ? 'Diarsipkan' : ($statusLabels[$detail->operational_status][0] ?? $detail->operational_status) }} · {{ $detail->is_published ? 'Tampil di Portal' : 'Internal' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Tarif Tiket</p><p class="mt-1 text-sm font-bold text-emerald-700">{{ $detail->formattedTicketPrice() }}</p>@if($detail->ticket_note)<p class="mt-0.5 text-xs text-stone-500">{{ $detail->ticket_note }}</p>@endif</div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Jam Operasional</p><p class="mt-1 text-sm font-semibold text-stone-800">{{ $detail->operating_hours ?: 'Belum diisi' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Pengelola / Pokdarwis</p><p class="mt-1 text-sm font-semibold text-stone-800">{{ $detail->manager_name ?: 'Belum diisi' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4">
                        <p class="text-xs font-bold uppercase text-stone-400">Kontak &amp; Peta</p>
                        <div class="mt-1 flex flex-wrap gap-2">
                            @if($detail->whatsappUrl())
                                <a href="{{ $detail->whatsappUrl() }}" target="_blank" rel="noopener" class="text-xs font-bold text-emerald-700 underline">WhatsApp</a>
                            @endif
                            @if($detail->instagram_handle)
                                <span class="text-xs font-semibold text-stone-600">{{ '@'.$detail->instagram_handle }}</span>
                            @endif
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $detail->latitude }},{{ $detail->longitude }}" target="_blank" rel="noopener" class="text-xs font-bold text-sky-700 underline">Buka Google Maps</a>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-bold uppercase text-stone-400">Alamat &amp; Deskripsi</p>
                        <p class="mt-1 text-sm font-semibold text-stone-800">{{ $detail->address }}</p>
                        @if($detail->description)<p class="mt-1 text-xs leading-relaxed text-stone-600">{{ $detail->description }}</p>@endif
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2 lg:col-span-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase text-stone-400">Fasilitas &amp; Dokumentasi Pendukung</p>
                            @if($canManage)
                                <x-button variant="secondary" size="sm" wire:click="openCreateFacility">
                                    <x-icon name="file-plus" class="h-3.5 w-3.5" /> Tambah Fasilitas &amp; Dokumentasi
                                </x-button>
                            @endif
                        </div>

                        @if(!empty($detail->facilities))
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($detail->facilities ?? [] as $fCode)
                                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-stone-700 ring-1 ring-stone-200">{{ \App\Models\TourismDestination::FACILITIES[$fCode] ?? $fCode }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if($detail->facilityItems->isNotEmpty())
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach($detail->facilityItems as $facility)
                                    <div class="flex flex-col justify-between rounded-2xl border border-stone-200/80 bg-white p-3.5 shadow-sm">
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="inline-flex rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-100">{{ $facility->categoryLabel() }}</span>
                                                    <p class="mt-1 text-sm font-bold text-stone-900">{{ $facility->name }}</p>
                                                    @if($facility->distance_info)
                                                        <p class="text-xs font-medium text-stone-500">{{ $facility->distance_info }}</p>
                                                    @endif
                                                </div>
                                                @if($canManage)
                                                    <div class="flex shrink-0 gap-1">
                                                        <button type="button" wire:click="openEditFacility({{ $facility->id }})" class="cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-stone-600 hover:bg-stone-100">Ubah</button>
                                                        <button type="button" wire:click="deleteFacility({{ $facility->id }})" class="cursor-pointer rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                                    </div>
                                                @endif
                                            </div>
                                            @if($facility->description)
                                                <p class="mt-1.5 text-xs leading-relaxed text-stone-600">{{ $facility->description }}</p>
                                            @endif
                                        </div>

                                        @if($facility->document_path)
                                            <div class="mt-3 border-t border-stone-100 pt-2.5">
                                                @if($facility->isImageDocument())
                                                    <a href="{{ route('tourism.facility-document.show', $facility->uid) }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl border border-stone-200">
                                                        <img src="{{ route('tourism.facility-document.show', $facility->uid) }}" alt="Dokumentasi {{ $facility->name }}" class="h-28 w-full object-cover">
                                                    </a>
                                                @else
                                                    <a href="{{ route('tourism.facility-document.show', $facility->uid) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100 hover:bg-emerald-100">
                                                        <x-icon name="file" class="h-3.5 w-3.5" /> Lihat Dokumentasi ({{ $facility->document_name ?: 'Dokumen' }})
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif(empty($detail->facilities))
                            <p class="mt-2 text-xs text-stone-500">Belum ada fasilitas atau dokumentasi pendukung yang dicatat.</p>
                        @endif
                    </div>
                </div>

                <div class="border-t p-5">
                    <h4 class="font-bold text-stone-900">Atraksi Wisata</h4>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse($detail->attractions as $attraction)
                            <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold {{ $attraction->trashed() ? 'line-through opacity-50' : 'text-stone-700' }}">{{ $attraction->name }}</span>
                        @empty
                            <span class="text-sm text-stone-500">Belum ada atraksi.</span>
                        @endforelse
                    </div>
                </div>

                <div class="border-t p-5">
                    <h4 class="font-bold text-stone-900">Kunjungan Bulan Ini</h4>
                    <div class="mt-3 space-y-2">
                        @forelse($detail->visits as $visit)
                            <div class="flex justify-between rounded-xl bg-stone-50 px-3 py-2 text-sm">
                                <span>{{ $visit->visit_date->format('d/m/Y') }} · {{ $visit->status === 'CANCELLED' ? 'Dibatalkan' : 'Tercatat' }}</span>
                                <strong>{{ number_format($visit->total(), 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <p class="text-sm text-stone-500">Belum ada rekap kunjungan.</p>
                        @endforelse
                    </div>
                    <p class="mt-4 text-xs font-bold uppercase text-stone-400">Tidak ada catatan bulan ini</p>
                    <p class="mt-1 text-sm text-stone-500">{{ $missingVisitDates ? implode(', ', $missingVisitDates) : 'Semua tanggal sampai hari ini memiliki rekap aktif.' }}</p>
                    <p class="mt-1 text-xs text-stone-400">Label ini tidak menyatakan tunggakan atau nol kunjungan.</p>
                </div>

                <div class="border-t p-5">
                    <h4 class="font-bold text-stone-900">Galeri Foto</h4>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        @foreach($detail->media as $medium)
                            <div class="overflow-hidden rounded-2xl border {{ $medium->trashed() ? 'opacity-50' : '' }}">
                                <img class="h-32 w-full object-cover" src="{{ route('tourism.media.show', $medium->uid) }}" alt="{{ $medium->caption ?? $detail->name }}">
                                <div class="p-2 text-xs">
                                    <p>{{ $medium->caption ?? 'Tanpa keterangan' }}</p>
                                    @if($canManage)
                                        <button type="button" class="mt-2 font-bold text-emerald-700" wire:click="openMutation('{{ $medium->trashed() ? 'restore_media' : 'archive_media' }}', '{{ $medium->uid }}')">{{ $medium->trashed() ? 'Pulihkan' : 'Arsipkan' }}</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($canManage && !$detail->trashed())
                        <form wire:submit="uploadPhoto" class="mt-4 grid gap-3 sm:grid-cols-3">
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="text-sm">
                            <x-input wire:model="photoCaption" placeholder="Keterangan foto" />
                            <x-button type="submit">Tambah Foto</x-button>
                        </form>
                    @endif
                </div>
            @elseif($detail instanceof \App\Models\TourismAttraction)
                <div class="grid gap-3 p-5 sm:grid-cols-2">
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Kode</p><p class="mt-1 text-sm font-bold text-stone-900">{{ $detail->code }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Destinasi</p><p class="mt-1 text-sm font-bold text-stone-900">{{ $detail->destination?->name ?? '—' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Jenis Atraksi</p><p class="mt-1 text-sm font-semibold text-stone-800">{{ $attractionTypeLabels[$detail->type] ?? $detail->type }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Status</p><p class="mt-1 text-sm font-semibold text-stone-800">{{ $detail->trashed() ? 'Diarsipkan' : ($detail->is_active ? 'Aktif' : 'Tidak Aktif') }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Deskripsi</p><p class="mt-1 text-sm text-stone-700">{{ $detail->description ?: '—' }}</p></div>
                </div>
            @elseif($detail instanceof \App\Models\TourismDailyVisit)
                <div class="grid gap-3 p-5 sm:grid-cols-2">
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Tanggal Kunjungan</p><p class="mt-1 text-sm font-bold text-stone-900">{{ $detail->visit_date->format('d/m/Y') }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Status</p><p class="mt-1 text-sm font-bold {{ $detail->status === 'CANCELLED' ? 'text-rose-600' : 'text-emerald-700' }}">{{ $detail->status === 'CANCELLED' ? 'Dibatalkan' : 'Tercatat' }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Komposisi Pengunjung</p><p class="mt-1 text-sm font-semibold text-stone-800">Domestik: {{ $detail->domestic_count }} · Mancanegara: {{ $detail->international_count }} · Belum Terklasifikasi: {{ $detail->unclassified_count }}</p></div>
                    <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">Sumber Data</p><p class="mt-1 text-sm font-semibold text-stone-800">{{ $sourceTypeLabels[$detail->source_type] ?? $detail->source_type }} — {{ $detail->source_note }}</p></div>
                    @if($detail->notes)
                        <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Catatan</p><p class="mt-1 text-sm text-stone-700">{{ $detail->notes }}</p></div>
                    @endif
                    @if($detail->cancellation_reason)
                        <div class="rounded-2xl bg-rose-50 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase text-rose-500">Alasan Pembatalan</p><p class="mt-1 text-sm text-rose-800">{{ $detail->cancellation_reason }}</p></div>
                    @endif
                </div>
            @endif
        </x-modal>
    @endif

    {{-- Modal Konfirmasi Mutasi --}}
    @if($mutationOpen)
        <x-modal max-width="max-w-lg">
            <div class="border-b p-5"><h3 class="text-xl font-bold">Konfirmasi perubahan</h3></div>
            <form wire:submit="applyMutation" class="space-y-4 p-5">
                @if($mutationType === 'move_visit')
                    <label><span class="mb-2 block text-sm font-bold">Destinasi tujuan</span><x-select wire:model="mutationTargetDestinationId"><option value="">Pilih destinasi</option>@foreach($destinationOptions as $destination)<option value="{{ $destination->id }}">{{ $destination->name }}</option>@endforeach</x-select></label>
                    <label><span class="mb-2 block text-sm font-bold">Tanggal tujuan</span><x-input type="date" wire:model="mutationTargetDate" max="{{ $today }}" /></label>
                @endif
                <label><span class="mb-2 block text-sm font-bold">Alasan</span><x-textarea wire:model="mutationReason" rows="4" /></label>
                @foreach($errors->all() as $message)
                    <p class="text-sm font-semibold text-rose-600">{{ $message }}</p>
                @endforeach
                <div class="flex justify-end gap-3">
                    <x-button variant="secondary" wire:click="closeMutation">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Modal Unggah / Ganti Foto Sampul Wisata --}}
    @if($coverModalOpen && $detail instanceof \App\Models\TourismDestination)
        <x-modal max-width="max-w-lg">
            <form wire:submit="saveCoverPhoto" class="flex flex-col">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5">
                    <div>
                        <h3 class="text-xl font-bold text-stone-900">{{ $detail->cover_photo_path ? 'Ganti Foto Sampul' : 'Unggah Foto Sampul' }}</h3>
                        <p class="mt-1 text-sm text-stone-500">Pilih 1 foto utama untuk sampul destinasi <strong>{{ $detail->name }}</strong>.</p>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeCoverModal" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>
                <div class="space-y-4 p-5">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">File Foto Sampul (JPG, PNG, WebP · maks. 5 MB) *</span>
                        <x-input type="file" wire:model="coverPhoto" accept=".jpg,.jpeg,.png,.webp" />
                    </label>
                    <span wire:loading wire:target="coverPhoto" class="block text-xs font-medium text-emerald-700">Mengunggah foto sampul...</span>
                    @error('coverPhoto') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                    @if($coverPhoto && str_starts_with((string) $coverPhoto->getMimeType(), 'image/'))
                        <img src="{{ $coverPhoto->temporaryUrl() }}" alt="Pratinjau sampul baru" class="h-44 w-full rounded-2xl border border-stone-200 object-cover">
                    @elseif($detail->cover_photo_path)
                        <img src="{{ route('tourism.cover.show', $detail->uid) }}" alt="Sampul saat ini" class="h-44 w-full rounded-2xl border border-stone-200 object-cover">
                    @endif
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-4">
                    <x-button type="button" variant="secondary" wire:click="closeCoverModal">Batal</x-button>
                    <x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="coverPhoto">Simpan Sampul</x-button>
                </footer>
            </form>
        </x-modal>
    @endif

    {{-- Modal Form Fasilitas & Dokumentasi Wisata --}}
    @if($facilityModalOpen)
        <x-modal max-width="max-w-xl">
            <form wire:submit="saveFacility" class="flex max-h-[85vh] flex-col">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5">
                    <div>
                        <h3 class="text-xl font-bold text-stone-900">{{ $editingFacilityId ? 'Ubah Fasilitas Wisata' : 'Tambah Fasilitas & Dokumentasi' }}</h3>
                        <p class="mt-1 text-sm text-stone-500">Catat fasilitas pendukung seperti hotel terdekat, homestay, parkir, toilet, beserta dokumentasinya.</p>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="closeFacilityModal" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>
                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kategori Fasilitas *</span>
                        <x-select wire:model="facilityCategory">
                            @foreach(\App\Models\TourismFacility::CATEGORIES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Fasilitas *</span>
                            <x-input type="text" wire:model="facilityName" placeholder="Contoh: Hotel Melati Tobadak" />
                            @error('facilityName') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jarak / Lokasi</span>
                            <x-input type="text" wire:model="facilityDistance" placeholder="Contoh: 500 m dari pintu masuk" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Keterangan / Kapasitas / Kontak</span>
                        <x-textarea wire:model="facilityDescription" rows="3" placeholder="Informasi tarif, kapasitas, jam layanan, atau kontak pengelola" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Dokumentasi Fasilitas (Foto / PDF, maks. 5 MB)</span>
                        <x-input type="file" wire:model="facilityDocument" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                        <span wire:loading wire:target="facilityDocument" class="mt-1 block text-xs font-medium text-emerald-700">Mengunggah dokumentasi...</span>
                        @error('facilityDocument') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        @if($existingFacilityDocUid)
                            <p class="mt-1.5 text-xs text-stone-500">
                                Dokumentasi tersimpan:
                                <a href="{{ route('tourism.facility-document.show', $existingFacilityDocUid) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-700 hover:underline">
                                    {{ $existingFacilityDocName ?: 'Lihat Dokumentasi' }}
                                </a>
                            </p>
                        @endif
                    </label>
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-4">
                    <x-button type="button" variant="secondary" wire:click="closeFacilityModal">Batal</x-button>
                    <x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="facilityDocument">Simpan Fasilitas</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
