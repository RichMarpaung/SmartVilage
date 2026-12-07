<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak dapat diproses" />

    @if($user = auth()->user())
    @if($user->scope_type !== 'village')
        <section class="mb-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Cakupan data</p>
            <div class="mt-3 max-w-xl"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." /></div>
        </section>
    @endif
    @endif

    @if(!$villageId)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 px-5 py-16 text-center shadow-lg shadow-emerald-950/5"><x-icon name="map" class="mx-auto h-10 w-10 text-emerald-500" /><h2 class="mt-4 text-lg font-bold text-stone-800">Pilih desa terlebih dahulu</h2><p class="mt-1 text-sm text-stone-500">Data pertanian selalu dibatasi sesuai cakupan wilayah akun.</p></section>
    @elseif($section === 'agriculture_dashboard')
        {{-- Banner Sektor Pertanian Desa --}}
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-emerald-100 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_8px_2px] shadow-emerald-400/60"></span>
                        Ketahanan Pangan & Pertanian Desa
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Pusat Data Pertanian & Perkebunan</h2>
                    <p class="mt-1 text-xs text-emerald-100/80 sm:text-sm">Pantau luas hamparan lahan, komoditas unggulan, kalender musim tanam, dan penyaluran bantuan sarana produksi.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-emerald-200">Total Luas Hamparan</p>
                        <p class="text-xl font-bold">{{ number_format($stats['land']/10000, 2, ',', '.') }} Ha</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-emerald-200">Total Produksi Panen</p>
                        <p class="text-xl font-bold">{{ number_format($stats['harvest'], 0, ',', '.') }} Kg</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Kartu Metrik Pertanian --}}
        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Petani Aktif</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="users" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['farmers'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Petani & buruh tani terdaftar</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Kelompok Tani</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"><x-icon name="building" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['groups'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Poktan & Gapoktan aktif</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Luas Lahan</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-lime-50 text-lime-700 ring-1 ring-lime-100"><x-icon name="map" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['land']/10000, 2, ',', '.') }} <span class="text-sm font-semibold text-stone-400">Ha</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">{{ number_format($stats['land'], 0, ',', '.') }} m² terpetakan</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Produksi Panen</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="chart" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['harvest'], 0, ',', '.') }} <span class="text-sm font-semibold text-stone-400">Kg</span></p>
                <p class="mt-1 text-xs font-medium text-stone-500">Total hasil panen tercatat</p>
            </article>

            <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Bantuan Diproses</span>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"><x-icon name="clock" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-amber-700 tabular-nums">{{ number_format($stats['pending'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs font-medium text-stone-500">Usulan bantuan berjalan</p>
            </article>
        </section>

        {{-- Alur Tata Kelola Pertanian Desa --}}
        <section class="mt-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="p-6">
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">Alur Tata Kelola</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">Siklus Pertanian & Ketahanan Pangan Desa</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Data petani menjadi dasar pembentukan kelompok tani dan pemetaan persil lahan. Lahan diintegrasikan ke dalam kalender tanam, diverifikasi saat panen, dan menjadi basis penerima bantuan pertanian.</p>
            </div>
            <div class="grid gap-px border-t border-stone-100 bg-stone-100 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white p-5 transition hover:bg-emerald-50/40">
                    <div class="flex items-center gap-3">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-xs font-bold text-emerald-800">1</span>
                        <h4 class="font-bold text-stone-800">Petani & Poktan</h4>
                    </div>
                    <p class="mt-2.5 text-xs leading-5 text-stone-500">Pencatatan NIK petani, status kepemilikan/penggarap, dan struktur kepengurusan kelompok tani.</p>
                </div>
                <div class="bg-white p-5 transition hover:bg-emerald-50/40">
                    <div class="flex items-center gap-3">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-xs font-bold text-emerald-800">2</span>
                        <h4 class="font-bold text-stone-800">Lahan & Komoditas</h4>
                    </div>
                    <p class="mt-2.5 text-xs leading-5 text-stone-500">Pemetaan luas hamparan, jenis irigasi, dan verifikasi batas koordinat lahan garapan.</p>
                </div>
                <div class="bg-white p-5 transition hover:bg-emerald-50/40">
                    <div class="flex items-center gap-3">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-xs font-bold text-emerald-800">3</span>
                        <h4 class="font-bold text-stone-800">Tanam & Panen</h4>
                    </div>
                    <p class="mt-2.5 text-xs leading-5 text-stone-500">Pencatatan musim tanam aktif, estimasi hasil panen, dan realisasi volume panen aktual.</p>
                </div>
                <div class="bg-white p-5 transition hover:bg-emerald-50/40">
                    <div class="flex items-center gap-3">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-xs font-bold text-emerald-800">4</span>
                        <h4 class="font-bold text-stone-800">Bantuan & Laporan</h4>
                    </div>
                    <p class="mt-2.5 text-xs leading-5 text-stone-500">Verifikasi pengajuan benih, pupuk, atau alat mesin pertanian sesuai riwayat lahan dan keanggotaan poktan.</p>
                </div>
            </div>
        </section>
    @elseif($section === 'agriculture_reports')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="p-6">
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">Laporan Resmi</span>
                <h2 class="mt-2 text-2xl font-bold text-stone-900">Rekapitulasi Sektor Pertanian</h2>
                <p class="mt-1 text-sm text-stone-500">Ringkasan terverifikasi dari operasional pertanian desa berdasarkan data lapangan terkini.</p>
            </div>
            <div class="grid gap-px border-t border-stone-100 bg-stone-100 sm:grid-cols-2 lg:grid-cols-5">
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Total Petani</p><p class="mt-1 text-2xl font-extrabold text-stone-900">{{ number_format($stats['farmers'], 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Kelompok Tani</p><p class="mt-1 text-2xl font-extrabold text-stone-900">{{ number_format($stats['groups'], 0, ',', '.') }}</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Luas Lahan</p><p class="mt-1 text-2xl font-extrabold text-stone-900">{{ number_format($stats['land']/10000, 2, ',', '.') }} Ha</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Total Produksi</p><p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ number_format($stats['harvest'], 2, ',', '.') }} Kg</p></div>
                <div class="bg-white p-5"><p class="text-xs font-semibold uppercase text-stone-400">Bantuan Berjalan</p><p class="mt-1 text-2xl font-extrabold text-amber-600">{{ number_format($stats['pending'], 0, ',', '.') }}</p></div>
            </div>
            <div class="border-t border-stone-100 p-6">
                <h3 class="font-bold text-stone-800">Cakupan Laporan Musim Berjalan</h3>
                <p class="mt-2 text-sm leading-6 text-stone-500">Menampilkan rekapitulasi jumlah petani terverifikasi, kelompok tani terdaftar, luasan lahan garapan terukur, total volume produksi panen aktual, serta status bantuan sarana dan prasarana pertanian.</p>
                @if($canExport)
                    <form method="GET" action="{{ route('agriculture.report.print') }}" target="_blank" class="mt-5 flex flex-wrap items-end gap-3">
                        <input type="hidden" name="village_id" value="{{ $villageId }}">
                        <label class="w-36">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-stone-500">Tahun Panen</span>
                            <x-select name="year" wire:model="reportYear">
                                @foreach(range((int) now()->year, max(2023, (int) now()->year - 4)) as $yr)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endforeach
                            </x-select>
                        </label>
                        <x-button type="submit">Cetak PDF</x-button>
                        <x-button type="submit" variant="secondary" formaction="{{ route('agriculture.report.download') }}">Unduh CSV</x-button>
                    </form>
                @endif
            </div>
        </section>
    @else
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div><div class="flex flex-wrap gap-2"><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Pertanian</span><span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-sky-700 ring-1 ring-sky-100">Pencatatan Internal</span></div><h2 class="mt-2.5 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2><p class="mt-1 text-sm text-stone-500">Kelola pencatatan dalam cakupan desa tanpa pengiriman atau sinkronisasi ke sistem luar.</p></div>
                <div class="flex flex-wrap gap-2">
                    @if($section === 'agriculture_assistance' && $canManage)<x-button variant="secondary" wire:click="openCreate('program')"><x-icon name="settings" class="h-4 w-4" /> Program Bantuan</x-button>@endif
                    @if(($section === 'agriculture_assistance' && $canSubmit) || ($section !== 'agriculture_assistance' && $canManage))<x-button wire:click="openCreate()"><x-icon name="file-plus" class="h-4 w-4" /> {{ $section === 'agriculture_assistance' ? 'Ajukan Bantuan' : 'Tambah Data' }}</x-button>@endif
                </div>
            </div>
            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
            <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari data..." label="Cari {{ strtolower($sectionTitle) }}" loading-target="search" /></x-filter.bar>
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left"><th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-400">#</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Data Utama</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Keterangan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Status / Nilai</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-stone-500">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($table['rows'] as $row)
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="px-5 py-3.5 text-sm font-semibold text-stone-400">{{ $table['from']+$loop->index }}</td>
                            @if($section === 'agriculture_farmers')
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->resident?->full_name ?? '—' }}</p><p class="text-xs text-stone-400">NIK {{ $row->resident?->nik ? \App\Support\SensitiveData::maskIdentifier($row->resident->nik) : '—' }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ $row->resident?->hamlet?->name ?? 'Dusun belum diisi' }} · {{ $row->experience_years }} tahun pengalaman</td><td class="px-5 py-3.5"><x-badge tone="emerald">{{ ['FARMER'=>'Petani','FARM_LABORER'=>'Buruh Tani'][$row->livelihood_type] ?? $row->livelihood_type }}</x-badge></td>
                            @elseif($section === 'agriculture_groups')
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->name }}</p><p class="text-xs text-stone-400">{{ $row->code }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">Ketua: {{ $row->chair?->resident?->full_name ?? 'Belum ditetapkan' }}</td><td class="px-5 py-3.5 text-sm font-bold text-stone-700">{{ $row->members->count() }} anggota</td>
                            @elseif($section === 'agriculture_lands')
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->name }}</p><p class="text-xs text-stone-400">{{ $row->code }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">Penggarap: {{ $row->operator?->resident?->full_name ?? 'Belum ditetapkan' }}<br>{{ $row->irrigation_type ? str($row->irrigation_type)->headline() : 'Irigasi belum diisi' }}</td><td class="px-5 py-3.5 text-sm font-bold text-stone-700">{{ number_format($row->area_sqm/10000,2,',','.') }} ha</td>
                            @elseif($section === 'agriculture_seasons')
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->name }}</p><p class="text-xs text-stone-400">Tahun {{ $row->year }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ $row->starts_at->format('d/m/Y') }}–{{ $row->ends_at->format('d/m/Y') }}</td><td class="px-5 py-3.5"><x-badge tone="emerald">{{ str($row->status)->headline() }}</x-badge></td>
                            @elseif($section === 'agriculture_cultivations')
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->commodity->name }}</p><p class="text-xs text-stone-400">{{ $row->land->name }} · {{ $row->season->name }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">Tanam {{ $row->planting_date->format('d/m/Y') }} · {{ number_format($row->planted_area_sqm/10000,2,',','.') }} ha</td><td class="px-5 py-3.5"><x-badge :tone="$row->status==='HARVESTED' ? 'emerald' : 'amber'">{{ str($row->status)->headline() }}{{ $row->harvests->isNotEmpty() ? ' · '.number_format($row->harvests->sum('quantity'),2,',','.').' '.$row->commodity->harvest_unit : '' }}</x-badge></td>
                            @else
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->program->name }}</p><p class="text-xs text-stone-400">{{ $row->farmer?->resident?->full_name ?? $row->group?->name }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ number_format($row->requested_quantity,3,',','.') }} {{ $row->program->distribution_unit }} · {{ $row->program->period }}</td><td class="px-5 py-3.5"><x-badge :tone="in_array($row->status,['APPROVED','DISTRIBUTED']) ? 'emerald' : ($row->status==='REJECTED' ? 'rose' : 'amber')">{{ str($row->status)->headline() }}</x-badge></td>
                            @endif
                            <td class="px-5 py-3.5"><div class="flex justify-end gap-2"><x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">Detail</x-button>@if($canManage && $section === 'agriculture_cultivations' && $row->status !== 'FAILED')<x-button size="sm" variant="primary" wire:click="openHarvest('{{ $row->uid }}')">Catat Panen</x-button>@endif @if($canManage && $section !== 'agriculture_assistance')<x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>@endif</div></td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100"><td colspan="5" class="px-5 py-16"><div class="mx-auto max-w-sm text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="leaf" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada data</p><p class="mt-1 text-sm text-stone-500">Tambahkan data pertama untuk memulai alur pertanian.</p></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm font-medium text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page']>=$table['lastPage']">Berikutnya</x-button></div></div>
        </section>
    @endif

    @if($formOpen)
    <x-modal max-width="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
        <div class="flex items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $formType === 'harvest' ? 'Catat Hasil' : ($editingUid ? 'Edit Data' : 'Tambah Data') }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ str($formType)->headline() }} Pertanian</h3></div><button type="button" wire:click="closeForm" class="rounded-xl p-2 text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div>
        <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden"><div class="min-h-0 flex-1 overflow-y-auto p-5"><div class="grid gap-4 sm:grid-cols-2">
            @if($formType === 'farmer')
                <div class="sm:col-span-2"><x-searchable-select label="Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['resident_id'] ?? null" placeholder="Cari nama atau NIK..." option-icon="user" />@error('form.resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Mata Pencaharian</span><x-select wire:model="form.livelihood_type">@foreach(['FARMER'=>'Petani','FARM_LABORER'=>'Buruh Tani'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Pengalaman (tahun)</span><x-input type="number" min="0" wire:model="form.experience_years" /></label>
            @elseif($formType === 'group')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Kelompok</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Ketua</span><x-select wire:model="form.chair_farmer_id"><option value="">Pilih petani</option>@foreach($farmers as $farmer)<option value="{{ $farmer->id }}">{{ $farmer->resident->full_name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Legalitas</span><x-input wire:model="form.legal_basis_number" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Berdiri</span><x-input type="date" wire:model="form.established_at" /></label>
                <fieldset class="sm:col-span-2"><legend class="mb-2 text-sm font-bold text-stone-700">Anggota Kelompok</legend><div class="grid max-h-48 gap-2 overflow-y-auto rounded-2xl border border-stone-200 bg-white p-3 sm:grid-cols-2">@forelse($farmers as $farmer)<label class="flex items-center gap-2 rounded-xl p-2 text-sm font-medium text-stone-700 hover:bg-emerald-50"><input type="checkbox" value="{{ $farmer->id }}" wire:model="form.member_ids" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">{{ $farmer->resident->full_name }}</label>@empty<p class="text-sm text-stone-400">Belum ada petani yang dapat dipilih.</p>@endforelse</div></fieldset>
            @elseif($formType === 'land')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Lahan</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama/Lokasi Lahan</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Penggarap Aktif</span><x-select wire:model="form.operator_farmer_id"><option value="">Pilih petani</option>@foreach($farmers as $farmer)<option value="{{ $farmer->id }}">{{ $farmer->resident->full_name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Pemilik Aktif</span><x-select wire:model="form.owner_farmer_id"><option value="">Tidak tercatat sebagai petani</option>@foreach($farmers as $farmer)<option value="{{ $farmer->id }}">{{ $farmer->resident->full_name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Luas (m²)</span><x-input type="number" step="0.01" wire:model="form.area_sqm" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Kelompok</span><x-select wire:model="form.agriculture_group_id"><option value="">Tidak terkait kelompok</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Buku Tanah Desa</span><x-select wire:model="form.village_land_parcel_id"><option value="">Belum terhubung</option>@foreach($landParcels as $parcel)<option value="{{ $parcel->id }}">Bidang #{{ $parcel->id }} · {{ number_format($parcel->total_area_sqm,0,',','.') }} m²</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Tanah</span><x-input wire:model="form.soil_type" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Irigasi</span><x-select wire:model="form.irrigation_type"><option value="">Belum diisi</option>@foreach(['IRRIGATED'=>'Irigasi','RAINFED'=>'Tadah Hujan','PUMP'=>'Pompa','TIDAL'=>'Pasang Surut','OTHER'=>'Lainnya'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label>
                <div class="sm:col-span-2 space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Titik Koordinat Lahan Pertanian (WebGIS Desa)</p>
                        <p class="mt-0.5 text-xs text-stone-500">Klik peta untuk menentukan titik lokasi lahan agar tampil pada layer Pertanian di WebGIS Desa.</p>
                    </div>
                    @if($mapPickerOptions)
                        <div wire:key="agri-coord-picker-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from($mapPickerOptions) }}, latitude: $wire.entangle('form.latitude'), longitude: $wire.entangle('form.longitude') })" class="overflow-hidden rounded-2xl border border-stone-200">
                            <div x-ref="map" wire:ignore class="h-56 w-full bg-stone-100"></div>
                        </div>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label><span class="mb-1 block text-xs font-bold text-stone-700">Latitude</span><x-input type="number" step="0.0000001" wire:model="form.latitude" placeholder="-2.1476500" /></label>
                        <label><span class="mb-1 block text-xs font-bold text-stone-700">Longitude</span><x-input type="number" step="0.0000001" wire:model="form.longitude" placeholder="119.3398500" /></label>
                    </div>
                </div>
            @elseif($formType === 'season')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Musim</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tahun</span><x-input type="number" wire:model="form.year" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Mulai</span><x-input type="date" wire:model="form.starts_at" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Selesai</span><x-input type="date" wire:model="form.ends_at" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Status</span><x-select wire:model="form.status"><option value="PLANNED">Direncanakan</option><option value="ACTIVE">Aktif</option><option value="CLOSED">Selesai</option></x-select></label>
            @elseif($formType === 'cultivation')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Lahan</span><x-select wire:model="form.agriculture_land_id"><option value="">Pilih lahan</option>@foreach($lands as $land)<option value="{{ $land->id }}">{{ $land->name }} · {{ number_format($land->area_sqm,0,',','.') }} m²</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Komoditas</span><x-select wire:model="form.agriculture_commodity_id"><option value="">Pilih komoditas</option>@foreach($commodities as $commodity)<option value="{{ $commodity->id }}">{{ $commodity->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Musim</span><x-select wire:model="form.agriculture_season_id"><option value="">Pilih musim</option>@foreach($seasons as $season)<option value="{{ $season->id }}">{{ $season->name }} ({{ $season->year }})</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Tanam</span><x-input type="date" wire:model="form.planting_date" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Luas Tanam (m²)</span><x-input type="number" step="0.01" wire:model="form.planted_area_sqm" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Perkiraan Panen</span><x-input type="date" wire:model="form.estimated_harvest_date" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Status</span><x-select wire:model="form.status"><option value="PLANNED">Direncanakan</option><option value="PLANTED">Sudah Tanam</option><option value="FAILED">Gagal Panen</option></x-select></label>
            @elseif($formType === 'harvest')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Panen</span><x-input type="date" wire:model="form.harvested_at" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jumlah Panen</span><x-input type="number" step="0.001" wire:model="form.quantity" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Satuan</span><x-input wire:model="form.unit" readonly /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Mutu</span><x-input wire:model="form.quality_grade" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Harga di Tingkat Petani</span><x-input type="number" min="0" wire:model="form.farmgate_price" /></label>
            @elseif($formType === 'program')
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Program</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis</span><x-select wire:model="form.type">@foreach(['SEED'=>'Benih','FERTILIZER'=>'Pupuk','MACHINERY'=>'Alat/Mesin','IRRIGATION'=>'Irigasi','CAPITAL'=>'Modal','OTHER'=>'Lainnya'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Satuan Penyaluran</span><x-input wire:model="form.distribution_unit" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Periode</span><x-input wire:model="form.period" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Status</span><x-select wire:model="form.status"><option value="DRAFT">Draf</option><option value="OPEN">Dibuka</option><option value="CLOSED">Ditutup</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Mulai Pengajuan</span><x-input type="date" wire:model="form.opens_at" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Tutup Pengajuan</span><x-input type="date" wire:model="form.closes_at" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Kriteria Penerima</span><x-textarea wire:model="form.eligibility_notes" /></label>
            @else
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Program Bantuan</span><x-select wire:model="form.agriculture_assistance_program_id"><option value="">Pilih program aktif</option>@foreach($programs->where('status','OPEN') as $program)<option value="{{ $program->id }}">{{ $program->name }} · {{ $program->period }} · {{ $program->distribution_unit }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Penerima</span><x-select wire:model.live="form.recipient_type"><option value="FARMER">Petani</option><option value="GROUP">Kelompok Tani</option></x-select></label>@if(($form['recipient_type']??'FARMER')==='FARMER')<label><span class="mb-2 block text-sm font-bold text-stone-700">Petani</span><x-select wire:model="form.agriculture_farmer_id"><option value="">Pilih petani</option>@foreach($farmers as $farmer)<option value="{{ $farmer->id }}">{{ $farmer->resident->full_name }}</option>@endforeach</x-select></label>@else<label><span class="mb-2 block text-sm font-bold text-stone-700">Kelompok</span><x-select wire:model="form.agriculture_group_id"><option value="">Pilih kelompok</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</x-select></label>@endif<label><span class="mb-2 block text-sm font-bold text-stone-700">Jumlah Diajukan</span><x-input type="number" step="0.001" wire:model="form.requested_quantity" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan Pengajuan</span><x-textarea wire:model="form.proposal_notes" /></label>
            @endif
            @if(!in_array($formType,['program','application'],true))<label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea wire:model="form.notes" /></label>@endif
            <div class="sm:col-span-2">@foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@endforeach</div>
        </div></div><div class="flex justify-end gap-2 border-t border-stone-100 bg-white p-5"><x-button variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit">Simpan</x-button></div></form>
    </x-modal>
    @endif

    @if($detail)
    <x-modal max-width="max-w-2xl" class="overflow-hidden"><div class="flex items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Detail {{ $sectionTitle }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $section === 'agriculture_farmers' ? $detail->resident->full_name : ($detail->name ?? $detail->program?->name ?? $detail->commodity?->name) }}</h3></div><button wire:click="closeDetail" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div><div class="max-h-[65vh] overflow-y-auto p-5">
        <dl class="grid gap-4 sm:grid-cols-2">@foreach(collect($detail->getAttributes())->except(['id','uid','village_id','created_at','updated_at','created_by','submitted_by','verified_by','decided_by','distributed_by']) as $key=>$value)<div class="rounded-2xl bg-stone-50 p-3"><dt class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ str($key)->replace('_',' ')->headline() }}</dt><dd class="mt-1 break-words text-sm font-semibold text-stone-700">{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—') }}</dd></div>@endforeach</dl>
        @if(!empty($detail->latitude) && !empty($detail->longitude))<div class="mt-4"><a href="https://www.google.com/maps/search/?api=1&query={{ $detail->latitude }},{{ $detail->longitude }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100"><x-icon name="map" class="h-4 w-4" /> Buka Lokasi di Google Maps</a></div>@endif
        @if($section === 'agriculture_cultivations' && $detail->harvests->isNotEmpty())<div class="mt-5 border-t border-stone-100 pt-5"><h4 class="text-sm font-bold text-stone-800">Riwayat Panen</h4><div class="mt-3 space-y-2">@foreach($detail->harvests as $harvest)<div class="flex justify-between gap-3 rounded-2xl bg-stone-50 p-3 text-sm"><span>{{ $harvest->harvested_at->format('d/m/Y') }}</span><strong>{{ number_format($harvest->quantity,3,',','.') }} {{ $harvest->unit }}</strong></div>@endforeach</div></div>@endif
        @if($section === 'agriculture_assistance' && $detail->events->isNotEmpty())<div class="mt-5 border-t border-stone-100 pt-5"><h4 class="text-sm font-bold text-stone-800">Riwayat Status</h4><div class="mt-3 space-y-2">@foreach($detail->events as $event)<div class="rounded-2xl bg-stone-50 p-3 text-sm"><strong>{{ str($event->to_status)->headline() }}</strong><span class="text-stone-500"> · {{ $event->occurred_at->format('d/m/Y H:i') }} · {{ $event->actor?->name ?? 'Sistem' }}</span></div>@endforeach</div>@if($detail->distributions->isNotEmpty())<p class="mt-3 text-sm font-semibold text-emerald-700">Total tercatat disalurkan: {{ number_format($detail->distributions->sum('quantity'),3,',','.') }} {{ $detail->program->distribution_unit }}</p>@endif</div>@endif
        @if($section === 'agriculture_assistance')<div class="mt-5 border-t border-stone-100 pt-5"><p class="mb-3 text-sm font-bold text-stone-800">Tindak lanjut sesuai alur</p>@if($detail->status==='SUBMITTED' && $canVerify)<x-button wire:click="transitionAssistance('{{ $detail->uid }}','VERIFIED')">Verifikasi Pengajuan</x-button>@elseif($detail->status==='VERIFIED' && $canApprove)<label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Keputusan</span><x-textarea wire:model="decisionNotes" /></label><div class="mt-3 flex gap-2"><x-button wire:click="transitionAssistance('{{ $detail->uid }}','APPROVED')">Setujui</x-button><x-button variant="danger" wire:click="transitionAssistance('{{ $detail->uid }}','REJECTED')">Tolak</x-button></div>@elseif($detail->status==='APPROVED' && $canDistribute)<div class="grid gap-3 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Penyaluran</span><x-input type="date" wire:model="distributionDate" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jumlah Disalurkan</span><x-input type="number" step="0.001" wire:model="distributionQuantity" /></label></div><x-button class="mt-3" wire:click="transitionAssistance('{{ $detail->uid }}','DISTRIBUTED')">Catat Penyaluran</x-button>@else<p class="text-sm text-stone-500">Tidak ada tindakan yang tersedia untuk peran atau status saat ini.</p>@endif</div>@endif
    </div><div class="flex justify-end border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button></div></x-modal>
    @endif
</div>
