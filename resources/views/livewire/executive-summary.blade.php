@php
    $visibility = $overview['visibility'] ?? [
        'population' => true,
        'services' => true,
        'finance' => true,
        'complaints' => true,
        'spatial' => true,
        'healthSocial' => true,
        'economy' => true,
        'archives' => true,
        'ews' => true,
        'sdgs' => true,
    ];
    $kpis = $overview['kpis'] ?? [];
    $demo = $overview['demographics'] ?? ['total' => 0, 'male' => 0, 'female' => 0, 'malePct' => 50, 'femalePct' => 50, 'completenessPct' => 0, 'familyCards' => 0, 'pendingVerification' => 0];
    $trend = $overview['serviceTrend'] ?? ['months' => [], 'completed' => 0, 'processing' => 0, 'needsAction' => 0, 'avgLabel' => ''];
    $fin = $overview['finance'] ?? ['available' => false, 'budgetShort' => 'Rp0', 'realizationShort' => 'Rp0', 'budgetFull' => 'Rp 0,00', 'realizationFull' => 'Rp 0,00', 'absorptionPct' => 0, 'absorptionText' => '0,0%', 'bidang' => [], 'taxPct' => 0];
    $spatial = $overview['spatial'] ?? ['parcelCount' => 0, 'villageCount' => 0, 'posyanduCount' => 0, 'umkmCount' => 0, 'agriLandsCount' => 0];
    $health = $overview['healthSocial'] ?? ['posyanduActive' => 0, 'monitoredChildren' => 0, 'stuntingFollowUp' => 0, 'bansosRecipients' => 0];
    $economy = $overview['economy'] ?? ['bumdesUnits' => 0, 'agricultureAreaHa' => '0', 'fisheryGroups' => 0, 'tourismDestinations' => 0, 'recordedAssets' => 0];
    $followUps = $overview['followUps'] ?? [];
    $dataQuality = $overview['dataQuality'] ?? [];
    $ews = $overview['ews'] ?? ['criticalCount' => 0, 'warningCount' => 0, 'alerts' => []];
    $sdgs = $overview['sdgs'] ?? ['score' => 0, 'goals' => []];

    // SVG Donut calculations (r = 52, circumference ≈ 326.73)
    $circumference = 326.73;
    $maleDash = round(($demo['malePct'] / 100) * $circumference, 2);
    $femaleDash = round($circumference - $maleDash, 2);

    // SVG Area/Line chart calculations for 6 months (width 280, height 105, padding 16)
    $months = $trend['months'] ?: [
        ['label' => 'Jun', 'count' => 0],
        ['label' => 'Jul', 'count' => 0],
        ['label' => 'Ags', 'count' => 0],
        ['label' => 'Sep', 'count' => 0],
        ['label' => 'Okt', 'count' => 0],
        ['label' => 'Nov', 'count' => 0],
    ];
    $maxMonthCount = max(1, collect($months)->max('count'));
    $chartPoints = [];
    $countMonths = max(1, count($months) - 1);
    foreach ($months as $idx => $m) {
        $x = round(20 + ($idx / $countMonths) * 240, 1);
        $y = round(88 - ($m['count'] / $maxMonthCount) * 66, 1);
        $chartPoints[] = ['x' => $x, 'y' => $y, 'label' => $m['label'], 'count' => $m['count']];
    }
    $polyline = collect($chartPoints)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
    $areaPolygon = '20,92 '.$polyline.' 260,92';

    $kpiTones = [
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-200/60',
        'teal' => 'bg-teal-50 text-teal-600 ring-teal-200/60',
        'sky' => 'bg-sky-50 text-sky-600 ring-sky-200/60',
        'lime' => 'bg-lime-50 text-lime-700 ring-lime-200/60',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-200/60',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-200/60',
    ];
@endphp

