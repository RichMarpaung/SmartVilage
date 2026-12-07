@php
    $sectionMeta = [
        'public_service_dashboard' => ['Pelayanan Publik', 'Pusat pengelolaan permohonan surat, verifikasi berkas, dan layanan administrasi masyarakat dalam satu antrean terpadu.'],
        'public_service_applications' => ['Permohonan Layanan', 'Telusuri dan kelola pengajuan permohonan surat dari satu antrean terpadu.'],
        'public_service_verification' => ['Verifikasi Berkas', 'Permohonan baru yang perlu diperiksa dan diverifikasi oleh operator pelayanan.'],
        'public_service_approval' => ['Menunggu Tanda Tangan', 'Permohonan terverifikasi yang menunggu tanda tangan pejabat yang ditugaskan.'],
        'public_service_documents' => ['Dokumen Terbit', 'Permohonan selesai yang dokumennya sudah disetujui dan dapat dicetak.'],
    ][$section] ?? ['Pelayanan Publik', 'Pusat pengelolaan permohonan surat dan layanan administrasi masyarakat.'];

    $statusLabels = [
        'PENDING' => 'Menunggu Verifikasi',
        'VERIFIED' => 'Menunggu Tanda Tangan',
        'APPROVED' => 'Diterbitkan',
        'REJECTED' => 'Perlu Perbaikan',
        'DRAFT' => 'Draft',
        'SIGNED' => 'Menunggu Penomoran',
    ];

    $statCards = [
        ['label' => 'Semua Permohonan', 'status' => '', 'value' => $stats['total'], 'icon' => 'file', 'classes' => 'bg-stone-100 text-stone-600'],
        ['label' => 'Draft', 'status' => 'DRAFT', 'value' => $stats['draft'], 'icon' => 'file', 'classes' => 'bg-stone-100 text-stone-600'],
        ['label' => 'Menunggu Penomoran', 'status' => 'SIGNED', 'value' => $stats['signed'], 'icon' => 'clock', 'classes' => 'bg-sky-50 text-sky-600'],
        ['label' => 'Menunggu Verifikasi', 'status' => 'PENDING', 'value' => $stats['pending'], 'icon' => 'clock', 'classes' => 'bg-amber-50 text-amber-600'],
        ['label' => 'Menunggu Tanda Tangan', 'status' => 'VERIFIED', 'value' => $stats['verified'], 'icon' => 'shield', 'classes' => 'bg-sky-50 text-sky-600'],
        ['label' => 'Diterbitkan', 'status' => 'APPROVED', 'value' => $stats['approved'], 'icon' => 'check', 'classes' => 'bg-emerald-50 text-emerald-600'],
        ['label' => 'Perlu Perbaikan', 'status' => 'REJECTED', 'value' => $stats['rejected'], 'icon' => 'alert', 'classes' => 'bg-rose-50 text-rose-600'],
    ];
@endphp

