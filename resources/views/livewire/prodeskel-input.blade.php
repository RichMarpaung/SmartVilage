<div class="space-y-6">
    @if ($notice)
        <x-toast tone="emerald" :message="$notice" />
    @endif

    <section class="rounded-[1.75rem] border border-stone-200/80 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Format Prodeskel (Permendagri 12/2007)</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-stone-900">Input Data Tambahan Prodeskel</h1>
                <p class="mt-1 text-sm text-stone-500">Lengkapi isian khusus Prodeskel yang belum tercakup otomatis dari modul lain agar cetakan Profil Desa terisi penuh.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($villages->count() > 1)
                    <div class="w-56">
                        <x-select wire:model.live="villageId">
                            @foreach ($villages as $v)
                                <option value="{{ $v->id }}">{{ ucfirst($v->type) }} {{ $v->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                @endif

                <div class="w-32">
                    <x-select wire:model.live="year">
                        @foreach ($years as $y)
                            <option value="{{ $y }}">Tahun {{ $y }}</option>
                        @endforeach
                    </x-select>
                </div>

                @if ($selectedVillage)
                    <a href="{{ route('village-profile.print', ['village' => $selectedVillage->uid]) }}" target="_blank">
                        <x-button variant="secondary">
                            <x-icon name="file" class="h-4 w-4" />
                            Cetak Profil Lengkap
                        </x-button>
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
            @foreach ($tabs as $tabKey => $tabLabel)
                <button
                    type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $activeTab === $tabKey ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-100 text-stone-600 hover:bg-emerald-50 hover:text-emerald-700' }}"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>
    </section>

    <form wire:submit="saveActiveSection" class="rounded-[1.75rem] border border-stone-200/80 bg-white p-5 shadow-sm sm:p-6">
        @if ($activeTab === 'sda_geo')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Batas Wilayah, Iklim, Topografi &amp; Orbitasi</h2>
                    <p class="text-xs text-stone-500">Mengisi Bagian 1 Bab I.A (Potensi Umum: Batas, Iklim, Topografi, Orbitasi) dan I.I–I.J (Sumber Daya Air &amp; Kualitas Lingkungan).</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Batas Sebelah Utara</span><x-input wire:model="sections.sda_geo.batas_utara" placeholder="Desa / Kec. ..." /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Batas Sebelah Selatan</span><x-input wire:model="sections.sda_geo.batas_selatan" placeholder="Desa / Kec. ..." /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Batas Sebelah Timur</span><x-input wire:model="sections.sda_geo.batas_timur" placeholder="Desa / Kec. ..." /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Batas Sebelah Barat</span><x-input wire:model="sections.sda_geo.batas_barat" placeholder="Desa / Kec. ..." /></label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Curah Hujan (mm/th)</span><x-input wire:model="sections.sda_geo.curah_hujan" placeholder="cth: 2.100" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jumlah Bulan Hujan (bln)</span><x-input wire:model="sections.sda_geo.bulan_hujan" placeholder="cth: 6" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Suhu Rata-rata (°C)</span><x-input wire:model="sections.sda_geo.suhu_rata" placeholder="cth: 27 - 32" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Ketinggian DPL (mdpl)</span><x-input wire:model="sections.sda_geo.ketinggian_mdpl" placeholder="cth: 25" /></label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Bentang Wilayah / Topografi</span><x-input wire:model="sections.sda_geo.topografi" placeholder="Dataran rendah / berbukit / pantai" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jarak ke Ibu Kota Kecamatan (km)</span><x-input wire:model="sections.sda_geo.jarak_kecamatan" placeholder="cth: 2,5" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jarak ke Ibu Kota Kabupaten (km)</span><x-input wire:model="sections.sda_geo.jarak_kabupaten" placeholder="cth: 12" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jarak ke Ibu Kota Provinsi (km)</span><x-input wire:model="sections.sda_geo.jarak_provinsi" placeholder="cth: 145" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Kualitas Air Minum / Sungai</span><x-input wire:model="sections.sda_geo.kualitas_air" placeholder="Baik / Tercemar ringan" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Kualitas Udara &amp; Kebisingan</span><x-input wire:model="sections.sda_geo.kualitas_udara" placeholder="Bersih / Rendah" /></label>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jumlah Sungai / Aliran (buah)</span><x-input wire:model="sections.sda_geo.jumlah_sungai" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jumlah Mata Air (buah)</span><x-input wire:model="sections.sda_geo.jumlah_mata_air" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Danau / Embung / Waduk (buah)</span><x-input wire:model="sections.sda_geo.jumlah_danau" placeholder="0" /></label>
                </div>
            </div>
        @elseif ($activeTab === 'sda_commodities')
            <div class="space-y-8">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Rincian Komoditas SDA &amp; Ruang Wisata</h2>
                    <p class="text-xs text-stone-500">Isi komoditas yang ada di desa (kosongkan jika tidak ada). Data ini melengkapi tabel Pertanian, Perkebunan, Kehutanan, Peternakan, Perikanan, Bahan Galian &amp; Wisata pada Bagian 1.</p>
                </div>

                @foreach ([
                    ['key' => 'food_crops', 'title' => '1. Tanaman Pangan & Palawija', 'items' => $catalog::foodCropCommodities(), 'col1' => 'Luas (Ha)', 'col2' => 'Hasil (Ton/Ha)'],
                    ['key' => 'fruits', 'title' => '2. Buah-buahan', 'items' => $catalog::fruitCommodities(), 'col1' => 'Luas (Ha)', 'col2' => 'Hasil (Ton/Ha)'],
                    ['key' => 'medicinal_plants', 'title' => '3. Tanaman Obat / Apotek Hidup', 'items' => $catalog::medicinalPlants(), 'col1' => 'Luas (Ha)', 'col2' => 'Hasil (Ton/Ha)'],
                    ['key' => 'plantations', 'title' => '4. Komoditas Perkebunan', 'items' => $catalog::plantationCommodities(), 'col1' => 'Luas (Ha)', 'col2' => 'Hasil (Ton/Ha)'],
                ] as $group)
                    <div class="space-y-2">
                        <h3 class="text-sm font-bold text-emerald-800">{{ $group['title'] }}</h3>
                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-stone-600">
                                    <tr>
                                        <th class="px-3 py-2 font-bold">Komoditas</th>
                                        <th class="w-40 px-3 py-2 font-bold">{{ $group['col1'] }}</th>
                                        <th class="w-40 px-3 py-2 font-bold">{{ $group['col2'] }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($group['items'] as $item)
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                            <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.{{ $group['key'] }}.{{ $item }}.col1" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                            <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.{{ $group['key'] }}.{{ $item }}.col2" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">5. Hasil Hutan</h3>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Jenis Hasil Hutan</th><th class="w-44 px-3 py-2 font-bold">Volume Produksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::forestProducts() as [$item, $unit])
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }} <span class="text-stone-400">({{ $unit }})</span></td>
                                        <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.forest_products.{{ $item }}" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">6. Jenis &amp; Populasi Ternak</h3>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Jenis Ternak</th><th class="w-36 px-3 py-2 font-bold">Jumlah Pemilik (Org)</th><th class="w-36 px-3 py-2 font-bold">Populasi (Ekor)</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::livestockTypes() as $item)
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                        <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.livestock.{{ $item }}.owners" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                        <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.livestock.{{ $item }}.population" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">7. Jenis Ikan &amp; Produksi Perikanan</h3>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Jenis Ikan</th><th class="w-40 px-3 py-2 font-bold">Produksi (Ton/th)</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::fishTypes() as $item)
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                        <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.fish.{{ $item }}" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs focus:border-emerald-500 focus:outline-none" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">8. Bahan Galian &amp; Potensi Wisata</h3>
                    <div class="grid gap-6 lg:grid-cols-2">
                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-stone-600">
                                    <tr><th class="px-3 py-2 font-bold">Bahan Galian</th><th class="w-28 px-3 py-2 font-bold">Keberadaan</th><th class="w-28 px-3 py-2 font-bold">Skala</th></tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($catalog::mineralTypes() as $item)
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                            <td class="px-3 py-1">
                                                <select wire:model="sections.sda_commodities.minerals.{{ $item }}.exists" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                                    <option value="">Tidak</option><option value="Ada">Ada</option>
                                                </select>
                                            </td>
                                            <td class="px-3 py-1">
                                                <select wire:model="sections.sda_commodities.minerals.{{ $item }}.scale" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                                    <option value="">—</option><option value="Kecil">Kecil</option><option value="Sedang">Sedang</option><option value="Besar">Besar</option>
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-stone-600">
                                    <tr><th class="px-3 py-2 font-bold">Lokasi / Ruang Wisata</th><th class="w-24 px-3 py-2 font-bold">Status</th><th class="w-28 px-3 py-2 font-bold">Luas (Ha)</th></tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($catalog::tourismSiteTypes() as $item)
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                            <td class="px-3 py-1">
                                                <select wire:model="sections.sda_commodities.tourism_sites.{{ $item }}.exists" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                                    <option value="">Tidak</option><option value="Ada">Ada</option>
                                                </select>
                                            </td>
                                            <td class="px-3 py-1"><input type="text" wire:model="sections.sda_commodities.tourism_sites.{{ $item }}.area" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs" placeholder="0"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($activeTab === 'sdm_extra')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Etnis / Suku Bangsa &amp; Ringkasan Angkatan Kerja</h2>
                    <p class="text-xs text-stone-500">Melengkapi Bagian 1 Bab II (Potensi Sumber Daya Manusia).</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Penduduk Usia Kerja (18-56 th)</span><x-input wire:model="sections.sdm_extra.workforce.usia_kerja" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Angkatan Kerja Bekerja Penuh</span><x-input wire:model="sections.sdm_extra.workforce.bekerja_penuh" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Bekerja Tidak Tentu / Musiman</span><x-input wire:model="sections.sdm_extra.workforce.bekerja_tidak_tentu" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Pencari Kerja / Pengangguran</span><x-input wire:model="sections.sdm_extra.workforce.pengangguran" placeholder="0" /></label>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-stone-600">
                            <tr><th class="px-3 py-2 font-bold">Etnis / Suku Bangsa</th><th class="w-36 px-3 py-2 font-bold">Laki-laki</th><th class="w-36 px-3 py-2 font-bold">Perempuan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($catalog::ethnicGroups() as $ethnic)
                                <tr>
                                    <td class="px-3 py-1.5 font-medium text-stone-800">{{ $ethnic }}</td>
                                    <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.sdm_extra.ethnics.{{ $ethnic }}.male" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                    <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.sdm_extra.ethnics.{{ $ethnic }}.female" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($activeTab === 'potential_analysis')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Analisa Potensi Pengembangan &amp; Tipologi Desa</h2>
                    <p class="text-xs text-stone-500">Mengisi bagian penutup Bagian 1 (Tingkat Potensi Sektor &amp; Tipologi Desa/Kelurahan).</p>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-stone-600">
                            <tr><th class="px-3 py-2 font-bold">Sektor Potensi Pengembangan</th><th class="w-48 px-3 py-2 font-bold">Klasifikasi Potensi</th><th class="px-3 py-2 font-bold">Keterangan / Komoditas Unggulan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($catalog::developmentPotentialSectors() as $sec)
                                <tr>
                                    <td class="px-3 py-1.5 font-medium text-stone-800">{{ $sec }}</td>
                                    <td class="px-3 py-1">
                                        <select wire:model="sections.potential_analysis.sectors.{{ $sec }}.status" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                            <option value="">Pilih</option>
                                            <option value="Potensi Tinggi">Potensi Tinggi</option>
                                            <option value="Potensi Sedang">Potensi Sedang</option>
                                            <option value="Potensi Rendah">Potensi Rendah</option>
                                            <option value="Tidak Ada">Tidak Ada</option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-1"><input type="text" wire:model="sections.potential_analysis.sectors.{{ $sec }}.notes" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="Catatan..."></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-stone-600">
                            <tr><th class="px-3 py-2 font-bold">Tipologi Desa / Kelurahan</th><th class="w-56 px-3 py-2 font-bold">Kesesuaian / Nilai</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($catalog::villageTypologies() as $typ)
                                <tr>
                                    <td class="px-3 py-1.5 font-medium text-stone-800">{{ $typ }}</td>
                                    <td class="px-3 py-1">
                                        <select wire:model="sections.potential_analysis.typologies.{{ $typ }}" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                            <option value="">Tidak</option>
                                            <option value="Ya / Utama">Ya / Utama</option>
                                            <option value="Ya / Pendukung">Ya / Pendukung</option>
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($activeTab === 'pdrb_economy')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">PDRB Desa &amp; Pendapatan Perkapita</h2>
                    <p class="text-xs text-stone-500">Mengisi Bagian 2 Bab III–IV (Produk Domestik Desa/Kelurahan &amp; Pendapatan Perkapita).</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Pendapatan Perkapita (Rp/tahun)</span><x-input wire:model="sections.pdrb_economy.per_capita_income" placeholder="cth: 18.500.000" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jumlah Keluarga Miskin (KK)</span><x-input wire:model="sections.pdrb_economy.poor_families" placeholder="0" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Total PDRB Desa (Rp)</span><x-input wire:model="sections.pdrb_economy.total_pdrb" placeholder="0" /></label>
                </div>

                @foreach ($catalog::pdrbSectors() as $sectorName => $metrics)
                    <div class="space-y-2">
                        <h3 class="text-sm font-bold text-emerald-800">{{ $sectorName }}</h3>
                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-stone-600">
                                    <tr><th class="px-3 py-2 font-bold">Sub-Indikator</th><th class="w-52 px-3 py-2 font-bold">Nilai / Jumlah (Rp)</th></tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($metrics as $metric)
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-stone-800">{{ $metric }}</td>
                                            <td class="px-3 py-1"><input type="text" wire:model="sections.pdrb_economy.pdrb.{{ $sectorName }}.{{ $metric }}" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif ($activeTab === 'education_health_extra')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Pendidikan Kemasyarakatan, Wabah &amp; Penyakit Menahun</h2>
                    <p class="text-xs text-stone-500">Mengisi Bagian 2 Bab VIII–IX (Lembaga Pendidikan Kemasyarakatan, Wabah Penyakit, dan Penyakit Menahun).</p>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">Lembaga Pendidikan Kemasyarakatan / Kursus</h3>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Jenis Pendidikan / Kursus</th><th class="w-36 px-3 py-2 font-bold">Jumlah Lembaga</th><th class="w-36 px-3 py-2 font-bold">Peserta Didik</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::communityEducationInstitutions() as [$label, $unit])
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $label }}</td>
                                        <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.education_health_extra.community_education.{{ $label }}.count" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                        <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.education_health_extra.community_education.{{ $label }}.participants" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Wabah Penyakit</th><th class="w-28 px-3 py-2 font-bold">Penderita</th><th class="w-28 px-3 py-2 font-bold">Meninggal</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::diseaseOutbreaks() as $d)
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $d }}</td>
                                        <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.education_health_extra.outbreaks.{{ $d }}.cases" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs" placeholder="0"></td>
                                        <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.education_health_extra.outbreaks.{{ $d }}.deaths" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Penyakit Menahun / Kronis</th><th class="w-36 px-3 py-2 font-bold">Jumlah Kasus</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::chronicDiseases() as $c)
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $c }}</td>
                                        <td class="px-3 py-1"><input type="number" min="0" wire:model="sections.education_health_extra.chronics.{{ $c }}" class="w-full rounded-lg border border-stone-200 px-2 py-1 text-xs" placeholder="0"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @elseif ($activeTab === 'security_politics')
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-stone-900">Keamanan, Gotong Royong, Politik &amp; Klasifikasi Desa</h2>
                    <p class="text-xs text-stone-500">Mengisi Bagian 2 Bab X (Keamanan &amp; Gotong Royong), Bab XI (Kedaulatan Politik), dan Bab XII.C (Klasifikasi Perkembangan Desa).</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Laju Perkembangan Tahunan</span>
                        <x-select wire:model="sections.security_politics.development.laju">
                            <option value="">Pilih</option>
                            <option value="Cepat Berkembang">Cepat Berkembang</option>
                            <option value="Berkembang">Berkembang</option>
                            <option value="Lamban Berkembang">Lamban Berkembang</option>
                            <option value="Kurang Berkembang">Kurang Berkembang</option>
                        </x-select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Klasifikasi Desa (5 Tahunan)</span>
                        <x-select wire:model="sections.security_politics.development.klasifikasi">
                            <option value="">Pilih</option>
                            <option value="Swadaya">Swadaya</option>
                            <option value="Swakarsa">Swakarsa</option>
                            <option value="Swasembada">Swasembada</option>
                        </x-select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Tingkat Klasifikasi</span>
                        <x-select wire:model="sections.security_politics.development.tingkat">
                            <option value="">Pilih</option>
                            <option value="Mula">Mula</option>
                            <option value="Madya">Madya</option>
                            <option value="Lanjut">Lanjut</option>
                        </x-select>
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Partisipasi Pemilu / Pilkada / Pilkades (%)</span><x-input wire:model="sections.security_politics.politics.partisipasi_persen" placeholder="cth: 84,5" /></label>
                    <label class="block"><span class="mb-1.5 block text-xs font-bold text-stone-700">Jumlah Musyawarah Desa / Musrenbang Tahun Ini</span><x-input wire:model="sections.security_politics.politics.jumlah_musdes" placeholder="0" /></label>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-bold text-emerald-800">Semangat Kegotongroyongan Masyarakat</h3>
                    <div class="overflow-x-auto rounded-2xl border border-stone-200">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-stone-50 text-stone-600">
                                <tr><th class="px-3 py-2 font-bold">Kegiatan Gotong Royong</th><th class="w-36 px-3 py-2 font-bold">Status / Jumlah</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($catalog::mutualAidActivities() as $act)
                                    <tr>
                                        <td class="px-3 py-1.5 font-medium text-stone-800">{{ $act }}</td>
                                        <td class="px-3 py-1"><input type="text" wire:model="sections.security_politics.mutual_aid.{{ $act }}" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="Ada / 0 kali"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @foreach ($catalog::securityCategories() as $secCat => $items)
                    <div class="space-y-2">
                        <h3 class="text-sm font-bold text-emerald-800">{{ $secCat }}</h3>
                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-stone-50 text-stone-600">
                                    <tr><th class="px-3 py-2 font-bold">Indikator</th><th class="w-40 px-3 py-2 font-bold">Jumlah / Keterangan</th></tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($items as $item)
                                        <tr>
                                            <td class="px-3 py-1.5 font-medium text-stone-800">{{ $item }}</td>
                                            <td class="px-3 py-1"><input type="text" wire:model="sections.security_politics.security.{{ $secCat }}.{{ $item }}" class="w-full rounded-lg border border-stone-200 px-2.5 py-1 text-xs" placeholder="0"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($canManage)
            <div class="mt-6 flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
                <x-button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveActiveSection">Simpan Bagian Ini</span>
                    <span wire:loading wire:target="saveActiveSection">Menyimpan...</span>
                </x-button>
            </div>
        @endif
    </form>
</div>