<section class="mb-8 space-y-5">
    {{-- Header Dashboard Eksekutif & Filter Cakupan --}}
    <div class="rounded-[1.75rem] border border-emerald-100/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-200/70">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Ringkasan Eksekutif
                    </span>
                    <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-600">
                        Periode: {{ $periodLabel ?? 'Saat ini' }}
                    </span>
                </div>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-emerald-950 sm:text-3xl">Dashboard Eksekutif & Operasional</h2>
                <p class="mt-1 text-sm text-stone-500">
                    Ringkasan layanan, pembangunan, dan kesejahteraan desa · <span class="font-semibold text-emerald-800">{{ $selectionLabel }}</span> · Dihitung pada {{ $updatedAt }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('executive-summary.print', array_filter(['village_id' => $villageId, 'district_id' => $districtId])) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-2xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-md shadow-emerald-950/10 transition hover:bg-emerald-700">
                    <x-icon name="file" class="h-4 w-4" />
                    Cetak Laporan PDF
                </a>
                <button type="button" wire:click="exportCsv"
                        class="inline-flex items-center gap-1.5 rounded-2xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-stone-50">
                    <x-icon name="arrow-down" class="h-4 w-4 text-stone-500" />
                    Ekspor CSV
                </button>
            </div>

            @if($canSelectVillage)
                <div class="flex flex-wrap items-end gap-3">
                    @if($canSelectDistrict && $districts->isNotEmpty())
                        <div class="w-full sm:w-48">
                            <x-select label="Kecamatan" wire:model.live="districtId">
                                <option value="">Semua Kecamatan</option>
                                @foreach($districts as $dist)
                                    <option value="{{ $dist->id }}">{{ $dist->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    @endif
                    <div class="w-full sm:w-72">
                        <x-searchable-select label="Desa untuk ringkasan" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari nama desa..." />
                    </div>
                    @if($villageId || $districtId)
                        <x-button variant="secondary" wire:click="clearVillage">Seluruh cakupan akun</x-button>
                    @endif
                </div>
            @endif
        </div>

        {{-- Tab Navigasi Eksekutif --}}
        <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4">
            <button type="button" wire:click="setTab('overview')"
                    class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'overview' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/10' : 'bg-stone-50 text-stone-600 hover:bg-stone-100' }}">
                <x-icon name="chart" class="h-4 w-4" />
                Ringkasan Kinerja
            </button>
            @if($visibility['ews'] ?? true)
                <button type="button" wire:click="setTab('ews')"
                        class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'ews' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/10' : 'bg-stone-50 text-stone-600 hover:bg-stone-100' }}">
                    <x-icon name="bell" class="h-4 w-4" />
                    Peringatan Dini (EWS)
                    @if (($ews['criticalCount'] ?? 0) > 0)
                        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[0.65rem] font-bold text-white animate-pulse">
                            {{ $ews['criticalCount'] }} Kritis
                        </span>
                    @elseif (($ews['warningCount'] ?? 0) > 0)
                        <span class="rounded-full bg-amber-500 px-2 py-0.5 text-[0.65rem] font-bold text-white">
                            {{ $ews['warningCount'] }}
                        </span>
                    @endif
                </button>
            @endif
            @if($visibility['sdgs'] ?? true)
                <button type="button" wire:click="setTab('sdgs')"
                        class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'sdgs' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/10' : 'bg-stone-50 text-stone-600 hover:bg-stone-100' }}">
                    <x-icon name="spark" class="h-4 w-4" />
                    SDGs Desa
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[0.65rem] font-bold text-emerald-800">
                        {{ $sdgs['score'] ?? 0 }}%
                    </span>
                </button>
            @endif
            @if($visibility['spatial'] ?? true)
                <button type="button" wire:click="setTab('spatial')"
                        class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'spatial' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/10' : 'bg-stone-50 text-stone-600 hover:bg-stone-100' }}">
                    <x-icon name="map" class="h-4 w-4" />
                    Peta Spasial & GIS
                </button>
            @endif
        </div>

        <div wire:loading.delay class="mt-3 text-sm font-semibold text-emerald-700">Memperbarui ringkasan data eksekutif...</div>
    </div>

    @if(empty($sections))
        <div class="rounded-[1.75rem] border border-stone-200/80 bg-white/90 p-6 shadow-sm">
            <p class="text-sm text-stone-500">Belum ada ringkasan yang tersedia untuk hak akses akun Anda.</p>
        </div>
    @elseif ($activeTab === 'ews')
        {{-- TAB 2: SISTEM PERINGATAN DINI (EARLY WARNING SYSTEM - EWS) --}}
        <div class="space-y-5" wire:loading.class="opacity-60">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-[1.6rem] border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-rose-800">Peringatan Kritis</p>
                            <p class="mt-2 text-3xl font-extrabold text-rose-950">{{ $ews['criticalCount'] }}</p>
                            <p class="mt-1 text-xs text-rose-700">Perlu intervensi langsung pimpinan</p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-rose-600 text-white shadow-md">
                            <x-icon name="alert" class="h-6 w-6 animate-pulse" />
                        </span>
                    </div>
                </div>
                <div class="rounded-[1.6rem] border border-amber-200 bg-amber-50/70 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Peringatan Waspada</p>
                            <p class="mt-2 text-3xl font-extrabold text-amber-950">{{ $ews['warningCount'] }}</p>
                            <p class="mt-1 text-xs text-amber-700">Memerlukan pemantauan teknis</p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-amber-500 text-white shadow-md">
                            <x-icon name="clock" class="h-6 w-6" />
                        </span>
                    </div>
                </div>
                <div class="rounded-[1.6rem] border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Status Sistem & Data</p>
                            <p class="mt-2 text-2xl font-extrabold text-emerald-950">
                                {{ $ews['criticalCount'] === 0 ? 'Kondusif' : 'Perhatian' }}
                            </p>
                            <p class="mt-1 text-xs text-emerald-700">Dianalisis dari seluruh modul operasional</p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-600 text-white shadow-md">
                            <x-icon name="shield" class="h-6 w-6" />
                        </span>
                    </div>
                </div>
            </div>

            <article class="overflow-hidden rounded-[1.6rem] border border-emerald-100/80 bg-white/95 shadow-md shadow-emerald-950/5">
                <div class="border-b border-stone-100 p-5 sm:p-6">
                    <h3 class="text-lg font-bold text-stone-900">Daftar Peringatan Dini Wilayah</h3>
                    <p class="mt-1 text-xs text-stone-500">Parameter otomatis mendeteksi anomali pada stunting, aduan darurat, sengketa tanah, serapan APBDes, dan tunggakan pajak.</p>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse ($ews['alerts'] as $alert)
                        @php
                            $alertLevel = $alert['level'] ?? $alert['severity'] ?? 'INFO';
                            $toneClasses = match ($alertLevel) {
                                'CRITICAL' => 'border-l-4 border-l-rose-500 bg-rose-50/30',
                                'WARNING' => 'border-l-4 border-l-amber-500 bg-amber-50/30',
                                default => 'border-l-4 border-l-sky-500 bg-sky-50/20',
                            };
                            $badgeColor = match ($alertLevel) {
                                'CRITICAL' => 'bg-rose-100 text-rose-800 ring-rose-200',
                                'WARNING' => 'bg-amber-100 text-amber-800 ring-amber-200',
                                default => 'bg-sky-100 text-sky-800 ring-sky-200',
                            };
                            $alertModule = $alert['badge'] ?? $alert['module'] ?? 'EWS';
                            $alertDesc = $alert['message'] ?? $alert['description'] ?? '';
                            $alertAction = $alert['action_label'] ?? $alert['action_recommended'] ?? 'Buka Modul Terkait';
                        @endphp
                        <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between {{ $toneClasses }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 {{ $badgeColor }}">
                                        {{ $alertLevel === 'CRITICAL' ? 'KRITIS' : ($alertLevel === 'WARNING' ? 'PERINGATAN' : 'INFO') }}
                                    </span>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-stone-400">{{ $alertModule }}</span>
                                </div>
                                <h4 class="mt-1 text-base font-bold text-stone-900">{{ $alert['title'] }}</h4>
                                <p class="mt-0.5 text-xs text-stone-600">{{ $alertDesc }}</p>
                            </div>
                            <div class="shrink-0 sm:text-right">
                                <a href="{{ \App\Support\PortalPages::url($alert['page']) }}"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-stone-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                                    {{ $alertAction }} →
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center">
                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 mx-auto">
                                <x-icon name="check" class="h-6 w-6" />
                            </span>
                            <p class="mt-3 font-bold text-stone-800">Tidak ada peringatan dini aktif</p>
                            <p class="mt-1 text-xs text-stone-500">Seluruh parameter operasional wilayah berada dalam batas toleransi aman.</p>
                        </div>
                    @endforelse
                </div>
            </article>
        </div>
    @elseif ($activeTab === 'sdgs')
        {{-- TAB 3: SDGS DESA SCORECARD --}}
        <div class="space-y-5" wire:loading.class="opacity-60">
            <div class="rounded-[1.75rem] border border-emerald-200 bg-gradient-to-br from-emerald-900 via-teal-900 to-emerald-950 p-6 text-white shadow-xl shadow-emerald-950/15">
                <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div>
                        <span class="rounded-full bg-white/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-200 backdrop-blur">
                            Permendesa PDTT
                        </span>
                        <h3 class="mt-2 text-2xl font-extrabold sm:text-3xl">Pencapaian SDGs Desa Terpadu</h3>
                        <p class="mt-1 max-w-2xl text-xs leading-relaxed text-emerald-100/80">
                            Indikator Pembangunan Berkelanjutan Desa (SDGs Desa) mengukur keterpaduan penanganan kemiskinan, kesehatan, ekonomi merata, permukiman lestari, dan tata kelola transparan.
                        </p>
                    </div>
                    <div class="flex items-center gap-4 rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur">
                        <div class="text-right">
                            <p class="text-[0.65rem] font-bold uppercase tracking-wider text-emerald-200">Indeks Rata-rata</p>
                            <p class="mt-0.5 text-3xl font-extrabold tabular-nums">{{ $sdgs['score'] ?? 0 }}%</p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-white/20 text-emerald-100">
                            <x-icon name="spark" class="h-6 w-6" />
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach (($sdgs['goals'] ?? []) as $goal)
                    @php
                        $goalScore = $goal['score'] ?? $goal['pct'] ?? 70;
                        $goalNum = $goal['number'] ?? $goal['id'] ?? 1;
                        $statusLabel = $goal['status_label'] ?? $goal['status'] ?? ($goalScore >= 80 ? 'Tercapai' : 'Sesuai Target');
                        $badgeColor = match (true) {
                            $goalScore >= 80 => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                            $goalScore >= 50 => 'bg-sky-100 text-sky-800 ring-sky-200',
                            default => 'bg-amber-100 text-amber-800 ring-amber-200',
                        };
                    @endphp
                    <div class="rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-bold text-stone-700">
                                    SDGs {{ $goalNum }}
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 {{ $badgeColor }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <h4 class="mt-3 text-base font-bold text-stone-900">{{ $goal['title'] }}</h4>
                            <p class="mt-1 text-xs text-stone-500">{{ $goal['target'] ?? '' }}</p>
                        </div>

                        <div class="mt-5 space-y-2 border-t border-stone-100 pt-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-500">Realisasi Lapangan</span>
                                <span class="font-bold text-stone-900">{{ $goal['metric'] ?? '' }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-500">Skor Pencapaian</span>
                                <span class="font-bold text-emerald-700">{{ $goalScore }}%</span>
                            </div>
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-500" style="width: {{ $goalScore }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'spatial')
        {{-- TAB 4: PETA SPASIAL & WEBGIS TERPADU --}}
        <div>
            <livewire:village-unified-gis :embedded="true" :selected-village-id="$villageId" :key="'exec-spatial-gis-'.$villageId" />
        </div>
    @else
        {{-- TAB 1: RINGKASAN UTAMA (OVERVIEW) --}}
        <div class="space-y-5" wire:loading.class="opacity-60">
            @if(!empty($ews['alerts']) && $ews['criticalCount'] > 0)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-600 text-white">
                            <x-icon name="bell" class="h-5 w-5 animate-pulse" />
                        </span>
                        <div>
                            <p class="font-bold text-rose-950">Peringatan Eksekutif: Terdapat {{ $ews['criticalCount'] }} Isu Kritis yang Membutuhkan Intervensi</p>
                            <p class="text-xs text-rose-700">Stunting berisiko, pengaduan darurat, atau sengketa batas lahan terdeteksi dalam cakupan wilayah.</p>
                        </div>
                    </div>
                    <button type="button" wire:click="setTab('ews')" class="rounded-xl bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-rose-700">
                        Buka EWS ({{ $ews['criticalCount'] }}) →
                    </button>
                </div>
            @endif

            {{-- Baris 1: Kartu KPI Utama Sesuai Hak Akses --}}
            @if(!empty($kpis))
                <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 {{ count($kpis) > 3 ? '2xl:grid-cols-6' : '' }}">
                    @foreach($kpis as $kpi)
                        <a href="{{ \App\Support\PortalPages::url($kpi['page']) }}"
                           class="group flex items-center gap-3.5 rounded-[1.4rem] border border-emerald-100/70 bg-white/95 p-4 shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl ring-1 {{ $kpiTones[$kpi['tone']] ?? $kpiTones['emerald'] }}">
                                <x-icon :name="$kpi['icon']" class="h-6 w-6" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-stone-500">{{ $kpi['label'] }}</p>
                                <p class="mt-0.5 text-2xl font-extrabold tabular-nums tracking-tight text-stone-900">{{ $kpi['value'] }}</p>
                                <p class="truncate text-[0.7rem] font-semibold text-stone-400">{{ $kpi['unit'] }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Baris 2: Kependudukan (Donut Chart) · Layanan Persuratan (Line Chart) · Keuangan Desa (APBDes Bars) --}}
            @if(($visibility['population'] ?? true) || ($visibility['services'] ?? true) || ($visibility['finance'] ?? true))
            <div class="grid gap-5 xl:grid-cols-3">
                @if($visibility['population'] ?? true)
                {{-- Panel 1: Kependudukan & DDK --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/60">
                                    <x-icon name="users" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-base font-extrabold text-stone-900">Kependudukan & DDK</h3>
                                    <p class="text-xs text-stone-400">Saat ini · Komposisi & verifikasi</p>
                                </div>
                            </div>
                            <a href="{{ \App\Support\PortalPages::url('population_residents') }}" class="text-xs font-bold text-emerald-700 hover:underline">Detail →</a>
                        </div>

                        <div class="mt-5 flex flex-col items-center gap-5 sm:flex-row">
                            {{-- SVG Donut Chart --}}
                            <div class="relative grid h-36 w-36 shrink-0 place-items-center">
                                <svg viewBox="0 0 140 140" class="h-36 w-36 -rotate-90">
                                    <circle cx="70" cy="70" r="52" fill="none" stroke="#e7f5ec" stroke-width="16" />
                                    <circle cx="70" cy="70" r="52" fill="none" stroke="#84cc16" stroke-width="16"
                                            stroke-dasharray="{{ $circumference }} {{ $circumference }}" stroke-dashoffset="0" />
                                    <circle cx="70" cy="70" r="52" fill="none" stroke="#0d9488" stroke-width="16"
                                            stroke-dasharray="{{ $maleDash }} {{ $femaleDash }}" stroke-dashoffset="0" stroke-linecap="round" />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-xl font-extrabold tabular-nums text-stone-900">{{ number_format($demo['total'], 0, ',', '.') }}</span>
                                    <span class="text-[0.7rem] font-semibold text-stone-500">jiwa</span>
                                </div>
                            </div>

                            {{-- Legend Laki-laki & Perempuan --}}
                            <div class="w-full flex-1 space-y-3">
                                <div class="flex items-center justify-between rounded-xl bg-stone-50/90 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-3.5 w-3.5 rounded-sm bg-teal-600"></span>
                                        <span class="text-xs font-bold text-stone-700">Laki-laki</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-sm font-extrabold tabular-nums text-stone-900">{{ number_format($demo['male'], 0, ',', '.') }}</span>
                                        <span class="ml-1 text-[0.68rem] font-semibold text-stone-400">({{ number_format($demo['malePct'], 0) }}%)</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between rounded-xl bg-stone-50/90 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-3.5 w-3.5 rounded-sm bg-lime-500"></span>
                                        <span class="text-xs font-bold text-stone-700">Perempuan</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-sm font-extrabold tabular-nums text-stone-900">{{ number_format($demo['female'], 0, ',', '.') }}</span>
                                        <span class="ml-1 text-[0.68rem] font-semibold text-stone-400">({{ number_format($demo['femalePct'], 0) }}%)</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between px-1 text-xs text-stone-500">
                                    <span>Kartu Keluarga Aktif</span>
                                    <span class="font-extrabold tabular-nums text-stone-800">{{ number_format($demo['familyCards'], 0, ',', '.') }} KK</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Progress Bar Kelengkapan DDK --}}
                    <div class="mt-5 rounded-xl bg-emerald-50/70 px-3.5 py-2.5 ring-1 ring-emerald-100">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-emerald-900">Kelengkapan & Verifikasi DDK</span>
                            <span class="font-extrabold tabular-nums text-emerald-700">{{ $demo['completenessPct'] }}%</span>
                        </div>
                        <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-emerald-200/60">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-500 transition-all duration-500" style="width: {{ $demo['completenessPct'] }}%"></div>
                        </div>
                    </div>
                </article>
                @endif

                @if($visibility['services'] ?? true)
                {{-- Panel 2: Layanan Persuratan (6-Month Line Chart) --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-200/60">
                                    <x-icon name="file" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-base font-extrabold text-stone-900">Layanan & Persuratan</h3>
                                    <p class="text-xs text-stone-400">Tren 6 bulan terakhir & status berkas</p>
                                </div>
                            </div>
                            <a href="{{ \App\Support\PortalPages::url('public_service_applications') }}" class="text-xs font-bold text-emerald-700 hover:underline">Detail →</a>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-[1.35fr_0.9fr] sm:items-center">
                            {{-- SVG Area/Line Chart --}}
                            <div class="rounded-2xl border border-stone-100 bg-stone-50/50 p-2.5">
                                <svg viewBox="0 0 280 115" class="h-32 w-full overflow-visible">
                                    <defs>
                                        <linearGradient id="serviceTrendFill" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.32" />
                                            <stop offset="100%" stop-color="#10b981" stop-opacity="0.02" />
                                        </linearGradient>
                                    </defs>
                                    @foreach([22, 44, 66, 88] as $gridY)
                                        <line x1="20" y1="{{ $gridY }}" x2="260" y2="{{ $gridY }}" stroke="#e5e7eb" stroke-dasharray="3 3" stroke-width="1" />
                                    @endforeach
                                    <polygon points="{{ $areaPolygon }}" fill="url(#serviceTrendFill)" />
                                    <polyline fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $polyline }}" />
                                    @foreach($chartPoints as $pt)
                                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4" fill="#ffffff" stroke="#059669" stroke-width="2.5" />
                                        <text x="{{ $pt['x'] }}" y="108" text-anchor="middle" class="fill-stone-500 text-[9px] font-semibold">{{ $pt['label'] }}</text>
                                    @endforeach
                                </svg>
                            </div>

                            {{-- Ringkasan Status Layanan --}}
                            <div class="space-y-2">
                                <div class="flex items-center justify-between rounded-xl bg-emerald-50/80 px-3 py-2 ring-1 ring-emerald-200/60">
                                    <span class="flex items-center gap-2 text-xs font-bold text-emerald-900">
                                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                        Selesai
                                    </span>
                                    <span class="text-sm font-extrabold tabular-nums text-emerald-950">{{ number_format($trend['completed'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl bg-sky-50/80 px-3 py-2 ring-1 ring-sky-200/60">
                                    <span class="flex items-center gap-2 text-xs font-bold text-sky-900">
                                        <span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span>
                                        Diproses
                                    </span>
                                    <span class="text-sm font-extrabold tabular-nums text-sky-950">{{ number_format($trend['processing'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl bg-amber-50/80 px-3 py-2 ring-1 ring-amber-200/60">
                                    <span class="flex items-center gap-2 text-xs font-bold text-amber-900">
                                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                                        Perlu tindak lanjut
                                    </span>
                                    <span class="text-sm font-extrabold tabular-nums text-amber-950">{{ number_format($trend['needsAction'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center gap-2 rounded-xl bg-emerald-50/70 px-3.5 py-2.5 text-xs font-bold text-emerald-900 ring-1 ring-emerald-100">
                        <x-icon name="clock" class="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{{ $trend['avgLabel'] }}</span>
                    </div>
                </article>
                @endif

                @if($visibility['finance'] ?? true)
                {{-- Panel 3: Keuangan Desa (APBDes & Pajak) --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-lime-50 text-lime-700 ring-1 ring-lime-200/60">
                                    <x-icon name="chart" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-base font-extrabold text-stone-900">Keuangan Desa</h3>
                                    <p class="text-xs text-stone-400">Anggaran, realisasi & serapan APBDes</p>
                                </div>
                            </div>
                            <a href="{{ \App\Support\PortalPages::url('finance_budget') }}" class="text-xs font-bold text-emerald-700 hover:underline">Detail →</a>
                        </div>

                        <div class="mt-4 grid grid-cols-[1fr_1fr_auto] items-center gap-2.5 rounded-2xl bg-emerald-50/60 p-3 ring-1 ring-emerald-100">
                            <div>
                                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-stone-500">Anggaran</p>
                                <p class="mt-0.5 text-base font-extrabold tabular-nums text-stone-900" title="{{ $fin['budgetFull'] }}">{{ $fin['budgetShort'] }}</p>
                            </div>
                            <div class="border-l border-emerald-200/70 pl-2.5">
                                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-stone-500">Realisasi</p>
                                <p class="mt-0.5 text-base font-extrabold tabular-nums text-emerald-800" title="{{ $fin['realizationFull'] }}">{{ $fin['realizationShort'] }}</p>
                            </div>
                            <span class="rounded-xl bg-emerald-600 px-2.5 py-1.5 text-sm font-extrabold tabular-nums text-white shadow-sm">
                                {{ $fin['absorptionText'] }}
                            </span>
                        </div>

                        <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-stone-100 ring-1 ring-stone-200/60">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-lime-500" style="width: {{ $fin['absorptionPct'] }}%"></div>
                        </div>

                        <div class="mt-3.5 space-y-2">
                            @forelse($fin['bidang'] as $bidang)
                                <div class="grid grid-cols-[7.5rem_1fr_auto] items-center gap-2 text-xs">
                                    <span class="truncate font-semibold text-stone-600">{{ $bidang['label'] }}</span>
                                    <div class="h-2 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full {{ $bidang['color'] }}" style="width: {{ max(8, $fin['absorptionPct']) }}%"></div>
                                    </div>
                                    <span class="font-bold tabular-nums text-stone-800">{{ $bidang['amount'] }}</span>
                                </div>
                            @empty
                                <p class="text-xs text-stone-400">Rincian bidang tampil saat APBDes disetujui.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-stone-50 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                        <span class="text-xs font-bold text-stone-700">Capaian Pajak & Retribusi: <span class="text-emerald-700">{{ $fin['taxPct'] }}%</span></span>
                        <div class="h-2 w-24 overflow-hidden rounded-full bg-stone-200">
                            <div class="h-full rounded-full bg-amber-500" style="width: {{ $fin['taxPct'] }}%"></div>
                        </div>
                    </div>
                </article>
                @endif
            </div>
            @endif

            @if(isset($sections['population']))
                @php
                    $ageGroups = $demo['ageGroups'] ?? [];
                    $ageSummary = $demo['ageSummary'] ?? ['averageAge' => 0, 'productiveCount' => 0, 'productivePct' => 0, 'schoolAgeCount' => 0, 'elderlyCount' => 0];
                    $maxAgeCount = max(1, (int) collect($ageGroups)->max('total'));

                    $eduItems = $demo['education'] ?? [];
                    $eduSummary = $demo['educationSummary'] ?? ['studentCount' => 0, 'scholarshipCount' => 0];
                    $maxEduCount = max(1, (int) collect($eduItems)->max('count'));

                    $incomeItems = $demo['income'] ?? [];
                    $incomeSummary = $demo['incomeSummary'] ?? ['earnerCount' => 0, 'averageShort' => 'Rp0', 'averageFull' => 'Rp0'];
                    $maxIncomeCount = max(1, (int) collect($incomeItems)->max('count'));

                    $employmentItems = $demo['employment'] ?? [];
                    $maxEmploymentCount = max(1, (int) collect($employmentItems)->max('count'));

                    $maritalItems = $demo['marital'] ?? [];
                    $maxMaritalCount = max(1, (int) collect($maritalItems)->max('count'));

                    $religionItems = $demo['religion'] ?? [];
                    $maxReligionCount = max(1, (int) collect($religionItems)->max('count'));

                    $bpjsItems = $demo['bpjs'] ?? [];
                    $maxBpjsCount = max(1, (int) collect($bpjsItems)->max('count'));
                @endphp

                {{-- Baris 2B: Grafik Demografi & Sebaran Kependudukan --}}
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                        <div>
                            <h3 class="text-base font-extrabold text-emerald-950">Grafik & Sebaran Kependudukan</h3>
                            <p class="text-xs text-stone-500">Analisis umur, pendidikan/sekolah, pendapatan, pekerjaan, perkawinan, agama & jaminan sosial</p>
                        </div>
                        <a href="{{ \App\Support\PortalPages::url('population_residents') }}" class="text-xs font-bold text-emerald-700 hover:underline">Lihat Data Penduduk →</a>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        {{-- Grafik 1: Sebaran Kelompok Umur --}}
                        <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-200/60">
                                            <x-icon name="users" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <h4 class="text-base font-extrabold text-stone-900">Sebaran Kelompok Umur</h4>
                                            <p class="text-xs text-stone-400">Distribusi usia penduduk (Laki-laki & Perempuan)</p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-teal-50 px-2.5 py-1 text-[0.7rem] font-extrabold text-teal-700 ring-1 ring-teal-200/70">
                                        Produktif {{ $ageSummary['productivePct'] }}%
                                    </span>
                                </div>

                                @if(empty($ageGroups))
                                    <div class="mt-6 rounded-2xl bg-stone-50/80 p-6 text-center text-xs text-stone-500">
                                        Belum ada data penduduk terverifikasi untuk menampilkan sebaran umur.
                                    </div>
                                @else
                                    <div class="mt-5 grid grid-cols-7 items-end gap-2 rounded-2xl border border-stone-100 bg-stone-50/60 px-3 pb-3 pt-5">
                                        @foreach($ageGroups as $group)
                                            @php
                                                $barHeightPct = $group['total'] > 0 ? max(8, (int) round(($group['total'] / $maxAgeCount) * 100)) : 0;
                                                $maleSharePct = $group['total'] > 0 ? (int) round(($group['male'] / $group['total']) * 100) : 0;
                                                $femaleSharePct = $group['total'] > 0 ? max(0, 100 - $maleSharePct) : 0;
                                            @endphp
                                            <div class="flex flex-col items-center gap-1.5" title="{{ $group['sublabel'] }} ({{ $group['label'] }}): {{ $group['total'] }} jiwa (L: {{ $group['male'] }}, P: {{ $group['female'] }})">
                                                <span class="text-[0.68rem] font-extrabold tabular-nums text-stone-700">{{ $group['total'] }}</span>
                                                <div class="flex h-28 w-full max-w-[2.25rem] flex-col justify-end overflow-hidden rounded-t-lg bg-stone-200/60">
                                                    @if($group['total'] > 0)
                                                        <div class="flex w-full flex-col overflow-hidden rounded-t-lg transition-all duration-500" style="height: {{ $barHeightPct }}%">
                                                            <div class="w-full bg-lime-500" style="height: {{ $femaleSharePct }}%"></div>
                                                            <div class="w-full bg-teal-600" style="height: {{ $maleSharePct }}%"></div>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="text-center leading-tight">
                                                    <p class="text-[0.65rem] font-bold text-stone-700">{{ $group['label'] }}</p>
                                                    <p class="text-[0.58rem] text-stone-400">{{ $group['sublabel'] }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                                        <div class="flex items-center gap-3">
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-stone-600"><span class="h-2.5 w-2.5 rounded-sm bg-teal-600"></span> Laki-laki</span>
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-stone-600"><span class="h-2.5 w-2.5 rounded-sm bg-lime-500"></span> Perempuan</span>
                                        </div>
                                        <span class="font-semibold text-stone-600">Rata-rata: <strong class="text-stone-900">{{ number_format($ageSummary['averageAge'], 1, ',', '.') }} th</strong></span>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-teal-50/70 px-3.5 py-2.5 text-xs ring-1 ring-teal-100">
                                <span class="font-semibold text-teal-900">Usia Sekolah (6–18 th): <strong>{{ number_format($ageSummary['schoolAgeCount'], 0, ',', '.') }} jiwa</strong></span>
                                <span class="font-semibold text-teal-900">Lansia (60+ th): <strong>{{ number_format($ageSummary['elderlyCount'], 0, ',', '.') }} jiwa</strong></span>
                            </div>
                        </article>

                        {{-- Grafik 2: Pendidikan & Sekolah --}}
                        <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-200/60">
                                            <x-icon name="landmark" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <h4 class="text-base font-extrabold text-stone-900">Pendidikan & Sekolah</h4>
                                            <p class="text-xs text-stone-400">Komposisi jenjang pendidikan terakhir penduduk</p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-sky-50 px-2.5 py-1 text-[0.7rem] font-extrabold text-sky-700 ring-1 ring-sky-200/70">
                                        {{ number_format($eduSummary['studentCount'], 0, ',', '.') }} Pelajar/Mhs
                                    </span>
                                </div>

                                @if(empty($eduItems))
                                    <div class="mt-6 rounded-2xl bg-stone-50/80 p-6 text-center text-xs text-stone-500">
                                        Belum ada data pendidikan penduduk terverifikasi.
                                    </div>
                                @else
                                    <div class="mt-4 space-y-2.5">
                                        @foreach($eduItems as $item)
                                            @php
                                                $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxEduCount) * 100)) : 0;
                                            @endphp
                                            <div class="grid grid-cols-[9.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                                <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                                <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                    <div class="h-full rounded-full {{ $item['color'] }} transition-all duration-500" style="width: {{ $barWidth }}%"></div>
                                                </div>
                                                <span class="w-16 text-right font-bold tabular-nums text-stone-800">
                                                    {{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sky-50/70 px-3.5 py-2.5 text-xs ring-1 ring-sky-100">
                                <span class="font-semibold text-sky-900">Pelajar / Mahasiswa Aktif: <strong>{{ number_format($eduSummary['studentCount'], 0, ',', '.') }} jiwa</strong></span>
                                <span class="font-semibold text-sky-900">Penerima Beasiswa: <strong>{{ number_format($eduSummary['scholarshipCount'], 0, ',', '.') }} jiwa</strong></span>
                            </div>
                        </article>

                        {{-- Grafik 3: Sebaran Pendapatan Bulanan --}}
                        <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/60">
                                            <x-icon name="chart" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <h4 class="text-base font-extrabold text-stone-900">Sebaran Pendapatan Bulanan</h4>
                                            <p class="text-xs text-stone-400">Distribusi penghasilan individu per bulan</p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[0.7rem] font-extrabold text-emerald-700 ring-1 ring-emerald-200/70" title="{{ $incomeSummary['averageFull'] }}">
                                        Rata-rata {{ $incomeSummary['averageShort'] }}
                                    </span>
                                </div>

                                @if(empty($incomeItems))
                                    <div class="mt-6 rounded-2xl bg-stone-50/80 p-6 text-center text-xs text-stone-500">
                                        Belum ada data pendapatan penduduk terverifikasi.
                                    </div>
                                @else
                                    <div class="mt-4 space-y-2.5">
                                        @foreach($incomeItems as $item)
                                            @php
                                                $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxIncomeCount) * 100)) : 0;
                                            @endphp
                                            <div class="grid grid-cols-[8.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                                <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                                <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                    <div class="h-full rounded-full {{ $item['color'] }} transition-all duration-500" style="width: {{ $barWidth }}%"></div>
                                                </div>
                                                <span class="w-16 text-right font-bold tabular-nums text-stone-800">
                                                    {{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-50/70 px-3.5 py-2.5 text-xs ring-1 ring-emerald-100">
                                <span class="font-semibold text-emerald-900">Penduduk Berpenghasilan (&gt; Rp0): <strong>{{ number_format($incomeSummary['earnerCount'], 0, ',', '.') }} jiwa</strong></span>
                                <span class="font-semibold text-emerald-900">Rata-rata: <strong>{{ $incomeSummary['averageFull'] }}</strong></span>
                            </div>
                        </article>

                        {{-- Grafik 4: Pekerjaan, Perkawinan, Agama & Jaminan Sosial --}}
                        <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5" x-data="{ demoTab: 'employment' }">
                            <div>
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-200/60">
                                            <x-icon name="shield" class="h-5 w-5" />
                                        </span>
                                        <div>
                                            <h4 class="text-base font-extrabold text-stone-900">Pekerjaan, Perkawinan & Sosial</h4>
                                            <p class="text-xs text-stone-400">Aktivitas ekonomi, status sipil, agama & BPJS</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    <button type="button" @click="demoTab = 'employment'"
                                            class="rounded-xl px-3 py-1.5 text-xs font-bold transition"
                                            :class="demoTab === 'employment' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-600 hover:bg-stone-200/70'">
                                        Pekerjaan
                                    </button>
                                    <button type="button" @click="demoTab = 'marital'"
                                            class="rounded-xl px-3 py-1.5 text-xs font-bold transition"
                                            :class="demoTab === 'marital' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-600 hover:bg-stone-200/70'">
                                        Perkawinan
                                    </button>
                                    <button type="button" @click="demoTab = 'religion'"
                                            class="rounded-xl px-3 py-1.5 text-xs font-bold transition"
                                            :class="demoTab === 'religion' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-600 hover:bg-stone-200/70'">
                                        Agama
                                    </button>
                                    <button type="button" @click="demoTab = 'bpjs'"
                                            class="rounded-xl px-3 py-1.5 text-xs font-bold transition"
                                            :class="demoTab === 'bpjs' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-600 hover:bg-stone-200/70'">
                                        BPJS & Rentan
                                    </button>
                                </div>

                                <div class="mt-4 space-y-2.5" x-show="demoTab === 'employment'">
                                    @forelse($employmentItems as $item)
                                        @php $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxEmploymentCount) * 100)) : 0; @endphp
                                        <div class="grid grid-cols-[9.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                            <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                            <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                            <span class="w-16 text-right font-bold tabular-nums text-stone-800">{{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span></span>
                                        </div>
                                    @empty
                                        <p class="py-4 text-center text-xs text-stone-500">Belum ada data status pekerjaan.</p>
                                    @endforelse
                                </div>

                                <div class="mt-4 space-y-2.5" x-show="demoTab === 'marital'" x-cloak>
                                    @forelse($maritalItems as $item)
                                        @php $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxMaritalCount) * 100)) : 0; @endphp
                                        <div class="grid grid-cols-[9.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                            <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                            <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                            <span class="w-16 text-right font-bold tabular-nums text-stone-800">{{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span></span>
                                        </div>
                                    @empty
                                        <p class="py-4 text-center text-xs text-stone-500">Belum ada data status perkawinan.</p>
                                    @endforelse
                                </div>

                                <div class="mt-4 space-y-2.5" x-show="demoTab === 'religion'" x-cloak>
                                    @forelse($religionItems as $item)
                                        @php $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxReligionCount) * 100)) : 0; @endphp
                                        <div class="grid grid-cols-[9.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                            <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                            <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                            <span class="w-16 text-right font-bold tabular-nums text-stone-800">{{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span></span>
                                        </div>
                                    @empty
                                        <p class="py-4 text-center text-xs text-stone-500">Belum ada data agama penduduk.</p>
                                    @endforelse
                                </div>

                                <div class="mt-4 space-y-2.5" x-show="demoTab === 'bpjs'" x-cloak>
                                    @forelse($bpjsItems as $item)
                                        @php $barWidth = $item['count'] > 0 ? max(6, (int) round(($item['count'] / $maxBpjsCount) * 100)) : 0; @endphp
                                        <div class="grid grid-cols-[9.5rem_1fr_auto] items-center gap-2.5 text-xs">
                                            <span class="truncate font-semibold text-stone-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                            <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                                <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ $barWidth }}%"></div>
                                            </div>
                                            <span class="w-16 text-right font-bold tabular-nums text-stone-800">{{ number_format($item['count'], 0, ',', '.') }} <span class="text-[0.65rem] font-semibold text-stone-400">({{ $item['pct'] }}%)</span></span>
                                        </div>
                                    @empty
                                        <p class="py-4 text-center text-xs text-stone-500">Belum ada data kepesertaan BPJS.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-violet-50/70 px-3.5 py-2.5 text-xs ring-1 ring-violet-100">
                                <span class="font-semibold text-violet-900">Penyandang Disabilitas: <strong>{{ number_format($demo['disabilityCount'] ?? 0, 0, ',', '.') }} jiwa</strong></span>
                                <span class="font-semibold text-violet-900">Total Penduduk: <strong>{{ number_format($demo['total'] ?? 0, 0, ',', '.') }} jiwa</strong></span>
                            </div>
                        </article>
                    </div>
                </div>
            @endif

            {{-- Baris 3: Peta Potensi & Layanan Desa · Kesehatan & Perlindungan Sosial · Ekonomi & Potensi Desa --}}
            @if(($visibility['spatial'] ?? true) || ($visibility['healthSocial'] ?? true) || ($visibility['economy'] ?? true))
            <div class="grid gap-5 xl:grid-cols-[1.2fr_0.9fr_0.9fr]">
                @if($visibility['spatial'] ?? true)
                {{-- Panel Peta Potensi & Layanan Desa --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/60">
                                <x-icon name="map" class="h-5 w-5" />
                            </span>
                            <div>
                                <h3 class="text-base font-extrabold text-stone-900">Peta Potensi & Layanan Desa</h3>
                                <p class="text-xs text-stone-400">Sebaran titik fasilitas, layanan & persil wilayah</p>
                            </div>
                        </div>
                        <a href="{{ \App\Support\PortalPages::url('administration_regions') }}" class="text-xs font-bold text-emerald-700 hover:underline">Buka GIS →</a>
                    </div>

                    {{-- Ilustrasi Peta Spasial Interaktif dengan Pin & Counter Persil --}}
                    <div class="relative mt-4 h-48 overflow-hidden rounded-2xl border border-emerald-200/70 bg-gradient-to-br from-emerald-100 via-lime-50 to-sky-100 shadow-inner">
                        <svg viewBox="0 0 600 240" preserveAspectRatio="none" class="absolute inset-0 h-full w-full">
                            {{-- Petak Lahan & Vegetasi --}}
                            <polygon points="0,0 260,0 210,110 0,90" fill="#bbf7d0" opacity="0.65" />
                            <polygon points="260,0 600,0 600,130 330,95" fill="#d9f99d" opacity="0.7" />
                            <polygon points="0,90 230,115 180,240 0,240" fill="#dcfce7" opacity="0.8" />
                            <polygon points="230,115 600,95 600,240 180,240" fill="#ecfccb" opacity="0.75" />
                            {{-- Aliran Sungai --}}
                            <path d="M 0,195 Q 160,165 290,180 T 600,115" fill="none" stroke="#38bdf8" stroke-width="16" stroke-linecap="round" opacity="0.75" />
                            <path d="M 0,195 Q 160,165 290,180 T 600,115" fill="none" stroke="#bae6fd" stroke-width="6" stroke-linecap="round" opacity="0.8" />
                            {{-- Jaringan Jalan Desa --}}
                            <path d="M 40,240 L 245,95 L 560,35" fill="none" stroke="#ffffff" stroke-width="7" opacity="0.9" />
                            <path d="M 120,0 L 245,95 L 440,240" fill="none" stroke="#ffffff" stroke-width="5" opacity="0.85" />
                        </svg>

                        {{-- Pin Kantor Desa --}}
                        <div class="absolute left-[40%] top-[28%] flex -translate-x-1/2 -translate-y-1/2 flex-col items-center">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-rose-600 text-white shadow-lg ring-2 ring-white">
                                <x-icon name="building" class="h-4 w-4" />
                            </span>
                            <span class="mt-1 rounded-md bg-white/90 px-1.5 py-0.5 text-[0.62rem] font-extrabold text-stone-800 shadow-sm">Kantor Desa ({{ $spatial['villageCount'] }})</span>
                        </div>

                        {{-- Pin Posyandu --}}
                        <div class="absolute left-[18%] top-[52%] flex -translate-x-1/2 -translate-y-1/2 flex-col items-center">
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-sky-600 text-white shadow-lg ring-2 ring-white">
                                <x-icon name="users" class="h-3.5 w-3.5" />
                            </span>
                            <span class="mt-1 rounded-md bg-white/90 px-1.5 py-0.5 text-[0.62rem] font-bold text-stone-700 shadow-sm">Posyandu ({{ $spatial['posyanduCount'] }})</span>
                        </div>

                        {{-- Pin UMKM --}}
                        <div class="absolute left-[66%] top-[30%] flex -translate-x-1/2 -translate-y-1/2 flex-col items-center">
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-violet-600 text-white shadow-lg ring-2 ring-white">
                                <x-icon name="spark" class="h-3.5 w-3.5" />
                            </span>
                            <span class="mt-1 rounded-md bg-white/90 px-1.5 py-0.5 text-[0.62rem] font-bold text-stone-700 shadow-sm">UMKM ({{ $spatial['umkmCount'] }})</span>
                        </div>

                        {{-- Pin Pertanian --}}
                        <div class="absolute left-[55%] top-[68%] flex -translate-x-1/2 -translate-y-1/2 flex-col items-center">
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-emerald-600 text-white shadow-lg ring-2 ring-white">
                                <x-icon name="leaf" class="h-3.5 w-3.5" />
                            </span>
                            <span class="mt-1 rounded-md bg-white/90 px-1.5 py-0.5 text-[0.62rem] font-bold text-stone-700 shadow-sm">Pertanian ({{ $spatial['agriLandsCount'] }})</span>
                        </div>

                        {{-- Badge Persil Terdata --}}
                        <a href="{{ \App\Support\PortalPages::url('administration_village_lands') }}"
                           class="absolute bottom-2.5 right-2.5 rounded-xl border border-emerald-200 bg-white/95 px-3.5 py-2 text-right shadow-md backdrop-blur transition hover:border-emerald-400">
                            <p class="text-[0.65rem] font-bold uppercase tracking-wider text-stone-500">Persil Terdata</p>
                            <p class="text-lg font-extrabold tabular-nums text-emerald-900">{{ number_format($spatial['parcelCount'], 0, ',', '.') }}</p>
                        </a>
                    </div>

                    {{-- Legenda Bawah Peta --}}
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-xs font-semibold text-stone-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span> Kantor Desa</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-600"></span> Posyandu</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-600"></span> UMKM</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span> Lahan Pertanian</span>
                    </div>
                </article>
                @endif

                @if($visibility['healthSocial'] ?? true)
                {{-- Panel Kesehatan & Perlindungan Sosial --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-200/60">
                                    <x-icon name="shield" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-base font-extrabold text-stone-900">Kesehatan & Perlindungan Sosial</h3>
                                    <p class="text-xs text-stone-400">Posyandu, pemantauan stunting & bansos</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2.5">
                            <div class="flex items-center justify-between rounded-xl bg-stone-50/90 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                                <span class="text-xs font-bold text-stone-700">Posyandu aktif</span>
                                <span class="text-base font-extrabold tabular-nums text-emerald-800">{{ number_format($health['posyanduActive'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-stone-50/90 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                                <span class="text-xs font-bold text-stone-700">Sasaran / balita dipantau</span>
                                <span class="text-base font-extrabold tabular-nums text-emerald-800">{{ number_format($health['monitoredChildren'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-amber-50/70 px-3.5 py-2.5 ring-1 ring-amber-200/70">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-stone-800">Intervensi & tindak lanjut stunting</span>
                                    @if($health['stuntingFollowUp'] > 0)
                                        <span class="rounded-full bg-amber-200/80 px-2 py-0.5 text-[0.65rem] font-extrabold text-amber-900">Perlu tindak lanjut</span>
                                    @endif
                                </div>
                                <span class="text-base font-extrabold tabular-nums text-amber-900">{{ number_format($health['stuntingFollowUp'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-emerald-50/70 px-3.5 py-2.5 ring-1 ring-emerald-200/60">
                                <span class="text-xs font-bold text-emerald-950">Penerima bantuan sosial</span>
                                <span class="text-base font-extrabold tabular-nums text-emerald-800">{{ number_format($health['bansosRecipients'], 0, ',', '.') }} <span class="text-xs font-semibold">KPM</span></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between text-xs font-bold text-emerald-700">
                        <a href="{{ \App\Support\PortalPages::url('stunting_overview') }}" class="hover:underline">Modul Stunting →</a>
                        <a href="{{ \App\Support\PortalPages::url('bansos_programs') }}" class="hover:underline">Modul Bansos →</a>
                    </div>
                </article>
                @endif

                @if($visibility['economy'] ?? true)
                {{-- Panel Ekonomi & Potensi Desa --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/60">
                                    <x-icon name="leaf" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-base font-extrabold text-stone-900">Ekonomi & Potensi Desa</h3>
                                    <p class="text-xs text-stone-400">Unit usaha, produksi & aset desa</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-2.5">
                            <a href="{{ \App\Support\PortalPages::url('bumdes_profile') }}" class="rounded-2xl border border-stone-200/70 bg-stone-50/70 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/40">
                                <p class="text-xs font-bold text-stone-500">BUMDes</p>
                                <p class="mt-1 text-lg font-extrabold tabular-nums text-stone-900">{{ number_format($economy['bumdesUnits'], 0, ',', '.') }} <span class="text-xs font-semibold text-stone-500">unit</span></p>
                            </a>
                            <a href="{{ \App\Support\PortalPages::url('agriculture_lands') }}" class="rounded-2xl border border-stone-200/70 bg-stone-50/70 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/40">
                                <p class="text-xs font-bold text-stone-500">Pertanian</p>
                                <p class="mt-1 text-lg font-extrabold tabular-nums text-stone-900">{{ $economy['agricultureAreaHa'] }} <span class="text-xs font-semibold text-stone-500">ha</span></p>
                            </a>
                            <a href="{{ \App\Support\PortalPages::url('fishery_groups') }}" class="rounded-2xl border border-stone-200/70 bg-stone-50/70 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/40">
                                <p class="text-xs font-bold text-stone-500">Perikanan</p>
                                <p class="mt-1 text-lg font-extrabold tabular-nums text-stone-900">{{ number_format($economy['fisheryGroups'], 0, ',', '.') }} <span class="text-xs font-semibold text-stone-500">kelompok</span></p>
                            </a>
                            <a href="{{ \App\Support\PortalPages::url('tourism_destinations') }}" class="rounded-2xl border border-stone-200/70 bg-stone-50/70 p-3 transition hover:border-emerald-300 hover:bg-emerald-50/40">
                                <p class="text-xs font-bold text-stone-500">Wisata</p>
                                <p class="mt-1 text-lg font-extrabold tabular-nums text-stone-900">{{ number_format($economy['tourismDestinations'], 0, ',', '.') }} <span class="text-xs font-semibold text-stone-500">destinasi</span></p>
                            </a>
                        </div>
                    </div>

                    <a href="{{ \App\Support\PortalPages::url('finance_assets') }}"
                       class="mt-4 flex items-center justify-between rounded-xl bg-emerald-50/80 px-3.5 py-2.5 text-xs font-bold text-emerald-950 ring-1 ring-emerald-200/70 transition hover:bg-emerald-100/70">
                        <span class="flex items-center gap-2">
                            <x-icon name="folder" class="h-4 w-4 text-emerald-600" />
                            Aset & Inventaris Tercatat
                        </span>
                        <span class="text-sm font-extrabold tabular-nums text-emerald-800">{{ number_format($economy['recordedAssets'], 0, ',', '.') }} unit</span>
                    </a>
                </article>
                @endif
            </div>
            @endif

            {{-- Baris 4: Prioritas Tindak Lanjut & Kualitas Data Modul --}}
            <div class="grid gap-5 {{ !empty($followUps) && (!empty($dataQuality) || !empty($sections)) ? 'xl:grid-cols-[1.25fr_0.75fr]' : '' }}">
                @if(!empty($followUps))
                {{-- Tabel Prioritas Tindak Lanjut --}}
                <article class="overflow-hidden rounded-[1.6rem] border border-emerald-100/80 bg-white/95 shadow-md shadow-emerald-950/5">
                    <div class="border-b border-stone-100 px-5 py-4">
                        <h3 class="text-base font-extrabold text-stone-900">Prioritas Tindak Lanjut</h3>
                        <p class="text-xs text-stone-400">Antrean verifikasi, SLA pengaduan, dan validasi layanan lintas modul</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-emerald-50/60 text-xs font-bold uppercase tracking-wider text-emerald-900">
                                <tr>
                                    <th class="px-5 py-3">Modul</th>
                                    <th class="px-4 py-3">Informasi</th>
                                    <th class="px-5 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach($followUps as $row)
                                    @php
                                        $badgeClass = [
                                            'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                            'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                            'sky' => 'bg-sky-50 text-sky-800 ring-sky-200',
                                            'emerald' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                        ][$row['tone']] ?? 'bg-stone-100 text-stone-700 ring-stone-200';
                                    @endphp
                                    <tr class="transition hover:bg-emerald-50/30">
                                        <td class="px-5 py-3 font-bold text-stone-900">
                                            <a href="{{ \App\Support\PortalPages::url($row['page']) }}" class="inline-flex items-center gap-2 hover:text-emerald-700 hover:underline">
                                                <x-icon :name="$row['icon']" class="h-4 w-4 text-emerald-600" />
                                                {{ $row['module'] }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-3 text-xs font-medium text-stone-600">{{ $row['info'] }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <a href="{{ \App\Support\PortalPages::url($row['page']) }}"
                                               class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $badgeClass }}">
                                                {{ $row['status'] }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>
                @endif

                {{-- Kualitas & Kesiapan Basis Data --}}
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-emerald-100/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div>
                        <h3 class="text-base font-extrabold text-stone-900">Kualitas & Kesiapan Data</h3>
                        <p class="text-xs text-stone-400">Status kelengkapan basis data utama dalam cakupan wilayah</p>

                        <div class="mt-4 space-y-2.5">
                            @foreach($dataQuality as $item)
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-stone-50/90 px-3.5 py-2.5 ring-1 ring-stone-200/60">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-stone-800">{{ $item['label'] }}</p>
                                        <p class="truncate text-[0.7rem] text-stone-500">{{ $item['detail'] }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[0.7rem] font-bold ring-1 {{ $item['connected'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-amber-200' }}">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Tautan cepat modul sumber (mempertahankan kontrak komponen Ringkasan Eksekutif) --}}
                    <div class="mt-4 border-t border-stone-100 pt-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            @foreach($sections as $key => $section)
                                <a wire:key="executive-{{ $key }}" href="{{ \App\Support\PortalPages::url($section['page']) }}" class="font-bold text-emerald-700 hover:underline">
                                    Lihat detail {{ $section['title'] }} →
                                </a>
                            @endforeach
                        </div>
                    </div>
                </article>
            </div>
        </div>
    @endif
</section>