<div class="space-y-5" x-data="{ activeTab: 'queue' }">
    <x-toast :notice="$notice" />
    {{-- Header Banner --}}
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Pelayanan Publik</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">{{ $sectionMeta[0] }}</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">{{ $sectionMeta[1] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if(auth()->user()->hasPermission('profil_desa.manage') || auth()->user()->hasPermission('profil_desa.approve'))
                    <x-button variant="secondary" :href="route('dashboard', ['page' => 'public_service_numbers'])"><x-icon name="settings" class="h-4 w-4" /> Pengaturan Nomor Surat</x-button>
                @endif
                @if($canVerify && $stats['pending'] > 0)
                    <button type="button" wire:click="setStatusFilter('PENDING')" @click="activeTab = 'queue'" class="inline-flex items-center gap-2 rounded-2xl bg-amber-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-amber-600/20 transition hover:bg-amber-700">
                        <x-icon name="clock" class="h-4 w-4" /> {{ $stats['pending'] }} perlu diverifikasi
                    </button>
                @elseif($canApprove && $stats['verified'] > 0)
                    <button type="button" wire:click="setStatusFilter('VERIFIED')" @click="activeTab = 'queue'" class="inline-flex items-center gap-2 rounded-2xl bg-sky-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-sky-600/20 transition hover:bg-sky-700">
                        <x-icon name="shield" class="h-4 w-4" /> {{ $stats['verified'] }} perlu disetujui
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- Navigasi Tab Terpadu (Antrean Permohonan | Ringkasan Status | Katalog Layanan Surat) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200/80">
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="activeTab = 'queue'"
                    :class="activeTab === 'queue' ? 'border-emerald-600 text-emerald-700 bg-white shadow-sm ring-1 ring-stone-900/5' : 'border-transparent text-stone-500 hover:text-stone-800 hover:bg-white/50'"
                    class="inline-flex items-center gap-2 rounded-t-2xl border-b-2 px-5 py-3 text-sm font-bold transition">
                <x-icon name="file" class="h-4 w-4" />
                <span>Antrean Permohonan</span>
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">{{ $table['total'] }}</span>
            </button>
            <button type="button" @click="activeTab = 'summary'"
                    :class="activeTab === 'summary' ? 'border-emerald-600 text-emerald-700 bg-white shadow-sm ring-1 ring-stone-900/5' : 'border-transparent text-stone-500 hover:text-stone-800 hover:bg-white/50'"
                    class="inline-flex items-center gap-2 rounded-t-2xl border-b-2 px-5 py-3 text-sm font-bold transition">
                <x-icon name="chart" class="h-4 w-4" />
                <span>Ringkasan Status</span>
                <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-bold text-stone-600">7 Status</span>
            </button>
            <button type="button" @click="activeTab = 'catalog'"
                    :class="activeTab === 'catalog' ? 'border-emerald-600 text-emerald-700 bg-white shadow-sm ring-1 ring-stone-900/5' : 'border-transparent text-stone-500 hover:text-stone-800 hover:bg-white/50'"
                    class="inline-flex items-center gap-2 rounded-t-2xl border-b-2 px-5 py-3 text-sm font-bold transition">
                <x-icon name="spark" class="h-4 w-4" />
                <span>Katalog Layanan Surat</span>
                <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-bold text-stone-600">{{ count($serviceCatalog) }}</span>
            </button>
        </div>
        @if($statusFilter !== '' || $serviceFilter !== '' || $search !== '')
            <div class="pb-2">
                <button type="button" wire:click="resetFilters" class="inline-flex items-center gap-1.5 rounded-xl bg-stone-100 px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:bg-rose-50 hover:text-rose-600">
                    <x-icon name="close" class="h-3.5 w-3.5" />
                    Reset Semua Filter
                </button>
            </div>
        @endif
    </div>

    {{-- SUB-TAB 1: Antrean Permohonan (Data Penduduk Pattern dengan Filter Bersusun ke Samping) --}}
    <div x-show="activeTab === 'queue'" class="space-y-6">
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6 sm:py-4">
                <div>
                    <h3 class="text-lg font-bold text-stone-900">Antrean & Riwayat Permohonan</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Satu antrean terpadu untuk seluruh layanan permohonan surat masyarakat.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="activeTab = 'summary'" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 whitespace-nowrap shrink-0">
                        <x-icon name="chart" class="h-3.5 w-3.5 text-emerald-600" />
                        <span>Lihat Ringkasan 7 Status</span>
                    </button>
                </div>
            </div>

            {{-- Filter Bar: Bersusun ke Samping (Horizontal Toolbar) --}}
            <div class="border-t border-stone-100 bg-white px-5 py-3 sm:px-6">
                <div class="flex items-center gap-3 w-full" style="display: flex; flex-direction: row; align-items: center; gap: 0.75rem; width: 100%;">
                    <div class="flex-1 min-w-0" style="flex: 1 1 0%; min-width: 0;">
                        <x-filter.search wire:model.live.debounce.500ms="search" placeholder="Cari nomor, pemohon, subjek, desa..." label="Cari permohonan" loading-target="search" />
                    </div>
                    <div class="shrink-0" style="width: 240px; min-width: 180px; flex-shrink: 0;">
                        <x-filter.select wire:model.live="serviceFilter" label="Jenis layanan">
                            <option value="">Semua Layanan</option>
                            @foreach($serviceCatalog as $catalogOption)
                                <option value="{{ $catalogOption['code'] }}">{{ $catalogOption['name'] }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                    <div class="shrink-0" style="width: 210px; min-width: 160px; flex-shrink: 0;">
                        <x-filter.select wire:model.live="statusFilter" label="Tahap proses">
                            <option value="">Semua Tahap</option>
                            @foreach($statusLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                </div>
            </div>

            {{-- Summary & Active Filter Indicators Bar --}}
            <div class="border-t border-stone-100 bg-stone-50/60 px-5 py-2.5 sm:px-6 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" />
                @if($statusFilter !== '' || $serviceFilter !== '' || $search !== '')
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-stone-400">Filter aktif:</span>
                        @if($search !== '')
                            <span class="inline-flex items-center gap-1 rounded-lg bg-stone-200/80 px-2 py-0.5 font-medium text-stone-700">"{{ $search }}"</span>
                        @endif
                        @if($serviceFilter !== '')
                            <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-100 px-2 py-0.5 font-medium text-emerald-800">{{ $serviceFilter }}</span>
                        @endif
                        @if($statusFilter !== '')
                            <span class="inline-flex items-center gap-1 rounded-lg bg-sky-100 px-2 py-0.5 font-medium text-sky-800">{{ $statusLabels[$statusFilter] ?? $statusFilter }}</span>
                        @endif
                        <button type="button" wire:click="resetFilters" class="inline-flex items-center gap-1 text-rose-600 hover:underline font-semibold ml-1">
                            <x-icon name="close" class="h-3 w-3" /> Hapus filter
                        </button>
                    </div>
                @endif
            </div>

            {{-- Tabel Data --}}
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wide text-stone-400">
                        <tr>
                            <th class="px-5 py-3">Layanan</th>
                            <th class="px-5 py-3">Pemohon / Subjek</th>
                            <th class="px-5 py-3">Wilayah</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Diajukan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($table['rows'] as $item)
                            <tr class="odd:bg-stone-50/30 transition hover:bg-emerald-50/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                            <x-icon :name="$item['icon']" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <p class="font-bold text-stone-800">{{ $item['serviceLabel'] }}</p>
                                            <p class="mt-0.5 text-xs text-stone-400">{{ $item['number'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-stone-800">{{ $item['subject'] }}</p>
                                    <p class="mt-0.5 text-xs text-stone-400">Diajukan oleh {{ $item['submitter'] }}</p>
                                </td>
                                <td class="px-5 py-4 text-stone-600">{{ $item['village'] }}</td>
                                <td class="px-5 py-4">
                                    <x-workflow-status :status="$item['display_status'] ?? $item['status']" :context="$item['status_context'] ?? 'public_service'" :label="isset($item['display_status']) ? null : ($statusLabels[$item['status']] ?? null)" />
                                </td>
                                <td class="px-5 py-4 text-stone-500">{{ $item['date']->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if(($item['is_outgoing'] ?? false) && in_array($item['status'], ['PENDING', 'DRAFT'], true))
                                            @if($canVerify)
                                                <button type="button" wire:click="promptRespondOrder('{{ $item['uid'] }}')"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-emerald-600/30 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-800 shadow-sm hover:bg-emerald-100 transition">
                                                    <x-icon name="check" class="h-3.5 w-3.5 text-emerald-700" /> Jawab & Balas
                                                </button>
                                            @endif
                                        @elseif(($item['is_outgoing'] ?? false) && $item['status'] === 'VERIFIED')
                                            @if($canApprove)
                                                <button type="button" wire:click="promptApproveOrder('{{ $item['uid'] }}')"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-sky-600/30 bg-sky-50 px-2.5 py-1.5 text-xs font-bold text-sky-800 shadow-sm hover:bg-sky-100 transition">
                                                    <x-icon name="shield" class="h-3.5 w-3.5 text-sky-700" /> ACC & TTE
                                                </button>
                                            @endif
                                        @elseif(($item['is_outgoing'] ?? false) && in_array($item['status'], ['APPROVED', 'SIGNED', 'NUMBERED', 'DISTRIBUTED'], true))
                                            <a href="{{ $item['print_url'] ?? route('outgoing-letters.print', $item['uid']) }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                                                <x-icon name="document" class="h-3.5 w-3.5" /> Cetak Balasan
                                            </a>
                                        @endif
                                        <button type="button" wire:click="openDetailModal('{{ $item['uid'] }}', '{{ $item['service'] }}')" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                                            <x-icon name="eye" class="h-3.5 w-3.5 text-stone-500" /> Detail & Proses
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-400">
                                        <x-icon name="file" class="h-6 w-6" />
                                    </div>
                                    <p class="mt-3 font-bold text-stone-700">Tidak ada permohonan</p>
                                    <p class="mt-1 text-sm text-stone-400">Belum ada permohonan yang sesuai dengan filter atau tahapan yang dipilih.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Explicit Pagination footer --}}
            <div class="flex items-center justify-between gap-4 border-t border-stone-100 p-4 text-sm text-stone-500">
                <p>Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button>
                </div>
            </div>
        </section>
    </div>

    {{-- SUB-TAB 2: Ringkasan Status & Statistik (Card Semua Permohonan dan Lainnya) --}}
    <div x-show="activeTab === 'summary'" class="space-y-6">
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-stone-900">Ringkasan Status Permohonan</h3>
                    <p class="mt-1 text-sm text-stone-500">Distribusi seluruh permohonan surat masyarakat. Klik salah satu kartu untuk langsung memfilter antrean.</p>
                </div>
                <button type="button" @click="activeTab = 'queue'" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">
                    <x-icon name="file" class="h-4 w-4" /> Buka Antrean Permohonan
                </button>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                @foreach($statCards as $card)
                    @php
                        $isActive = $statusFilter === $card['status'];
                    @endphp
                    <button type="button"
                            wire:click="setStatusFilter('{{ $card['status'] }}')"
                            @click="activeTab = 'queue'"
                            class="group relative flex flex-col justify-between rounded-3xl border p-5 text-left transition duration-200 hover:-translate-y-1 hover:shadow-md cursor-pointer {{ $isActive ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/30 shadow-md shadow-emerald-950/5' : 'border-stone-100 bg-stone-50/50 hover:bg-white hover:border-emerald-200' }}">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase tracking-wide {{ $isActive ? 'text-emerald-800' : 'text-stone-500' }}">{{ $card['label'] }}</p>
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl {{ $card['classes'] }} transition group-hover:scale-105">
                                <x-icon :name="$card['icon']" class="h-5 w-5" />
                            </span>
                        </div>
                        <div class="mt-4 flex items-baseline justify-between">
                            <p class="text-3xl font-extrabold {{ $isActive ? 'text-emerald-900' : 'text-stone-900' }}">{{ $card['value'] }}</p>
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 group-hover:translate-x-0.5 transition">
                                Saring <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>
    </div>

    {{-- SUB-TAB 3: Katalog 25 Layanan Pelayanan Publik (3 Pencatatan Sipil + 22 Persuratan Desa) --}}
    <div x-show="activeTab === 'catalog'" class="space-y-6" x-data="{ catFilter: 'all', searchCatalog: '' }">
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6 sm:py-5">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Katalog Administrasi</span>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">Daftar Layanan Aktif · {{ count($serviceCatalog) }} Layanan Pelayanan Publik</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Daftar lengkap layanan pencatatan sipil &amp; persuratan resmi desa. Klik tombol Pesan Layanan untuk membuat permohonan bagi warga.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="activeTab = 'queue'" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-100">
                        <x-icon name="file" class="h-3.5 w-3.5 text-emerald-600" /> Lihat Antrean Permohonan
                    </button>
                </div>
            </div>

            {{-- Filter Bar: Search & Kategori Kancing --}}
            <div class="border-t border-stone-100 bg-stone-50/50 p-4 sm:px-6">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    {{-- Kategori Pills --}}
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="catFilter = 'all'"
                            :class="catFilter === 'all' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Semua Layanan ({{ count($serviceCatalog) }})
                        </button>
                        <button type="button" @click="catFilter = 'pencatatan_sipil'"
                            :class="catFilter === 'pencatatan_sipil' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Pencatatan Sipil (3)
                        </button>
                        <button type="button" @click="catFilter = 'keterangan'"
                            :class="catFilter === 'keterangan' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Surat Keterangan (9)
                        </button>
                        <button type="button" @click="catFilter = 'pengantar'"
                            :class="catFilter === 'pengantar' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Surat Pengantar (4)
                        </button>
                        <button type="button" @click="catFilter = 'pernyataan'"
                            :class="catFilter === 'pernyataan' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Surat Pernyataan (6)
                        </button>
                        <button type="button" @click="catFilter = 'kuasa'"
                            :class="catFilter === 'kuasa' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'bg-white text-stone-600 hover:bg-stone-100 border border-stone-200'"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition">
                            Surat Kuasa (3)
                        </button>
                    </div>

                    {{-- Kotak Pencarian --}}
                    <div class="relative w-full sm:w-72">
                        <input type="text" x-model="searchCatalog" placeholder="Cari nama atau deskripsi surat..."
                            class="w-full rounded-xl border border-stone-200 bg-white px-3 py-1.5 pl-8 text-xs text-stone-800 placeholder-stone-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-stone-400">
                            <x-icon name="search" class="h-3.5 w-3.5" />
                        </span>
                    </div>
                </div>
            </div>

            {{-- Tabel 25 Layanan Pelayanan Publik --}}
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="w-full min-w-[750px] text-left text-xs">
                    <thead class="bg-stone-50/80 font-bold uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center">No</th>
                            <th class="w-44 px-4 py-3">Kategori & Kode</th>
                            <th class="w-64 px-4 py-3">Nama Layanan Surat</th>
                            <th class="px-4 py-3">Deskripsi & Peruntukan</th>
                            <th class="w-40 px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-stone-700">
                        @foreach($serviceCatalog as $service)
                            @php
                                $badgeColor = match($service['category_key'] ?? '') {
                                    'pencatatan_sipil' => 'bg-rose-50 text-rose-800 ring-rose-600/20',
                                    'keterangan' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                                    'pengantar' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
                                    'pernyataan' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                                    'kuasa' => 'bg-purple-50 text-purple-800 ring-purple-600/20',
                                    default => 'bg-stone-50 text-stone-700 ring-stone-600/20',
                                };
                            @endphp
                            <tr class="hover:bg-emerald-50/40 transition"
                                x-show="(catFilter === 'all' || catFilter === '{{ $service['category_key'] ?? 'keterangan' }}') && ('{{ strtolower(($service['name'] ?? '').' '.($service['description'] ?? '').' '.($service['code'] ?? '')) }}'.includes(searchCatalog.toLowerCase()))">
                                <td class="px-4 py-3 text-center font-bold text-stone-400">{{ $service['number'] ?? $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $badgeColor }}">
                                            {{ $service['category'] ?? 'Surat' }}
                                        </span>
                                        <p class="font-mono text-[10px] text-stone-400 font-semibold">{{ $service['code'] }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-stone-100 text-stone-600 shrink-0">
                                            <x-icon :name="$service['icon'] ?? 'file'" class="h-4 w-4" />
                                        </span>
                                        <div>
                                            <p class="font-bold text-stone-900 text-xs">{{ $service['name'] }}</p>
                                            <p class="text-[10px] text-stone-400 font-mono">{{ $service['title'] ?? '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-stone-600 leading-relaxed text-xs">
                                    {{ $service['description'] }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($service['is_civil'] ?? false)
                                        <a href="{{ $service['url'] }}"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm shadow-emerald-700/20 hover:bg-emerald-700 transition">
                                            <x-icon name="file-plus" class="h-3.5 w-3.5" /> Pesan Layanan
                                        </a>
                                    @else
                                        <button type="button" wire:click="openOrderModal('{{ $service['code'] }}')"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm shadow-emerald-700/20 hover:bg-emerald-700 transition">
                                            <x-icon name="file-plus" class="h-3.5 w-3.5" /> Pesan Layanan
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 bg-stone-50/50 p-4 sm:px-6 flex flex-wrap items-center justify-between gap-3 text-xs text-stone-500">
                <p>Tersedia <strong>{{ count($serviceCatalog) }} Layanan Resmi</strong> (3 Pencatatan Sipil &amp; 22 Persuratan Desa).</p>
                <p>Layanan persuratan otomatis tercatat di antrean <strong>Pelayanan Publik</strong> &amp; <strong>Surat Keluar</strong>.</p>
            </div>
        </section>
    </div>

    {{-- MODAL PESAN LAYANAN PERSURATAN BARU --}}
    @if($orderModalOpen)
        @php
            $currentCatalog = \App\Support\PublicServiceCatalog::find($orderServiceCode ?? '');
        @endphp
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="submitOrder">
                <header class="border-b border-stone-100 p-5 sm:px-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-800">
                                {{ $currentCatalog['category'] ?? 'Pelayanan Publik' }}
                            </span>
                            <h3 class="mt-1 text-lg font-bold text-stone-900">Pesan Layanan: {{ $currentCatalog['name'] ?? $orderServiceCode }}</h3>
                            <p class="mt-0.5 text-xs text-stone-500">Isi identitas pemohon dan keperluan untuk menyiapkan surat balasan resmi.</p>
                        </div>
                        <button type="button" wire:click="closeOrderModal" class="rounded-xl p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                            <x-icon name="close" class="h-5 w-5" />
                        </button>
                    </div>
                </header>

                <div class="space-y-4 p-5 sm:px-6">
                    @if($error)
                        <div class="rounded-xl bg-rose-50 p-3 text-xs font-semibold text-rose-700 border border-rose-200">
                            {{ $error }}
                        </div>
                    @endif

                    {{-- Pencarian & Pemilihan Penduduk Pemohon --}}
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Cari Penduduk Pemohon *</label>
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.500ms="orderResidentSearch"
                                placeholder="Ketik nama atau NIK penduduk warga desa..."
                                class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-stone-900 placeholder-stone-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            @if($orderResidentId)
                                <button type="button" wire:click="$set('orderResidentId', null); $set('orderResidentSearch', '')" class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700">
                                    <x-icon name="close" class="h-3.5 w-3.5" />
                                </button>
                            @endif
                        </div>
                        @if(!empty($this->residentOptions()) && count($this->residentOptions()) > 0)
                            <div class="mt-1 max-h-48 overflow-y-auto rounded-xl border border-stone-200 bg-white shadow-lg divide-y divide-stone-100 z-10">
                                @foreach($this->residentOptions() as $opt)
                                    <button type="button" wire:click="selectOrderResident({{ $opt['value'] }})"
                                        class="w-full text-left px-3.5 py-2.5 hover:bg-emerald-50 transition cursor-pointer">
                                        <p class="font-bold text-xs text-stone-900">{{ $opt['label'] }}</p>
                                        <p class="text-[11px] text-stone-500">{{ $opt['meta'] }}</p>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        @error('orderResidentId') <span class="text-[11px] text-rose-600 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    {{-- Keperluan / Alasan --}}
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Keperluan / Alasan Permohonan Surat *</label>
                        <x-textarea wire:model="orderPurpose" rows="3" placeholder="Contoh: Persyaratan melamar pekerjaan, beasiswa pendidikan, pengurusan izin usaha, permohonan SKCK di kepolisian, dll." />
                        @error('orderPurpose') <span class="text-[11px] text-rose-600 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    {{-- Form Tambahan Khusus Berdasarkan Jenis Surat --}}
                    @if($orderServiceCode === 'BUSINESS')
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Nama Usaha</label>
                                <x-input wire:model="orderSpecific.business_name" placeholder="Contoh: Toko Berkah Mandiri" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Jenis / Bidang Usaha</label>
                                <x-input wire:model="orderSpecific.business_type" placeholder="Contoh: Perdagangan Sembako" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-stone-700 mb-1">Alamat Tempat Usaha</label>
                                <x-input wire:model="orderSpecific.business_address" placeholder="Contoh: Dusun Topoyo RT 02" />
                            </div>
                        </div>
                    @elseif($orderServiceCode === 'INCOME')
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Taksiran Rata-rata Penghasilan per Bulan</label>
                            <x-input wire:model="orderSpecific.income_amount" placeholder="Contoh: Rp 2.500.000 (Dua Juta Lima Ratus Ribu Rupiah)" />
                        </div>
                    @elseif($orderServiceCode === 'MARRIAGE_INTRO')
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Nama Lengkap Calon Pasangan</label>
                            <x-input wire:model="orderSpecific.prospective_spouse_name" placeholder="Ketik nama lengkap calon pasangan nikah" />
                        </div>
                    @elseif($orderServiceCode === 'HEIR' || $orderServiceCode === 'STMT_HEIR' || $orderServiceCode === 'POWER_ATT_HEIR')
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Keterangan Pewaris & Ahli Waris</label>
                            <x-textarea wire:model="orderSpecific.heir_notes" rows="2" placeholder="Nama almarhum/almarhumah pewaris, tanggal wafat, dan daftar ahli waris" />
                        </div>
                    @elseif($orderServiceCode === 'LOSS')
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Rincian Dokumen / Barang yang Hilang</label>
                            <x-input wire:model="orderSpecific.lost_item" placeholder="Contoh: KTP Asli, Ijazah SMA, BPKB Sepeda Motor No Polisi..." />
                        </div>
                    @elseif($orderServiceCode === 'LAND' || $orderServiceCode === 'POWER_ATT_LAND')
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Letak / Lokasi Bidang Tanah</label>
                                <x-input wire:model="orderSpecific.land_location" placeholder="Contoh: Dusun Marisa, batas utara jalan..." />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Luas Bidang Tanah</label>
                                <x-input wire:model="orderSpecific.land_area" placeholder="Contoh: 500 m² (25m x 20m)" />
                            </div>
                        </div>
                    @elseif(str_starts_with($orderServiceCode ?? '', 'POWER_ATT_'))
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Nama Penerima Kuasa</label>
                                <x-input wire:model="orderSpecific.attorney_name" placeholder="Nama lengkap orang yang diberi kuasa" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">NIK Penerima Kuasa</label>
                                <x-input wire:model="orderSpecific.attorney_nik" placeholder="NIK penerima kuasa" />
                            </div>
                            @if($orderServiceCode === 'POWER_ATT_DOCS')
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-stone-700 mb-1">Nama Dokumen yang Dikuasakan untuk Diambil</label>
                                    <x-input wire:model="orderSpecific.doc_type" placeholder="Contoh: Kartu Keluarga Asli / KTP-el / Surat Keterangan" />
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Catatan Tambahan --}}
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Catatan Tambahan untuk Surat Balasan (Opsional)</label>
                        <x-textarea wire:model="orderNotes" rows="2" placeholder="Kosongkan untuk menggunakan redaksi baku template desa." />
                    </div>
                </div>

                <footer class="flex items-center justify-end gap-2 border-t border-stone-100 p-5 sm:px-6">
                    <x-button type="button" variant="secondary" wire:click="closeOrderModal">Batal</x-button>
                    <x-button type="submit">
                        <x-icon name="check" class="h-4 w-4" /> Kirim Pesanan Layanan
                    </x-button>
                </footer>
            </form>
        </x-modal>
    @endif

    {{-- MODAL DETAIL & PROSES PERMOHONAN LAYANAN (SEAMLESS IN-PLACE) --}}
    @if($detailModalOpen && $detailItem)
        <x-modal maxWidth="max-w-2xl">
            <header class="border-b border-stone-100 p-5 sm:px-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-800 ring-1 ring-emerald-600/20">
                                {{ $detailItem['category'] }}
                            </span>
                            <x-workflow-status :status="$detailItem['display_status']" :context="$detailItem['status_context']" />
                        </div>
                        <h3 class="mt-1.5 text-lg font-bold text-stone-900 truncate">{{ $detailItem['serviceLabel'] }}</h3>
                        <p class="font-mono text-xs text-stone-500 font-semibold">{{ $detailItem['number'] }} · {{ $detailItem['date'] }}</p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="rounded-xl p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 transition cursor-pointer">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </div>
            </header>

            <div class="max-h-[70vh] overflow-y-auto p-5 sm:px-6 space-y-4">
                @if($notice)
                    <div class="rounded-xl bg-emerald-50 p-3 text-xs font-semibold text-emerald-800 border border-emerald-200">
                        {{ $notice }}
                    </div>
                @endif

                {{-- Stepper Alur Dokumen --}}
                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-2.5">Tahapan Alur Persuratan</p>
                    @php
                        $stages = [
                            ['key' => 'DRAFT', 'label' => '1. Pengajuan'],
                            ['key' => 'IN_PRECHECK', 'label' => '2. Pemeriksaan'],
                            ['key' => 'IN_REVIEW', 'label' => '3. Verifikasi'],
                            ['key' => 'PENDING_APPROVAL', 'label' => '4. Persetujuan & TTE'],
                            ['key' => 'NUMBERED', 'label' => '5. Bernomor & Selesai'],
                        ];
                        $currentIdx = match($detailItem['status']) {
                            'DRAFT', 'SUBMITTED' => 0,
                            'IN_PRECHECK' => 1,
                            'IN_REVIEW', 'VERIFIED' => 2,
                            'PENDING_APPROVAL', 'SIGNED' => 3,
                            'NUMBERED', 'DISTRIBUTED', 'ARCHIVED', 'APPROVED' => 4,
                            default => 0,
                        };
                    @endphp
                    <div class="grid grid-cols-5 gap-1.5 text-center text-[10px] font-bold">
                        @foreach($stages as $idx => $stage)
                            @php
                                $isDone = $idx <= $currentIdx;
                                $isCurrent = $idx === $currentIdx;
                            @endphp
                            <div class="rounded-lg py-2 px-1 transition {{ $isCurrent ? 'bg-emerald-600 text-white shadow-sm' : ($isDone ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200/60 text-stone-400') }}">
                                {{ $stage['label'] }}
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Banner Penanggung Jawab Tahap Aktif --}}
                <div class="rounded-2xl border p-4 transition {{ $detailItem['is_completed'] ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900' : ($detailItem['can_act'] ? 'border-amber-200 bg-amber-50/80 text-amber-950' : 'border-sky-200 bg-sky-50/80 text-sky-950') }}">
                    <div class="flex items-start gap-3">
                        <span class="grid h-8 w-8 place-items-center rounded-xl shrink-0 {{ $detailItem['is_completed'] ? 'bg-emerald-600 text-white' : ($detailItem['can_act'] ? 'bg-amber-600 text-white' : 'bg-sky-600 text-white') }}">
                            <x-icon :name="$detailItem['is_completed'] ? 'check' : ($detailItem['can_act'] ? 'bolt' : 'user')" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold uppercase tracking-wider text-[10px] {{ $detailItem['is_completed'] ? 'text-emerald-700' : ($detailItem['can_act'] ? 'text-amber-800' : 'text-sky-800') }}">
                                    Penanggung Jawab Tahap Saat Ini
                                </span>
                                @if($detailItem['can_act'])
                                    <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                                        Wewenang Anda Aktif
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 font-bold text-sm text-stone-900">
                                {{ $detailItem['current_assignee_role'] }}
                                @if(!empty($detailItem['current_assignee_name']))
                                    <span class="font-normal text-stone-600">({{ $detailItem['current_assignee_name'] }})</span>
                                @endif
                            </p>
                            <p class="mt-1 text-stone-600 leading-relaxed">
                                @if($detailItem['is_completed'])
                                    Surat telah selesai diverifikasi, disahkan secara resmi dengan tanda tangan elektronik (TTE), dan tercatat di Buku Agenda Surat Keluar Desa.
                                @elseif($detailItem['can_act'])
                                    Anda memiliki wewenang untuk memproses berkas ini. Tekan tombol <strong>"{{ $detailItem['can_approve'] ? 'Setujui & Tanda Tangani (TTE)' : 'Jawab & Teruskan ke Kades' }}"</strong> di bawah untuk memproses.
                                @else
                                    Berkas saat ini sedang menunggu pemeriksaan oleh <strong>{{ $detailItem['current_assignee_role'] }}</strong>. Silakan beralih ke akun yang berwenang untuk memproses.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Kartu Profil Pemohon --}}
                <div class="rounded-2xl border border-stone-200/80 bg-white p-4 space-y-3">
                    <div class="flex items-center gap-2 border-b border-stone-100 pb-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-icon name="user" class="h-4 w-4" />
                        </span>
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider">Identitas Pemohon / Warga</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-stone-400 block font-medium">Nama Lengkap</span>
                            <span class="font-bold text-stone-900 text-sm">{{ $detailItem['resident_name'] }}</span>
                        </div>
                        <div>
                            <span class="text-stone-400 block font-medium">Nomor Induk Kependudukan (NIK)</span>
                            <span class="font-mono font-bold text-stone-800">{{ $detailItem['resident_nik'] }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-stone-400 block font-medium">Alamat Tempat Tinggal</span>
                            <span class="font-semibold text-stone-700">{{ $detailItem['resident_address'] }}</span>
                        </div>
                    </div>
                </div>

                {{-- Kartu Rincian Permohonan --}}
                <div class="rounded-2xl border border-stone-200/80 bg-white p-4 space-y-3">
                    <div class="flex items-center gap-2 border-b border-stone-100 pb-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-sky-50 text-sky-700">
                            <x-icon name="file-text" class="h-4 w-4" />
                        </span>
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider">Rincian & Keperluan Pengajuan</h4>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-stone-400 block font-medium">Keperluan / Alasan Pengajuan</span>
                            <p class="font-semibold text-stone-900 bg-stone-50 rounded-xl p-3 border border-stone-100 leading-relaxed">{{ $detailItem['purpose'] }}</p>
                        </div>
                        @if(!empty($detailItem['notes']) && $detailItem['notes'] !== '-')
                            <div>
                                <span class="text-stone-400 block font-medium">Catatan / Keterangan Tambahan</span>
                                <p class="text-stone-700 italic bg-stone-50 rounded-xl p-3 border border-stone-100 leading-relaxed">{{ $detailItem['notes'] }}</p>
                            </div>
                        @endif
                        @if(!empty($detailItem['specific_payload']))
                            <div>
                                <span class="text-stone-400 block font-medium mb-1.5">Data Spesifik Surat</span>
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2 bg-stone-50 rounded-xl p-3 border border-stone-100">
                                    @foreach($detailItem['specific_payload'] as $key => $val)
                                        @if(is_scalar($val) && !empty($val))
                                            <div>
                                                <dt class="text-[10px] font-bold uppercase tracking-wider text-stone-400">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                                <dd class="font-semibold text-stone-800">{{ $val }}</dd>
                                            </div>
                                        @endif
                                    @endforeach
                                </dl>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Kartu Riwayat & Legalitas --}}
                <div class="rounded-2xl border border-stone-200/80 bg-white p-4 space-y-3">
                    <div class="flex items-center gap-2 border-b border-stone-100 pb-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-purple-50 text-purple-700">
                            <x-icon name="shield" class="h-4 w-4" />
                        </span>
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider">Legalitas & Penandatangan</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-stone-400 block font-medium">Instansi Pemerintahan</span>
                            <span class="font-bold text-stone-800">Desa {{ $detailItem['village_name'] }}</span>
                        </div>
                        <div>
                            <span class="text-stone-400 block font-medium">Pejabat Berwenang</span>
                            <span class="font-bold text-stone-800">{{ $detailItem['signer_name'] }}</span>
                        </div>
                        <div>
                            <span class="text-stone-400 block font-medium">Pengaju / Pemroses Awal</span>
                            <span class="font-semibold text-stone-700">{{ $detailItem['creator_name'] }}</span>
                        </div>
                        <div>
                            <span class="text-stone-400 block font-medium">Waktu Pengesahan TTE</span>
                            <span class="font-mono font-semibold {{ $detailItem['signed_at'] ? 'text-emerald-700' : 'text-stone-400' }}">{{ $detailItem['signed_at'] ?? 'Belum disahkan' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Modal Aksi Cepat --}}
            <footer class="border-t border-stone-100 bg-stone-50/70 p-4 sm:px-6 flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="closeDetailModal" class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-100 transition cursor-pointer">
                    Tutup
                </button>

                <div class="flex flex-wrap items-center gap-2">
                    @if($detailItem['can_verify'] || $detailItem['can_review'])
                        <button type="button" wire:click="promptRespondOrder('{{ $detailItem['uid'] }}')"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                            <x-icon name="check" class="h-4 w-4" /> Jawab & Teruskan ke Kades
                        </button>
                    @endif

                    @if($detailItem['can_approve'])
                        <button type="button" wire:click="promptApproveOrder('{{ $detailItem['uid'] }}')"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700 transition">
                            <x-icon name="shield" class="h-4 w-4" /> Setujui & Tanda Tangani (TTE)
                        </button>
                    @endif

                    @if(!$detailItem['can_act'] && !$detailItem['is_completed'])
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-stone-100 px-3.5 py-2 text-xs font-semibold text-stone-600 border border-stone-200">
                            <x-icon name="clock" class="h-3.5 w-3.5 text-stone-400" /> Menunggu Tindakan {{ $detailItem['current_assignee_role'] }}
                        </span>
                    @endif

                    @if($detailItem['is_completed'])
                        <a href="{{ $detailItem['verify_url'] }}" target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50 transition">
                            <x-icon name="external-link" class="h-4 w-4 text-stone-400" /> Cek Keabsahan QR
                        </a>
                        <a href="{{ $detailItem['print_url'] }}" target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                            <x-icon name="document" class="h-4 w-4" /> Cetak Surat Resmi (PDF)
                        </a>
                    @endif
                </div>
            </footer>
        </x-modal>
    @endif

    {{-- MODAL KONFIRMASI (SESUAI POLA BANTUAN SOSIAL) --}}
    @if($confirmModalOpen)
        <x-modal max-width="max-w-md">
            <div class="p-6">
                <div class="flex items-center gap-3 {{ $confirmAction === 'approve' ? 'text-sky-600' : 'text-emerald-600' }} mb-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl {{ $confirmAction === 'approve' ? 'bg-sky-50 text-sky-600' : 'bg-emerald-50 text-emerald-600' }}">
                        <x-icon :name="$confirmAction === 'approve' ? 'shield' : 'alert-triangle'" class="h-6 w-6" />
                    </span>
                    <h3 class="text-lg font-bold text-stone-900">{{ $confirmTitle }}</h3>
                </div>
                <p class="text-sm text-stone-600 mb-2 leading-relaxed">
                    {{ $confirmMessage }}
                </p>
                @if($confirmNote)
                    <div class="mb-5 rounded-xl border border-stone-200 bg-stone-50 p-3 text-xs text-stone-600 leading-relaxed">
                        {!! $confirmNote !!}
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" wire:click="cancelConfirmAction">Batal</x-button>
                    <x-button :variant="$confirmAction === 'approve' ? 'primary' : 'primary'" wire:click="executeConfirmAction">
                        {{ $confirmButtonLabel }}
                    </x-button>
                </div>
            </div>
        </x-modal>
    @endif
</div>
