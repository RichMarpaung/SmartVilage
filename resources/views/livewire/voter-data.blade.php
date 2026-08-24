<div class="space-y-6">
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Pemilih Potensial', 'value' => $stats['total'], 'icon' => 'users', 'classes' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Laki-laki', 'value' => $stats['male'], 'icon' => 'user', 'classes' => 'bg-sky-50 text-sky-600'],
            ['label' => 'Perempuan', 'value' => $stats['female'], 'icon' => 'user', 'classes' => 'bg-violet-50 text-violet-600'],
            ['label' => 'Dasar Perkawinan', 'value' => $stats['marriageBasis'], 'icon' => 'family', 'classes' => 'bg-amber-50 text-amber-600'],
        ] as $stat)
            <article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.12em] text-stone-400">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p></div><span class="grid h-11 w-11 place-items-center rounded-2xl {{ $stat['classes'] }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span></div>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <header class="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0"><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan</span><h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Data Pemilih Potensial</h2><p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Rekap penduduk terverifikasi yang memenuhi penyaringan awal berdasarkan usia atau status perkawinan.</p></div>
            @if($canExport)
                <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex"><x-button variant="soft" :href="$printUrl" target="_blank" class="whitespace-nowrap"><x-icon name="file" class="h-4 w-4" /> Cetak</x-button><x-button :href="$downloadUrl" class="whitespace-nowrap"><x-icon name="download" class="h-4 w-4" /> Unduh CSV</x-button></div>
            @endif
        </header>

        <div class="mx-5 mb-5 flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:mx-6"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-white text-amber-600"><x-icon name="info" class="h-4 w-4" /></span><div><p class="font-bold">Daftar potensial, bukan DPT resmi</p><p class="mt-0.5 text-xs leading-5 text-amber-800">Data TNI/Polri, pencabutan hak pilih, dan hasil pemadanan KPU belum tersedia. Lakukan verifikasi sebelum digunakan.</p></div></div>

        <div class="border-t border-stone-100 bg-stone-50/55 p-5 sm:p-6">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-[minmax(11rem,0.7fr)_minmax(15rem,1.15fr)_minmax(11rem,0.7fr)_minmax(13rem,0.85fr)]">
                <label class="block min-w-0"><span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Tanggal Pemilihan</span><x-input type="date" wire:model.live="electionDate" /></label>
                <label class="block min-w-0"><span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Pencarian</span><span class="relative block"><x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-stone-400" /><x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIK, nomor KK..." class="pl-11 pr-10" /><span wire:loading wire:target="search" class="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></span></span></label>
                <label class="block min-w-0"><span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Jenis Kelamin</span><x-select wire:model.live="genderFilter"><option value="">Semua</option><option value="MALE">Laki-laki</option><option value="FEMALE">Perempuan</option></x-select></label>
                <label class="block min-w-0"><span class="mb-2 block text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Dasar Kelayakan</span><x-select wire:model.live="basisFilter"><option value="">Semua dasar</option><option value="AGE">Usia ≥ 17 tahun</option><option value="MARRIAGE">Sudah/pernah kawin</option></x-select></label>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-stone-200/70 pt-4 sm:flex-row sm:items-center sm:justify-between"><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="pemilih potensial" /><button type="button" wire:click="resetFilters" class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold text-stone-500 transition hover:bg-white hover:text-emerald-700"><x-icon name="refresh" class="h-3.5 w-3.5" /> Atur Ulang Filter</button></div>
            @error('electionDate')<div class="mt-4 flex items-center gap-2 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700"><x-icon name="alert" class="h-4 w-4" /> {{ $message }}</div>@enderror
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[70rem] w-full">
                <thead><tr class="border-y border-stone-100 bg-white text-left"><th class="px-5 py-3.5 text-xs font-bold uppercase tracking-[0.08em] text-stone-500">Penduduk</th><th class="px-5 py-3.5 text-xs font-bold uppercase tracking-[0.08em] text-stone-500">Umur pada Pemilihan</th><th class="px-5 py-3.5 text-xs font-bold uppercase tracking-[0.08em] text-stone-500">Alamat</th><th class="px-5 py-3.5 text-xs font-bold uppercase tracking-[0.08em] text-stone-500">Dasar Potensial</th><th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-[0.08em] text-stone-500">Aksi</th></tr></thead>
                <tbody>
                    @forelse($table['rows'] as $resident)
                        @php($ageEligible = $resident->birth_date && $resident->birth_date->lte($referenceDate->copy()->subYears(17)))
                        <tr class="border-b border-stone-100 transition hover:bg-emerald-50/40">
                            <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl {{ $resident->gender === 'MALE' ? 'bg-sky-50 text-sky-600' : 'bg-violet-50 text-violet-600' }}"><x-icon name="user" class="h-5 w-5" /></span><div><p class="whitespace-nowrap font-bold text-stone-800">{{ $resident->full_name }}</p><p class="mt-0.5 whitespace-nowrap text-xs tabular-nums text-stone-400">{{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }} · KK {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</p></div></div></td>
                            <td class="whitespace-nowrap px-5 py-4"><p class="text-sm font-bold text-stone-700">{{ $resident->birth_date ? floor($resident->birth_date->diffInYears($referenceDate)) : '—' }} tahun</p><p class="mt-0.5 text-xs text-stone-400">{{ $resident->birth_date?->format('d/m/Y') ?? 'Tanggal lahir belum tersedia' }}</p></td>
                            <td class="px-5 py-4"><p class="max-w-xs truncate text-sm font-semibold text-stone-700">{{ $resident->current_address }}</p><p class="mt-0.5 whitespace-nowrap text-xs text-stone-400">{{ collect([$resident->hamlet?->name, $resident->village?->name])->filter()->implode(' · ') }}</p></td>
                            <td class="whitespace-nowrap px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $ageEligible ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $ageEligible ? 'Usia ≥ 17 tahun' : 'Sudah/pernah kawin' }}</span></td>
                            <td class="px-5 py-4 text-right"><x-button variant="soft" size="sm" wire:click="openDetail('{{ $resident->uid }}')">Detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-16 text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-stone-100 text-stone-500"><x-icon name="users" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-700">Tidak ada data pemilih potensial</p><p class="mt-1 text-sm text-stone-400">Coba ubah tanggal pemilihan atau filter pencarian.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($table['lastPage'] > 1)<footer class="flex flex-col gap-3 border-t border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-stone-500">Halaman <span class="font-bold text-stone-700">{{ $table['page'] }}</span> dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="soft" size="sm" wire:click="previousPage" :disabled="$table['page'] === 1">Sebelumnya</x-button><x-button variant="soft" size="sm" wire:click="nextPage" :disabled="$table['page'] === $table['lastPage']">Berikutnya</x-button></div></footer>@endif
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Detail Pemilih Potensial</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->full_name }}</h3><p class="mt-1 text-sm text-stone-500">NIK {{ $detail->nik }} · KK {{ $detail->family_card_number }}</p></div><button type="button" wire:click="closeDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="space-y-4 p-5 sm:p-6"><div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">Jenis Kelamin:</span> {{ $detail->gender === 'MALE' ? 'Laki-laki' : 'Perempuan' }}</p><p><span class="font-bold">Tanggal Lahir:</span> {{ $detail->birth_date?->format('d/m/Y') ?? '—' }}</p><p><span class="font-bold">Status Perkawinan:</span> {{ ['SINGLE'=>'Belum Kawin','MARRIED'=>'Kawin','DIVORCED'=>'Cerai Hidup','WIDOWED'=>'Cerai Mati'][$detail->marital_status] ?? '—' }}</p><p><span class="font-bold">Kewarganegaraan:</span> WNI</p><p class="sm:col-span-2"><span class="font-bold">Alamat:</span> {{ $detail->current_address }}, {{ collect([$detail->hamlet?->name, $detail->village?->name, $detail->village?->district?->name, $detail->village?->district?->regency?->name])->filter()->implode(', ') }}</p></div><div class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800"><p class="font-bold">Memenuhi penyaringan awal</p><p class="mt-1">Penduduk hidup, terverifikasi, WNI, dan memenuhi ketentuan usia atau perkawinan pada {{ $referenceDate->translatedFormat('d F Y') }}.</p></div></div>
            <div class="flex justify-end border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button></div>
        </x-modal>
    @endif
</div>
