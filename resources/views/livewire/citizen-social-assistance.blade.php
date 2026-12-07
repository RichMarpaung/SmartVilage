<div class="space-y-6">
    {{-- Header Banner Ringkasan --}}
    <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 p-6 text-white shadow-xl shadow-emerald-950/15 sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full bg-emerald-300/10 blur-3xl"></div>
        
        <div class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-emerald-100 backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-emerald-300 animate-pulse"></span>
                    Portal Bantuan Sosial Warga
                </span>
                <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Bantuan Sosial Keluarga</h2>
                <p class="mt-2 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">
                    Pantau program jaminan sosial, bantuan pangan, tunai, dan subsidi pemerintah yang dialokasikan untuk Anda dan anggota keluarga dalam Kartu Keluarga.
                </p>
                @if ($resident)
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-semibold text-emerald-100/90">
                        <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/15">NIK: {{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }}</span>
                        @if ($resident->family_card_number)
                            <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/15">KK: {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- 3 Kartu Ringkasan --}}
            <div class="grid w-full gap-3 sm:grid-cols-3 lg:w-auto">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-md">
                    <p class="text-xs font-semibold text-emerald-100/70">Program Diterima</p>
                    <p class="mt-1 text-2xl font-bold text-white tabular-nums">{{ $totalPrograms }} <span class="text-xs font-normal text-emerald-200">Program</span></p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-md">
                    <p class="text-xs font-semibold text-emerald-100/70">Total Disalurkan</p>
                    <p class="mt-1 text-2xl font-bold text-amber-200 tabular-nums">Rp {{ number_format($totalDistributedValue, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-md">
                    <p class="text-xs font-semibold text-emerald-100/70">Penyaluran Terakhir</p>
                    <p class="mt-1 text-sm font-bold text-white truncate" title="{{ $latestDistribution['program'] ?? 'Belum ada' }}">
                        {{ $latestDistribution['program'] ?? 'Belum ada' }}
                    </p>
                    @if ($latestDistribution)
                        <p class="text-[0.7rem] text-emerald-200">{{ $latestDistribution['date']?->format('d/m/Y') }} · Rp {{ number_format($latestDistribution['value'], 0, ',', '.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Kartu Tabel Utama (Sesuai Aturan Data Penduduk) --}}
    <section class="overflow-hidden rounded-[2rem] border border-white/80 bg-white/90 shadow-xl shadow-emerald-950/5">
        {{-- Ringkasan Filter Bar --}}
        <x-filter.bar>
            <x-filter.summary :total="$total" :from="$from" :to="$to" />
        </x-filter.bar>

        {{-- Toolbar Filter Sejajar --}}
        <div class="border-b border-stone-100 bg-white/50 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama program, penerima, atau NIK..." label="Cari bantuan sosial" loading-target="search" />
                </div>
                <div class="w-full sm:w-64">
                    <x-filter.select wire:model.live="statusFilter" label="Filter status bantuan">
                        <option value="">Semua Status</option>
                        <option value="APPROVED">Disetujui</option>
                        <option value="PARTIALLY_DISTRIBUTED">Disalurkan Sebagian</option>
                        <option value="DISTRIBUTED">Selesai Disalurkan</option>
                        <option value="VERIFIED">Terverifikasi</option>
                        <option value="SUBMITTED">Sedang Diverifikasi</option>
                        <option value="REJECTED">Tidak Lolos</option>
                    </x-filter.select>
                </div>
                @if ($search !== '' || $statusFilter !== '')
                    <div class="shrink-0">
                        <x-button variant="ghost" size="sm" wire:click="resetFilters">
                            <x-icon name="close" class="h-4 w-4" /> Reset Filter
                        </x-button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Tabel Data Bantuan Sosial --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-stone-600">
                <thead class="border-b border-stone-100 bg-stone-50/75 text-xs font-bold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 w-12 text-center">No</th>
                        <th scope="col" class="px-5 py-3.5">Program & Kategori</th>
                        <th scope="col" class="px-5 py-3.5">Penerima Manfaat</th>
                        <th scope="col" class="px-5 py-3.5">Sumber & Bentuk</th>
                        <th scope="col" class="px-5 py-3.5">Nilai Disetujui / Disalurkan</th>
                        <th scope="col" class="px-5 py-3.5">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($applications as $app)
                        @php
                            $program = $app->program;
                            $statusClasses = match ($app->status) {
                                'APPROVED', 'DISTRIBUTED' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                                'PARTIALLY_DISTRIBUTED' => 'bg-sky-50 text-sky-700 ring-sky-100',
                                'VERIFIED', 'SUBMITTED' => 'bg-amber-50 text-amber-700 ring-amber-100',
                                'REJECTED' => 'bg-rose-50 text-rose-700 ring-rose-100',
                                default => 'bg-stone-50 text-stone-600 ring-stone-100',
                            };
                            $statusLabel = $catalog['applicationStatuses'][$app->status] ?? str($app->status)->headline();
                            $distributedVal = (float) $app->activeDistributions->sum('value');
                        @endphp
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-center text-sm font-semibold tabular-nums text-stone-400">
                                {{ $from + $loop->index }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm font-bold text-stone-900">{{ $program?->name ?? 'Program Bantuan' }}</p>
                                <p class="text-xs text-stone-500">
                                    @if ($program?->code)
                                        <span class="font-semibold text-stone-600">{{ $program->code }}</span> ·
                                    @endif
                                    {{ $catalog['categories'][$program?->category] ?? ($program?->category ?? '-') }}
                                    @if ($program?->period_label)
                                        · <span class="font-medium text-emerald-700">{{ $program->period_label }}</span>
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($app->recipient_type === 'FAMILY')
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex rounded-full bg-teal-50 px-2 py-0.5 text-[0.65rem] font-bold text-teal-700 ring-1 ring-teal-100">KK</span>
                                        <p class="text-sm font-bold text-stone-800">{{ $app->familyCard?->head?->full_name ?? ($app->resident?->full_name ?? 'Keluarga') }}</p>
                                    </div>
                                    <p class="text-xs text-stone-400">No. KK: {{ \App\Support\SensitiveData::maskIdentifier($app->familyCard?->number) }}</p>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-[0.65rem] font-bold text-blue-700 ring-1 ring-blue-100">Individu</span>
                                        <p class="text-sm font-bold text-stone-800">{{ $app->resident?->full_name ?? 'Penerima' }}</p>
                                    </div>
                                    <p class="text-xs text-stone-400">NIK: {{ \App\Support\SensitiveData::maskIdentifier($app->resident?->nik) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-600">
                                <p class="font-semibold text-stone-800">{{ $catalog['sourceLevels'][$program?->source_level] ?? ($program?->source_level ?? '-') }}</p>
                                <p class="text-stone-400">{{ $catalog['benefitTypes'][$program?->benefit_type] ?? 'Uang' }} {{ $program?->distribution_unit ? '('.$program->distribution_unit.')' : '' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm font-bold tabular-nums text-stone-900">
                                    Rp {{ number_format($app->approved_value ?: ($app->requested_value ?: 0), 0, ',', '.') }}
                                </p>
                                <p class="text-xs text-stone-500 tabular-nums">
                                    Disalurkan: <span class="font-semibold text-emerald-700">Rp {{ number_format($distributedVal, 0, ',', '.') }}</span>
                                    ({{ $app->activeDistributions->count() }}x)
                                </p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $statusClasses }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <x-button variant="soft" size="sm" wire:click="openDetail('{{ $app->uid }}')">
                                    <x-icon name="info" class="h-3.5 w-3.5" /> Rincian
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="mx-auto max-w-sm">
                                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                        <x-icon name="gift" class="h-6 w-6" />
                                    </span>
                                    <h3 class="mt-4 text-base font-bold text-stone-900">Belum Ada Data Bantuan Sosial</h3>
                                    <p class="mt-1 text-xs leading-5 text-stone-500">
                                        Anda atau anggota keluarga belum terdaftar dalam program bantuan sosial aktif, atau permohonan masih dalam tahap pendataan oleh pemerintah desa.
                                    </p>
                                    <div class="mt-4">
                                        <x-button variant="secondary" size="sm" :href="route('dashboard', ['page' => 'citizen_help'])">
                                            <x-icon name="help" class="h-3.5 w-3.5" /> Panduan Bantuan
                                        </x-button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Paginasi Eksplisit Sesuai Aturan --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">
                Halaman <span class="tabular-nums font-bold text-stone-800">{{ $tablePage ?? $page }}</span> dari <span class="tabular-nums font-bold text-stone-800">{{ $lastPage }}</span>
            </p>
            <div class="flex gap-2">
                <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page <= 1">
                    <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya
                </x-button>
                <x-button variant="secondary" size="sm" wire:click="nextPage({{ $lastPage }})" :disabled="$page >= $lastPage">
                    Berikutnya <x-icon name="arrow-right" class="h-4 w-4" />
                </x-button>
            </div>
        </div>
    </section>

    {{-- Detail Modal --}}
    @if ($detailModalOpen && $detailApplication)
        @php
            $program = $detailApplication->program;
            $appStatusClasses = match ($detailApplication->status) {
                'APPROVED', 'DISTRIBUTED' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                'PARTIALLY_DISTRIBUTED' => 'bg-sky-50 text-sky-700 ring-sky-100',
                'VERIFIED', 'SUBMITTED' => 'bg-amber-50 text-amber-700 ring-amber-100',
                'REJECTED' => 'bg-rose-50 text-rose-700 ring-rose-100',
                default => 'bg-stone-50 text-stone-600 ring-stone-100',
            };
            $appStatusLabel = $catalog['applicationStatuses'][$detailApplication->status] ?? str($detailApplication->status)->headline();
            $totalDist = (float) $detailApplication->activeDistributions->sum('value');
            $appApproved = (float) ($detailApplication->approved_value ?: $detailApplication->requested_value ?: 0);
        @endphp
        <x-modal maxWidth="max-w-3xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 bg-white p-5">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $appStatusClasses }}">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ $appStatusLabel }}
                    </span>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $program?->name ?? 'Detail Bantuan Sosial' }}</h3>
                    <p class="text-xs text-stone-500">Kode: {{ $program?->code ?? '-' }} · Periode: {{ $program?->period_label ?? '-' }}</p>
                </div>
                <button type="button" wire:click="closeDetail" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100 hover:text-stone-800" aria-label="Tutup">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div class="max-h-[72vh] overflow-y-auto p-5 sm:p-6 space-y-6">
                {{-- Info Program & Sumber Anggaran --}}
                <div class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Informasi Program</h4>
                    <div class="grid gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <span class="text-xs text-stone-400">Kategori Bantuan</span>
                            <p class="font-bold text-stone-800">{{ $catalog['categories'][$program?->category] ?? ($program?->category ?? '-') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Sumber Anggaran</span>
                            <p class="font-bold text-stone-800">{{ $catalog['sourceLevels'][$program?->source_level] ?? ($program?->source_level ?? '-') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Bentuk Manfaat</span>
                            <p class="font-bold text-stone-800">{{ $catalog['benefitTypes'][$program?->benefit_type] ?? 'Uang' }} {{ $program?->distribution_unit ? '('.$program->distribution_unit.')' : '' }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Wilayah Penyelenggara</span>
                            <p class="font-bold text-stone-800">Desa {{ $program?->village?->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Info Penerima --}}
                <div class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Data Penerima Terdaftar</h4>
                    <div class="grid gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <span class="text-xs text-stone-400">Nama Penerima</span>
                            <p class="font-bold text-stone-800">{{ $detailApplication->resident?->full_name ?? ($detailApplication->familyCard?->head?->full_name ?? 'Keluarga') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">NIK Penerima</span>
                            <p class="font-bold text-stone-800 font-mono">{{ $detailApplication->resident?->nik ?? ($detailApplication->familyCard?->head?->nik ?? '-') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Nomor Kartu Keluarga (KK)</span>
                            <p class="font-bold text-stone-800 font-mono">{{ $detailApplication->familyCard?->number ?? ($detailApplication->resident?->family_card_number ?? '-') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Tipe Kepesertaan</span>
                            <p class="font-bold text-stone-800">{{ $detailApplication->recipient_type === 'FAMILY' ? 'Keluarga (Satu KK)' : 'Perorangan (Individu)' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Status Penetapan & Nilai Bantuan --}}
                <div class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Penetapan Bantuan</h4>
                    <div class="grid gap-3 sm:grid-cols-3 text-sm">
                        <div>
                            <span class="text-xs text-stone-400">Nilai Disetujui</span>
                            <p class="text-base font-bold text-stone-900 tabular-nums">Rp {{ number_format($appApproved, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Total Diterima</span>
                            <p class="text-base font-bold text-emerald-700 tabular-nums">Rp {{ number_format($totalDist, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-stone-400">Sisa Alokasi</span>
                            <p class="text-base font-bold text-amber-700 tabular-nums">Rp {{ number_format(max(0, $appApproved - $totalDist), 0, ',', '.') }}</p>
                        </div>
                        @if ($detailApplication->decision_reference)
                            <div class="sm:col-span-2">
                                <span class="text-xs text-stone-400">Nomor SK / Keputusan</span>
                                <p class="font-medium text-stone-800">{{ $detailApplication->decision_reference }}</p>
                            </div>
                        @endif
                        @if ($detailApplication->decision_date)
                            <div>
                                <span class="text-xs text-stone-400">Tanggal SK</span>
                                <p class="font-medium text-stone-800">{{ $detailApplication->decision_date->format('d/m/Y') }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Riwayat Penyaluran --}}
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Riwayat Penyaluran (Distribusi)</h4>
                    @if ($detailApplication->activeDistributions->count() > 0)
                        <div class="overflow-hidden rounded-2xl border border-stone-100">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-stone-100 bg-stone-50/80 font-bold uppercase text-stone-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Tahap</th>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-4 py-2.5">Nilai</th>
                                        <th class="px-4 py-2.5">Metode</th>
                                        <th class="px-4 py-2.5">Bukti / No. Kuitansi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($detailApplication->activeDistributions as $dist)
                                        <tr class="hover:bg-stone-50/50">
                                            <td class="px-4 py-3 font-bold text-stone-800">Tahap {{ $dist->sequence_number }}</td>
                                            <td class="px-4 py-3 text-stone-600">{{ $dist->distributed_at?->format('d/m/Y') ?? '-' }}</td>
                                            <td class="px-4 py-3 font-bold tabular-nums text-emerald-700">Rp {{ number_format((float) $dist->value, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-stone-600">{{ $catalog['distributionMethods'][$dist->method] ?? $dist->method }}</td>
                                            <td class="px-4 py-3 font-mono text-stone-500">{{ $dist->receipt_number ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="rounded-2xl border border-dashed border-stone-200 p-6 text-center text-xs text-stone-400">
                            Belum ada riwayat penyaluran yang dicatat oleh petugas untuk program ini.
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex justify-end border-t border-stone-100 bg-stone-50/50 px-5 py-4">
                <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
            </div>
        </x-modal>
    @endif
</div>
