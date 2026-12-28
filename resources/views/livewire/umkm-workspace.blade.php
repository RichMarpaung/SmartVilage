@php
    $verificationLabels = [
        'DRAFT' => ['Draf', 'bg-stone-100 text-stone-700 ring-stone-200'],
        'SUBMITTED' => ['Diajukan', 'bg-sky-50 text-sky-700 ring-sky-200'],
        'VERIFIED' => ['Terverifikasi', 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
        'APPROVED' => ['Disetujui', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'REVISION_REQUIRED' => ['Perlu Revisi', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'REJECTED' => ['Ditolak', 'bg-rose-50 text-rose-700 ring-rose-200'],
    ];
    $legalityStatusLabels = [
        'RECORDED' => ['Tercatat Manual', 'bg-stone-100 text-stone-700 ring-stone-200'],
        'VERIFIED' => ['Terverifikasi', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'EXPIRED' => ['Kedaluwarsa', 'bg-rose-50 text-rose-700 ring-rose-200'],
        'REVOKED' => ['Dicabut', 'bg-rose-100 text-rose-800 ring-rose-300'],
    ];
    $legalityTypeLabels = [
        'NIB' => 'NIB (OSS)',
        'BUSINESS_LICENSE' => 'Izin Usaha',
        'HALAL' => 'Sertifikat Halal',
        'PIRT' => 'PIRT',
        'BPOM' => 'BPOM',
        'TRADEMARK' => 'Merek / HKI',
        'NPWP' => 'NPWP',
        'OTHER' => 'Lainnya',
    ];
    $scaleLabels = ['MICRO' => 'Usaha Mikro', 'SMALL' => 'Usaha Kecil', 'MEDIUM' => 'Usaha Menengah'];
    $businessTypeLabels = ['GOODS' => 'Barang', 'SERVICE' => 'Jasa', 'MIXED' => 'Barang & Jasa'];
    $operationalLabels = ['ACTIVE' => 'Aktif', 'INACTIVE' => 'Tidak Aktif', 'CLOSED' => 'Tutup'];
    $trainingStatusStyles = [
        'PLANNED' => 'bg-stone-100 text-stone-700 ring-stone-200',
        'OPEN' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'ONGOING' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'COMPLETED' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'CANCELLED' => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $storefrontUrl = $village ? route('umkm.storefront', ['desa' => $village->uid]) : route('umkm.storefront');
@endphp

<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak bisa diproses" />

    @if(auth()->user()?->scope_type !== 'village' && session('smart_village_role') !== 'village')
        <section class="mb-6 overflow-visible rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
            <x-searchable-select label="Desa yang Dipantau" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" option-icon="map" placeholder="Cari nama desa..." />
        </section>
    @endif

    @if(!$villageId)
        <section class="rounded-[1.7rem] border border-dashed border-emerald-200 bg-emerald-50/60 p-12 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-white text-emerald-600"><x-icon name="map" class="h-7 w-7" /></span>
            <h2 class="mt-4 text-xl font-bold text-stone-900">Pilih desa terlebih dahulu</h2>
            <p class="mt-2 text-sm text-stone-500">Data UMKM dibatasi berdasarkan cakupan wilayah akun.</p>
        </section>
    @elseif($section === 'umkm_dashboard')
        {{-- Banner Sektor UMKM Desa --}}
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-amber-950 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-amber-200 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-amber-400 shadow-[0_0_8px_2px] shadow-amber-400/60"></span>
                        Ekonomi Kerakyatan &amp; Etalase Digital Desa
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Pusat Data UMKM &amp; Wirausaha Desa</h2>
                    <p class="mt-1 max-w-2xl text-xs text-emerald-100/80 sm:text-sm">Kelola direktori usaha, legalitas NIB/Halal/PIRT, foto produk untuk Etalase Desa, omzet bulanan, titik peta WebGIS, serta pembinaan kewirausahaan.</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2.5">
                        <a href="{{ $storefrontUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-emerald-950 shadow-md transition hover:bg-amber-300">
                            <x-icon name="spark" class="h-4 w-4" /> Buka Etalase Publik UMKM &rarr;
                        </a>
                        <a href="{{ \App\Support\PortalPages::url('umkm_trainings') }}" wire:navigate.hover class="inline-flex items-center gap-1.5 rounded-2xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white backdrop-blur transition hover:bg-white/20">
                            <x-icon name="users" class="h-4 w-4" /> Jadwal Pembinaan ({{ $stats['upcomingTrainings'] }})
                        </a>
                        <a href="{{ \App\Support\PortalPages::url('mapping') }}" wire:navigate.hover class="inline-flex items-center gap-1.5 rounded-2xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white backdrop-blur transition hover:bg-white/20">
                            <x-icon name="map" class="h-4 w-4" /> Sebaran WebGIS ({{ $stats['mappedBusinesses'] }})
                        </a>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-emerald-200">Usaha Aktif</p>
                        <p class="text-xl font-bold tabular-nums">{{ number_format($stats['businesses'], 0, ',', '.') }} Unit</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-amber-200">Omzet Periode Terakhir</p>
                        <p class="text-xl font-bold tabular-nums text-amber-300">Rp {{ number_format($stats['turnover'], 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 6 Kartu Metrik UMKM --}}
        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Pelaku UMKM (Owner)</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="users" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($stats['owners'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">warga</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">Penduduk desa pemilik usaha terverifikasi</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Unit Usaha Terverifikasi</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"><x-icon name="building" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($stats['businesses'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">usaha</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">{{ number_format($stats['mappedBusinesses'], 0, ',', '.') }} usaha sudah bertitik koordinat WebGIS</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Katalog Produk / Jasa</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="folder" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-sky-800">{{ number_format($stats['products'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">produk</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">Produk aktif tampil di Etalase UMKM Desa</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Omzet &amp; Estimasi Laba</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"><x-icon name="chart" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-amber-700">Rp {{ number_format($stats['turnover'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-emerald-700">Estimasi laba bersih: Rp {{ number_format($stats['netProfit'], 0, ',', '.') }}</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Tenaga Kerja Terserap</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-lime-50 text-lime-700 ring-1 ring-lime-100"><x-icon name="user" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($stats['employees'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">orang</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">Karyawan &amp; pekerja lokal terserap</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Pembinaan &amp; Naik Kelas</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-rose-100"><x-icon name="spark" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tabular-nums text-emerald-700">{{ number_format($stats['upcomingTrainings'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">pelatihan</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">{{ number_format($stats['upgrades'], 0, ',', '.') }} usaha naik skala (Mikro &rarr; Kecil &rarr; Menengah)</p>
            </article>
        </section>

        {{-- Peringatan Legalitas Kedaluwarsa / Akan Habis --}}
        @if(!empty($stats['expiringLegalities']))
            <section class="mt-6 rounded-[1.7rem] border border-amber-200 bg-amber-50/80 p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-100 text-amber-700"><x-icon name="alert" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="text-sm font-bold text-amber-950">Peringatan Masa Berlaku Legalitas Usaha</h3>
                            <p class="text-xs text-amber-800/80">Izin/sertifikat berikut sudah kedaluwarsa atau berakhir dalam 30 hari ke depan.</p>
                        </div>
                    </div>
                    <a href="{{ \App\Support\PortalPages::url('umkm_legalities') }}" wire:navigate.hover class="rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-amber-800 ring-1 ring-amber-200 hover:bg-amber-100">Periksa Legalitas &rarr;</a>
                </div>
                <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($stats['expiringLegalities'] as $legAlert)
                        <div class="flex items-center justify-between rounded-xl border border-amber-200/70 bg-white px-3.5 py-2.5 text-xs">
                            <div>
                                <p class="font-bold text-stone-900">{{ $legAlert['business'] }}</p>
                                <p class="text-stone-500">{{ $legalityTypeLabels[$legAlert['type']] ?? $legAlert['type'] }}</p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $legAlert['is_expired'] ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $legAlert['is_expired'] ? 'Habis ' : 's.d. ' }}{{ $legAlert['expires_on'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Sebaran Skala & Sektor --}}
        <section class="mt-6 grid gap-6 lg:grid-cols-2">
            <article class="rounded-[1.75rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <div>
                        <h3 class="font-bold text-stone-900">Sebaran Berdasarkan Skala Usaha</h3>
                        <p class="text-xs text-stone-500">Komposisi skala kapasitas usaha desa</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">Kapasitas</span>
                </div>
                @php $totalScale = max(1, array_sum($stats['byScale'])); @endphp
                <div class="mt-4 space-y-3.5">
                    @forelse($stats['byScale'] as $scale => $total)
                        @php
                            $scaleName = $scaleLabels[$scale] ?? $scale;
                            $scalePct = round(($total / $totalScale) * 100, 1);
                            $color = ['MICRO' => 'bg-emerald-500', 'SMALL' => 'bg-sky-500', 'MEDIUM' => 'bg-amber-500'][$scale] ?? 'bg-stone-500';
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-stone-700">{{ $scaleName }}</span>
                                <span class="tabular-nums text-stone-900">{{ $total }} usaha <span class="font-normal text-stone-400">({{ $scalePct }}%)</span></span>
                            </div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full {{ $color }}" style="width: {{ $scalePct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-stone-400">Belum ada data usaha yang disetujui.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-[1.75rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <div>
                        <h3 class="font-bold text-stone-900">Sektor Usaha Terbanyak</h3>
                        <p class="text-xs text-stone-500">Bidang usaha yang paling diminati warga desa</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-100">Sektor</span>
                </div>
                <div class="mt-4 divide-y divide-stone-100">
                    @forelse($stats['byCategory'] as $catName => $total)
                        <div class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                            <span class="text-sm font-semibold text-stone-700">{{ $catName }}</span>
                            <span class="rounded-xl bg-stone-100 px-3 py-1 text-xs font-extrabold tabular-nums text-stone-800">{{ $total }} usaha</span>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-stone-400">Belum ada data kategori usaha terdaftar.</p>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="mt-6 rounded-[1.7rem] border border-sky-100 bg-sky-50/70 p-5 text-sm text-sky-900">
            <strong>Mode integrasi mandiri (Standalone).</strong> Nomor OSS/NIB, Halal, PIRT, BPOM, merek, dan NPWP dicatat &amp; diverifikasi petugas berdasarkan berkas resmi. Usaha berstatus <strong>Disetujui &amp; Aktif</strong> otomatis tampil pada <strong>Etalase Publik UMKM Desa</strong> dan <strong>WebGIS Desa</strong> (jika koordinat diisi).
        </section>
    @elseif($section === 'umkm_reports')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="p-5 sm:p-6">
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Laporan Resmi</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">Rekapitulasi &amp; Laporan UMKM</h2>
                <p class="mt-1 text-sm text-stone-500">Rekap usaha terdaftar, kelengkapan legalitas, katalog produk/jasa, omzet, dan pembinaan UMKM berdasarkan tahun.</p>
            </div>
            <div class="grid gap-px border-t border-stone-100 bg-stone-100 sm:grid-cols-2 lg:grid-cols-5">
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Usaha Aktif</p><p class="mt-1 text-2xl font-extrabold text-stone-900">{{ number_format($stats['businesses'] ?? 0, 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Legalitas Terverifikasi</p><p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ number_format($stats['legalities'] ?? 0, 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Produk / Jasa</p><p class="mt-1 text-2xl font-extrabold text-stone-900">{{ number_format($stats['products'] ?? 0, 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Omzet Tercatat</p><p class="mt-1 text-2xl font-extrabold text-emerald-700">Rp {{ number_format($stats['turnover'] ?? 0, 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Pelatihan</p><p class="mt-1 text-2xl font-extrabold text-amber-600">{{ number_format($stats['trainings'] ?? 0, 0, ',', '.') }}</p></div>
            </div>
            <div class="border-t border-stone-100 p-5 sm:p-6" x-data="{ year: {{ now()->year }} }">
                <label class="block max-w-xs">
                    <span class="mb-2 block text-sm font-bold text-stone-700">Tahun laporan</span>
                    <x-input type="number" min="2000" max="2100" x-model="year" />
                </label>
                <div class="mt-4 flex flex-wrap gap-3">
                    <x-button href="{{ route('umkm.report.print', ['village_id'=>$villageId, 'year'=>now()->year]) }}" x-bind:href="'{{ route('umkm.report.print') }}?village_id={{ $villageId }}&year='+year" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak PDF</x-button>
                    <x-button variant="secondary" href="{{ route('umkm.report.download', ['village_id'=>$villageId, 'year'=>now()->year]) }}" x-bind:href="'{{ route('umkm.report.download') }}?village_id={{ $villageId }}&year='+year"><x-icon name="arrow-right" class="h-4 w-4" /> Unduh CSV</x-button>
                </div>
            </div>
        </section>
    @else
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700">UMKM</span>
                    <h2 class="mt-2 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2>
                    <p class="mt-1 text-sm text-stone-500">
                        @if($section === 'umkm_audit')
                            Riwayat perubahan data UMKM sesuai cakupan wilayah.
                        @elseif($section === 'umkm_trainings')
                            Kelola jadwal pelatihan kewirausahaan, daftar peserta pelaku UMKM, kehadiran, dan sertifikat pembinaan.
                        @elseif($section === 'umkm_products')
                            Kelola katalog produk &amp; jasa lengkap dengan foto, harga, dan ketersediaan stok untuk Etalase Desa.
                        @else
                            Kelola data terstruktur dan terverifikasi tanpa menduplikasi data penduduk.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($section === 'umkm_products')
                        <a href="{{ $storefrontUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                            <x-icon name="spark" class="h-4 w-4" /> Lihat Etalase Publik
                        </a>
                    @endif
                    @if(($section === 'umkm_trainings' ? $canManageTrainings : $canManage) && $section !== 'umkm_audit')
                        <x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Data</x-button>
                    @endif
                </div>
            </div>
            @if(in_array($section, ['umkm_businesses', 'umkm_legalities', 'umkm_products'], true))
                <nav class="flex gap-1 overflow-x-auto border-t border-stone-100 px-5 pt-3 sm:px-6" aria-label="Tab Data Usaha UMKM">
                    @foreach(['umkm_businesses' => 'Data Usaha', 'umkm_legalities' => 'Legalitas Usaha', 'umkm_products' => 'Produk & Jasa'] as $tabKey => $tabLabel)
                        <button type="button" wire:click="switchSection('{{ $tabKey }}')"
                                class="shrink-0 rounded-t-xl px-4 py-2.5 text-sm font-bold transition {{ $section === $tabKey ? 'bg-emerald-600 text-white' : 'text-stone-500 hover:bg-stone-50 hover:text-stone-800' }}">
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </nav>
            @endif

            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
            <x-filter.bar>
                <x-filter.search wire:model.live.debounce.500ms="search" placeholder="Cari kode, nama usaha, pemilik, produk, atau pelatihan..." label="Cari data UMKM" loading-target="search" wrapper-class="w-full sm:flex-1" />
                @if(in_array($section, ['umkm_businesses', 'umkm_legalities', 'umkm_trainings']))
                    <x-filter.select wire:model.live="statusFilter" label="Filter status">
                        <option value="">Semua status</option>
                        @if($section === 'umkm_businesses')
                            @foreach($verificationLabels as $value => [$label])<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        @elseif($section === 'umkm_legalities')
                            @foreach($legalityStatusLabels as $value => [$label])<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        @else
                            @foreach(\App\Models\UmkmTraining::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        @endif
                    </x-filter.select>
                @endif
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100 transition-opacity" wire:loading.class="pointer-events-none opacity-40" wire:target="search,statusFilter,nextPage,previousPage">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-stone-50/70 text-left">
                            <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-400">#</th>
                            @foreach(match($section){
                                'umkm_businesses' => ['Usaha & Kanal', 'Pemilik', 'Sektor / Skala', 'Wilayah & Peta', 'Status'],
                                'umkm_legalities' => ['Usaha', 'Jenis & Nomor', 'Masa Berlaku', 'Verifikasi'],
                                'umkm_products' => ['Produk & Foto', 'Usaha', 'Kategori', 'Harga & Stok'],
                                'umkm_metrics' => ['Periode', 'Usaha', 'Omzet & Laba', 'Penjualan', 'Tenaga Kerja'],
                                'umkm_trainings' => ['Pelatihan & Kategori', 'Jadwal & Lokasi', 'Pemateri', 'Peserta', 'Status'],
                                default => ['Waktu', 'Aktivitas', 'Pelaksana', 'Keterangan']
                            } as $heading)
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">{{ $heading }}</th>
                            @endforeach
                            @if($section !== 'umkm_audit')<th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($table['rows'] as $row)
                            <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>

                                @if($section === 'umkm_businesses')
                                    @php [$vLabel, $vBadge] = $verificationLabels[$row->verification_status] ?? [$row->verification_status, 'bg-stone-100 text-stone-700 ring-stone-200']; @endphp
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <strong class="text-sm text-stone-900">{{ $row->name }}</strong>
                                            @if($row->is_published_in_storefront && $row->verification_status === 'APPROVED' && $row->operational_status === 'ACTIVE')
                                                <span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200">Etalase</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-stone-400">{{ $row->code }} · {{ $businessTypeLabels[$row->business_type] ?? $businessTypeLabels['GOODS'] }} · {{ $row->verified_legalities_count ?? 0 }} legalitas · {{ $row->products_count ?? 0 }} produk</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">
                                        {{ $row->owner->full_name }}
                                        <p class="text-xs text-stone-400">NIK ••••{{ substr($row->owner->nik, -4) }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">
                                        {{ $row->category->name }}
                                        <p class="text-xs text-stone-400">{{ $scaleLabels[$row->scale] ?? $row->scale }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">
                                        {{ $row->hamlet?->name ?? 'Alamat desa' }}
                                        @if($row->latitude && $row->longitude)
                                            <p class="text-[11px] font-semibold text-emerald-700">✓ Bertitik WebGIS</p>
                                        @else
                                            <p class="text-[11px] text-stone-400">Belum dititik peta</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $vBadge }}">{{ $vLabel }}</span>
                                    </td>

                                @elseif($section === 'umkm_legalities')
                                    @php
                                        [$lLabel, $lBadge] = $legalityStatusLabels[$row->status] ?? [$row->status, 'bg-stone-100 text-stone-700 ring-stone-200'];
                                        $isExpired = $row->expires_on && $row->expires_on->isPast();
                                        $isExpiringSoon = ! $isExpired && $row->expires_on && $row->expires_on->lte(\App\Support\LocalTime::now()->addDays(30));
                                    @endphp
                                    <td class="px-5 py-3.5 text-sm font-bold text-stone-800">{{ $row->business->name }}</td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">
                                        <strong>{{ $legalityTypeLabels[$row->type] ?? $row->type }}</strong>
                                        <p class="text-xs text-stone-400">{{ $row->document_number ? \App\Support\SensitiveData::maskIdentifier($row->document_number) : 'Tanpa nomor' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">
                                        {{ $row->issued_on?->format('d/m/Y') ?? '—' }}
                                        <p class="text-xs {{ $isExpired ? 'font-bold text-rose-600' : ($isExpiringSoon ? 'font-bold text-amber-700' : 'text-stone-400') }}">
                                            s.d. {{ $row->expires_on?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                                            @if($isExpired) · Kedaluwarsa @elseif($isExpiringSoon) · Segera habis @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 {{ $lBadge }}">{{ $lLabel }}</span>
                                        <p class="mt-0.5 text-xs text-stone-400">Manual{{ $row->archive ? ' · Ada arsip' : '' }}</p>
                                    </td>

                                @elseif($section === 'umkm_products')
                                    @php
                                        $stockStatus = $row->stock_status ?: 'AVAILABLE';
                                        $stockLabel = \App\Models\UmkmProduct::STOCK_STATUSES[$stockStatus] ?? $stockStatus;
                                        $stockClass = $stockStatus === 'AVAILABLE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : ($stockStatus === 'PREORDER' ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-rose-50 text-rose-700 ring-rose-200');
                                    @endphp
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if($row->photo_path)
                                                <img src="{{ route('umkm.media.show', ['type' => 'product', 'uid' => $row->uid]) }}" alt="{{ $row->name }}" class="h-11 w-11 shrink-0 rounded-xl border border-stone-200 object-cover">
                                            @else
                                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="folder" class="h-5 w-5" /></span>
                                            @endif
                                            <div>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <strong class="text-sm text-stone-900">{{ $row->name }}</strong>
                                                    @if($row->is_featured)
                                                        <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Unggulan</span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-stone-400">{{ $row->code }} · {{ $row->type === 'GOODS' ? 'Barang' : 'Jasa' }} · {{ $row->unit }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">{{ $row->business->name }}</td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">{{ $row->category->name }}</td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-sm font-bold tabular-nums text-stone-900">Rp {{ number_format($row->price, 0, ',', '.') }}</p>
                                        <span class="mt-0.5 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $stockClass }}">{{ $stockLabel }}</span>
                                    </td>

                                @elseif($section === 'umkm_metrics')
                                    @php $profit = (float) $row->turnover - (float) $row->expenses; @endphp
                                    <td class="px-5 py-3.5 text-sm font-bold text-stone-700">{{ $row->period_month->translatedFormat('F Y') }}</td>
                                    <td class="px-5 py-3.5 text-sm font-bold text-stone-800">{{ $row->business->name }}</td>
                                    <td class="px-5 py-3.5 text-sm tabular-nums text-stone-800">
                                        <strong>Rp {{ number_format($row->turnover, 0, ',', '.') }}</strong>
                                        <p class="text-xs {{ $profit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">Laba est. Rp {{ number_format($profit, 0, ',', '.') }} · Biaya Rp {{ number_format($row->expenses, 0, ',', '.') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm tabular-nums text-stone-700">
                                        Online Rp {{ number_format($row->online_sales, 0, ',', '.') }}
                                        <p class="text-xs text-stone-400">Offline Rp {{ number_format($row->offline_sales, 0, ',', '.') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm font-bold tabular-nums text-stone-800">{{ $row->employee_count }} orang</td>

                                @elseif($section === 'umkm_trainings')
                                    <td class="px-5 py-3.5">
                                        <strong class="text-sm text-stone-900">{{ $row->title }}</strong>
                                        <p class="mt-0.5 text-xs text-emerald-700">{{ \App\Models\UmkmTraining::CATEGORIES[$row->category] ?? $row->category }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <p class="font-bold text-stone-800">{{ $row->training_date?->format('d/m/Y') }} ({{ $row->start_time }}–{{ $row->end_time }})</p>
                                        <p class="mt-0.5 text-stone-500">{{ $row->location }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-stone-700">
                                        <p class="font-semibold">{{ $row->instructor_name ?: 'Tim Pendamping Desa' }}</p>
                                        <p class="text-stone-400">{{ $row->organizer ?: 'Pemerintah Desa' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <button type="button" wire:click="openTrainingRoster('{{ $row->uid }}')" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-bold text-emerald-800 hover:bg-emerald-100">
                                            <x-icon name="users" class="h-3.5 w-3.5" />
                                            <span>{{ $row->participants_count ?? 0 }}{{ $row->quota ? ' / '.$row->quota : '' }} UMKM</span>
                                        </button>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $trainingStatusStyles[$row->status] ?? 'bg-stone-100 text-stone-700 ring-stone-200' }}">
                                            {{ \App\Models\UmkmTraining::STATUSES[$row->status] ?? $row->status }}
                                        </span>
                                    </td>

                                @else
                                    <td class="px-5 py-3.5 text-sm text-stone-700">{{ $row->occurred_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3.5 text-sm font-bold text-stone-800">{{ str($row->action)->replace('_', ' ')->title() }}</td>
                                    <td class="px-5 py-3.5 text-sm text-stone-700">{{ $row->actor?->name ?? 'Sistem' }}</td>
                                    <td class="px-5 py-3.5 text-sm text-stone-500">{{ $row->description }}</td>
                                @endif

                                @if($section !== 'umkm_audit')
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">Detail</x-button>
                                            @if($section === 'umkm_trainings')
                                                <x-button size="sm" variant="secondary" wire:click="openTrainingRoster('{{ $row->uid }}')">Peserta</x-button>
                                                @if($canManageTrainings)<x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Ubah</x-button>@endif
                                            @elseif($canManage)
                                                <x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Ubah</x-button>
                                            @endif
                                            @if($section === 'umkm_businesses')
                                                @if($canSubmit && in_array($row->verification_status, ['DRAFT', 'REVISION_REQUIRED', 'REJECTED']))<x-button size="sm" wire:click="openWorkflow('{{ $row->uid }}','SUBMITTED')">Ajukan</x-button>@endif
                                                @if($canVerify && $row->verification_status === 'SUBMITTED')<x-button size="sm" variant="warning" wire:click="openWorkflow('{{ $row->uid }}','VERIFIED')">Verifikasi</x-button><x-button size="sm" variant="danger" wire:click="openWorkflow('{{ $row->uid }}','REVISION_REQUIRED')">Revisi</x-button>@endif
                                                @if($canApprove && $row->verification_status === 'VERIFIED')<x-button size="sm" wire:click="openWorkflow('{{ $row->uid }}','APPROVED')">Setujui</x-button><x-button size="sm" variant="danger" wire:click="openWorkflow('{{ $row->uid }}','REJECTED')">Tolak</x-button>@endif
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100">
                                <td colspan="8" class="px-5 py-16">
                                    <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                        <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon :name="$search ? 'search' : 'building'" class="h-7 w-7" /></span>
                                        <p class="mt-4 font-bold text-stone-800">{{ $search ? 'Tidak ada hasil' : 'Belum ada data' }}</p>
                                        <p class="mt-1 text-sm text-stone-500">{{ $search ? 'Coba kata kunci atau filter lain.' : 'Tambahkan data pertama untuk desa ini.' }}</p>
                                        @if(($section === 'umkm_trainings' ? $canManageTrainings : $canManage) && !$search && $section !== 'umkm_audit')
                                            <x-button wire:click="openCreate" class="mt-5">Tambah Data</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4">
                <p class="text-sm font-medium text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p>
                <div class="flex gap-2">
                    <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button>
                    <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button>
                </div>
            </div>
        </section>
    @endif

    {{-- MODAL TAMBAH / UBAH DATA --}}
    @if($formOpen)
        <x-modal max-width="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex shrink-0 items-start justify-between border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">{{ $editingUid ? 'Ubah' : 'Tambah' }} Data</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ ['business'=>'Profil Usaha UMKM','legality'=>'Legalitas Usaha','product'=>'Produk & Jasa','metric'=>'Perkembangan Bulanan','training'=>'Jadwal Pembinaan & Pelatihan'][$formType] }}</h3>
                </div>
                <button type="button" wire:click="closeForm" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if($formType === 'business')
                            <div class="sm:col-span-2"><x-searchable-select label="Pemilik dari Data Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['owner_resident_id'] ?? null" option-icon="user" /></div>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Usaha *</span><x-input wire:model="form.code" placeholder="Contoh: UMK-TBD-01" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Usaha *</span><x-input wire:model="form.name" placeholder="Contoh: Dapur Cakalang Tobadak" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Tagline / Deskripsi Singkat Etalase</span><x-input wire:model="form.tagline" placeholder="Contoh: Olahan abon ikan & keripik khas Mamuju Tengah tanpa pengawet" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Sektor Usaha *</span><x-select wire:model="form.business_category_id"><option value="">Pilih sektor</option>@foreach($businessCategories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Usaha *</span><x-select wire:model="form.business_type"><option value="GOODS">Barang</option><option value="SERVICE">Jasa</option><option value="MIXED">Barang dan Jasa</option></x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tahun Berdiri</span><x-input type="number" wire:model="form.established_year" placeholder="2023" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Skala Usaha *</span><x-select wire:model="form.scale"><option value="MICRO">Usaha Mikro</option><option value="SMALL">Usaha Kecil</option><option value="MEDIUM">Usaha Menengah</option></x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Efektif Skala *</span><x-input type="date" wire:model="form.scale_effective_on" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Dasar Klasifikasi Manual *</span><x-input wire:model="form.scale_basis" placeholder="Dokumen/pernyataan dan periode data" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Dusun Lokasi Usaha</span><x-select wire:model.live="form.hamlet_id"><option value="">Pilih dusun</option>@foreach($hamlets as $hamlet)<option value="{{ $hamlet->id }}">{{ $hamlet->name }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">RT/RW Lokasi Usaha</span><x-select wire:model="form.neighborhood_unit_id"><option value="">Pilih RT/RW</option>@foreach($neighborhoodUnits as $unit)<option value="{{ $unit->id }}">RT {{ $unit->rt }} / RW {{ $unit->rw }}</option>@endforeach</x-select></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Usaha *</span><x-textarea wire:model="form.address" rows="2" /></label>

                            {{-- Koordinat Peta WebGIS --}}
                            <div class="sm:col-span-2 space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Titik Koordinat Lokasi Usaha (WebGIS Desa)</p>
                                    <p class="mt-0.5 text-xs text-stone-500">Klik peta atau isi koordinat agar usaha tampil di layer UMKM pada WebGIS Desa &amp; tombol arah peta di Etalase.</p>
                                </div>
                                @if($mapPickerOptions)
                                    <div wire:key="umkm-coord-picker-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from($mapPickerOptions) }}, latitude: $wire.entangle('form.latitude'), longitude: $wire.entangle('form.longitude') })" class="overflow-hidden rounded-2xl border border-stone-200">
                                        <div x-ref="map" wire:ignore class="h-60 w-full bg-stone-100"></div>
                                    </div>
                                @endif
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label><span class="mb-1 block text-xs font-bold text-stone-700">Latitude</span><x-input type="number" step="0.0000001" min="-90" max="90" wire:model="form.latitude" placeholder="-2.1476500" /></label>
                                    <label><span class="mb-1 block text-xs font-bold text-stone-700">Longitude</span><x-input type="number" step="0.0000001" min="-180" max="180" wire:model="form.longitude" placeholder="119.3398500" /></label>
                                </div>
                            </div>

                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jam Operasional</span><x-input wire:model="form.operating_hours" placeholder="Senin–Sabtu 08.00–17.00" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Operasional *</span><x-select wire:model="form.operational_status"><option value="ACTIVE">Aktif</option><option value="INACTIVE">Tidak Aktif</option><option value="CLOSED">Tutup</option></x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Telepon Usaha</span><x-input wire:model="form.phone" placeholder="08..." /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor WhatsApp Pemesanan</span><x-input wire:model="form.whatsapp_number" placeholder="0812xxxxxxxx (untuk tombol Pesan WA di Etalase)" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Akun Instagram (Opsional)</span><x-input wire:model="form.instagram_handle" placeholder="dapurcakalang.tobadak" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tautan Marketplace (Opsional)</span><x-input type="url" wire:model="form.marketplace_url" placeholder="https://shopee.co.id/..." /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Email Usaha</span><x-input type="email" wire:model="form.email" /></label>
                            <label class="flex cursor-pointer items-center gap-3 self-end rounded-2xl border border-emerald-200 bg-emerald-50/50 p-3.5">
                                <input type="checkbox" wire:model="form.is_published_in_storefront" class="h-4 w-4 rounded border-emerald-300 text-emerald-600">
                                <span class="text-xs font-bold text-emerald-900">Tampilkan pada Etalase Publik UMKM (setelah disetujui desa)</span>
                            </label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea wire:model="form.notes" rows="2" /></label>

                        @elseif($formType === 'training')
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Judul Pelatihan / Pembinaan *</span><x-input wire:model="form.title" placeholder="Contoh: Pelatihan Kemasan Produk & Pemasaran WhatsApp Business UMKM Desa" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori Pembinaan *</span><x-select wire:model="form.category">@foreach(\App\Models\UmkmTraining::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Status *</span><x-select wire:model="form.status">@foreach(\App\Models\UmkmTraining::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Penyelenggara</span><x-input wire:model="form.organizer" placeholder="Pemerintah Desa / Dinas Koperasi & UMKM" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Narasumber / Pemateri</span><x-input wire:model="form.instructor_name" placeholder="Nama narasumber atau pendamping" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Pelaksanaan *</span><x-input type="date" wire:model="form.training_date" /></label>
                            <div class="grid grid-cols-2 gap-3">
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Mulai *</span><x-input type="time" wire:model="form.start_time" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Selesai *</span><x-input type="time" wire:model="form.end_time" /></label>
                            </div>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Lokasi Pelaksanaan *</span><x-input wire:model="form.location" placeholder="Balai Desa / Aula Kantor Desa" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kuota Peserta (UMKM)</span><x-input type="number" min="1" wire:model="form.quota" placeholder="30" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Materi &amp; Deskripsi Pelatihan</span><x-textarea wire:model="form.description" rows="3" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan / Persyaratan Peserta</span><x-textarea wire:model="form.notes" rows="2" placeholder="Contoh: Membawa contoh produk dan HP Android" /></label>

                        @else
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Usaha *</span><x-select wire:model="form.umkm_business_id"><option value="">Pilih usaha</option>@foreach($businessOptions as $business)<option value="{{ $business->id }}">{{ $business->name }} · {{ $business->owner->full_name }}</option>@endforeach</x-select></label>

                            @if($formType === 'legality')
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Legalitas *</span><x-select wire:model="form.type">@foreach($legalityTypeLabels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Dokumen</span><x-input wire:model="form.document_number" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Terbit</span><x-input type="date" wire:model="form.issued_on" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Berlaku Sampai</span><x-input type="date" wire:model="form.expires_on" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Status *</span><x-select wire:model="form.status"><option value="RECORDED">Tercatat Manual</option>@if($canVerify)<option value="VERIFIED">Terverifikasi Manual</option>@endif<option value="EXPIRED">Kedaluwarsa</option><option value="REVOKED">Dicabut</option></x-select></label>
                                <div class="sm:col-span-2"><x-searchable-select label="Dokumen pada Arsip Digital (opsional)" search-model="archiveSearch" select-action="selectArchive" :options="$archiveOptions" :search-value="$archiveSearch" :selected-value="$form['digital_archive_id'] ?? null" option-icon="folder" /></div>
                                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Verifikasi Manual</span><x-textarea wire:model="form.notes" rows="2" /></label>

                            @elseif($formType === 'product')
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Produk *</span><x-input wire:model="form.code" placeholder="PRD-001" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Produk / Jasa *</span><x-input wire:model="form.name" placeholder="Contoh: Abon Ikan Cakalang 150gr" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori *</span><x-select wire:model="form.product_category_id"><option value="">Pilih kategori</option>@foreach($productCategories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis *</span><x-select wire:model="form.type"><option value="GOODS">Barang</option><option value="SERVICE">Jasa</option></x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Satuan *</span><x-select wire:model="form.unit">@foreach(['unit'=>'Unit','pcs'=>'Pcs','pack'=>'Kemasan','kg'=>'Kilogram','gram'=>'Gram','liter'=>'Liter','portion'=>'Porsi','service'=>'Layanan'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Harga (Rp) *</span><x-input type="number" min="0" wire:model="form.price" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Ketersediaan Stok</span><x-select wire:model="form.stock_status">@foreach(\App\Models\UmkmProduct::STOCK_STATUSES as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                <label class="block">
                                    <span class="mb-2 block text-sm font-bold text-stone-700">Foto Produk (JPG/PNG/WebP, maks 2 MB)</span>
                                    <input type="file" wire:model="productPhoto" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-2xl border border-stone-200 bg-white p-2 text-xs file:mr-3 file:rounded-xl file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:font-bold file:text-emerald-700 hover:file:bg-emerald-100">
                                </label>
                                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi Produk</span><x-textarea wire:model="form.description" rows="2" placeholder="Bahan baku, berat bersih, keunggulan produk..." /></label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-stone-200 p-3.5"><input type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded text-emerald-600"><span class="text-sm font-bold text-stone-700">Produk aktif (tampil di etalase)</span></label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50/60 p-3.5"><input type="checkbox" wire:model="form.is_featured" class="h-4 w-4 rounded text-amber-600"><span class="text-sm font-bold text-amber-900">Tandai sebagai Produk Unggulan Desa</span></label>

                            @else
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Bulan *</span><x-input type="month" wire:model="form.period_month" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Jumlah Tenaga Kerja *</span><x-input type="number" min="0" wire:model="form.employee_count" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Omzet (Rp) *</span><x-input type="number" min="0" wire:model="form.turnover" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Pengeluaran / Biaya (Rp) *</span><x-input type="number" min="0" wire:model="form.expenses" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Penjualan Online (Rp) *</span><x-input type="number" min="0" wire:model="form.online_sales" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Penjualan Offline (Rp) *</span><x-input type="number" min="0" wire:model="form.offline_sales" /></label>
                                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Perkembangan</span><x-textarea wire:model="form.notes" rows="2" /></label>
                            @endif
                        @endif
                        <div class="sm:col-span-2">
                            @foreach($errors->all() as $message)
                                <p class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- MODAL DETAIL TERSTRUKTUR (BAHASA INDONESIA) --}}
    @if($detail)
        <x-modal max-width="max-w-3xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex shrink-0 items-start justify-between border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Detail {{ $sectionTitle }}</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title ?? $detail->name ?? ($detail->business?->name ?? $sectionTitle) }}</h3>
                </div>
                <button type="button" wire:click="closeDetail" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 text-sm">
                @if($detail instanceof \App\Models\UmkmBusiness)
                    @php [$vLabel, $vBadge] = $verificationLabels[$detail->verification_status] ?? [$detail->verification_status, 'bg-stone-100 text-stone-700 ring-stone-200']; @endphp
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $vBadge }}">{{ $vLabel }}</span>
                        <span class="inline-flex rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-700">{{ $scaleLabels[$detail->scale] ?? $detail->scale }}</span>
                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">{{ $operationalLabels[$detail->operational_status] ?? $detail->operational_status }}</span>
                        @if($detail->is_published_in_storefront)
                            <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800 ring-1 ring-amber-200">Tampil di Etalase Desa</span>
                        @endif
                    </div>

                    @if($detail->tagline)
                        <p class="rounded-2xl bg-emerald-50/60 px-4 py-3 text-sm italic text-emerald-950">"{{ $detail->tagline }}"</p>
                    @endif

                    <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Kode &amp; Sektor</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->code }} · {{ $detail->category?->name }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Pemilik Usaha</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->owner?->full_name }} (NIK ••••{{ substr((string) $detail->owner?->nik, -4) }})</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Jenis &amp; Tahun Berdiri</span><p class="mt-0.5 font-semibold text-stone-800">{{ $businessTypeLabels[$detail->business_type] ?? $detail->business_type }} · {{ $detail->established_year ?: '—' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Jam Operasional</span><p class="mt-0.5 font-semibold text-stone-800">{{ $detail->operating_hours ?: '—' }}</p></div>
                        <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Alamat &amp; Lokasi</span><p class="mt-0.5 text-stone-800">{{ $detail->address }}{{ $detail->hamlet ? ' · '.$detail->hamlet->name : '' }}{{ $detail->neighborhoodUnit ? ' · RT '.$detail->neighborhoodUnit->rt.'/RW '.$detail->neighborhoodUnit->rw : '' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Kontak &amp; WhatsApp</span><p class="mt-0.5 text-stone-800">{{ $detail->whatsapp_number ?: ($detail->phone ?: '—') }}{{ $detail->instagram_handle ? ' · @'.$detail->instagram_handle : '' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Koordinat WebGIS</span><p class="mt-0.5 tabular-nums text-stone-800">{{ ($detail->latitude && $detail->longitude) ? "{$detail->latitude}, {$detail->longitude}" : 'Belum dititik pada peta' }}</p></div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-stone-200/80 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Legalitas ({{ $detail->legalities->count() }})</h4>
                                @if($canManage)
                                    <button type="button" wire:click="openCreate('legality', {{ $detail->id }})" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">+ Tambah</button>
                                @endif
                            </div>
                            <ul class="mt-2 space-y-1.5 text-xs">
                                @forelse($detail->legalities as $leg)
                                    <li class="flex items-center justify-between gap-2 rounded-xl bg-stone-50 px-3 py-2">
                                        <div>
                                            <span class="font-bold text-stone-800">{{ $legalityTypeLabels[$leg->type] ?? $leg->type }}</span>
                                            <span class="block text-[11px] text-stone-500">{{ $leg->document_number ?: '—' }} · {{ $legalityStatusLabels[$leg->status][0] ?? $leg->status }}</span>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            @if($canVerify && $leg->status === 'UNVERIFIED')
                                                <button type="button" wire:click="verifyLegality('{{ $leg->uid }}')" class="rounded-lg bg-amber-50 px-2 py-1 text-[11px] font-bold text-amber-800 hover:bg-amber-100">Verifikasi</button>
                                            @endif
                                            @if($canManage)
                                                <button type="button" wire:click="openEdit('{{ $leg->uid }}', 'legality')" class="rounded-lg bg-white px-2 py-1 text-[11px] font-semibold text-stone-600 ring-1 ring-stone-200 hover:bg-stone-100">Ubah</button>
                                            @endif
                                        </div>
                                    </li>
                                @empty
                                    <li class="text-stone-400">Belum ada legalitas tercatat.</li>
                                @endforelse
                            </ul>
                        </div>
                        <div class="rounded-2xl border border-stone-200/80 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Produk &amp; Jasa ({{ $detail->products->count() }})</h4>
                                @if($canManage)
                                    <button type="button" wire:click="openCreate('product', {{ $detail->id }})" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">+ Tambah</button>
                                @endif
                            </div>
                            <ul class="mt-2 space-y-1.5 text-xs">
                                @forelse($detail->products as $prod)
                                    <li class="flex items-center justify-between gap-2 rounded-xl bg-stone-50 px-3 py-2">
                                        <div>
                                            <span class="font-bold text-stone-800">{{ $prod->name }}</span>
                                            <span class="block tabular-nums text-[11px] font-semibold text-emerald-700">Rp {{ number_format($prod->price, 0, ',', '.') }} / {{ $prod->unit }}</span>
                                        </div>
                                        @if($canManage)
                                            <button type="button" wire:click="openEdit('{{ $prod->uid }}', 'product')" class="shrink-0 rounded-lg bg-white px-2 py-1 text-[11px] font-semibold text-stone-600 ring-1 ring-stone-200 hover:bg-stone-100">Ubah</button>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-stone-400">Belum ada produk terdaftar.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    @if($detail->events->isNotEmpty())
                        <div class="rounded-2xl border border-stone-200/80 p-4">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Riwayat Verifikasi &amp; Persetujuan</h4>
                            <div class="mt-2 space-y-1.5 text-xs">
                                @foreach($detail->events->sortByDesc('occurred_at') as $ev)
                                    <div class="flex items-center justify-between rounded-xl bg-stone-50 px-3 py-2">
                                        <span><strong class="text-stone-800">{{ $verificationLabels[$ev->to_status][0] ?? $ev->to_status }}</strong> · {{ $ev->actor?->name ?? 'Sistem' }}{{ $ev->notes ? ' — '.$ev->notes : '' }}</span>
                                        <span class="text-stone-400">{{ $ev->occurred_at?->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                @elseif($detail instanceof \App\Models\UmkmProduct)
                    @if($detail->photo_path)
                        <img src="{{ route('umkm.media.show', ['type' => 'product', 'uid' => $detail->uid]) }}" alt="{{ $detail->name }}" class="max-h-60 w-full rounded-2xl border border-stone-200 object-cover">
                    @endif
                    <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Kode Produk</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->code }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Usaha Pemilik</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->business?->name }} ({{ $detail->business?->owner?->full_name }})</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Kategori &amp; Jenis</span><p class="mt-0.5 text-stone-800">{{ $detail->category?->name }} · {{ $detail->type === 'GOODS' ? 'Barang' : 'Jasa' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Harga &amp; Satuan</span><p class="mt-0.5 font-bold text-emerald-700">Rp {{ number_format($detail->price, 0, ',', '.') }} / {{ $detail->unit }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Ketersediaan Stok</span><p class="mt-0.5 font-semibold text-stone-800">{{ \App\Models\UmkmProduct::STOCK_STATUSES[$detail->stock_status ?: 'AVAILABLE'] ?? 'Tersedia' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Status Etalase</span><p class="mt-0.5 font-semibold text-stone-800">{{ $detail->is_active ? 'Aktif' : 'Nonaktif' }}{{ $detail->is_featured ? ' · Produk Unggulan' : '' }}</p></div>
                        <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Deskripsi</span><p class="mt-0.5 text-stone-700">{{ $detail->description ?: '—' }}</p></div>
                    </div>

                @elseif($detail instanceof \App\Models\UmkmLegality)
                    <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Nama Usaha</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->business?->name }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Jenis Legalitas</span><p class="mt-0.5 font-bold text-stone-900">{{ $legalityTypeLabels[$detail->type] ?? $detail->type }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Nomor Dokumen (Tersamar)</span><p class="mt-0.5 font-mono text-stone-800">{{ $detail->document_number ? \App\Support\SensitiveData::maskIdentifier($detail->document_number) : '—' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Status Verifikasi</span><p class="mt-0.5 font-bold text-emerald-700">{{ $legalityStatusLabels[$detail->status][0] ?? $detail->status }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Tanggal Terbit</span><p class="mt-0.5 text-stone-800">{{ $detail->issued_on?->format('d/m/Y') ?? '—' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Berlaku Sampai</span><p class="mt-0.5 text-stone-800">{{ $detail->expires_on?->format('d/m/Y') ?? 'Tidak dibatasi' }}</p></div>
                        <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Catatan Verifikasi</span><p class="mt-0.5 text-stone-700">{{ $detail->notes ?: '—' }}</p></div>
                    </div>

                @elseif($detail instanceof \App\Models\UmkmMonthlyMetric)
                    <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Nama Usaha</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->business?->name }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Periode Bulan</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->period_month->translatedFormat('F Y') }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Omzet Bulanan</span><p class="mt-0.5 font-bold text-emerald-700">Rp {{ number_format($detail->turnover, 0, ',', '.') }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Pengeluaran &amp; Estimasi Laba</span><p class="mt-0.5 font-semibold text-stone-800">Biaya Rp {{ number_format($detail->expenses, 0, ',', '.') }} · Laba Rp {{ number_format((float) $detail->turnover - (float) $detail->expenses, 0, ',', '.') }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Penjualan Online / Offline</span><p class="mt-0.5 text-stone-800">Online Rp {{ number_format($detail->online_sales, 0, ',', '.') }} · Offline Rp {{ number_format($detail->offline_sales, 0, ',', '.') }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Tenaga Kerja</span><p class="mt-0.5 font-bold text-stone-900">{{ $detail->employee_count }} orang</p></div>
                        <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Catatan</span><p class="mt-0.5 text-stone-700">{{ $detail->notes ?: '—' }}</p></div>
                    </div>

                @elseif($detail instanceof \App\Models\UmkmTraining)
                    <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Kategori</span><p class="mt-0.5 font-bold text-emerald-700">{{ \App\Models\UmkmTraining::CATEGORIES[$detail->category] ?? $detail->category }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Status</span><p class="mt-0.5 font-bold text-stone-900">{{ \App\Models\UmkmTraining::STATUSES[$detail->status] ?? $detail->status }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Tanggal &amp; Jam</span><p class="mt-0.5 font-semibold text-stone-800">{{ $detail->training_date?->format('d/m/Y') }} · {{ $detail->start_time }}–{{ $detail->end_time }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Lokasi</span><p class="mt-0.5 font-semibold text-stone-800">{{ $detail->location }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Penyelenggara</span><p class="mt-0.5 text-stone-800">{{ $detail->organizer ?: '—' }}</p></div>
                        <div><span class="block text-xs font-bold uppercase text-stone-400">Narasumber</span><p class="mt-0.5 text-stone-800">{{ $detail->instructor_name ?: '—' }}</p></div>
                        <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Materi &amp; Deskripsi</span><p class="mt-0.5 text-stone-700">{{ $detail->description ?: '—' }}</p></div>
                    </div>
                @endif
            </div>
            <div class="flex shrink-0 justify-end border-t border-stone-100 bg-white p-4">
                <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
            </div>
        </x-modal>
    @endif

    {{-- MODAL PESERTA & SERTIFIKAT PELATIHAN UMKM --}}
    @if($rosterTraining)
        <x-modal max-width="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex shrink-0 items-start justify-between border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Peserta &amp; Sertifikat Pelatihan</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $rosterTraining->title }}</h3>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $rosterTraining->training_date?->format('d/m/Y') }} ({{ $rosterTraining->start_time }}–{{ $rosterTraining->end_time }}) · {{ $rosterTraining->location }}</p>
                </div>
                <button type="button" wire:click="closeTrainingRoster" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                @if($canManage)
                    <form wire:submit="addTrainingParticipant" class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Daftarkan Pelaku UMKM ke Pelatihan</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-[1.3fr_1fr_auto]">
                            <x-select wire:model="rosterBusinessId">
                                <option value="">Pilih usaha UMKM...</option>
                                @foreach($businessOptions as $biz)
                                    <option value="{{ $biz->id }}">{{ $biz->name }} · {{ $biz->owner?->full_name }}</option>
                                @endforeach
                            </x-select>
                            <x-input wire:model="rosterParticipantName" placeholder="Nama perwakilan hadir (opsional)" />
                            <x-button type="submit">+ Daftarkan</x-button>
                        </div>
                        @error('rosterBusinessId')<p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
                    </form>
                @endif

                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="min-w-full text-left text-xs">
                        <thead>
                            <tr class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                                <th class="px-4 py-2.5">Usaha &amp; Peserta</th>
                                <th class="px-4 py-2.5">Status Kehadiran</th>
                                <th class="px-4 py-2.5">No. Sertifikat</th>
                                @if($canManage)<th class="px-4 py-2.5 text-right">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rosterTraining->participants as $part)
                                <tr class="border-t border-stone-100 odd:bg-stone-50/30">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-stone-900">{{ $part->business?->name ?? '-' }}</p>
                                        <p class="text-stone-500">{{ $part->participant_name ?: $part->business?->owner?->full_name }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold ring-1 {{ $part->attendance_status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : ($part->attendance_status === 'ATTENDED' ? 'bg-sky-50 text-sky-700 ring-sky-200' : ($part->attendance_status === 'ABSENT' ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-amber-50 text-amber-800 ring-amber-200')) }}">
                                            {{ \App\Models\UmkmTrainingParticipant::ATTENDANCE_STATUSES[$part->attendance_status] ?? $part->attendance_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-stone-700">{{ $part->certificate_number ?: '—' }}</td>
                                    @if($canManage)
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex flex-wrap justify-end gap-1">
                                                @if($canManageTrainings)
                                                    <button type="button" wire:click="updateParticipantStatus('{{ $part->uid }}','ATTENDED')" class="cursor-pointer rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 font-bold text-sky-700 hover:bg-sky-100">Hadir</button>
                                                    <button type="button" wire:click="updateParticipantStatus('{{ $part->uid }}','COMPLETED')" class="cursor-pointer rounded-lg bg-emerald-600 px-2 py-1 font-bold text-white hover:bg-emerald-700">Lulus &amp; Sertifikat</button>
                                                @endif
                                                <button type="button" wire:click="removeTrainingParticipant('{{ $part->uid }}')" class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-stone-400">Belum ada pelaku UMKM terdaftar pada pelatihan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex shrink-0 justify-end border-t border-stone-100 bg-white p-4">
                <x-button variant="secondary" wire:click="closeTrainingRoster">Tutup</x-button>
            </div>
        </x-modal>
    @endif

    {{-- MODAL WORKFLOW VERIFIKASI USAHA --}}
    @if($workflowOpen)
        <x-modal max-width="max-w-lg">
            <div class="border-b border-stone-100 p-5">
                <h3 class="text-xl font-bold text-stone-900">Perbarui Status Usaha</h3>
                <p class="mt-1 text-sm text-stone-500">Tujuan: {{ $verificationLabels[$workflowTarget][0] ?? str($workflowTarget)->replace('_', ' ')->title() }}</p>
            </div>
            <form wire:submit="applyWorkflow" class="p-5">
                <label>
                    <span class="mb-2 block text-sm font-bold text-stone-700">Catatan / Alasan</span>
                    <x-textarea wire:model="workflowNotes" rows="4" placeholder="Wajib diisi untuk revisi atau penolakan" />
                </label>
                @error('workflowNotes')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror
                <div class="mt-5 flex justify-end gap-3">
                    <x-button variant="secondary" wire:click="closeWorkflow">Batal</x-button>
                    <x-button type="submit">Simpan Status</x-button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
