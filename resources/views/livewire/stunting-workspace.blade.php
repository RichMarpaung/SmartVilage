<div class="space-y-5">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" />

    @if ($report)
        @php
            $rows = collect($report['rows'] ?? []);
            $sumChildren = (int) $rows->sum('children');
            $sumMeasured = (int) $rows->sum('measured');
            $sumValidated = (int) $rows->sum('validated');
            $sumStunted = (int) $rows->sum('stunted');
            $sumPregnancies = (int) $rows->sum('pregnancies');
            $sumAnc = (int) $rows->sum('anc_recipients');
            $sumCompletedInt = (int) $rows->sum('completed_interventions');
            $sumPlannedInt = (int) $rows->sum('planned_interventions');
            $sumRisk = (int) $rows->sum('risk_families');
            $sumUnmeasured = (int) $rows->sum('unmeasured');
            $sumOverdue = (int) $rows->sum('overdue_visits');
            $aggCoverage = $sumChildren > 0 ? round(($sumMeasured / $sumChildren) * 100, 1) : null;
            $aggCasePct = $sumValidated > 0 ? round(($sumStunted / $sumValidated) * 100, 1) : null;
            $comparisonRows = collect($report['comparison']['rows'] ?? []);
        @endphp

        {{-- RINGKASAN KPI STUNTING (SEDERHANA & MUDAH DIBACA) --}}
        <section class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-4 shadow-sm shadow-emerald-950/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Balita &amp; Cakupan Ukur</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($sumChildren, 0, ',', '.') }}</p>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                        {{ $aggCoverage === null ? 'Belum ada data' : 'Cakupan '.$aggCoverage.'%' }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-stone-500">
                    <strong class="text-stone-700">{{ $sumMeasured }}</strong> diukur · <strong class="text-emerald-700">{{ $sumValidated }}</strong> tervalidasi · {{ $sumUnmeasured }} belum diukur
                </p>
            </article>

            <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-4 shadow-sm shadow-emerald-950/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Pendek / Sangat Pendek</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-extrabold tabular-nums {{ $sumStunted > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ number_format($sumStunted, 0, ',', '.') }}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 {{ $sumStunted > 0 ? 'bg-rose-50 text-rose-700 ring-rose-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100' }}">
                        {{ $aggCasePct === null ? 'Belum ada data' : $aggCasePct.'% dari sah' }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-stone-500">Dihitung khusus dari pengukuran balita yang sudah tervalidasi.</p>
            </article>

            <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-4 shadow-sm shadow-emerald-950/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Ibu Hamil &amp; Intervensi</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($sumPregnancies, 0, ',', '.') }}</p>
                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700 ring-1 ring-sky-100">
                        ANC: {{ $sumAnc }}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-stone-500">
                    Intervensi: <strong class="text-emerald-700">{{ $sumCompletedInt }}</strong> selesai dari <strong class="text-stone-700">{{ $sumPlannedInt }}</strong> rencana
                </p>
            </article>

            <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-4 shadow-sm shadow-emerald-950/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Risiko &amp; Tindak Lanjut</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-extrabold tabular-nums {{ $sumRisk > 0 ? 'text-amber-600' : 'text-stone-900' }}">{{ number_format($sumRisk, 0, ',', '.') }}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 {{ $sumOverdue > 0 ? 'bg-rose-50 text-rose-700 ring-rose-100' : 'bg-stone-100 text-stone-600 ring-stone-200' }}">
                        {{ $sumOverdue }} kunjungan terlambat
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-stone-500">Keluarga berisiko teridentifikasi perlu pendampingan.</p>
            </article>
        </section>
    @endif

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
        {{-- HEADER KARTU UTAMA --}}
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    Stunting &amp; Posyandu
                </span>
                <h2 class="mt-1.5 text-xl font-bold text-stone-900 sm:text-2xl">{{ $title }}</h2>
                <p class="mt-1 max-w-2xl text-xs leading-5 text-stone-500 sm:text-sm">
                    @if ($report)
                        Ringkasan capaian gizi balita, ibu hamil, konvergensi layanan, dan perbandingan periode sesuai cakupan wilayah Anda.
                    @else
                        Kelola data {{ strtolower($title) }} sesuai kewenangan. Hanya pengukuran tervalidasi yang masuk ringkasan status gizi.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($createType)
                    <x-button variant="primary" wire:click="openForm('{{ $createType }}')">
                        <x-icon name="file-plus" class="h-4 w-4" /> Tambah Data
                    </x-button>
                @endif
                @if ($section === 'pregnancies' && in_array($user->activeRoleCode(), ['bidan', 'operator_puskesmas'], true) && $user->hasPermission('stunting.input'))
                    <x-button wire:click="openForm('record')">Catat ANC</x-button>
                @endif
            </div>
        </div>

        {{-- RINGKASAN JUMLAH DATA & FILTER RAPI --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/60 px-5 py-2.5 text-xs text-stone-500 sm:px-6">
            @if ($table)
                <x-filter.summary :total="$table->total()" :from="$table->firstItem() ?? 0" :to="$table->lastItem() ?? 0" />
            @else
                <span><strong class="text-stone-800">{{ count($report['rows']) }}</strong> desa dalam cakupan · Periode <strong class="text-stone-700">{{ $start }}</strong> s.d. <strong class="text-stone-700">{{ $end }}</strong></span>
            @endif
            <div class="flex flex-wrap items-center gap-2">
                @if ($villageId)
                    <button type="button" wire:click="clearVillage" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Desa</button>
                @endif
                @if ($posyanduId || $hamletId)
                    <button type="button" wire:click="clearReportReferences" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Posyandu/Dusun</button>
                @endif
            </div>
        </div>

        <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-2 lg:grid-cols-4 sm:px-6">
            @if ($table)
                <x-filter.search wire:model.live.debounce.300ms="search" label="Pencarian" placeholder="Cari nama sasaran, judul, atau kode..." />
            @endif
            @if ($hasMultipleVillages)
                <x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" :minimum-characters="0" placeholder="Semua desa dalam cakupan" />
            @endif
            @if ($report || in_array($section, ['children', 'pregnancies'], true))
                <x-searchable-select label="Posyandu" search-model="posyanduSearch" select-action="selectReportReference" :options="$reportReferenceOptions['posyandu']" :search-value="$posyanduSearch" :selected-value="$posyanduId ? 'posyandu:'.$posyanduId : null" :minimum-characters="0" placeholder="Semua Posyandu..." />
                <x-searchable-select label="Dusun" search-model="hamletSearch" select-action="selectReportReference" :options="$reportReferenceOptions['hamlet']" :search-value="$hamletSearch" :selected-value="$hamletId ? 'hamlet:'.$hamletId : null" :minimum-characters="0" placeholder="Semua dusun..." />
            @endif
            @if ($table && ! in_array($section, ['children', 'pregnancies', 'assignments', 'audit'], true))
                <x-filter.select wire:model.live="statusFilter" label="Status">
                    <option value="">Semua status</option>
                    @foreach (\App\Support\StuntingCatalog::STATUSES as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </x-filter.select>
            @endif
            @if ($report || $section === 'children')
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-stone-500">Awal Periode</span>
                    <x-input type="date" wire:model.live="start" />
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-stone-500">Akhir Periode</span>
                    <x-input type="date" wire:model.live="end" />
                </label>
            @endif
            @if ($section === 'children')
                <label class="flex cursor-pointer items-center gap-2 self-end rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-xs font-semibold text-stone-700">
                    <input type="checkbox" wire:model.live="unmeasuredOnly" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                    <span>Hanya yang belum diukur</span>
                </label>
            @endif
        </div>

        @if ($report)
            <div x-data="{ reportTab: 'summary' }" class="space-y-5 border-t border-stone-100 p-5 sm:p-6">
                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>
                @endif

                {{-- KONTROL KHUSUS LAPORAN --}}
                @if ($section === 'reports')
                    <div class="space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block text-xs font-semibold text-stone-600">
                                <span class="mb-1 block">Riwayat Laporan Final (25 terbaru)</span>
                                <x-select wire:model.live="snapshotUid">
                                    <option value="">Draf saat ini (real-time)</option>
                                    @foreach ($savedReports as $saved)
                                        <option value="{{ $saved->uid }}">{{ $saved->filters['start'] }} — {{ $saved->filters['end'] }} · {{ $saved->created_at->format('d/m/Y H:i') }}{{ $saved->supersedes_id ? ' · revisi' : '' }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            @if ($user->hasPermission('stunting.individual'))
                                <label class="flex cursor-pointer items-center gap-2.5 self-end rounded-xl border border-emerald-200/80 bg-white px-3.5 py-2.5 text-xs font-semibold text-stone-700">
                                    <input type="checkbox" wire:model.live="detailReport" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                    <span>Sertakan daftar individu &amp; intervensi (privat)</span>
                                </label>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @foreach (['csv' => 'Unduh CSV', 'pdf' => 'Unduh PDF'] as $format => $label)
                                <a class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-xs font-bold text-emerald-700 shadow-2xs hover:bg-emerald-50" href="{{ route('stunting.report', ['format' => $format, 'start' => $start, 'end' => $end, 'village_id' => $villageId, 'posyandu_id' => $posyanduId, 'hamlet_id' => $hamletId, 'detail' => $detailReport ? 1 : 0, 'snapshot' => $snapshotUid]) }}">{{ $label }}</a>
                            @endforeach
                            @if ($user->hasPermission('stunting.finalize'))
                                <x-button wire:click="finalizeReport">{{ $snapshotUid ? 'Buat Revisi Final' : 'Finalisasi Snapshot' }}</x-button>
                            @endif
                            @if ($snapshotUid)
                                <x-input wire:model="revisionReason" placeholder="Alasan revisi final..." class="max-w-xs" />
                                <x-button wire:click="$set('snapshotUid', null)">Kembali ke Draf</x-button>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- PETA KHUSUS TAB MAP --}}
                @if ($section === 'map')
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-3">
                                @if (! empty($mapOptions['scopeSummary']))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200/80">
                                        <x-icon name="map" class="h-3.5 w-3.5" />
                                        Fokus Peta: {{ $mapOptions['scopeSummary'] }}
                                    </span>
                                @endif
                                @if ($user->hasPermission('stunting.map_individual'))
                                    <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-stone-700">
                                        <input type="checkbox" wire:model.live="individualMap" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                        <span>Tampilkan lokasi individu (privat, sesuai persetujuan lokasi KK)</span>
                                    </label>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-stone-500">
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span>Pendek / Sangat Pendek</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Risiko Keluarga</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>Normal / Sah</span>
                            </div>
                        </div>
                        @if (count($mapData['features']))
                            <div wire:key="stunting-map-{{ md5(json_encode([$mapData, $mapOptions])) }}" x-data="stuntingMap({ ...{{ Illuminate\Support\Js::from($mapOptions) }}, geojson: {{ Illuminate\Support\Js::from($mapData) }} })" class="overflow-hidden rounded-2xl border border-stone-200">
                                <div x-ref="map" wire:ignore class="h-96 w-full bg-stone-100"></div>
                            </div>
                        @else
                            <p class="rounded-2xl border border-stone-200 bg-stone-50 p-5 text-center text-sm text-stone-500">Belum ada geometri / koordinat yang memenuhi izin dalam cakupan ini.</p>
                        @endif
                    </div>
                @endif

                {{-- TAB RINGKAS (MENGGANTIKAN 3 TABEL BERTUMPUK) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-3">
                    <div class="inline-flex flex-wrap gap-1.5 rounded-2xl bg-stone-100/80 p-1">
                        <button type="button" @click="reportTab = 'summary'" :class="reportTab === 'summary' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                            Ringkasan Status Gizi
                        </button>
                        <button type="button" @click="reportTab = 'convergence'" :class="reportTab === 'convergence' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                            Konvergensi &amp; Tindak Lanjut
                        </button>
                        @if ($report['comparison'] ?? null)
                            <button type="button" @click="reportTab = 'comparison'" :class="reportTab === 'comparison' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                                Perbandingan Periode
                            </button>
                        @endif
                    </div>
                    <span class="text-[11px] text-stone-400">Klik tab untuk berpindah tampilan secara instan</span>
                </div>

                {{-- SUB-TAB 1: RINGKASAN STATUS GIZI --}}
                <div x-show="reportTab === 'summary'" class="space-y-4">
                    <div class="overflow-x-auto rounded-2xl border border-stone-200/80">
                        <table class="min-w-full text-left text-sm">
                            <thead>
                                <tr class="bg-stone-50/90 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                                    <th class="px-4 py-3">Desa</th>
                                    <th class="px-4 py-3 text-center">Balita</th>
                                    <th class="px-4 py-3 text-center">Diukur / Sah</th>
                                    <th class="px-4 py-3 text-center">Pendek / S. Pendek</th>
                                    <th class="px-4 py-3 text-center">Cakupan</th>
                                    <th class="px-4 py-3 text-center">% Kasus</th>
                                    <th class="px-4 py-3 text-center">Bumil / ANC</th>
                                    <th class="px-4 py-3 text-center">Intervensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report['rows'] as $row)
                                    <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                        <td class="px-4 py-3 font-bold text-stone-800">{{ $row['village'] }}</td>
                                        <td class="px-4 py-3 text-center font-semibold tabular-nums">{{ $row['children'] }}</td>
                                        <td class="px-4 py-3 text-center tabular-nums text-stone-700">{{ $row['measured'] }} / <strong class="text-emerald-700">{{ $row['validated'] }}</strong></td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['stunted'] > 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-100' : 'bg-emerald-50 text-emerald-700' }}">{{ $row['stunted'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center tabular-nums font-semibold text-stone-700">{{ $row['coverage_percent'] === null ? '—' : $row['coverage_percent'].'%' }}</td>
                                        <td class="px-4 py-3 text-center tabular-nums font-semibold {{ ($row['case_percent'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $row['case_percent'] === null ? '—' : $row['case_percent'].'%' }}</td>
                                        <td class="px-4 py-3 text-center tabular-nums text-stone-700">{{ $row['pregnancies'] }} / {{ $row['anc_recipients'] }}</td>
                                        <td class="px-4 py-3 text-center tabular-nums text-stone-700">{{ $row['completed_interventions'] }} / {{ $row['planned_interventions'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-stone-500">Belum ada data dalam cakupan penugasan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($report['individual_rows'] ?? [])
                        <div class="space-y-2 rounded-2xl border border-amber-200/80 bg-amber-50/30 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-amber-900">Daftar Individu Privat (Pratinjau Maks. 100 Baris)</h3>
                                <span class="text-[11px] text-amber-700">Unduh CSV untuk daftar lengkap</span>
                            </div>
                            <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                                <table class="min-w-full text-left text-xs">
                                    <thead>
                                        <tr class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                                            <th class="px-3.5 py-2.5">Sasaran</th>
                                            <th class="px-3.5 py-2.5">Posyandu</th>
                                            <th class="px-3.5 py-2.5">Tanggal Ukur / ANC</th>
                                            <th class="px-3.5 py-2.5">BB / PB-TB</th>
                                            <th class="px-3.5 py-2.5">Status PB/TB</th>
                                            <th class="px-3.5 py-2.5">Intervensi / Layanan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach (array_slice($report['individual_rows'], 0, 100) as $r)
                                            <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                                <td class="px-3.5 py-2.5 font-semibold text-stone-800">{{ $r['name'] }} <span class="block text-[11px] font-normal text-stone-400">{{ $r['kind'] }}</span></td>
                                                <td class="px-3.5 py-2.5 text-stone-600">{{ $r['posyandu'] }}</td>
                                                <td class="px-3.5 py-2.5 tabular-nums text-stone-600">{{ $r['measurement_date'] ?? $r['anc_date'] ?? 'Belum ada hasil sah' }}</td>
                                                <td class="px-3.5 py-2.5 tabular-nums text-stone-700">{{ $r['weight_kg'] ?? '—' }} kg / {{ $r['height_cm'] ?? '—' }} cm</td>
                                                <td class="px-3.5 py-2.5 font-semibold text-stone-700">{{ $r['kind'] === 'Balita' ? $r['classification'] : '—' }}</td>
                                                <td class="px-3.5 py-2.5 tabular-nums text-stone-600">{{ $r['planned_interventions'] }} / {{ $r['service_events'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- SUB-TAB 2: KONVERGENSI PELAYANAN & TINDAK LANJUT --}}
                <div x-show="reportTab === 'convergence'" x-cloak>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200/80">
                        <table class="min-w-full text-left text-sm">
                            <thead>
                                <tr class="bg-stone-50/90 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                                    <th class="px-4 py-3">Desa</th>
                                    <th class="px-4 py-3 text-center">Keluarga Berisiko</th>
                                    <th class="px-4 py-3 text-center">Balita Belum Diukur</th>
                                    <th class="px-4 py-3 text-center">Pelayanan / Penerima Unik</th>
                                    <th class="px-4 py-3 text-center">Kunjungan Terlambat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report['rows'] as $row)
                                    <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                        <td class="px-4 py-3 font-bold text-stone-800">{{ $row['village'] }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['risk_families'] > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-stone-100 text-stone-600' }}">{{ $row['risk_families'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['unmeasured'] > 0 ? 'bg-sky-50 text-sky-700 ring-1 ring-sky-200' : 'bg-emerald-50 text-emerald-700' }}">{{ $row['unmeasured'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-semibold tabular-nums text-stone-700">{{ $row['service_events'] }} / {{ $row['service_recipients'] }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['overdue_visits'] > 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700' }}">{{ $row['overdue_visits'] }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-stone-500">Belum ada data konvergensi dalam cakupan ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- SUB-TAB 3: PERBANDINGAN PERIODE SETARA --}}
                @if ($report['comparison'] ?? null)
                    <div x-show="reportTab === 'comparison'" x-cloak class="space-y-3">
                        <p class="text-xs text-stone-500">
                            Periode pembanding: <strong class="text-stone-700">{{ $report['comparison']['start'] }}</strong> s.d. <strong class="text-stone-700">{{ $report['comparison']['end'] }}</strong> · Selisih dihitung dalam poin persentase (pp).
                        </p>
                        <div class="overflow-x-auto rounded-2xl border border-stone-200/80">
                            <table class="min-w-full text-left text-sm">
                                <thead>
                                    <tr class="bg-stone-50/90 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                                        <th class="px-4 py-3">Desa</th>
                                        <th class="px-4 py-3 text-center">Periode Sebelumnya</th>
                                        <th class="px-4 py-3 text-center">Periode Sekarang</th>
                                        <th class="px-4 py-3 text-center">Selisih (pp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($report['comparison']['rows'] as $row)
                                        <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                            <td class="px-4 py-3 font-bold text-stone-800">{{ $row['village'] }}</td>
                                            <td class="px-4 py-3 text-center tabular-nums text-stone-600">{{ $row['previous_percent'] === null ? 'Belum ada data' : $row['previous_percent'].'%' }}</td>
                                            <td class="px-4 py-3 text-center font-bold tabular-nums text-stone-800">{{ $row['current_percent'] === null ? 'Belum ada data' : $row['current_percent'].'%' }}</td>
                                            <td class="px-4 py-3 text-center tabular-nums">
                                                @if ($row['difference_pp'] === null)
                                                    <span class="text-xs text-stone-400">Belum ada data</span>
                                                @else
                                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['difference_pp'] > 0 ? 'bg-rose-50 text-rose-700' : ($row['difference_pp'] < 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600') }}">
                                                        {{ $row['difference_pp'] > 0 ? '+' : '' }}{{ $row['difference_pp'] }} pp
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- CATATAN METODOLOGI RINGKAS (COLLAPSIBLE AGAR TIDAK MEMENUHI LAYAR) --}}
                <details class="rounded-2xl border border-stone-100 bg-stone-50/60 px-4 py-2.5 text-xs text-stone-500">
                    <summary class="cursor-pointer font-semibold text-stone-600 hover:text-emerald-700">Catatan Metodologi &amp; Referensi Standar WHO</summary>
                    <p class="mt-2 leading-5">{{ $report['definition'] }}</p>
                    <p class="mt-1 text-[11px] text-stone-400">Referensi: {{ $report['reference'] }} · Dihitung pada {{ $report['generated_at'] }}</p>
                </details>
            </div>
        @else
            @if ($errors->any() && ! $formOpen && ! $detail)
                <p role="alert" class="mx-5 my-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</p>
            @endif

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full text-left text-sm">
                    <thead>
                        <tr class="bg-stone-50/70 text-[11px] font-bold uppercase tracking-[0.12em] text-stone-500">
                            <th class="w-12 px-5 py-3 text-stone-400">#</th>
                            <th class="px-5 py-3">Data &amp; Keterangan</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($table as $row)
                            @php
                                $isTarget = $row instanceof \App\Models\StuntingEnrollment;
                                $isRecord = $row instanceof \App\Models\StuntingRecord;
                                $isIntervention = $row instanceof \App\Models\StuntingIntervention;
                                $isVisit = $row instanceof \App\Models\StuntingVisit;
                                $isSession = $row instanceof \App\Models\StuntingSession;
                                $isAssignment = $row instanceof \App\Models\StuntingStaffAssignment;
                                $isEducation = $row instanceof \App\Models\StuntingEducationMaterial;

                                $label = $isTarget
                                    ? $row->subject->name()
                                    : ($isRecord
                                        ? (\App\Support\StuntingCatalog::KINDS[$row->kind].' · '.$row->enrollment->subject->name())
                                        : ($isIntervention
                                            ? (\App\Support\StuntingCatalog::SERVICES[$row->service_code] ?? $row->service_code)
                                            : ($isVisit
                                                ? ($row->enrollment?->subject?->name() ?? 'Kunjungan')
                                                : ($row->title ?? $row->user?->name ?? $row->posyandu?->name ?? $row->action ?? $row->uid))));

                                $subtitle = $isTarget
                                    ? ($row->posyandu?->name ?? 'Posyandu').($row->subject->birthDate() ? ' · Lahir '.$row->subject->birthDate()->format('d/m/Y') : '')
                                    : ($isRecord
                                        ? ($row->enrollment?->posyandu?->name ?? 'Pelayanan Stunting').(isset($row->payload['weight_kg'], $row->payload['height_cm']) ? ' · '.$row->payload['weight_kg'].' kg / '.$row->payload['height_cm'].' cm' : '')
                                        : ($isIntervention
                                            ? ($row->enrollment?->subject?->name() ? $row->enrollment->subject->name().' · ' : '').'PJ: '.($row->responsibleUser?->name ?? '-')
                                            : ($isVisit
                                                ? 'Petugas: '.($row->responsibleUser?->name ?? '-').' · '.$row->kind
                                                : ($isSession
                                                    ? 'Sesi pelayanan Posyandu'
                                                    : ($isAssignment
                                                        ? str_replace('_', ' ', ucfirst($row->role_code)).' · '.($row->posyandu?->name ?? 'Seluruh desa')
                                                        : ($isEducation
                                                            ? 'Kategori: '.$row->category
                                                            : $row->uid))))));

                                $date = $row->recorded_at ?? $row->service_date ?? $row->starts_at ?? $row->scheduled_at ?? $row->created_at;
                                $rawStatus = $isTarget ? ($row->ends_at ? 'CLOSED' : 'ACTIVE') : ($row->status ?? '');
                                $status = $isTarget ? ($row->ends_at ? 'Kepesertaan ditutup' : 'Aktif') : (\App\Support\StuntingCatalog::STATUSES[$row->status] ?? $row->status ?? 'Tercatat');

                                $badgeClass = match ($rawStatus) {
                                    'VALIDATED', 'APPROVED', 'COMPLETED', 'PUBLISHED', 'ACTIVE', 'OPEN' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                    'SUBMITTED', 'DRAFT', 'PLANNED', 'SCHEDULED', 'REQUESTED' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    'RETURNED', 'CANCELLED', 'REJECTED', 'REVOKED' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                    default => 'bg-stone-100 text-stone-600 ring-stone-200',
                                };
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">
                                    {{ (($table->currentPage() - 1) * $table->perPage()) + $loop->iteration }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-stone-800">{{ $label }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $subtitle }}</p>
                                    @if ($isTarget && ! $row->subject->resident_id)
                                        <span class="mt-0.5 inline-block text-[11px] font-semibold text-amber-700">Sementara · referensi pengajuan kelahiran</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs font-semibold tabular-nums text-stone-600">{{ $date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 {{ $badgeClass }}">{{ $status }}</span>
                                    @if ($isRecord && $row->replacement)
                                        <span class="mt-1 block text-[11px] font-semibold text-amber-700">Sudah dikoreksi</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        @if ($section !== 'interventions' || $user->hasPermission('stunting.individual'))
                                            <x-button wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>
                                        @endif
                                        @if ($isRecord && ! $row->replacement && $row->status === 'DRAFT' && $row->created_by === $user->id && $user->hasPermission('stunting.submit'))
                                            <x-button wire:click="transitionRecord('{{ $row->uid }}', 'SUBMIT')">Ajukan</x-button>
                                        @endif
                                        @if ($isRecord && ! $row->replacement && $user->hasPermission('stunting.correct'))
                                            <x-button wire:click="openForm('record', '{{ $row->uid }}')">Koreksi</x-button>
                                        @endif
                                        @if ($section === 'interventions' && $user->hasPermission('stunting.approve'))
                                            @if ($row->status === 'PLANNED')<x-button wire:click="decideIntervention('{{ $row->uid }}', 'APPROVED')">Setujui</x-button>@endif
                                            @if ($row->status === 'APPROVED')<x-button wire:click="decideIntervention('{{ $row->uid }}', 'COMPLETED')">Selesaikan</x-button>@endif
                                            @if (in_array($row->status, ['PLANNED', 'APPROVED'], true))<x-button wire:click="decideIntervention('{{ $row->uid }}', 'CANCELLED')" wire:confirm="Batalkan rencana intervensi ini?">Batalkan</x-button>@endif
                                        @endif
                                        @if ($section === 'education' && $row->status === 'DRAFT' && $user->hasPermission('stunting.publish') && $row->created_by !== $user->id)
                                            <x-button wire:click="publish('{{ $row->uid }}')">Tinjau &amp; Terbitkan</x-button>
                                        @endif
                                        @if ($section === 'assignments')
                                            <x-button wire:click="revoke('{{ $row->uid }}')" wire:confirm="Cabut penugasan petugas ini?">Cabut</x-button>
                                        @endif
                                        @if ($section === 'sessions' && $row->status === 'OPEN' && $user->hasPermission('stunting.input'))
                                            <x-button wire:click="closeSession('{{ $row->uid }}')" wire:confirm="Tutup sesi pelayanan ini?">Tutup Sesi</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="mx-auto max-w-md">
                                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="users" class="h-6 w-6" /></span>
                                        <h3 class="mt-3 font-bold text-stone-700">Belum ada data</h3>
                                        <p class="mt-1.5 text-sm text-stone-500">Tambahkan data pertama atau sesuaikan filter dan penugasan wilayah.</p>
                                        @if ($createType)
                                            <x-button class="mt-4" variant="primary" wire:click="openForm('{{ $createType }}')">Tambah Data</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <footer class="flex items-center justify-between gap-4 border-t border-stone-100 px-5 py-4 sm:px-6">
                <p class="text-sm text-stone-500">Halaman {{ $table->currentPage() }} dari {{ $table->lastPage() }}</p>
                <div class="flex gap-2">
                    <x-button wire:click="previousPage" :disabled="$table->onFirstPage()">Sebelumnya</x-button>
                    <x-button wire:click="nextPage" :disabled="! $table->hasMorePages()">Berikutnya</x-button>
                </div>
            </footer>
        @endif
    </section>

    {{-- MODAL FORM TAMBAH / KOREKSI --}}
    @if ($formOpen)
        <x-modal max-width="max-w-4xl" class="flex max-h-[90vh] flex-col overflow-hidden">
            <form wire:submit="save" class="flex min-h-0 flex-col">
                <header class="flex shrink-0 items-center justify-between border-b border-stone-100 p-5">
                    <h3 class="text-lg font-bold">{{ $correctionUid ? 'Versi Koreksi' : 'Tambah Data Stunting' }}</h3>
                    <x-button type="button" wire:click="closeForm">Tutup</x-button>
                </header>
                <div class="min-h-0 space-y-5 overflow-y-auto p-5">
                    @if ($errors->any())
                        <div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700">
                            <ul class="list-inside list-disc">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fields as $field => [$label, $type])
                            @if ($type === 'reference')
                                <x-searchable-select :label="$label" :search-model="'referenceSearch.'.$field" select-action="chooseReference" :options="$references[$field] ?? []" :search-value="$referenceSearch[$field] ?? ''" :selected-value="isset($form[$field]) ? $field.':'.$form[$field] : null" />
                            @else
                                <label class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}">
                                    <span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>
                                    @if (is_array($type))
                                        <x-select wire:model.live="form.{{ $field }}"><option value="">Pilih...</option>@foreach ($type as $code => $option)<option value="{{ $code }}">{{ $option }}</option>@endforeach</x-select>
                                    @elseif ($type === 'textarea')
                                        <x-textarea wire:model="form.{{ $field }}" rows="3" />
                                    @else
                                        <x-input :type="$type" wire:model="form.{{ $field }}" />
                                    @endif
                                </label>
                            @endif
                        @endforeach
                    </div>
                    @if ($formType === 'target')
                        <p class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Pilih penduduk atau pengajuan kelahiran, bukan keduanya. Identitas, KK, dan tanggal lahir diambil dari referensi. Tidak dibuat NIK sementara.</p>
                    @endif
                    @if ($formType === 'record')
                        <div class="grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2">
                            @foreach (\App\Support\StuntingCatalog::fields($form['kind'] ?? '') as $field => [$label, $type])
                                <label class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}">
                                    <span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>
                                    @if (is_array($type))
                                        <x-select wire:model="form.payload.{{ $field }}"><option value="">Pilih...</option>@foreach ($type as $code => $option)<option value="{{ $code }}">{{ $option }}</option>@endforeach</x-select>
                                    @elseif ($type === 'textarea')
                                        <x-textarea wire:model="form.payload.{{ $field }}" rows="3" />
                                    @else
                                        <x-input :type="$type" step="any" wire:model="form.payload.{{ $field }}" />
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
                <footer class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-stone-50 p-5">
                    <x-button type="button" wire:click="closeForm">Batal</x-button>
                    <x-button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save">Simpan</x-button>
                </footer>
            </form>
        </x-modal>
    @endif

    {{-- MODAL DETAIL READ-ONLY --}}
    @if ($detail)
        <x-modal max-width="max-w-4xl" class="flex max-h-[90vh] flex-col overflow-hidden">
            <header class="flex shrink-0 items-center justify-between border-b border-stone-100 p-5">
                <div>
                    <h3 class="text-lg font-bold">Detail {{ $title }}</h3>
                    <p class="text-xs text-stone-400">{{ $detail->uid }}</p>
                </div>
                <x-button wire:click="closeDetail">Tutup</x-button>
            </header>
            <div class="min-h-0 space-y-5 overflow-y-auto p-5">
                @if ($errors->any())
                    <p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</p>
                @endif
                @if ($detail instanceof \App\Models\StuntingEnrollment)
                    <dl class="grid gap-4 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        @foreach (['Nama' => $detail->subject->name(), 'Tanggal lahir' => $detail->subject->birthDate()?->format('d/m/Y'), 'Posyandu' => $detail->posyandu->name, 'Mulai' => $detail->starts_at->format('d/m/Y'), 'Akhir' => $detail->ends_at?->format('d/m/Y') ?? 'Aktif', 'Catatan awal' => $detail->notes] as $label => $value)
                            <div>
                                <dt class="text-xs font-semibold text-stone-400">{{ $label }}</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-sm font-semibold text-stone-800">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if (count($growth))
                        <h4 class="font-bold text-stone-800">Grafik pertumbuhan PB/TB menurut umur (Z-score)</h4>
                        <p class="text-xs text-stone-500">Hanya pengukuran tervalidasi. Garis merah: −2 SD; garis abu-abu: median WHO. Umur pada tanggal pengukuran.</p>
                        <svg viewBox="0 0 640 230" role="img" aria-label="Grafik pertumbuhan z-score tinggi menurut umur" class="w-full rounded-xl border border-stone-200 bg-stone-50">
                            @foreach ([-3, -2, 0, 2, 3] as $z)
                                <line x1="45" x2="610" y1="{{ 110 - $z * 20 }}" y2="{{ 110 - $z * 20 }}" stroke="{{ $z === -2 ? '#dc2626' : '#d6d3d1' }}" />
                                <text x="12" y="{{ 114 - $z * 20 }}" font-size="11">{{ $z }}</text>
                            @endforeach
                            <polyline fill="none" stroke="#059669" stroke-width="2.5" points="{{ collect($growth)->map(fn ($p) => (45 + $p['days'] / 1826 * 565).','.max(10, min(210, 110 - $p['hfa'] * 20)))->implode(' ') }}" />
                            @foreach ($growth as $p)
                                <circle cx="{{ 45 + $p['days'] / 1826 * 565 }}" cy="{{ max(10, min(210, 110 - $p['hfa'] * 20)) }}" r="3.5" fill="#047857"><title>{{ $p['date'] }}: {{ number_format($p['hfa'], 2) }} SD</title></circle>
                            @endforeach
                            <text x="45" y="226" font-size="11">0 bulan</text>
                            <text x="555" y="226" font-size="11">60 bulan</text>
                        </svg>
                    @endif
                    <h4 class="font-bold text-stone-800">Riwayat pelayanan</h4>
                    <div class="space-y-2">
                        @forelse ($history as $r)
                            <div class="rounded-xl border border-stone-100 p-3 text-sm">
                                <span class="font-semibold">{{ $r->recorded_at->format('d/m/Y') }}</span> · {{ \App\Support\StuntingCatalog::KINDS[$r->kind] }} · <span class="text-emerald-700">{{ \App\Support\StuntingCatalog::STATUSES[$r->status] }}</span>
                                @if ($r->kind === 'MEASUREMENT')
                                    <p class="mt-1 text-stone-500">{{ $r->payload['weight_kg'] }} kg · {{ $r->payload['height_cm'] }} cm</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-stone-500">Belum ada pelayanan.</p>
                        @endforelse
                    </div>
                    @if ($sharedHistory->isNotEmpty())
                        <section class="space-y-3 border-t pt-4">
                            <h4 class="font-bold">Riwayat dari kepesertaan sebelumnya (transfer disetujui)</h4>
                            <p class="text-xs text-stone-500">Baca saja; tidak dihitung sebagai pelayanan desa tujuan.</p>
                            @foreach ($sharedHistory as $r)
                                <div class="rounded-xl border p-3">
                                    <p class="text-sm font-bold">{{ $r->recorded_at->format('d/m/Y') }} · {{ \App\Support\StuntingCatalog::KINDS[$r->kind] }}</p>
                                    @foreach (\App\Support\StuntingCatalog::fields($r->kind) as $key => [$label, $type])
                                        @if (isset($r->payload[$key]))
                                            <p class="mt-1 text-xs">{{ $label }}: {{ is_array($type) ? ($type[$r->payload[$key]] ?? '—') : $r->payload[$key] }}</p>
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </section>
                    @endif
                    @if ($section === 'children' && $detail->subject->resident_id && $user->hasPermission('stunting.input') && $user->hasPermission('kesehatan_penduduk.view'))
                        @php
                            $linkedLegacyIds = \App\Models\StuntingRecord::whereNotNull('legacy_measurement_id')->pluck('legacy_measurement_id');
                            $legacyMeasurements = \App\Models\ResidentHealthMeasurement::where('resident_id', $detail->subject->resident_id)
                                ->where('access_village_id', $detail->village_id)
                                ->whereDoesntHave('replacement')
                                ->whereNotIn('id', $linkedLegacyIds)
                                ->orderByDesc('measured_at')
                                ->get();
                        @endphp
                        <section class="space-y-3 border-t pt-4">
                            <h4 class="font-bold text-stone-800">Tautkan pengukuran umum lama</h4>
                            @if ($legacyMeasurements->isNotEmpty())
                                <p class="text-xs text-stone-500">Tidak memvalidasi otomatis. Konfirmasikan metode dan edema dari bukti pemeriksaan; jika tidak diketahui lakukan pengukuran baru.</p>
                                <x-select wire:model="form.legacy_uid">
                                    <option value="">Pilih pengukuran umum ({{ $legacyMeasurements->count() }} tersedia)</option>
                                    @foreach ($legacyMeasurements as $legacy)
                                        <option value="{{ $legacy->uid }}">{{ $legacy->measured_at->format('d/m/Y') }} · BB {{ $legacy->weight_kg }} kg / TB {{ $legacy->height_cm }} cm</option>
                                    @endforeach
                                </x-select>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <x-select wire:model="form.legacy_method"><option value="">Konfirmasi metode</option><option value="LENGTH">Telentang (panjang badan)</option><option value="HEIGHT">Berdiri (tinggi badan)</option></x-select>
                                    <x-select wire:model="form.legacy_oedema"><option value="">Konfirmasi edema bilateral</option><option value="0">Tidak ada edema</option><option value="1">Ya, ada edema</option></x-select>
                                </div>
                                <x-button wire:click="importLegacy">Tautkan sebagai Draf</x-button>
                            @else
                                <div class="rounded-xl border border-stone-200 bg-stone-50/70 p-3.5 text-xs text-stone-600">
                                    Belum ada riwayat pengukuran BB/TB umum yang belum ditautkan untuk anak ini. Catat pengukuran umum terlebih dahulu di menu
                                    <a href="{{ \App\Support\PortalPages::url('health_measurements') }}" class="font-bold text-emerald-700 hover:underline">Kesehatan → Pengukuran BB/TB</a>,
                                    atau catat langsung pengukuran balita melalui tab <strong>Pelayanan &amp; Pengukuran</strong>.
                                </div>
                            @endif
                        </section>
                    @endif
                    @if (! $detail->ends_at && $user->hasPermission('stunting.register'))
                        <div class="space-y-3 border-t pt-4">
                            <h4 class="font-bold">Tutup kepesertaan</h4>
                            <x-input type="date" wire:model="form.ends_at" />
                            <x-select wire:model="form.closure_reason"><option value="">Pilih alasan</option>@foreach (['AGE_LIMIT' => 'Selesai usia balita', 'MOVED' => 'Pindah', 'DECEASED' => 'Meninggal', 'DELIVERED' => 'Melahirkan', 'PREGNANCY_ENDED' => 'Kehamilan berakhir'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</x-select>
                            <x-button wire:click="closeEnrollment" wire:confirm="Tutup kepesertaan ini? Riwayat tetap tersimpan.">Tutup Kepesertaan</x-button>
                        </div>
                    @endif
                @elseif ($detail instanceof \App\Models\StuntingRecord)
                    <p class="font-bold">{{ $detail->enrollment->subject->name() }} · {{ \App\Support\StuntingCatalog::KINDS[$detail->kind] }}</p>
                    <dl class="grid gap-4 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        @foreach (\App\Support\StuntingCatalog::fields($detail->kind) as $key => [$label, $type])
                            <div>
                                <dt class="text-xs text-stone-500">{{ $label }}</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm">{{ is_array($type) ? ($type[$detail->payload[$key] ?? ''] ?? '—') : ($detail->payload[$key] ?? '—') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if (isset($detail->payload['assessment']))
                        <div class="rounded-xl bg-emerald-50 p-4">
                            <h4 class="font-bold">{{ $detail->status === 'VALIDATED' ? 'Hasil tervalidasi' : 'Hasil sementara — belum sah' }}</h4>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach (['hfa' => 'PB/TB menurut umur', 'wfa' => 'BB menurut umur', 'wfh' => 'BB menurut PB/TB', 'bfa' => 'IMT menurut umur'] as $key => $label)
                                    <p class="text-sm">{{ $label }}: {{ isset($detail->payload['assessment']['z_scores'][$key]) ? number_format($detail->payload['assessment']['z_scores'][$key], 2).' SD' : 'Tidak tersedia' }} · {{ \App\Support\StuntingCatalog::CLASSES[$detail->payload['assessment']['classifications'][$key]] }}</p>
                                @endforeach
                            </div>
                            <p class="mt-3 text-xs">{{ $detail->payload['assessment']['version'] }} · Usia {{ $detail->payload['assessment']['age_days'] }} hari · Koreksi metode {{ $detail->payload['assessment']['adjustment_cm'] }} cm</p>
                        </div>
                    @endif
                    @if ($detail->review_note)
                        <p class="rounded-xl bg-amber-50 p-3 text-sm">Catatan validator: {{ $detail->review_note }}</p>
                    @endif
                    <section class="space-y-3 border-t pt-4">
                        <h4 class="font-bold">Dokumen pendukung privat</h4>
                        @foreach (\App\Models\StuntingAttachment::where('record_id', $detail->id)->get() as $attachment)
                            <a class="block text-sm text-emerald-700 underline" href="{{ route('stunting.evidence', $attachment->uid) }}">Bukti {{ $loop->iteration }} · {{ number_format($attachment->size / 1024, 1) }} KB</a>
                        @endforeach
                        @if ($detail->status === 'DRAFT' && $detail->created_by === $user->id && $user->hasPermission('stunting.input'))
                            <x-input type="file" wire:model="evidenceFile" accept="application/pdf,image/jpeg,image/png" />
                            <p class="text-xs text-stone-500">PDF, JPG, PNG maksimal 5 MB. Disimpan terenkripsi; nama berkas asli tidak dipublikasikan.</p>
                            <x-button wire:click="uploadEvidence" wire:loading.attr="disabled">Simpan Bukti</x-button>
                        @endif
                    </section>
                    @if ($detail->status === 'SUBMITTED' && ! $detail->replacement && $user->hasPermission('stunting.validate') && $detail->created_by !== $user->id)
                        <div class="space-y-3 border-t pt-4">
                            <x-textarea wire:model="reviewNote" placeholder="Catatan validasi / alasan pengembalian" />
                            <div class="flex gap-3">
                                <x-button wire:click="transitionRecord('{{ $detail->uid }}', 'RETURN')">Kembalikan</x-button>
                                <x-button variant="primary" wire:click="transitionRecord('{{ $detail->uid }}', 'VALIDATE')">Validasi</x-button>
                            </div>
                        </div>
                    @endif
                @elseif ($detail instanceof \App\Models\StuntingEducationMaterial)
                    <h4 class="font-bold">{{ $detail->title }}</h4>
                    <p class="whitespace-pre-line text-sm leading-7">{{ $detail->content }}</p>
                    <a href="{{ $detail->source_url }}" target="_blank" rel="noopener noreferrer" class="text-sm text-emerald-700 underline">Sumber rujukan</a>
                @elseif ($detail instanceof \App\Models\StuntingIntervention)
                    <p class="font-bold">{{ \App\Support\StuntingCatalog::SERVICES[$detail->service_code] }}</p>
                    <p class="whitespace-pre-line text-sm">{{ $detail->plan }}</p>
                    <p class="text-sm">Target: {{ $detail->due_at->format('d/m/Y') }} · Penanggung jawab: {{ $detail->responsibleUser->name }}</p>
                    <p class="text-sm">Sumber: {{ $detail->source_reference ?: '—' }}</p>
                @elseif ($detail instanceof \App\Models\StuntingVisit)
                    <p class="font-bold">{{ $detail->enrollment->subject->name() }}</p>
                    <p class="text-sm">{{ $detail->scheduled_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · {{ $detail->responsibleUser->name }}</p>
                    <p class="whitespace-pre-line text-sm">{{ $detail->notes }}</p>
                    @if ($detail->status === 'SCHEDULED' && $user->hasPermission('stunting.schedule'))
                        <label class="block text-sm">Hasil kunjungan tervalidasi
                            <x-select wire:model="form.result_record_id"><option value="">Tanpa hasil — batalkan jadwal</option>@foreach ($detail->enrollment->records()->where('kind', 'VISIT')->where('status', 'VALIDATED')->whereDoesntHave('replacement')->get() as $r)<option value="{{ $r->id }}">{{ $r->recorded_at->format('d/m/Y') }} · {{ $r->uid }}</option>@endforeach</x-select>
                        </label>
                        <x-button wire:click="finishVisit">Simpan Status Jadwal</x-button>
                    @endif
                @elseif ($detail instanceof \App\Models\StuntingHistoryTransfer)
                    <p class="font-bold">{{ $detail->destination->subject->name() }}</p>
                    <p class="text-sm">Sumber: {{ $detail->source->village->name }} · Tujuan: {{ $detail->destination->village->name }}</p>
                    <p class="whitespace-pre-line text-sm">Persetujuan: {{ $detail->consent_reference }}</p>
                    <p class="text-sm">Status: {{ $detail->status }}</p>
                    <x-textarea wire:model="reviewNote" placeholder="Alasan keputusan transfer / pencabutan" />
                    <div class="flex gap-3">
                        @if ($detail->status === 'REQUESTED' && $detail->created_by !== $user->id)
                            <x-button wire:click="decideTransfer('APPROVED')">Setujui Transfer</x-button>
                            <x-button wire:click="decideTransfer('REJECTED')">Tolak</x-button>
                        @elseif ($detail->status === 'APPROVED')
                            <x-button wire:click="decideTransfer('REVOKED')">Cabut Akses Riwayat</x-button>
                        @endif
                    </div>
                @elseif ($detail instanceof \App\Models\UserActivityLog)
                    <p class="font-bold">{{ $detail->action }}</p>
                    <p class="text-sm">{{ $detail->description }}</p>
                    <p class="text-xs text-stone-500">{{ $detail->occurred_at }} · {{ $detail->active_role_code }}</p>
                @elseif ($detail instanceof \App\Models\StuntingStaffAssignment)
                    <p class="font-bold">{{ $detail->user->name }}</p>
                    <p class="text-sm">{{ $detail->role_code }} · {{ $detail->posyandu?->name ?? 'Seluruh desa' }} · {{ $detail->reference }}</p>
                    <p class="text-sm">{{ $detail->starts_at->format('d/m/Y') }} — {{ $detail->ends_at?->format('d/m/Y') ?? 'Tanpa tanggal akhir' }}</p>
                @else
                    <p class="text-sm">{{ $detail->posyandu?->name }} · {{ $detail->service_date?->format('d/m/Y') }}</p>
                @endif
            </div>
            <footer class="shrink-0 border-t border-stone-100 p-4 text-right">
                <x-button wire:click="closeDetail">Tutup</x-button>
            </footer>
        </x-modal>
    @endif
</div>
