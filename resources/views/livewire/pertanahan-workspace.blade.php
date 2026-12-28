<div class="space-y-6">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    Pertanahan Desa
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">
                    Register Persil &amp; Peta GIS Pertanahan
                </h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">
                    Pusat pengelolaan bidang tanah milik pemerintah desa maupun warga: register persil, peta indikatif GIS, tanah kas desa, pemeriksaan administratif, dan alur layanan.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="switchTab('gis')" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'gis' ? 'border-amber-300 bg-amber-50 text-amber-800' : 'border-stone-200 bg-white text-stone-700 hover:border-emerald-200 hover:bg-emerald-50/60' }}">
                    <x-icon name="map" class="h-4 w-4" />
                    Lihat Peta GIS Pemerintah
                </button>
                <button type="button" wire:click="switchTab('workflow')" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'workflow' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-stone-200 bg-white text-stone-700 hover:border-emerald-200 hover:bg-emerald-50/60' }}">
                    <x-icon name="file" class="h-4 w-4" />
                    Alur Pendataan
                </button>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-4">
            <div class="rounded-2xl bg-stone-50 p-4">
                <p class="text-xs font-semibold text-stone-500">Total Persil Terdaftar</p>
                <p class="mt-1 text-2xl font-bold text-stone-900">{{ number_format($stats['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-amber-50/70 p-4 ring-1 ring-amber-100">
                <p class="text-xs font-semibold text-amber-800">Milik Pemerintah / Kas Desa</p>
                <p class="mt-1 text-2xl font-bold text-amber-900">{{ number_format($stats['government'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-50/70 p-4 ring-1 ring-emerald-100">
                <p class="text-xs font-semibold text-emerald-800">Milik Warga / Lainnya</p>
                <p class="mt-1 text-2xl font-bold text-emerald-900">{{ number_format($stats['citizen'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-sky-50/70 p-4 ring-1 ring-sky-100">
                <p class="text-xs font-semibold text-sky-800">Bidang Pemerintah di Peta GIS</p>
                <p class="mt-1 text-2xl font-bold text-sky-900">{{ number_format($stats['mapped_government'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
            @if ($canViewParcels)
                <button type="button" wire:click="switchTab('register')" class="cursor-pointer rounded-2xl px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'register' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}">
                    Register Persil
                </button>
                <button type="button" wire:click="switchTab('gis')" class="cursor-pointer rounded-2xl px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'gis' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}">
                    Peta GIS Pertanahan
                </button>
            @endif
            @if ($canViewCashLand)
                <button type="button" wire:click="switchTab('cash_land')" class="cursor-pointer rounded-2xl px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'cash_land' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}">
                    Tanah Kas Desa (Pemerintah)
                </button>
            @endif
            <button type="button" wire:click="switchTab('workflow')" class="cursor-pointer rounded-2xl px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'workflow' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}">
                Alur Pendataan &amp; Layanan
            </button>
        </div>
    </section>

    @if ($activeTab === 'register' && $canViewParcels)
        <livewire:village-lands :key="'pertanahan-register-persil'" />
    @elseif ($activeTab === 'gis' && $canViewParcels)
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <h3 class="text-lg font-bold text-stone-900">Peta Indikatif Pertanahan (GIS)</h3>
                    <p class="mt-1 text-sm text-stone-500">
                        Menampilkan bidang tanah yang sudah memiliki titik/poligon GIS. Bidang milik pemerintah desa ditandai warna oranye/emas.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'GOVERNMENT' => 'Milik Pemerintah / Kas Desa',
                        'ALL' => 'Semua Bidang',
                        'CITIZEN' => 'Milik Warga / Lainnya',
                        'DISPUTED' => 'Keberatan / Sengketa',
                    ] as $scopeKey => $scopeText)
                        <button type="button" wire:click="setMapScope('{{ $scopeKey }}')" class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $mapScope === $scopeKey ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/80' }}">
                            {{ $scopeText }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/70 px-5 py-3 text-xs font-medium text-stone-600 sm:px-6">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-amber-500 ring-1 ring-amber-600"></span>
                        Milik Pemerintah / Tanah Kas Desa
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-emerald-500 ring-1 ring-emerald-600"></span>
                        Milik Warga / Badan Hukum
                    </span>
                    <span class="text-stone-400">• Peta bersifat indikatif internal desa.</span>
                </div>
                <div class="flex w-full items-center gap-2 sm:w-auto sm:min-w-[20rem]">
                    <x-input wire:model.live.debounce.300ms="mapSearch" placeholder="Cari nama pemilik, NIK, atau nomor persil..." class="!h-9 !text-xs" />
                    @if(trim($mapSearch) !== '')
                        <x-button size="sm" variant="secondary" wire:click="resetMapSearch">Reset</x-button>
                    @endif
                </div>
            </div>

            @if ($mapOptions)
                <div wire:key="pertanahan-gis-map-{{ $mapScope }}-{{ $mapRefreshKey }}"
                     x-data="leafletAreaMap({{ Illuminate\Support\Js::from($mapOptions) }})"
                     class="relative">
                    <div x-ref="map" wire:ignore class="h-[28rem] w-full bg-stone-100"></div>
                </div>
            @endif

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-[60rem] w-full text-left">
                    <thead>
                        <tr class="bg-stone-50/70">
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Persil &amp; Pemilik</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Kepemilikan</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Luas</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Pemeriksaan Administrasi</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Kondisi Batas</th>
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Peta GIS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mapParcels as $parcel)
                            @php
                                $isGov = in_array($parcel->owner_type, ['VILLAGE_GOVERNMENT', 'STATE'], true) || $parcel->cashLand !== null;
                                $hasGeom = $parcel->geometries->isNotEmpty();
                                $hasOpenDispute = $parcel->disputes->where('status', 'OPEN')->isNotEmpty() || in_array($parcel->issue_status, ['NEEDS_REVIEW', 'DISPUTED'], true);
                            @endphp
                            <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-stone-800">{{ $parcel->parcel_number ?: 'Persil #'.$parcel->id }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $parcel->owner_name }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-badge :tone="$isGov ? 'amber' : 'emerald'">
                                        {{ $isGov ? 'Milik Pemerintah' : $parcel->ownerTypeLabel() }}
                                    </x-badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm font-semibold text-stone-800">
                                    {{ number_format((float) $parcel->total_area_sqm, 2, ',', '.') }} m²
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-badge :tone="$parcel->status === 'VERIFIED' ? 'emerald' : ($parcel->status === 'SUBMITTED' ? 'sky' : 'amber')">
                                        {{ $parcel->status === 'VERIFIED' ? 'Arsip Sudah Diperiksa' : ($parcel->status === 'SUBMITTED' ? 'Menunggu Pemeriksaan' : 'Draf / Revisi') }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-badge :tone="$hasOpenDispute ? 'rose' : 'emerald'">
                                        {{ $hasOpenDispute ? 'Perlu Klarifikasi Batas' : 'Tidak Ada Keberatan' }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-badge :tone="$hasGeom ? 'emerald' : 'stone'">
                                        {{ $hasGeom ? 'Sudah Dipetakan' : 'Belum Dipetakan' }}
                                    </x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-stone-500">
                                    Belum ada bidang tanah yang sesuai dengan filter ini. Tambahkan bidang di tab <strong>Register Persil</strong> atau <strong>Tanah Kas Desa</strong> lalu catat poligon GIS-nya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @elseif ($activeTab === 'cash_land' && $canViewCashLand)
        <livewire:village-cash-lands :key="'pertanahan-tanah-kas'" />
    @elseif ($activeTab === 'workflow')
        <section class="space-y-6 rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
            <div>
                <h3 class="text-lg font-bold text-stone-900">Alur Utama Pendataan Persil</h3>
                <p class="mt-1 text-sm text-stone-500">Alur kerja terpadu dari pendataan awal lapangan hingga penerbitan buku desa dan layanan surat.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['1. Cari / Buat Persil', 'Cari bidang di Register Persil. Jika belum tercatat, buat ID persil internal dan catat lokasi awal (termasuk tanah milik pemerintah desa atau warga).'],
                        ['2. Lapangan, Pihak & Peta', 'Catat pemegang hak/penggarap, dokumen pendukung, hasil survei lapangan, serta gambar titik atau poligon pada Peta Indikatif GIS.'],
                        ['3. Pemeriksaan & Klarifikasi', 'Verifikator memeriksa arsip vs hasil lapangan. Jika ada perbedaan luas/batas, catat masalah/keberatan dan tugaskan tindak lanjut.'],
                        ['4. Simpan & Perbarui Buku', 'Simpan hasil pemeriksaan, perbarui Kartu Persil, dan otomatis sinkronkan ke Buku Tanah di Desa, Buku Tanah Kas Desa, dan Aset KIB-A.'],
                    ] as [$stepTitle, $stepDesc])
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                            <p class="text-sm font-bold text-emerald-900">{{ $stepTitle }}</p>
                            <p class="mt-1.5 text-xs leading-5 text-stone-600">{{ $stepDesc }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-stone-100 pt-5">
                <h3 class="text-lg font-bold text-stone-900">3 Status Terpisah pada Kartu Persil</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-stone-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-700">1. Pemeriksaan Administrasi</p>
                        <p class="mt-1 text-sm font-semibold text-stone-800">Draf / Menunggu / Arsip Sudah Diperiksa</p>
                        <p class="mt-1 text-xs text-stone-500">Menunjukkan siapa yang memeriksa, kapan, dan dokumen apa yang diperiksa.</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-amber-700">2. Kondisi Batas</p>
                        <p class="mt-1 text-sm font-semibold text-stone-800">Tidak Ada Keberatan / Perlu Klarifikasi</p>
                        <p class="mt-1 text-xs text-stone-500">Petugas lapangan dapat langsung menindaklanjuti sisi batas yang dipersoalkan.</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-sky-700">3. Dokumen Pendaftaran</p>
                        <p class="mt-1 text-sm font-semibold text-stone-800">Belum Diketahui / Belum Tercatat / Sertifikat Tercatat</p>
                        <p class="mt-1 text-xs text-stone-500">Menampilkan dokumen yang tersedia tanpa menyimpulkan status hukum resmi.</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-stone-100 pt-5">
                <h3 class="text-lg font-bold text-stone-900">Integrasi Antar Modul MATA KUAAT</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        ['Kependudukan', 'Memilih warga dari data penduduk yang sudah tersedia dan mencatat perannya pada persil.'],
                        ['GIS Desa', 'Menampilkan titik/poligon persil milik pemerintah dan warga pada peta indikatif.'],
                        ['Persuratan & Arsip', 'Menautkan permohonan surat pertanahan ke kartu persil beserta salinan surat final.'],
                        ['Aset Desa (KIB-A)', 'Menghubungkan persil tanah kas desa dengan nomor/kode inventaris aset desa.'],
                        ['Pajak Desa / PBB', 'Menautkan NOP, NIB, dan nomor arsip lama pada kolom terpisah.'],
                    ] as [$modTitle, $modDesc])
                        <div class="rounded-2xl border border-stone-100 bg-white p-4">
                            <p class="text-sm font-bold text-stone-800">{{ $modTitle }}</p>
                            <p class="mt-1 text-xs leading-5 text-stone-500">{{ $modDesc }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
