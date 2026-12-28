<div class="space-y-6" x-data="{ activeTab: @entangle('section') }">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Data Anak Tidak Sekolah tidak dapat diproses" />

    {{-- Navigasi Sub-Tab Modul Terpadu ATS & Anak Bersekolah (Alpine.js Client-Side Switching Tanpa Beban Server) --}}
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-3.5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <button type="button" @click="activeTab = 'ats_dashboard'" :class="activeTab === 'ats_dashboard' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100/80 hover:text-stone-900'" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    Ringkasan &amp; Deteksi Radar
                </button>
                <button type="button" @click="activeTab = 'ats_statistics'" :class="activeTab === 'ats_statistics' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100/80 hover:text-stone-900'" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    Statistik
                </button>
                <button type="button" @click="activeTab = 'ats_records'" :class="activeTab === 'ats_records' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100/80 hover:text-stone-900'" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    Data ATS ({{ $summary['ats_total'] }})
                </button>
                <button type="button" @click="activeTab = 'ats_schooling'" :class="activeTab === 'ats_schooling' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100/80 hover:text-stone-900'" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    Anak Bersekolah ({{ $summary['school_age_total'] }})
                </button>
                <button type="button" @click="activeTab = 'ats_followups'" :class="activeTab === 'ats_followups' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100/80 hover:text-stone-900'" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-bold transition">
                    Tindak Lanjut &amp; Rekapitulasi
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $atsReportParams = array_filter([
                        'section' => match ($section) {
                            'ats_dashboard' => 'radar',
                            'ats_followups' => 'ats_followups',
                            'ats_records' => 'ats_records',
                            default => 'all',
                        },
                        'village_id' => $villageFilter,
                        'hamlet_id' => $hamletFilter,
                        'category' => $categoryFilter,
                        'education_level' => $levelFilter,
                        'follow_up_status' => $followUpStatusFilter,
                        'follow_up_plan' => $followUpPlanFilter,
                        'search' => trim($search),
                    ], fn ($v) => $v !== '' && $v !== null);
                @endphp
                <a href="{{ route('ats.report.print', $atsReportParams) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                    <x-icon name="file" class="h-4 w-4 text-emerald-600" />
                    Cetak PDF
                </a>
                <a href="{{ route('ats.report.download', $atsReportParams) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                    <x-icon name="download" class="h-4 w-4 text-sky-600" />
                    Unduh CSV
                </a>
                @if ($canManage)
                    <x-button variant="primary" wire:click="openCreate">
                        <x-icon name="file-plus" class="h-4 w-4" />
                        Catat ATS Baru
                    </x-button>
                @endif
            </div>
        </div>
    </section>

    {{-- Ringkasan Indikator KPI Sesuai Sub-Tab Aktif (Terganti Otomatis Tanpa Request Server) --}}
    @php
        $kpiSets = [
            'ats_dashboard' => [
                ['label' => 'Anak Usia Sekolah (5–18 Thn)', 'value' => $summary['school_age_total'], 'sub' => 'Penduduk hidup usia 5–18 tahun', 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Terdeteksi Perlu Konfirmasi', 'value' => $summary['detected_total'], 'sub' => $summary['unrecorded_mismatch'].' belum didata operator', 'icon' => 'alert', 'tone' => 'amber'],
                ['label' => 'Tercatat Anak Tidak Sekolah', 'value' => $summary['ats_total'], 'sub' => 'BPS, Putus Sekolah (DO), & LTM', 'icon' => 'clock', 'tone' => 'rose'],
                ['label' => 'Ditindaklanjuti / Kembali Belajar', 'value' => $summary['followup_home_visit'] + $summary['followup_pkbm'] + $summary['followup_resolved'], 'sub' => 'Pendampingan, PKBM, & sekolah formal', 'icon' => 'check', 'tone' => 'blue'],
            ],
            'ats_statistics' => [
                ['label' => 'Anak Usia Sekolah (5–18 Thn)', 'value' => $summary['school_age_total'], 'sub' => 'Penduduk hidup usia 5–18 tahun', 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Terdeteksi Perlu Konfirmasi', 'value' => $summary['detected_total'], 'sub' => $summary['unrecorded_mismatch'].' belum didata operator', 'icon' => 'alert', 'tone' => 'amber'],
                ['label' => 'Tercatat Anak Tidak Sekolah', 'value' => $summary['ats_total'], 'sub' => 'BPS, Putus Sekolah (DO), & LTM', 'icon' => 'clock', 'tone' => 'rose'],
                ['label' => 'Terverifikasi Aktif Bersekolah', 'value' => $summary['active_school_verified'], 'sub' => 'Telah dikonfirmasi aktif belajar', 'icon' => 'check', 'tone' => 'blue'],
            ],
            'ats_records' => [
                ['label' => 'Total ATS Tercatat', 'value' => $summary['ats_total'], 'sub' => 'Anak usia 5–18 tahun', 'icon' => 'users', 'tone' => 'rose'],
                ['label' => 'Belum Pernah Sekolah', 'value' => $summary['never_schooled'], 'sub' => 'Usia 5–18 belum pernah sekolah', 'icon' => 'alert', 'tone' => 'amber'],
                ['label' => 'Putus Sekolah (Drop Out)', 'value' => $summary['dropped_out'], 'sub' => 'Belum tamat SD / SMP / SMA', 'icon' => 'clock', 'tone' => 'blue'],
                ['label' => 'Lulus Tidak Melanjutkan', 'value' => $summary['not_continuing'], 'sub' => 'Tamat SD/SMP tidak lanjut', 'icon' => 'file', 'tone' => 'emerald'],
            ],
            'ats_schooling' => [
                ['label' => 'Total Anak Usia Sekolah', 'value' => $summary['school_age_total'], 'sub' => 'Penduduk hidup usia 5–18 tahun', 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Jenjang SD (6–12 Thn)', 'value' => $summary['by_level']['SD']['total_age'], 'sub' => 'Usia pendidikan dasar', 'icon' => 'folder', 'tone' => 'blue'],
                ['label' => 'Jenjang SMP (13–15 Thn)', 'value' => $summary['by_level']['SMP']['total_age'], 'sub' => 'Usia pendidikan menengah pertama', 'icon' => 'folder', 'tone' => 'amber'],
                ['label' => 'Jenjang SMA/SMK (16–18 Thn)', 'value' => $summary['by_level']['SMA_SMK']['total_age'], 'sub' => 'Usia pendidikan menengah atas', 'icon' => 'check', 'tone' => 'emerald'],
            ],
            'ats_followups' => [
                ['label' => 'Perlu Verifikasi Lapangan', 'value' => $summary['followup_identified'], 'sub' => 'Menunggu kunjungan petugas', 'icon' => 'alert', 'tone' => 'amber'],
                ['label' => 'Kunjungan Rumah', 'value' => $summary['followup_home_visit'], 'sub' => 'Dalam pendampingan keluarga', 'icon' => 'users', 'tone' => 'blue'],
                ['label' => 'Kejar Paket A/B/C (PKBM)', 'value' => $summary['followup_pkbm'], 'sub' => 'Difasilitasi pendidikan nonformal', 'icon' => 'folder', 'tone' => 'emerald'],
                ['label' => 'Tuntas / Kembali Sekolah', 'value' => $summary['followup_resolved'], 'sub' => 'Kembali aktif belajar', 'icon' => 'check', 'tone' => 'emerald'],
            ],
        ];
    @endphp

    @foreach ($kpiSets as $tabKey => $cards)
        <section x-show="activeTab === '{{ $tabKey }}'" x-cloak class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($cards as $stat)
                @php
                    $toneClasses = match ($stat['tone']) {
                        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
                        'blue' => 'bg-sky-50 text-sky-600 ring-sky-100',
                        'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
                        default => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                    };
                @endphp
                <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-stone-500">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs font-medium text-stone-400">{{ $stat['sub'] }}</p>
                        </div>
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl ring-1 ring-inset {{ $toneClasses }}">
                            <x-icon :name="$stat['icon']" class="h-6 w-6" />
                        </span>
                    </div>
                </article>
            @endforeach
        </section>
    @endforeach

    <div x-show="activeTab === 'ats_statistics'" x-cloak class="space-y-6">
        {{-- Matriks Pemantauan Jenjang Usia (PAUD, SD, SMP, SMA/SMK) & Kategori ATS --}}
        <section class="grid gap-4 lg:grid-cols-12">
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur lg:col-span-7 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Standar Usia Pendidikan</span>
                        <h3 class="mt-2 text-lg font-bold text-stone-900">Pemantauan per Jenjang Usia (5–18 Tahun)</h3>
                    </div>
                    <span class="text-xs font-semibold text-stone-400">Standar: PAUD (5 thn) · Masuk SD (6 thn) · SMP (13–15 thn) · SMA/SMK (16–18 thn)</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($summary['by_level'] as $levelKey => $levelStat)
                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-stone-800">{{ $levelStat['label'] }}</p>
                                    <p class="text-xs font-medium text-stone-400">Rentang usia {{ $levelStat['age_range'] }}</p>
                                </div>
                                <span class="rounded-xl bg-white px-2.5 py-1 text-xs font-bold tabular-nums text-stone-700 ring-1 ring-stone-200/80">{{ number_format($levelStat['total_age'], 0, ',', '.') }} anak</span>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1 font-bold text-amber-700 ring-1 ring-amber-100">
                                    Terdeteksi Radar: {{ number_format($levelStat['radar_mismatch'], 0, ',', '.') }}
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1 font-bold text-rose-700 ring-1 ring-rose-100">
                                    Tercatat ATS: {{ number_format($levelStat['recorded_ats'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur lg:col-span-5 sm:p-6">
                <span class="inline-flex rounded-full bg-rose-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-rose-700 ring-1 ring-rose-100">Klasifikasi ATS</span>
                <h3 class="mt-2 text-lg font-bold text-stone-900">Komposisi Anak Tidak Sekolah</h3>
                <p class="mt-1 text-xs leading-5 text-stone-500">Rekap penduduk usia 5–18 tahun berdasarkan kondisi partisipasi pendidikan.</p>
                <div class="mt-4 space-y-3">
                    @foreach ([
                        ['label' => 'Belum Pernah Sekolah (BPS)', 'desc' => 'Anak usia 5–18 tahun yang sama sekali belum pernah mengenyam pendidikan', 'value' => $summary['never_schooled'], 'badge' => 'bg-rose-50 text-rose-700 ring-rose-100'],
                        ['label' => 'Putus Sekolah / Drop Out (DO)', 'desc' => 'Berhenti sebelum tamat pada jenjang PAUD, SD, SMP, atau SMA/SMK', 'value' => $summary['dropped_out'], 'badge' => 'bg-amber-50 text-amber-700 ring-amber-100'],
                        ['label' => 'Lulus Tidak Melanjutkan (LTM)', 'desc' => 'Sudah lulus SD/SMP namun tidak melanjutkan ke jenjang berikutnya', 'value' => $summary['not_continuing'], 'badge' => 'bg-sky-50 text-sky-700 ring-sky-100'],
                        ['label' => 'Terverifikasi Aktif Bersekolah', 'desc' => 'Telah dikonfirmasi operator sedang aktif bersekolah', 'value' => $summary['active_school_verified'], 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
                    ] as $catItem)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-stone-50/60 px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-stone-800">{{ $catItem['label'] }}</p>
                                <p class="truncate text-xs text-stone-400">{{ $catItem['desc'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-xl px-3 py-1.5 text-sm font-bold tabular-nums ring-1 {{ $catItem['badge'] }}">{{ number_format($catItem['value'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>
    </div>

    <div x-show="activeTab === 'ats_dashboard'" x-cloak class="space-y-6">
        {{-- Tabel Radar Deteksi Usia & Pendidikan (Mengikuti pola kanonis Data Penduduk) --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="p-5 sm:p-6 pb-2">
                <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.12em] text-amber-700 ring-1 ring-amber-100">Deteksi Otomatis Usia 5–18 Tahun</span>
                <h3 class="mt-2 text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Radar Deteksi Usia &amp; Anak Tidak Sekolah</h3>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Membandingkan perkiraan umur penduduk usia 5–18 tahun dengan riwayat pendidikan di DDK (misal usia masuk SD 6 tahun, namun umur 8 tahun belum ada pendidikan, atau usia SMA namun pendidikan masih SD/SMP).</p>
            </div>

            <x-filter.bar>
                <x-filter.tabs :options="['mismatch' => 'Perlu Konfirmasi / Indikasi ATS', 'unrecorded_mismatch' => 'Belum Didata Operator', 'all_age' => 'Semua Usia 5–18 Tahun']" :value="$radarMode" property="radarMode" label="Filter mode deteksi usia" />
                <x-filter.summary :total="$radarTable['total']" :from="$radarTable['from']" :to="$radarTable['to']" noun="anak usia 5–18 tahun" />
            </x-filter.bar>

            <x-filter.bar layout="population" class="xl:!grid-cols-[minmax(16rem,1fr)_15rem_15rem]">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama anak, NIK, nomor KK, atau nama orang tua..." label="Cari anak usia sekolah" loading-target="search" />
                @if ($isMultiVillage)
                    <x-filter.select wire:model.live="villageFilter" label="Filter desa">
                        <option value="">Semua desa</option>
                        @foreach ($villageOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filter.select>
                @endif
                <x-filter.select wire:model.live="levelFilter" label="Filter jenjang usia">
                    <option value="">Semua jenjang usia (5–18 thn)</option>
                    @foreach ($educationLevels as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="hamletFilter" label="Filter dusun">
                    <option value="">Semua dusun</option>
                    @foreach ($hamletOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filter.select>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,radarMode,levelFilter,hamletFilter,nextPage,previousPage">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anak &amp; Orang Tua</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Perkiraan Umur &amp; Jenjang</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pendidikan di DDK</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Hasil Deteksi &amp; Status ATS</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($radarTable['rows'] as $row)
                            @php
                                /** @var \App\Models\Resident $resident */
                                $resident = $row['resident'];
                                /** @var \App\Models\OutOfSchoolChild|null $record */
                                $record = $row['record'];
                                $analysis = $row['analysis'];
                                $badgeClass = match ($analysis['alert_level']) {
                                    'high' => 'bg-rose-50 text-rose-700 ring-rose-100',
                                    'medium' => 'bg-amber-50 text-amber-700 ring-amber-100',
                                    'verified' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                                    default => 'bg-sky-50 text-sky-700 ring-sky-100',
                                };
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $radarTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-resident-avatar :resident="$resident" size="md" />
                                        <div>
                                            <p class="whitespace-nowrap text-sm font-bold text-stone-800">{{ $resident->full_name }}</p>
                                            <p class="mt-0.5 text-xs tabular-nums text-stone-500">NIK {{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }} · KK {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</p>
                                            <p class="mt-0.5 text-xs text-stone-400">Ortu: {{ $resident->father_name ?: '-' }} / {{ $resident->mother_name ?: '-' }} · {{ $resident->village?->name ? 'Desa '.$resident->village->name.' · ' : '' }}{{ $resident->hamlet?->name ?? 'Tanpa Dusun' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex rounded-xl bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-800 ring-1 ring-emerald-100">{{ $analysis['age'] }} Tahun</span>
                                        <span class="text-xs font-semibold text-stone-500">Lahir {{ $resident->birth_date?->format('d/m/Y') }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-bold text-stone-700">{{ $analysis['expected_grade_label'] }}</p>
                                    <p class="text-xs text-stone-400">Sasaran: {{ $analysis['expected_level_label'] }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-xl bg-stone-100 px-2.5 py-1 text-xs font-bold text-stone-700">{{ $analysis['recorded_education_label'] }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($record)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $badgeClass }}">
                                            {{ $categories[$record->category] ?? $record->category }}
                                        </span>
                                        <p class="mt-1 max-w-xs text-xs text-stone-600">
                                            {{ $record->last_grade ?: ($educationLevels[$record->education_level] ?? $record->education_level) }}
                                            @if ($record->reason)
                                                · {{ $reasons[$record->reason] ?? $record->reason }}
                                            @endif
                                        </p>
                                    @else
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $badgeClass }}">
                                            {{ $analysis['is_mismatch'] ? 'Belum Tercatat Sesuai Usia' : 'Sesuai Usia' }}
                                        </span>
                                        <p class="mt-1 max-w-xs text-xs text-stone-600">{{ $analysis['summary'] }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <x-button variant="soft" size="sm" wire:click="openDetail('{{ $record?->uid }}', {{ $resident->id }})">
                                            <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                        </x-button>
                                        @if ($canManage)
                                            <x-button variant="warning" size="sm" wire:click="openCreate({{ $resident->id }})">
                                                <x-icon name="pencil" class="h-3.5 w-3.5" /> {{ $record ? 'Update ATS' : 'Catat ATS' }}
                                            </x-button>
                                            @if (! $record || $record->category !== 'ACTIVE_SCHOOL')
                                                <x-button variant="soft" size="sm" wire:click="openCreate({{ $resident->id }}, 'ACTIVE_SCHOOL')">
                                                    <x-icon name="check" class="h-3.5 w-3.5" /> Aktif Sekolah
                                                </x-button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100">
                                <td colspan="6" class="px-5 py-16">
                                    <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                        <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100">
                                            <x-icon :name="$search !== '' ? 'search' : 'users'" class="h-7 w-7" />
                                        </span>
                                        <p class="mt-4 text-base font-bold text-stone-800">{{ $search !== '' ? 'Tidak ada hasil pencarian' : 'Tidak ada anak yang terdeteksi pada filter ini' }}</p>
                                        <p class="mt-1 text-sm text-stone-500">{{ $search !== '' ? 'Coba kata kunci atau filter jenjang usia lain.' : 'Ubah tab ke Semua Usia 5–18 Tahun atau tambahkan data Anak Tidak Sekolah secara langsung.' }}</p>
                                        @if ($canManage)
                                            <x-button variant="primary" wire:click="openCreate" class="mt-5">
                                                <x-icon name="file-plus" class="h-4 w-4" /> Catat Anak Tidak Sekolah
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $radarTable['page'] }}</span> dari <span class="tabular-nums">{{ $radarTable['lastPage'] }}</span></p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$radarTable['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$radarTable['page'] >= $radarTable['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                </div>
            </div>
        </section>
    </div>

    <div x-show="activeTab === 'ats_records'" x-cloak class="space-y-6">
        {{-- Tabel Manajemen Data Anak Tidak Sekolah (Pola Kanonis Data Penduduk) --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="p-5 sm:p-6 pb-2">
                <span class="inline-flex rounded-full bg-rose-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.12em] text-rose-700 ring-1 ring-rose-100">PAUD · SD · SMP · SMA/SMK</span>
                <h3 class="mt-2 text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Data Anak Tidak Sekolah (ATS)</h3>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Daftar penduduk usia 5–18 tahun yang belum pernah bersekolah, putus sekolah (drop out), atau lulus tidak melanjutkan ke jenjang berikutnya.</p>
            </div>

            <x-filter.bar>
                <x-filter.tabs :options="['ats' => 'Anak Tidak Sekolah (BPS / DO / LTM)', 'active_school' => 'Terverifikasi Aktif Sekolah', 'all' => 'Semua Catatan']" :value="$recordMode" property="recordMode" label="Filter kelompok data ATS" />
                <x-filter.summary :total="$recordsTable['total']" :from="$recordsTable['from']" :to="$recordsTable['to']" noun="data anak" />
            </x-filter.bar>

            <x-filter.bar layout="population">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama anak, NIK, nomor KK, sekolah, atau orang tua..." label="Cari data ATS" loading-target="search" />
                @if ($isMultiVillage)
                    <x-filter.select wire:model.live="villageFilter" label="Filter desa">
                        <option value="">Semua desa</option>
                        @foreach ($villageOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filter.select>
                @endif
                <x-filter.select wire:model.live="levelFilter" label="Filter jenjang pendidikan">
                    <option value="">Semua jenjang (PAUD–SMA/SMK)</option>
                    @foreach ($educationLevels as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="categoryFilter" label="Filter kategori ATS">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="hamletFilter" label="Filter dusun">
                    <option value="">Semua dusun</option>
                    @foreach ($hamletOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filter.select>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,recordMode,levelFilter,categoryFilter,hamletFilter,nextPage,previousPage">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anak &amp; Usia</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">NIK / KK &amp; Wilayah</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jenjang &amp; Kategori</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Kelas Terakhir &amp; Alasan</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Tindak Lanjut</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recordsTable['rows'] as $record)
                            @php
                                $resident = $record->resident;
                                $age = (int) ($resident?->birth_date?->age ?? 0);
                                $catClasses = match ($record->category) {
                                    'NEVER_SCHOOLED' => 'bg-rose-50 text-rose-700 ring-rose-100',
                                    'DROPPED_OUT' => 'bg-amber-50 text-amber-700 ring-amber-100',
                                    'NOT_CONTINUING' => 'bg-sky-50 text-sky-700 ring-sky-100',
                                    default => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                                };
                                $followClasses = match ($record->follow_up_status) {
                                    'IDENTIFIED' => 'bg-amber-50 text-amber-700 ring-amber-100',
                                    'HOME_VISIT' => 'bg-sky-50 text-sky-700 ring-sky-100',
                                    'REFERRED_PKBM' => 'bg-violet-50 text-violet-700 ring-violet-100',
                                    default => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                                };
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $recordsTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-resident-avatar :resident="$resident" size="md" />
                                        <div>
                                            <p class="whitespace-nowrap text-sm font-bold text-stone-800">{{ $resident?->full_name ?? '-' }}</p>
                                            <p class="mt-0.5 text-xs font-medium text-stone-500">{{ $age }} Tahun · {{ $resident?->gender === 'MALE' ? 'Laki-laki' : 'Perempuan' }}</p>
                                            <p class="mt-0.5 text-xs text-stone-400">Ortu: {{ $resident?->father_name ?: '-' }} / {{ $resident?->mother_name ?: '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-sm font-medium text-stone-700">
                                    <p class="tabular-nums">{{ \App\Support\SensitiveData::maskIdentifier($resident?->nik) }}</p>
                                    <p class="mt-0.5 text-xs font-bold tabular-nums text-emerald-700">KK {{ \App\Support\SensitiveData::maskIdentifier($resident?->family_card_number) }}</p>
                                    <p class="mt-0.5 text-xs text-stone-400">{{ $resident?->village?->name ? 'Desa '.$resident->village->name.' · ' : '' }}{{ $resident?->hamlet?->name ?? '-' }}{{ $resident?->neighborhoodUnit ? ' · RT '.$resident->neighborhoodUnit->rt.'/RW '.$resident->neighborhoodUnit->rw : '' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $catClasses }}">
                                        {{ $categories[$record->category] ?? $record->category }}
                                    </span>
                                    <p class="mt-1 text-xs font-bold text-stone-700">{{ $educationLevels[$record->education_level] ?? $record->education_level }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-sm font-semibold text-stone-800">{{ $record->last_grade ?: '-' }}</p>
                                    @if ($record->last_school_name)
                                        <p class="mt-0.5 text-xs font-medium text-stone-500">{{ $record->last_school_name }}{{ $record->dropout_year ? ' ('.$record->dropout_year.')' : '' }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-stone-400">{{ $reasons[$record->reason] ?? ($record->reason ?: '-') }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $followClasses }}">
                                        {{ $followUpStatuses[$record->follow_up_status] ?? $record->follow_up_status }}
                                    </span>
                                    @if ($record->follow_up_plan)
                                        <p class="mt-1 text-xs text-stone-500">{{ $followUpPlans[$record->follow_up_plan] ?? $record->follow_up_plan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <x-button variant="soft" size="sm" wire:click="openDetail('{{ $record->uid }}')">
                                            <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                        </x-button>
                                        @if ($canManage)
                                            <x-button variant="soft" size="sm" wire:click="openFollowUpModal('{{ $record->uid }}')">
                                                <x-icon name="check" class="h-3.5 w-3.5" /> Tindak Lanjut
                                            </x-button>
                                            <x-button variant="soft" size="sm" wire:click="openEdit('{{ $record->uid }}')">
                                                <x-icon name="pencil" class="h-3.5 w-3.5" /> Edit
                                            </x-button>
                                            <x-button variant="danger" size="sm" wire:click="delete('{{ $record->uid }}')" wire:confirm="Hapus catatan pemantauan pendidikan anak ini?">
                                                <x-icon name="trash" class="h-3.5 w-3.5" /> Hapus
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100">
                                <td colspan="7" class="px-5 py-16">
                                    <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                        <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100">
                                            <x-icon :name="$search !== '' ? 'search' : 'users'" class="h-7 w-7" />
                                        </span>
                                        <p class="mt-4 text-base font-bold text-stone-800">{{ $search !== '' ? 'Tidak ada hasil' : 'Belum ada data Anak Tidak Sekolah' }}</p>
                                        <p class="mt-1 text-sm text-stone-500">{{ $search !== '' ? 'Coba kata kunci atau filter lain.' : 'Tambahkan data anak usia 5–18 tahun yang belum sekolah, putus sekolah, atau tidak melanjutkan.' }}</p>
                                        @if ($canManage)
                                            <x-button variant="primary" wire:click="openCreate" class="mt-5">
                                                <x-icon name="file-plus" class="h-4 w-4" /> Tambah Data ATS
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $recordsTable['page'] }}</span> dari <span class="tabular-nums">{{ $recordsTable['lastPage'] }}</span></p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$recordsTable['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$recordsTable['page'] >= $recordsTable['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                </div>
            </div>
        </section>
    </div>

    <div x-show="activeTab === 'ats_schooling'" x-cloak class="space-y-6">
        {{-- Tabel Data Anak Usia Sekolah & Bersekolah (Pola Kanonis Data Penduduk) --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="p-5 sm:p-6 pb-2">
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.12em] text-emerald-700 ring-1 ring-emerald-100">Partisipasi Pendidikan Aktif</span>
                <h3 class="mt-2 text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Data Anak Usia Sekolah &amp; Bersekolah (5–18 Tahun)</h3>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Basis data penduduk usia wajib belajar yang sedang menempuh pendidikan aktif di wilayah desa berdasarkan data kependudukan dan pemantauan berkala.</p>
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$schoolChildrenTable['total']" :from="$schoolChildrenTable['from']" :to="$schoolChildrenTable['to']" noun="anak usia sekolah" />
            </x-filter.bar>

            <x-filter.bar layout="population">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama anak, NIK, nomor KK, nama sekolah, orang tua..." label="Cari anak usia sekolah" loading-target="search" />
                @if ($isMultiVillage)
                    <x-filter.select wire:model.live="villageFilter" label="Filter desa">
                        <option value="">Semua desa</option>
                        @foreach ($villageOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filter.select>
                @endif
                <x-filter.select wire:model.live="levelFilter" label="Filter jenjang perkiraan">
                    <option value="">Semua jenjang (PAUD–SMA/SMK)</option>
                    <option value="PAUD">PAUD / TK (5 Tahun)</option>
                    <option value="SD">SD / Sederajat (6–12 Tahun)</option>
                    <option value="SMP">SMP / Sederajat (13–15 Tahun)</option>
                    <option value="SMA_SMK">SMA / SMK (16–18 Tahun)</option>
                </x-filter.select>
                <x-filter.select wire:model.live="hamletFilter" label="Filter dusun">
                    <option value="">Semua dusun</option>
                    @foreach ($hamletOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filter.select>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,levelFilter,hamletFilter,nextPage,previousPage">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anak &amp; Orang Tua</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Usia &amp; Estimasi Jenjang</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pendidikan DDK &amp; Sekolah</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status Partisipasi</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schoolChildrenTable['rows'] as $row)
                            @php
                                /** @var \App\Models\Resident $resident */
                                $resident = $row['resident'];
                                /** @var \App\Models\OutOfSchoolChild|null $record */
                                $record = $row['record'];
                                $analysis = $row['analysis'];
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $schoolChildrenTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-resident-avatar :resident="$resident" size="md" />
                                        <div>
                                            <p class="whitespace-nowrap text-sm font-bold text-stone-800">{{ $resident->full_name }}</p>
                                            <p class="mt-0.5 text-xs tabular-nums text-stone-500">NIK {{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }} · KK {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</p>
                                            <p class="mt-0.5 text-xs text-stone-400">Ortu: {{ $resident->father_name ?: '-' }} / {{ $resident->mother_name ?: '-' }} · {{ $resident->village?->name ? 'Desa '.$resident->village->name.' · ' : '' }}{{ $resident->hamlet?->name ?? 'Tanpa Dusun' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex rounded-xl bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-800 ring-1 ring-emerald-100">{{ $analysis['age'] }} Tahun</span>
                                        <span class="text-xs font-semibold text-stone-500">Lahir {{ $resident->birth_date?->format('d/m/Y') }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-bold text-stone-700">{{ $analysis['expected_grade_label'] }}</p>
                                    <p class="text-xs text-stone-400">Target: {{ $analysis['expected_level_label'] }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-xl bg-stone-100 px-2.5 py-1 text-xs font-bold text-stone-700">{{ $analysis['recorded_education_label'] }}</span>
                                    @if ($resident->school_name)
                                        <p class="mt-1 text-xs font-semibold text-emerald-700">{{ $resident->school_name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($record && in_array($record->category, ['NEVER_SCHOOLED', 'DROPPED_OUT', 'NOT_CONTINUING'], true))
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 ring-1 ring-rose-100">
                                            Tercatat ATS: {{ $categories[$record->category] ?? $record->category }}
                                        </span>
                                    @elseif ($record && $record->category === 'ACTIVE_SCHOOL')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                                            Aktif Bersekolah (Terkonfirmasi)
                                        </span>
                                    @elseif ($analysis['is_mismatch'])
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-100">
                                            Perlu Konfirmasi Usia
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                                            Aktif Bersekolah
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <x-button variant="soft" size="sm" wire:click="openDetail(null, {{ $resident->id }})">
                                            <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                        </x-button>
                                        @if ($canManage)
                                            <x-button variant="warning" size="sm" wire:click="openCreate({{ $resident->id }})">
                                                <x-icon name="pencil" class="h-3.5 w-3.5" /> {{ $record ? 'Update ATS' : 'Catat ATS' }}
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="mx-auto max-w-sm">
                                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-stone-100 text-stone-400 mx-auto">
                                            <x-icon name="users" class="h-7 w-7" />
                                        </span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Tidak ada anak usia sekolah yang sesuai filter</p>
                                        <p class="mt-1 text-sm text-stone-500">Coba ubah kata kunci pencarian atau bersihkan filter jenjang dan dusun.</p>
                                        @if ($search || $levelFilter || $hamletFilter)
                                            <x-button variant="secondary" size="sm" class="mt-4" wire:click="$set('search', ''); $set('levelFilter', ''); $set('hamletFilter', '');">
                                                Reset Filter
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $schoolChildrenTable['page'] }}</span> dari <span class="tabular-nums">{{ $schoolChildrenTable['lastPage'] }}</span></p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$schoolChildrenTable['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$schoolChildrenTable['page'] >= $schoolChildrenTable['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                </div>
            </div>
        </section>
    </div>

    <div x-show="activeTab === 'ats_followups'" x-cloak class="space-y-6">
        {{-- Rekapitulasi per Dusun & Jenjang --}}
        @if (! empty($summary['by_hamlet']))
            <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Rekap Wilayah</span>
                        <h3 class="mt-2 text-lg font-bold text-stone-900">Sebaran Anak Tidak Sekolah per Dusun</h3>
                    </div>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($summary['by_hamlet'] as $hamletRow)
                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-stone-800">{{ $hamletRow['hamlet'] }}</p>
                                <span class="rounded-xl bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 ring-1 ring-rose-100">{{ $hamletRow['total'] }} ATS</span>
                            </div>
                            <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                                <div class="rounded-xl bg-white p-2 ring-1 ring-stone-100">
                                    <p class="font-bold text-stone-800">{{ $hamletRow['never_schooled'] }}</p>
                                    <p class="text-[0.68rem] text-stone-400">Belum Sekolah</p>
                                </div>
                                <div class="rounded-xl bg-white p-2 ring-1 ring-stone-100">
                                    <p class="font-bold text-stone-800">{{ $hamletRow['dropped_out'] }}</p>
                                    <p class="text-[0.68rem] text-stone-400">Putus (DO)</p>
                                </div>
                                <div class="rounded-xl bg-white p-2 ring-1 ring-stone-100">
                                    <p class="font-bold text-stone-800">{{ $hamletRow['not_continuing'] }}</p>
                                    <p class="text-[0.68rem] text-stone-400">Tidak Lanjut</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Tabel Tindak Lanjut & Reintegrasi Pendidikan --}}
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="p-5 sm:p-6 pb-2">
                <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.12em] text-sky-700 ring-1 ring-sky-100">Sekolah Formal · PKBM Paket A/B/C</span>
                <h3 class="mt-2 text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Tindak Lanjut &amp; Rekap Pendampingan ATS</h3>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Pantau progres kunjungan rumah, fasilitasi kembali ke sekolah formal, pendaftaran Kejar Paket A/B/C (PKBM), dan bantuan pendidikan desa.</p>
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$followUpsTable['total']" :from="$followUpsTable['from']" :to="$followUpsTable['to']" noun="rencana tindak lanjut" />
            </x-filter.bar>

            <x-filter.bar layout="population">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama anak, NIK, atau sekolah/PKBM tujuan..." label="Cari tindak lanjut ATS" loading-target="search" />
                @if ($isMultiVillage)
                    <x-filter.select wire:model.live="villageFilter" label="Filter desa">
                        <option value="">Semua desa</option>
                        @foreach ($villageOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filter.select>
                @endif
                <x-filter.select wire:model.live="followUpStatusFilter" label="Filter status tindak lanjut">
                    <option value="">Semua status tindak lanjut</option>
                    @foreach ($followUpStatuses as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="followUpPlanFilter" label="Filter rencana intervensi">
                    <option value="">Semua rencana intervensi</option>
                    @foreach ($followUpPlans as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="levelFilter" label="Filter jenjang">
                    <option value="">Semua jenjang</option>
                    @foreach ($educationLevels as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.live="hamletFilter" label="Filter dusun">
                    <option value="">Semua dusun</option>
                    @foreach ($hamletOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filter.select>
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,followUpStatusFilter,followUpPlanFilter,levelFilter,villageFilter,hamletFilter,nextPage,previousPage">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anak &amp; Jenjang ATS</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Rencana Intervensi</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Sekolah / PKBM Tujuan</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status &amp; Catatan Pendampingan</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($followUpsTable['rows'] as $record)
                            @php
                                $resident = $record->resident;
                                $age = (int) ($resident?->birth_date?->age ?? 0);
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $followUpsTable['from'] + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-resident-avatar :resident="$resident" size="md" />
                                        <div>
                                            <p class="text-sm font-bold text-stone-800">{{ $resident?->full_name ?? '-' }} ({{ $age }} thn)</p>
                                            <p class="mt-0.5 text-xs font-semibold text-emerald-700">{{ $educationLevels[$record->education_level] ?? $record->education_level }} · {{ $categories[$record->category] ?? $record->category }}</p>
                                            <p class="mt-0.5 text-xs text-stone-400">{{ $resident?->village?->name ? 'Desa '.$resident->village->name.' · ' : '' }}{{ $resident?->hamlet?->name ?? '-' }} · Ortu: {{ $resident?->father_name ?: '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-sm font-semibold text-stone-800">{{ $followUpPlans[$record->follow_up_plan] ?? 'Belum ditentukan' }}</p>
                                    <p class="mt-0.5 text-xs text-stone-400">Alasan ATS: {{ $reasons[$record->reason] ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-sm font-semibold text-stone-700">{{ $record->target_institution_name ?: 'Belum ditentukan' }}</p>
                                    @if ($record->last_school_name)
                                        <p class="mt-0.5 text-xs text-stone-400">Sekolah asal: {{ $record->last_school_name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                                        {{ $followUpStatuses[$record->follow_up_status] ?? $record->follow_up_status }}
                                    </span>
                                    <p class="mt-1 max-w-sm text-xs text-stone-600">{{ $record->follow_up_notes ?: 'Belum ada catatan kunjungan lapangan.' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        <x-button variant="soft" size="sm" wire:click="openDetail('{{ $record->uid }}')">
                                            <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                        </x-button>
                                        @if ($canManage)
                                            <x-button variant="primary" size="sm" wire:click="openFollowUpModal('{{ $record->uid }}')">
                                                <x-icon name="check" class="h-3.5 w-3.5" /> Update Progres
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100">
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-emerald-100">
                                            <x-icon name="check" class="h-7 w-7" />
                                        </span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada data tindak lanjut yang sesuai filter</p>
                                        <p class="mt-1 text-sm text-stone-500">Pilih filter lain atau tambahkan data Anak Tidak Sekolah terlebih dahulu.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $followUpsTable['page'] }}</span> dari <span class="tabular-nums">{{ $followUpsTable['lastPage'] }}</span></p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$followUpsTable['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$followUpsTable['page'] >= $followUpsTable['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal Form Tambah / Edit Data Anak Tidak Sekolah (Scrollable dengan Header & Footer Tetap) --}}
    @if ($formOpen)
        <x-modal maxWidth="max-w-4xl">
            <form wire:submit="save" class="flex max-h-[calc(100vh-3rem)] flex-col overflow-hidden">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 bg-white p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">{{ $editingUid ? 'Perbarui Data Pemantauan' : 'Pendataan Anak Usia 5–18 Tahun' }}</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $form['category'] === 'ACTIVE_SCHOOL' ? 'Konfirmasi Anak Aktif Bersekolah' : 'Data Anak Tidak Sekolah (ATS)' }}</h3>
                    </div>
                    <button type="button" wire:click="closeForm" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100 hover:text-stone-800">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5 sm:p-6">
                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700">
                            <p class="font-bold">Periksa kembali isian formulir:</p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-5">
                                @foreach ($errors->all() as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- 1. Pilih Penduduk Usia 5–18 Tahun (x-searchable-select + Auto-fill Read-Only) --}}
                    <section class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 sm:p-5">
                        <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-stone-700">1. Identitas Anak (Usia 5–18 Tahun)</h4>
                        <x-searchable-select
                            label="Pilih Anak dari Data Penduduk Desa"
                            search-model="residentSearch"
                            select-action="selectResident"
                            option-icon="users"
                            :options="$residentOptions"
                            :search-value="$residentSearch"
                            :selected-value="$form['resident_id']"
                            placeholder="Ketik nama anak, NIK, atau nomor KK..."
                            empty-text="Penduduk usia 5–18 tahun tidak ditemukan dalam cakupan wilayah Anda."
                        />
                        @error('form.resident_id')
                            <span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>
                        @enderror

                        @if ($selectedResident && $selectedResidentAnalysis)
                            <div class="mt-4 flex flex-col gap-4 rounded-2xl border border-emerald-100 bg-white p-4 sm:flex-row sm:items-start">
                                <x-resident-avatar :resident="$selectedResident" size="lg" class="ring-emerald-100" />
                                <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Nama &amp; NIK (Otomatis)</span>
                                        <p class="mt-1 text-sm font-bold text-stone-800">{{ $selectedResident->full_name }}</p>
                                        <p class="text-xs tabular-nums text-stone-500">NIK: {{ $selectedResident->nik }}</p>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Tanggal Lahir &amp; Perkiraan Usia</span>
                                        <p class="mt-1 text-sm font-bold text-emerald-700">{{ $selectedResidentAnalysis['age'] }} Tahun ({{ $selectedResident->birth_date?->format('d/m/Y') }})</p>
                                        <p class="text-xs text-stone-500">{{ $selectedResidentAnalysis['expected_grade_label'] }}</p>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Pendidikan Tercatat di DDK</span>
                                        <p class="mt-1 text-sm font-bold text-stone-800">{{ $selectedResidentAnalysis['recorded_education_label'] }}</p>
                                        <p class="text-xs text-stone-500">KK: {{ $selectedResident->family_card_number ?: '-' }}</p>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Nama Ayah &amp; Ibu</span>
                                        <p class="mt-1 text-sm font-semibold text-stone-700">{{ $selectedResident->father_name ?: '-' }} / {{ $selectedResident->mother_name ?: '-' }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Wilayah Tempat Tinggal</span>
                                        <p class="mt-1 text-sm font-semibold text-stone-700">
                                            {{ $selectedResident->hamlet?->name ?? 'Dusun belum diisi' }}
                                            {{ $selectedResident->neighborhoodUnit ? ' · RT '.$selectedResident->neighborhoodUnit->rt.' / RW '.$selectedResident->neighborhoodUnit->rw : '' }}
                                            · Desa {{ $selectedResident->village?->name ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </section>

                    {{-- 2. Klasifikasi Jenjang & Status Pendidikan --}}
                    <section class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 sm:p-5">
                        <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-stone-700">2. Status Pendidikan &amp; Riwayat Sekolah</h4>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Kategori Status Anak</span>
                                <x-select wire:model.live="form.category">
                                    @foreach ($categories as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Jenjang Pendidikan Sasaran / Terakhir</span>
                                <x-select wire:model.live="form.education_level">
                                    @foreach ($educationLevels as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Kelas Terakhir / Kondisi</span>
                                <x-select wire:model="form.last_grade">
                                    <option value="">Pilih kelas / kondisi terakhir</option>
                                    @foreach ($lastGrades as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Tanggal Pendataan</span>
                                <x-input type="date" wire:model="form.assessed_at" />
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">{{ $form['category'] === 'ACTIVE_SCHOOL' ? 'Nama Sekolah Saat Ini' : 'Nama Sekolah Terakhir (Jika Pernah Sekolah)' }}</span>
                                <x-input wire:model="form.last_school_name" placeholder="Contoh: SD Negeri 12 Jampu / SMPN 1 Liliraja" />
                            </label>

                            @if ($form['category'] !== 'ACTIVE_SCHOOL' && $form['category'] !== 'NEVER_SCHOOLED')
                                <label class="block">
                                    <span class="mb-1.5 block text-sm font-bold text-stone-700">Tahun Putus Sekolah / Tahun Lulus Terakhir</span>
                                    <x-input type="number" min="2010" max="2030" wire:model="form.dropout_year" placeholder="Contoh: 2025" />
                                </label>
                            @endif

                            @if ($form['category'] !== 'ACTIVE_SCHOOL')
                                <label class="block sm:col-span-2">
                                    <span class="mb-1.5 block text-sm font-bold text-stone-700">Faktor / Alasan Utama Tidak Bersekolah</span>
                                    <x-select wire:model="form.reason">
                                        @foreach ($reasons as $code => $label)
                                            <option value="{{ $code }}">{{ $label }}</option>
                                        @endforeach
                                    </x-select>
                                </label>

                                <label class="block sm:col-span-2">
                                    <span class="mb-1.5 block text-sm font-bold text-stone-700">Keterangan Detail Kondisi Anak</span>
                                    <x-textarea rows="2" wire:model="form.reason_notes" placeholder="Jelaskan secara singkat kondisi anak atau kendala yang dihadapi..." />
                                </label>
                            @endif
                        </div>
                    </section>

                    {{-- 3. Rencana Tindak Lanjut & Sinkronisasi DDK --}}
                    <section class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 sm:p-5">
                        <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-stone-700">3. Tindak Lanjut &amp; Sinkronisasi Pendidikan DDK</h4>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Status Tindak Lanjut</span>
                                <x-select wire:model="form.follow_up_status">
                                    @foreach ($followUpStatuses as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Rencana Intervensi Desa</span>
                                <x-select wire:model="form.follow_up_plan">
                                    <option value="">Pilih rencana intervensi</option>
                                    @foreach ($followUpPlans as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </label>

                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Sekolah / PKBM Tujuan Reintegrasi (Opsional)</span>
                                <x-input wire:model="form.target_institution_name" placeholder="Contoh: PKBM Harapan Desa / SD Negeri 12 Jampu" />
                            </label>

                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block text-sm font-bold text-stone-700">Catatan Pendampingan Operator / Perangkat Desa</span>
                                <x-textarea rows="2" wire:model="form.follow_up_notes" placeholder="Catatan hasil verifikasi atau tindak lanjut..." />
                            </label>

                            <div class="sm:col-span-2 rounded-2xl border border-emerald-100 bg-white p-4">
                                <label class="flex cursor-pointer items-center gap-3">
                                    <input type="checkbox" wire:model.live="form.sync_resident_education" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                    <span class="text-sm font-bold text-stone-800">Sinkronkan otomatis ke Data Penduduk (Kependudukan / DDK)</span>
                                </label>
                                <p class="mt-1 pl-7 text-xs text-stone-500">Saat disimpan, kolom Pendidikan, Status Pendidikan, kelas, dan nama sekolah di Data Penduduk akan ikut diperbarui.</p>
                                @if (! empty($form['sync_resident_education']))
                                    <div class="mt-3 max-w-sm pl-7">
                                        <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-stone-500">Pendidikan di Data Penduduk yang akan disimpan</span>
                                        <x-select wire:model="form.resident_education_target">
                                            @foreach ($residentEducationLabels as $code => $label)
                                                <option value="{{ $code }}">{{ $label }}</option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                        <x-icon name="check" class="h-4 w-4" />
                        Simpan Data
                    </x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Modal Update Tindak Lanjut Cepat --}}
    @if ($followUpModalOpen && $followUpRecord)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="saveFollowUp" class="flex max-h-[calc(100vh-3rem)] flex-col overflow-hidden">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 bg-white p-5">
                    <div class="flex items-center gap-3.5">
                        <x-resident-avatar :resident="$followUpRecord->resident" size="lg" />
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pendampingan Anak Tidak Sekolah</p>
                            <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $followUpRecord->resident?->full_name ?? 'Anak' }}</h3>
                        </div>
                    </div>
                    <button type="button" wire:click="closeFollowUpModal" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                    <div class="rounded-2xl border border-stone-100 bg-stone-50 p-4 text-sm">
                        <p class="font-bold text-stone-800">{{ $categories[$followUpRecord->category] ?? $followUpRecord->category }} · {{ $educationLevels[$followUpRecord->education_level] ?? $followUpRecord->education_level }}</p>
                        <p class="mt-1 text-xs text-stone-500">Kondisi terakhir: {{ $followUpRecord->last_grade ?: '-' }} · Alasan: {{ $reasons[$followUpRecord->reason] ?? '-' }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Status Tindak Lanjut</span>
                            <x-select wire:model.live="followUpForm.follow_up_status">
                                @foreach ($followUpStatuses as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </x-select>
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Jenjang Pendidikan Saat Ini / Naik Tingkat</span>
                            <x-select wire:model.live="followUpForm.education_level">
                                @foreach ($educationLevels as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </x-select>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-bold text-stone-700">Rencana Intervensi</span>
                        <x-select wire:model="followUpForm.follow_up_plan">
                            @foreach ($followUpPlans as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-bold text-stone-700">Sekolah / PKBM Tujuan</span>
                        <x-input wire:model="followUpForm.target_institution_name" placeholder="Nama sekolah formal atau PKBM Paket A/B/C..." />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-bold text-stone-700">Catatan Hasil Kunjungan / Pendampingan</span>
                        <x-textarea rows="3" wire:model="followUpForm.follow_up_notes" placeholder="Tuliskan perkembangan terbaru pendampingan anak..." />
                    </label>

                    <div class="space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                        <label class="flex cursor-pointer items-center gap-3">
                            <input type="checkbox" wire:model.live="followUpForm.mark_active_school" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                            <span class="text-sm font-bold text-emerald-950">Anak sudah kembali aktif bersekolah (tandai Tuntas &amp; Aktif Bersekolah)</span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3 border-t border-emerald-200/60 pt-3">
                            <input type="checkbox" wire:model.live="followUpForm.sync_resident_education" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                            <span class="text-sm font-semibold text-emerald-900">Sinkronkan jenjang pendidikan ke Data Penduduk (Kependudukan / DDK)</span>
                        </label>

                        @if (! empty($followUpForm['sync_resident_education']) || ! empty($followUpForm['mark_active_school']) || in_array($followUpForm['follow_up_status'] ?? '', ['RETURNED_FORMAL', 'RESOLVED'], true))
                            <div class="max-w-sm pl-7">
                                <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-800">Pendidikan di Data Penduduk (DDK)</span>
                                <x-select wire:model="followUpForm.resident_education_target">
                                    @foreach ($residentEducationLabels as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <x-button variant="secondary" wire:click="closeFollowUpModal">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Tindak Lanjut</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- Modal Detail Read-Only --}}
    @if ($detailData)
        @php
            /** @var \App\Models\Resident $detailResident */
            $detailResident = $detailData['resident'];
            /** @var \App\Models\OutOfSchoolChild|null $detailRecord */
            $detailRecord = $detailData['record'];
            $detailAnalysis = $detailData['analysis'];
        @endphp
        <x-modal maxWidth="max-w-3xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div class="flex items-center gap-4">
                    <x-resident-avatar :resident="$detailResident" size="xl" />
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Detail Pemantauan Pendidikan Anak</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detailResident->full_name }} ({{ $detailAnalysis['age'] }} Tahun)</h3>
                        <p class="mt-1 text-xs font-medium text-stone-500">{{ $detailResident->hamlet?->name ?? '-' }} · {{ $detailResident->village?->name ?? '-' }}</p>
                    </div>
                </div>
                <button type="button" wire:click="closeDetail" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div class="max-h-[70vh] space-y-5 overflow-y-auto p-5 text-sm sm:p-6">
                <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Hasil Analisis Usia &amp; Pendidikan</p>
                    <p class="mt-1 font-bold text-stone-900">{{ $detailAnalysis['expected_grade_label'] }} · Sasaran {{ $detailAnalysis['expected_level_label'] }}</p>
                    <p class="mt-1 text-stone-700">{{ $detailAnalysis['summary'] }}</p>
                </div>

                <div class="grid gap-4 rounded-2xl border border-stone-100 bg-stone-50/60 p-4 sm:grid-cols-2">
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">NIK &amp; Nomor KK</span>
                        <p class="mt-1 font-bold tabular-nums text-stone-800">{{ \App\Support\SensitiveData::maskIdentifier($detailResident->nik) }}</p>
                        <p class="text-xs font-semibold tabular-nums text-emerald-700">KK {{ \App\Support\SensitiveData::maskIdentifier($detailResident->family_card_number) }}</p>
                    </div>
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Tempat, Tanggal Lahir &amp; Usia</span>
                        <p class="mt-1 font-bold text-stone-800">{{ $detailResident->birth_place ?: '-' }}, {{ $detailResident->birth_date?->format('d/m/Y') }} ({{ $detailAnalysis['age'] }} Thn)</p>
                    </div>
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Nama Orang Tua (Ayah / Ibu)</span>
                        <p class="mt-1 font-semibold text-stone-800">{{ $detailResident->father_name ?: '-' }} / {{ $detailResident->mother_name ?: '-' }}</p>
                    </div>
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Pendidikan Tercatat di DDK</span>
                        <p class="mt-1 font-bold text-stone-800">{{ $detailAnalysis['recorded_education_label'] }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Alamat &amp; Wilayah</span>
                        <p class="mt-1 font-semibold text-stone-700">
                            {{ $detailResident->current_address ?: '-' }} · {{ $detailResident->hamlet?->name ?? '-' }}
                            {{ $detailResident->neighborhoodUnit ? ' (RT '.$detailResident->neighborhoodUnit->rt.'/RW '.$detailResident->neighborhoodUnit->rw.')' : '' }}
                        </p>
                    </div>
                </div>

                @if ($detailRecord)
                    <div class="grid gap-4 rounded-2xl border border-stone-100 p-4 sm:grid-cols-2">
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Kategori Pencatatan</span>
                            <p class="mt-1 font-bold text-stone-900">{{ $categories[$detailRecord->category] ?? $detailRecord->category }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Jenjang Pendidikan</span>
                            <p class="mt-1 font-bold text-stone-900">{{ $educationLevels[$detailRecord->education_level] ?? $detailRecord->education_level }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Kelas / Kondisi Terakhir</span>
                            <p class="mt-1 font-semibold text-stone-800">{{ $detailRecord->last_grade ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Sekolah Terakhir &amp; Tahun</span>
                            <p class="mt-1 font-semibold text-stone-800">{{ $detailRecord->last_school_name ?: '-' }}{{ $detailRecord->dropout_year ? ' ('.$detailRecord->dropout_year.')' : '' }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Alasan Utama</span>
                            <p class="mt-1 font-semibold text-stone-800">{{ $reasons[$detailRecord->reason] ?? ($detailRecord->reason ?: '-') }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Status Tindak Lanjut</span>
                            <p class="mt-1 font-bold text-emerald-700">{{ $followUpStatuses[$detailRecord->follow_up_status] ?? $detailRecord->follow_up_status }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Rencana Intervensi</span>
                            <p class="mt-1 font-semibold text-stone-800">{{ $followUpPlans[$detailRecord->follow_up_plan] ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Sekolah / PKBM Tujuan</span>
                            <p class="mt-1 font-semibold text-stone-800">{{ $detailRecord->target_institution_name ?: '-' }}</p>
                        </div>
                        @if ($detailRecord->reason_notes)
                            <div class="sm:col-span-2">
                                <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Keterangan Kondisi Anak</span>
                                <p class="mt-1 text-stone-700">{{ $detailRecord->reason_notes }}</p>
                            </div>
                        @endif
                        @if ($detailRecord->follow_up_notes)
                            <div class="sm:col-span-2">
                                <span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Catatan Pendampingan</span>
                                <p class="mt-1 text-stone-700">{{ $detailRecord->follow_up_notes }}</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 p-5">
                @if ($canManage)
                    <x-button variant="warning" wire:click="openCreate({{ $detailResident->id }})">
                        <x-icon name="pencil" class="h-4 w-4" />
                        {{ $detailRecord ? 'Edit Data ATS' : 'Catat sebagai ATS' }}
                    </x-button>
                @endif
                <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
            </div>
        </x-modal>
    @endif
</div>
