@php
    $resident = $citizenHome['resident'];
    $recentSubmissions = $citizenHome['recentSubmissions'];
    $statusLabels = ['PENDING' => 'Menunggu Verifikasi', 'VERIFIED' => 'Menunggu Kepala Desa', 'APPROVED' => 'Selesai', 'REJECTED' => 'Perlu Perbaikan'];
    $statusClasses = ['PENDING' => 'bg-amber-50 text-amber-700 ring-amber-100', 'VERIFIED' => 'bg-sky-50 text-sky-700 ring-sky-100', 'APPROVED' => 'bg-emerald-50 text-emerald-700 ring-emerald-100', 'REJECTED' => 'bg-rose-50 text-rose-700 ring-rose-100'];
@endphp

<div class="space-y-6">
    <section class="relative overflow-hidden rounded-[2rem] bg-emerald-950 p-6 text-white shadow-2xl shadow-emerald-950/20 sm:p-8 lg:p-10">
        <img src="{{ asset('images/village-hero.png') }}" alt="Pemandangan desa" class="absolute inset-0 h-full w-full object-cover object-center" fetchpriority="high">
        <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/75 to-emerald-900/35"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/60 via-transparent to-emerald-900/20"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 h-80 w-80 rounded-full bg-emerald-300/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/3 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="max-w-2xl">
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-xs font-semibold text-emerald-50 backdrop-blur"><span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span></span>Portal Layanan Warga</span>
                    <span class="inline-flex items-center rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-semibold text-emerald-50/75 backdrop-blur">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <h2 class="mt-5 text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">Selamat datang, {{ str($userName)->before(' ') }}</h2>
                <p class="mt-3 max-w-xl text-sm leading-7 text-emerald-50/75 sm:text-base">Kelola kebutuhan administrasi keluarga, ajukan surat, dan pantau prosesnya langsung dari rumah.</p>
                <div class="mt-6 flex flex-wrap gap-2 text-xs font-semibold text-emerald-50/80"><span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5"><x-icon name="shield" class="h-3.5 w-3.5" /> Data keluarga terlindungi</span>@if($resident)<span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5"><x-icon name="check" class="h-3.5 w-3.5" /> NIK terhubung</span>@endif</div>
            </div>
            @if($resident)
                <div class="flex w-full items-center gap-3 rounded-3xl border border-white/10 bg-white/10 p-4 backdrop-blur lg:w-72">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg font-bold">{{ str($resident->full_name)->substr(0, 1) }}</span>
                    <span class="min-w-0 flex-1"><span class="block truncate font-bold">{{ $resident->full_name }}</span><span class="mt-0.5 block truncate font-mono text-xs text-emerald-100/65">NIK {{ $resident->nik }}</span></span>
                </div>
            @endif
        </div>
    </section>

    @if(!$resident)
        <section class="flex items-start gap-4 rounded-3xl border border-rose-100 bg-rose-50 p-5 text-rose-800">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-rose-100"><x-icon name="alert" /></span>
            <div class="min-w-0 flex-1"><h3 class="font-bold">Akun belum terhubung dengan Data Penduduk</h3><p class="mt-1 text-sm leading-6 text-rose-700">Hubungi operator desa agar akun dihubungkan dengan NIK sebelum membuat pengajuan.</p></div>
            <button type="button" wire:click="showPage('citizen_help')" class="hidden cursor-pointer rounded-xl bg-white px-3 py-2 text-sm font-bold shadow-sm sm:block">Minta Bantuan</button>
        </section>
    @endif

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($config['stats'] as $stat)
            @php
                $toneClasses = ['green' => 'from-emerald-500 to-emerald-600 shadow-emerald-600/25', 'blue' => 'from-sky-500 to-sky-600 shadow-sky-600/25', 'amber' => 'from-amber-400 to-amber-500 shadow-amber-500/25', 'rose' => 'from-violet-500 to-violet-600 shadow-violet-600/25'][$stat['tone']];
            @endphp
            <article class="flex items-center gap-4 rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg {{ $toneClasses }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1"><span class="block text-2xl font-bold tabular-nums text-stone-900">{{ $stat['value'] }}</span><span class="block truncate text-xs font-semibold uppercase tracking-wide text-stone-400">{{ $stat['label'] }}</span></span>
            </article>
        @endforeach
    </section>

    <section>
        <div class="mb-4 flex items-end justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Layanan Utama</p><h3 class="mt-1 text-2xl font-bold text-stone-900">Apa yang Anda butuhkan?</h3></div>
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach([
                ['citizen_births','Surat Kelahiran','Laporkan kelahiran anak dan lengkapi data orang tua.','spark','bg-emerald-50 text-emerald-600','Estimasi verifikasi 1–3 hari'],
                ['citizen_deaths','Surat Kematian','Laporkan peristiwa kematian anggota dalam keluarga.','file','bg-rose-50 text-rose-600','Data dibatasi sesuai KK'],
                ['citizen_movements','Surat Pindah Keluar','Ajukan perpindahan diri atau anggota keluarga.','arrow-right','bg-sky-50 text-sky-600','Tujuan dapat dicari cepat'],
            ] as [$page,$title,$description,$icon,$tone,$meta])
                <button type="button" wire:click="showPage('{{ $page }}')" @disabled(!$resident) class="group cursor-pointer rounded-[1.7rem] border border-white/80 bg-white/90 p-5 text-left shadow-lg shadow-emerald-950/5 transition enabled:hover:-translate-y-1 enabled:hover:border-emerald-200 enabled:hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-55">
                    <div class="flex items-start justify-between gap-3"><span class="grid h-12 w-12 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" class="h-6 w-6" /></span><span class="grid h-8 w-8 place-items-center rounded-full bg-stone-50 text-stone-300 transition group-enabled:group-hover:bg-emerald-600 group-enabled:group-hover:text-white"><x-icon name="arrow-right" class="h-4 w-4" /></span></div>
                    <h4 class="mt-5 text-lg font-bold text-stone-900">{{ $title }}</h4><p class="mt-1.5 text-sm leading-6 text-stone-500">{{ $description }}</p>
                    <p class="mt-4 flex items-center gap-1.5 text-xs font-semibold text-stone-400"><x-icon name="shield" class="h-3.5 w-3.5" /> {{ $meta }}</p>
                </button>
            @endforeach
        </div>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <article class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex items-center justify-between gap-4 p-5 sm:p-6"><div><h3 class="text-xl font-bold text-stone-900">Pengajuan Terbaru</h3><p class="mt-1 text-sm text-stone-500">Perkembangan administrasi yang Anda ajukan.</p></div><button type="button" wire:click="showPage('citizen_status')" class="shrink-0 cursor-pointer text-sm font-bold text-emerald-700">Lihat Semua</button></div>
            <div class="divide-y divide-stone-100 border-t border-stone-100">
                @forelse($recentSubmissions as $submission)
                    <button type="button" wire:click="showPage('{{ $submission['page'] }}')" class="group flex w-full cursor-pointer items-center gap-3 p-4 text-left transition hover:bg-emerald-50/40 sm:px-6">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-stone-50 text-stone-500"><x-icon :name="$submission['icon']" class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-bold text-stone-800">{{ $submission['subject'] }}</span><span class="mt-0.5 block truncate text-xs text-stone-400">{{ $submission['type'] }} · {{ $submission['number'] }}</span></span>
                        <span class="hidden rounded-full px-2.5 py-1 text-xs font-bold ring-1 sm:inline-flex {{ $statusClasses[$submission['status']] ?? 'bg-stone-50 text-stone-600 ring-stone-100' }}">{{ $statusLabels[$submission['status']] ?? str($submission['status'])->headline() }}</span>
                        <span class="w-16 shrink-0 text-right text-xs text-stone-400">{{ $submission['date']->diffForHumans(short: true) }}</span>
                    </button>
                @empty
                    <div class="p-9 text-center"><span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-500"><x-icon name="file" /></span><p class="mt-3 font-bold text-stone-700">Belum ada pengajuan</p><p class="mt-1 text-sm text-stone-400">Pilih salah satu layanan untuk memulai.</p></div>
                @endforelse
            </div>
        </article>

        <aside class="space-y-4">
            <button type="button" wire:click="showPage('citizen_profile')" class="group w-full cursor-pointer rounded-[1.7rem] border border-white/80 bg-white/90 p-5 text-left shadow-lg shadow-emerald-950/5 transition hover:border-emerald-200">
                <div class="flex items-center justify-between"><div><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Kelengkapan Profil</p><p class="mt-1 text-3xl font-bold text-stone-900">{{ $citizenHome['profileCompletion'] }}%</p></div><span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="user" /></span></div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400" style="width: {{ $citizenHome['profileCompletion'] }}%"></div></div>
                <p class="mt-3 flex items-center justify-between text-xs text-stone-400"><span>{{ $citizenHome['profileCompletion'] === 100 ? 'Data utama sudah lengkap' : 'Lengkapi melalui operator desa' }}</span><x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5" /></p>
                @if($resident)<dl class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-xs"><div class="flex justify-between gap-3"><dt class="text-stone-400">Nomor KK</dt><dd class="font-mono font-semibold text-stone-700">{{ $resident->family_card_number }}</dd></div><div class="flex justify-between gap-3"><dt class="text-stone-400">Wilayah</dt><dd class="truncate font-semibold text-stone-700">{{ collect([$resident->hamlet?->name, $resident->village?->name])->filter()->implode(', ') ?: 'Belum tersedia' }}</dd></div></dl>@endif
            </button>

            @if($resident)
                <button type="button" wire:click="showPage('citizen_help')" class="group flex w-full cursor-pointer items-center gap-3 rounded-[1.7rem] bg-gradient-to-br from-amber-50 to-orange-50 p-5 text-left ring-1 ring-amber-100 transition hover:ring-amber-200"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-amber-600 shadow-sm"><x-icon name="help" /></span><span class="min-w-0 flex-1"><span class="block font-bold text-amber-900">Butuh bantuan?</span><span class="mt-0.5 block text-xs text-amber-700/75">Baca panduan atau hubungi operator desa.</span></span><x-icon name="arrow-right" class="h-4 w-4 text-amber-500 transition group-hover:translate-x-0.5" /></button>
            @endif
        </aside>
    </section>
</div>
