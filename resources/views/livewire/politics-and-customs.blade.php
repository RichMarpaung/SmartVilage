<div class="space-y-6">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak bisa diproses" />

    {{-- Ringkasan Statistik --}}
    <section class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['label' => 'Partai Politik', 'value' => $stats['parties'], 'icon' => 'landmark', 'tone' => 'emerald'],
            ['label' => 'Total Kader Partai', 'value' => $stats['cadres'], 'icon' => 'users', 'tone' => 'blue'],
            ['label' => 'Ketua & Pemangku Adat', 'value' => $stats['customs'], 'icon' => 'shield', 'tone' => 'amber'],
        ] as $stat)
            @php
                $toneClasses = match ($stat['tone']) {
                    'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
                    'blue' => 'bg-sky-50 text-sky-600 ring-sky-100',
                    default => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                };
            @endphp
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-stone-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-12 w-12 place-items-center rounded-2xl ring-1 ring-inset {{ $toneClasses }}">
                        <x-icon :name="$stat['icon']" class="h-6 w-6" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    {{-- Tab Navigasi (Politik | Adat) & Output Laporan --}}
    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-stone-200/80">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="setTab('politics')"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-t-2xl border-b-2 px-5 py-3 text-sm font-bold transition {{ $activeTab === 'politics' ? 'border-emerald-600 bg-white text-emerald-700 shadow-sm ring-1 ring-stone-900/5' : 'border-transparent text-stone-500 hover:bg-white/50 hover:text-stone-800' }}">
                <x-icon name="landmark" class="h-4 w-4" />
                <span>Partai Politik &amp; Kader</span>
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">{{ $stats['parties'] }}</span>
            </button>
            <button type="button" wire:click="setTab('customs')"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-t-2xl border-b-2 px-5 py-3 text-sm font-bold transition {{ $activeTab === 'customs' ? 'border-emerald-600 bg-white text-emerald-700 shadow-sm ring-1 ring-stone-900/5' : 'border-transparent text-stone-500 hover:bg-white/50 hover:text-stone-800' }}">
                <x-icon name="shield" class="h-4 w-4" />
                <span>Ketua Adat &amp; Pemangku Adat</span>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $stats['customs'] }}</span>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2 pb-2">
            <a href="{{ route('politics-customs.report.print', ['section' => 'all']) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                <x-icon name="file" class="h-4 w-4 text-emerald-600" />
                Cetak Laporan Lengkap (PDF)
            </a>
            <a href="{{ route('politics-customs.report.download', ['section' => 'all']) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                <x-icon name="download" class="h-4 w-4 text-sky-600" />
                Unduh Lengkap (CSV)
            </a>
        </div>
    </div>

    {{-- TAB 1: PARTAI POLITIK & KADER --}}
    @if ($activeTab === 'politics')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Politik Desa</span>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Daftar Partai Politik &amp; Kader</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-stone-500">Pendataan partai politik tingkat desa/ranting beserta daftar pengurus dan kader yang terdaftar.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @php
                        $partyReportParams = array_filter([
                            'section' => 'politics',
                            'status' => $partyStatusFilter,
                            'search' => trim($partySearch),
                        ], fn ($v) => $v !== '');
                    @endphp
                    <a href="{{ route('politics-customs.report.print', $partyReportParams) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                        <x-icon name="file" class="h-4 w-4 text-emerald-600" />
                        Cetak PDF
                    </a>
                    <a href="{{ route('politics-customs.report.download', $partyReportParams) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                        <x-icon name="download" class="h-4 w-4 text-sky-600" />
                        Unduh CSV
                    </a>
                    @if ($canManage)
                        <x-button variant="primary" wire:click="openCreateParty" class="shrink-0">
                            <x-icon name="file-plus" class="h-4 w-4" />
                            Tambah Partai Politik
                        </x-button>
                    @endif
                </div>
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$partiesTable['total']" :from="$partiesTable['from']" :to="$partiesTable['to']" />
                @if ($partySearch !== '' || $partyStatusFilter !== '')
                    <x-button variant="ghost" size="sm" wire:click="resetPartyFilters">Reset filter</x-button>
                @endif
            </x-filter.bar>

            <x-filter.bar>
                <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="min-w-0 flex-1">
                        <x-filter.search wire:model.live.debounce.400ms="partySearch" placeholder="Cari nama partai, singkatan, ketua, atau alamat..." label="Cari partai politik" loading-target="partySearch" />
                    </div>
                    <div class="w-full shrink-0 sm:w-56">
                        <x-filter.select wire:model.live="partyStatusFilter" label="Filter status partai">
                            <option value="">Semua Status</option>
                            @foreach (\App\Models\PoliticalParty::STATUSES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-filter.select>
                    </div>
                </div>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full text-left">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Partai Politik</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Ketua &amp; Sekretariat</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jumlah Kader</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($partiesTable['rows'] as $party)
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $partiesTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="text-sm font-bold text-stone-800">
                                        {{ $party->name }}
                                        @if ($party->abbreviation)
                                            <span class="ml-1 rounded-md bg-stone-100 px-1.5 py-0.5 font-mono text-xs font-bold text-stone-600">{{ $party->abbreviation }}</span>
                                        @endif
                                    </p>
                                    @if ($party->registration_number)
                                        <p class="mt-0.5 font-mono text-xs text-stone-400">No. SK: {{ $party->registration_number }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-sm text-stone-700">
                                    <p class="font-semibold text-stone-800">{{ $party->chairperson_name ?: 'Ketua belum diisi' }}</p>
                                    <p class="mt-0.5 text-xs text-stone-400">{{ $party->secretariat_address ?: 'Alamat sekretariat belum diisi' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <button type="button" wire:click="openPartyDetail({{ $party->id }})"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100 transition hover:bg-sky-100">
                                        <x-icon name="users" class="h-3.5 w-3.5" />
                                        {{ $party->cadres_count }} Kader
                                    </button>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold ring-1 {{ $party->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-stone-100 text-stone-500 ring-stone-200' }}">
                                        {{ \App\Models\PoliticalParty::STATUSES[$party->status] ?? $party->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <x-button variant="secondary" size="sm" wire:click="openPartyDetail({{ $party->id }})">Detail &amp; Kader</x-button>
                                        @if ($canManage)
                                            <x-button variant="ghost" size="sm" wire:click="openEditParty({{ $party->id }})">Ubah</x-button>
                                            <x-button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50" wire:click="confirmDelete('party', {{ $party->id }}, @js($party->name))">Hapus</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-400">
                                        <x-icon name="landmark" class="h-6 w-6" />
                                    </div>
                                    <p class="mt-3 text-base font-bold text-stone-700">Belum ada data partai politik</p>
                                    <p class="mt-1 text-sm text-stone-400">Tambahkan partai politik terlebih dahulu, lalu kelola daftar kadernya di dalam masing-masing partai.</p>
                                    @if ($canManage)
                                        <div class="mt-4">
                                            <x-button variant="primary" wire:click="openCreateParty">
                                                <x-icon name="file-plus" class="h-4 w-4" /> Tambah Partai Politik
                                            </x-button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-4 border-t border-stone-100 p-4 text-sm text-stone-500">
                <p>Halaman {{ $partiesTable['page'] }} dari {{ $partiesTable['lastPage'] }}</p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPartyPage" :disabled="$partiesTable['page'] <= 1">Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPartyPage" :disabled="$partiesTable['page'] >= $partiesTable['lastPage']">Berikutnya</x-button>
                </div>
            </div>
        </section>
    @endif

    {{-- TAB 2: KETUA ADAT & PEMANGKU ADAT --}}
    @if ($activeTab === 'customs')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-amber-700 ring-1 ring-amber-100">Adat Istiadat</span>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Pencatatan Ketua &amp; Pemangku Adat</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-stone-500">Data ketua adat, pemangku adat, tokoh adat, dan pengurus lembaga adat yang tercatat di desa.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @php
                        $customReportParams = array_filter([
                            'section' => 'customs',
                            'position' => $customPositionFilter,
                            'status' => $customStatusFilter,
                            'search' => trim($customSearch),
                        ], fn ($v) => $v !== '');
                    @endphp
                    <a href="{{ route('politics-customs.report.print', $customReportParams) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                        <x-icon name="file" class="h-4 w-4 text-emerald-600" />
                        Cetak PDF
                    </a>
                    <a href="{{ route('politics-customs.report.download', $customReportParams) }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                        <x-icon name="download" class="h-4 w-4 text-sky-600" />
                        Unduh CSV
                    </a>
                    @if ($canManage)
                        <x-button variant="primary" wire:click="openCreateCustomLeader" class="shrink-0">
                            <x-icon name="file-plus" class="h-4 w-4" />
                            Tambah Ketua / Pemangku Adat
                        </x-button>
                    @endif
                </div>
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$customsTable['total']" :from="$customsTable['from']" :to="$customsTable['to']" />
                @if ($customSearch !== '' || $customPositionFilter !== '' || $customStatusFilter !== '')
                    <x-button variant="ghost" size="sm" wire:click="resetCustomFilters">Reset filter</x-button>
                @endif
            </x-filter.bar>

            <x-filter.bar>
                <div class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(16rem,1fr)_14rem_12rem]">
                    <x-filter.search wire:model.live.debounce.400ms="customSearch" placeholder="Cari nama, NIK, lembaga adat, atau No. SK..." label="Cari pemangku adat" loading-target="customSearch" />
                    <x-filter.select wire:model.live="customPositionFilter" label="Filter jabatan adat">
                        <option value="">Semua Jabatan</option>
                        @foreach (\App\Models\CustomaryLeader::POSITIONS as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </x-filter.select>
                    <x-filter.select wire:model.live="customStatusFilter" label="Filter status adat">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\CustomaryLeader::STATUSES as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </x-filter.select>
                </div>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full text-left">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Nama &amp; Identitas</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jabatan Adat</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Lembaga / Suku Adat</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">SK &amp; Masa Bakti</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customsTable['rows'] as $leader)
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $customsTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="text-sm font-bold text-stone-800">{{ $leader->displayName() }}</p>
                                    @if ($leader->displayNik())
                                        <p class="mt-0.5 font-mono text-xs text-stone-400">NIK: {{ \App\Support\SensitiveData::maskIdentifier($leader->displayNik()) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 ring-1 ring-amber-100">
                                        {{ $leader->positionLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-stone-700">{{ $leader->customary_institution }}</td>
                                <td class="px-5 py-3.5 text-sm text-stone-700">
                                    <p class="font-mono text-xs font-semibold text-stone-700">{{ $leader->decree_number ?: 'Tanpa No. SK' }}</p>
                                    <p class="mt-0.5 text-xs text-stone-400">
                                        {{ $leader->appointed_at ? $leader->appointed_at->format('d/m/Y') : '-' }}
                                        {{ $leader->term_end_at ? ' s/d '.$leader->term_end_at->format('d/m/Y') : '' }}
                                    </p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold ring-1 {{ $leader->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-stone-100 text-stone-500 ring-stone-200' }}">
                                        {{ \App\Models\CustomaryLeader::STATUSES[$leader->status] ?? $leader->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <x-button variant="secondary" size="sm" wire:click="openCustomDetail({{ $leader->id }})">Detail</x-button>
                                        @if ($canManage)
                                            <x-button variant="ghost" size="sm" wire:click="openEditCustomLeader({{ $leader->id }})">Ubah</x-button>
                                            <x-button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50" wire:click="confirmDelete('custom', {{ $leader->id }}, @js($leader->displayName()))">Hapus</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-400">
                                        <x-icon name="shield" class="h-6 w-6" />
                                    </div>
                                    <p class="mt-3 text-base font-bold text-stone-700">Belum ada data ketua atau pemangku adat</p>
                                    <p class="mt-1 text-sm text-stone-400">Catat ketua adat, pemangku adat, atau pengurus lembaga adat desa pada bagian ini.</p>
                                    @if ($canManage)
                                        <div class="mt-4">
                                            <x-button variant="primary" wire:click="openCreateCustomLeader">
                                                <x-icon name="file-plus" class="h-4 w-4" /> Tambah Ketua / Pemangku Adat
                                            </x-button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-4 border-t border-stone-100 p-4 text-sm text-stone-500">
                <p>Halaman {{ $customsTable['page'] }} dari {{ $customsTable['lastPage'] }}</p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousCustomPage" :disabled="$customsTable['page'] <= 1">Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextCustomPage" :disabled="$customsTable['page'] >= $customsTable['lastPage']">Berikutnya</x-button>
                </div>
            </div>
        </section>
    @endif

    {{-- MODAL DETAIL PARTAI & DAFTAR KADER --}}
    @if ($partyDetailModalOpen && $detailParty)
        <x-modal max-width="max-w-4xl">
            <div class="flex max-h-[85vh] flex-col">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Detail Partai Politik</span>
                        <h3 class="mt-2 text-xl font-bold text-stone-900">
                            {{ $detailParty->name }}
                            @if ($detailParty->abbreviation)
                                <span class="ml-1 text-sm font-semibold text-stone-500">({{ $detailParty->abbreviation }})</span>
                            @endif
                        </h3>
                        <p class="mt-1 text-sm text-stone-500">
                            Ketua: <strong>{{ $detailParty->chairperson_name ?: '-' }}</strong> · Sekretariat: {{ $detailParty->secretariat_address ?: '-' }}
                        </p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="$set('partyDetailModalOpen', false)" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>

                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="text-base font-bold text-stone-900">Daftar Kader &amp; Pengurus ({{ $detailParty->cadres->count() }})</h4>
                            <p class="text-xs text-stone-500">Kader yang tergabung dalam {{ $detailParty->name }}.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('politics-customs.report.print', ['section' => 'politics', 'party_id' => $detailParty->id]) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                                <x-icon name="file" class="h-3.5 w-3.5 text-emerald-600" />
                                Cetak PDF
                            </a>
                            <a href="{{ route('politics-customs.report.download', ['section' => 'politics', 'party_id' => $detailParty->id]) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 transition hover:bg-stone-50">
                                <x-icon name="download" class="h-3.5 w-3.5 text-sky-600" />
                                CSV
                            </a>
                            @if ($canManage)
                                <x-button variant="primary" size="sm" wire:click="openCreateCadre({{ $detailParty->id }})">
                                    <x-icon name="file-plus" class="h-4 w-4" /> Tambah Kader
                                </x-button>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="min-w-full text-left">
                            <thead>
                                <tr class="bg-stone-50 text-left">
                                    <th class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-500">Nama Kader</th>
                                    <th class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-500">Jabatan / Peran</th>
                                    <th class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-500">No. KTA</th>
                                    <th class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-500">Dokumen SK</th>
                                    <th class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-stone-500">Status</th>
                                    @if ($canManage)
                                        <th class="px-4 py-2.5 text-right text-xs font-bold uppercase tracking-wider text-stone-500">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($detailParty->cadres as $cadre)
                                    <tr class="border-t border-stone-100 odd:bg-stone-50/30">
                                        <td class="px-4 py-3">
                                            <p class="text-sm font-bold text-stone-800">{{ $cadre->displayName() }}</p>
                                            @if ($cadre->displayNik())
                                                <p class="font-mono text-xs text-stone-400">NIK: {{ \App\Support\SensitiveData::maskIdentifier($cadre->displayNik()) }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs font-bold text-stone-700">{{ \App\Models\PoliticalPartyCadre::ROLES[$cadre->role] ?? $cadre->role }}</td>
                                        <td class="px-4 py-3 font-mono text-xs text-stone-600">{{ $cadre->kta_number ?: '-' }}</td>
                                        <td class="px-4 py-3">
                                            @if ($cadre->sk_document_path)
                                                <a href="{{ route('politics-cadres.sk-document', $cadre->uid) }}" target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100 transition hover:bg-emerald-100">
                                                    <x-icon name="file" class="h-3.5 w-3.5" />
                                                    Lihat SK
                                                </a>
                                            @else
                                                <span class="text-xs text-stone-400">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-lg px-2 py-0.5 text-xs font-bold ring-1 {{ $cadre->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-stone-100 text-stone-500 ring-stone-200' }}">
                                                {{ \App\Models\PoliticalPartyCadre::STATUSES[$cadre->status] ?? $cadre->status }}
                                            </span>
                                        </td>
                                        @if ($canManage)
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <x-button variant="ghost" size="sm" wire:click="openEditCadre({{ $cadre->id }})">Ubah</x-button>
                                                <x-button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50" wire:click="confirmDelete('cadre', {{ $cadre->id }}, @js($cadre->displayName()))">Hapus</x-button>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 6 : 5 }}" class="px-4 py-8 text-center text-sm text-stone-400">
                                            Belum ada kader yang dicatat pada partai ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <footer class="flex justify-end border-t border-stone-100 p-4 sm:px-6">
                    <x-button variant="secondary" wire:click="$set('partyDetailModalOpen', false)">Tutup</x-button>
                </footer>
            </div>
        </x-modal>
    @endif

    {{-- MODAL FORM PARTAI POLITIK --}}
    @if ($partyModalOpen)
        <x-modal max-width="max-w-2xl">
        <form wire:submit="saveParty" class="flex max-h-[85vh] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <h3 class="text-xl font-bold text-stone-900">{{ $editingPartyId ? 'Ubah Partai Politik' : 'Tambah Partai Politik' }}</h3>
                    <p class="mt-1 text-sm text-stone-500">Isi identitas partai politik tingkat desa/ranting.</p>
                </div>
                <x-button variant="ghost" size="sm" type="button" wire:click="$set('partyModalOpen', false)" aria-label="Tutup" class="!p-2">
                    <x-icon name="close" class="h-5 w-5" />
                </x-button>
            </header>

            <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Partai Politik *</span>
                        <x-input type="text" wire:model="partyName" placeholder="Contoh: Partai Golongan Karya" />
                        @error('partyName') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Singkatan</span>
                        <x-input type="text" wire:model="partyAbbreviation" placeholder="Contoh: Golkar" />
                        @error('partyAbbreviation') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Ketua DPC / Ranting</span>
                        <x-input type="text" wire:model="partyChairpersonName" placeholder="Nama ketua di tingkat desa" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">No. SK / Registrasi</span>
                        <x-input type="text" wire:model="partyRegistrationNumber" placeholder="Nomor SK kepengurusan" />
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Alamat Sekretariat</span>
                        <x-input type="text" wire:model="partySecretariatAddress" placeholder="Dusun / Jalan sekretariat" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Status *</span>
                        <x-select wire:model="partyStatus">
                            @foreach (\App\Models\PoliticalParty::STATUSES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                </div>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Catatan</span>
                    <x-textarea wire:model="partyNotes" rows="3" placeholder="Keterangan tambahan (opsional)" />
                </label>
            </div>

            <footer class="flex justify-end gap-2 border-t border-stone-100 p-4 sm:px-6">
                <x-button type="button" variant="secondary" wire:click="$set('partyModalOpen', false)">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Partai</x-button>
            </footer>
        </form>
        </x-modal>
    @endif

    {{-- MODAL FORM KADER PARTAI --}}
    @if ($cadreModalOpen)
        <x-modal max-width="max-w-2xl">
        <form wire:submit="saveCadre" class="flex max-h-[85vh] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <h3 class="text-xl font-bold text-stone-900">{{ $editingCadreId ? 'Ubah Data Kader' : 'Tambah Kader Partai' }}</h3>
                    <p class="mt-1 text-sm text-stone-500">Pilih penduduk dari data kependudukan desa atau gunakan input manual bila belum terdaftar.</p>
                </div>
                <x-button variant="ghost" size="sm" type="button" wire:click="$set('cadreModalOpen', false)" aria-label="Tutup" class="!p-2">
                    <x-icon name="close" class="h-5 w-5" />
                </x-button>
            </header>

            <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-stone-700">
                    <input type="checkbox" wire:model.live="cadreIsManual" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Input manual (kader belum terdaftar di database penduduk desa)</span>
                </label>

                @if (! $cadreIsManual)
                    <div>
                        <x-searchable-select
                            label="Pilih Penduduk *"
                            search-model="cadreResidentSearch"
                            select-action="selectCadreResident"
                            :options="$cadreResidentOptions"
                            :search-value="$cadreResidentSearch"
                            :selected-value="$cadreResidentId"
                            placeholder="Ketik nama atau NIK penduduk..."
                            empty-text="Penduduk tidak ditemukan dalam cakupan desa."
                        />
                        @error('cadreResidentId') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                        @if ($selectedCadreResident)
                            <div class="mt-2 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-2.5 text-xs text-emerald-800">
                                <span class="font-bold">{{ $selectedCadreResident->full_name }}</span> ·
                                NIK: <span class="font-mono">{{ \App\Support\SensitiveData::maskIdentifier($selectedCadreResident->nik) }}</span> ·
                                {{ $selectedCadreResident->current_address ?: 'Alamat belum diisi' }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Lengkap Kader *</span>
                            <x-input type="text" wire:model="cadreManualName" placeholder="Nama sesuai KTP" />
                            @error('cadreManualName') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">NIK (Opsional)</span>
                            <x-input type="text" wire:model="cadreManualNik" placeholder="16 digit NIK" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Alasan Input Manual *</span>
                        <x-input type="text" wire:model="cadreManualReason" placeholder="Contoh: Penduduk baru belum masuk sinkronisasi KK" />
                        @error('cadreManualReason') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jabatan / Peran *</span>
                        <x-select wire:model="cadreRole">
                            @foreach (\App\Models\PoliticalPartyCadre::ROLES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nomor KTA</span>
                        <x-input type="text" wire:model="cadreKtaNumber" placeholder="Nomor Kartu Tanda Anggota" />
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Tanggal Bergabung</span>
                        <x-input type="date" wire:model="cadreJoinedAt" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Status *</span>
                        <x-select wire:model="cadreStatus">
                            @foreach (\App\Models\PoliticalPartyCadre::STATUSES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                </div>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Dokumen SK Kader (PDF / JPG / PNG, maks. 5 MB)</span>
                    <x-input type="file" wire:model="cadreSkDocument" accept=".pdf,.jpg,.jpeg,.png" />
                    <span wire:loading wire:target="cadreSkDocument" class="mt-1 block text-xs font-medium text-emerald-700">Mengunggah dokumen...</span>
                    @error('cadreSkDocument') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    @if ($existingCadreSkUid)
                        <p class="mt-1.5 text-xs text-stone-500">
                            SK tersimpan:
                            <a href="{{ route('politics-cadres.sk-document', $existingCadreSkUid) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-700 hover:underline">
                                {{ $existingCadreSkName ?: 'Lihat Dokumen SK' }}
                            </a>
                            (kosongkan jika tidak ingin mengganti)
                        </p>
                    @endif
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Catatan</span>
                    <x-textarea wire:model="cadreNotes" rows="2" placeholder="Keterangan tambahan (opsional)" />
                </label>
            </div>

            <footer class="flex justify-end gap-2 border-t border-stone-100 p-4 sm:px-6">
                <x-button type="button" variant="secondary" wire:click="$set('cadreModalOpen', false)">Batal</x-button>
                <x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="cadreSkDocument">Simpan Kader</x-button>
            </footer>
        </form>
        </x-modal>
    @endif

    {{-- MODAL DETAIL KETUA / PEMANGKU ADAT --}}
    @if ($customDetailModalOpen && $detailCustom)
        <x-modal max-width="max-w-xl">
            <div class="flex max-h-[85vh] flex-col">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-amber-700 ring-1 ring-amber-100">Detail Pemangku Adat</span>
                        <h3 class="mt-2 text-xl font-bold text-stone-900">{{ $detailCustom->displayName() }}</h3>
                        <p class="mt-0.5 text-sm font-semibold text-amber-700">{{ $detailCustom->positionLabel() }} · {{ $detailCustom->customary_institution }}</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="$set('customDetailModalOpen', false)" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>
                <div class="flex-1 overflow-y-auto p-5 sm:p-6">
                    <dl class="divide-y divide-stone-100 text-sm">
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Sumber Data</dt>
                            <dd class="mt-1 font-semibold text-stone-800 sm:col-span-2 sm:mt-0">
                                {{ $detailCustom->is_manual_entry ? 'Input Manual ('.$detailCustom->manual_reason.')' : 'Data Penduduk Desa' }}
                            </dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">NIK</dt>
                            <dd class="mt-1 font-mono text-stone-800 sm:col-span-2 sm:mt-0">{{ $detailCustom->displayNik() ? \App\Support\SensitiveData::maskIdentifier($detailCustom->displayNik()) : '-' }}</dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Nomor SK Pengukuhan</dt>
                            <dd class="mt-1 font-mono text-stone-800 sm:col-span-2 sm:mt-0">{{ $detailCustom->decree_number ?: '-' }}</dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Masa Bakti</dt>
                            <dd class="mt-1 text-stone-800 sm:col-span-2 sm:mt-0">
                                {{ $detailCustom->appointed_at ? $detailCustom->appointed_at->format('d/m/Y') : '-' }}
                                {{ $detailCustom->term_end_at ? ' s/d '.$detailCustom->term_end_at->format('d/m/Y') : '' }}
                            </dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="font-medium text-stone-500">Catatan</dt>
                            <dd class="mt-1 text-stone-700 sm:col-span-2 sm:mt-0">{{ $detailCustom->notes ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
                <footer class="flex justify-end border-t border-stone-100 p-4 sm:px-6">
                    <x-button variant="secondary" wire:click="$set('customDetailModalOpen', false)">Tutup</x-button>
                </footer>
            </div>
        </x-modal>
    @endif

    {{-- MODAL FORM KETUA / PEMANGKU ADAT --}}
    @if ($customModalOpen)
        <x-modal max-width="max-w-2xl">
        <form wire:submit="saveCustomLeader" class="flex max-h-[85vh] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <h3 class="text-xl font-bold text-stone-900">{{ $editingCustomId ? 'Ubah Data Ketua / Pemangku Adat' : 'Tambah Ketua / Pemangku Adat' }}</h3>
                    <p class="mt-1 text-sm text-stone-500">Pilih penduduk dari database desa atau gunakan input manual bila belum terdaftar.</p>
                </div>
                <x-button variant="ghost" size="sm" type="button" wire:click="$set('customModalOpen', false)" aria-label="Tutup" class="!p-2">
                    <x-icon name="close" class="h-5 w-5" />
                </x-button>
            </header>

            <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-stone-700">
                    <input type="checkbox" wire:model.live="customIsManual" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Input manual (tokoh adat belum terdaftar di database penduduk desa)</span>
                </label>

                @if (! $customIsManual)
                    <div>
                        <x-searchable-select
                            label="Pilih Penduduk *"
                            search-model="customResidentSearch"
                            select-action="selectCustomResident"
                            :options="$customResidentOptions"
                            :search-value="$customResidentSearch"
                            :selected-value="$customResidentId"
                            placeholder="Ketik nama atau NIK penduduk..."
                            empty-text="Penduduk tidak ditemukan dalam cakupan desa."
                        />
                        @error('customResidentId') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror

                        @if ($selectedCustomResident)
                            <div class="mt-2 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-2.5 text-xs text-emerald-800">
                                <span class="font-bold">{{ $selectedCustomResident->full_name }}</span> ·
                                NIK: <span class="font-mono">{{ \App\Support\SensitiveData::maskIdentifier($selectedCustomResident->nik) }}</span> ·
                                {{ $selectedCustomResident->current_address ?: 'Alamat belum diisi' }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Lengkap *</span>
                            <x-input type="text" wire:model="customManualName" placeholder="Nama lengkap pemangku adat" />
                            @error('customManualName') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">NIK (Opsional)</span>
                            <x-input type="text" wire:model="customManualNik" placeholder="16 digit NIK" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Alasan Input Manual *</span>
                        <x-input type="text" wire:model="customManualReason" placeholder="Contoh: Tokoh adat berdomisili di luar wilayah administrasi desa" />
                        @error('customManualReason') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Lembaga / Suku Adat *</span>
                        <x-input type="text" wire:model="customInstitution" placeholder="Contoh: Lembaga Adat Desa Tobadak" />
                        @error('customInstitution') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jabatan Adat *</span>
                        <x-select wire:model.live="customPosition">
                            @foreach (\App\Models\CustomaryLeader::POSITIONS as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                </div>

                @if ($customPosition === 'PENGURUS_LAINNYA')
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Sebutkan Jabatan Adat *</span>
                        <x-input type="text" wire:model="customPositionOther" placeholder="Contoh: Juru Bicara Adat / Panglima Adat" />
                        @error('customPositionOther') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </label>
                @endif

                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">No. SK Pengukuhan</span>
                        <x-input type="text" wire:model="customDecreeNumber" placeholder="Nomor SK" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Tanggal Pengukuhan</span>
                        <x-input type="date" wire:model="customAppointedAt" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Akhir Masa Bakti</span>
                        <x-input type="date" wire:model="customTermEndAt" />
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Status *</span>
                        <x-select wire:model="customStatus">
                            @foreach (\App\Models\CustomaryLeader::STATUSES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Catatan</span>
                        <x-input type="text" wire:model="customNotes" placeholder="Keterangan tambahan (opsional)" />
                    </label>
                </div>
            </div>

            <footer class="flex justify-end gap-2 border-t border-stone-100 p-4 sm:px-6">
                <x-button type="button" variant="secondary" wire:click="$set('customModalOpen', false)">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Data Adat</x-button>
            </footer>
        </form>
        </x-modal>
    @endif

    {{-- MODAL KONFIRMASI HAPUS --}}
    @if ($deleteModalOpen)
        <x-modal max-width="max-w-md">
            <div class="p-6">
                <h3 class="text-lg font-bold text-stone-900">Hapus Data?</h3>
                <p class="mt-2 text-sm text-stone-600">Anda yakin ingin menghapus <strong>{{ $deleteTargetLabel }}</strong>? Data yang dihapus tidak akan tampil pada daftar aktif.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <x-button variant="secondary" wire:click="$set('deleteModalOpen', false)">Batal</x-button>
                    <x-button variant="danger" wire:click="performDelete">Ya, Hapus</x-button>
                </div>
            </div>
        </x-modal>
    @endif
</div>
