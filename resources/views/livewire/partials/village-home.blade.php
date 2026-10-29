@php
    $village = $villageData['village'];
    $statusLabels = ['PENDING' => 'Menunggu Verifikasi', 'VERIFIED' => 'Menunggu Tanda Tangan', 'APPROVED' => 'Selesai', 'REJECTED' => 'Ditolak'];
    $statusClasses = ['PENDING' => 'bg-amber-50 text-amber-700 ring-amber-100', 'VERIFIED' => 'bg-sky-50 text-sky-700 ring-sky-100', 'APPROVED' => 'bg-emerald-50 text-emerald-700 ring-emerald-100', 'REJECTED' => 'bg-rose-50 text-rose-700 ring-rose-100'];
    $verificationWorkspace = $villageData['canVerifyPopulation'] && ! $villageData['canCreatePopulation'];
    $approvalWorkspace = $villageData['canApprovePopulation'] && ! $villageData['canVerifyPopulation'] && ! $villageData['canCreatePopulation'];
    $quickActions = $approvalWorkspace ? [
        ['population_births','Persetujuan Kelahiran','Putuskan pengajuan yang diteruskan oleh Kasi Pemerintahan.','spark','bg-amber-50 text-amber-600'],
        ['population_deaths','Persetujuan Kematian','Tinjau pengajuan kematian yang memerlukan persetujuan.','file','bg-rose-50 text-rose-600'],
        ['population_movements','Persetujuan Pindah','Putuskan pengajuan perpindahan yang diteruskan kepada Anda.','arrow-right','bg-violet-50 text-violet-600'],
        ['population_special','Pendataan Khusus','Lakukan penetapan akhir data penduduk khusus.','users','bg-emerald-50 text-emerald-600'],
    ] : ($verificationWorkspace ? [
        ['population_residents','Verifikasi Data Penduduk','Periksa dan validasi usulan perubahan data penduduk.','users','bg-emerald-50 text-emerald-600'],
        ['population_births','Verifikasi Kelahiran','Periksa laporan kelahiran dan dokumen keluarga.','spark','bg-amber-50 text-amber-600'],
        ['population_deaths','Verifikasi Kematian','Tinjau laporan kematian sebelum surat diterbitkan.','file','bg-rose-50 text-rose-600'],
        ['population_movements','Verifikasi Pindah','Validasi pengajuan pindah datang dan pindah keluar.','arrow-right','bg-violet-50 text-violet-600'],
    ] : [
        ['population_residents','Data Penduduk','Tambah, verifikasi, dan perbarui data penduduk.','users','bg-emerald-50 text-emerald-600'],
        ['population_family_cards','Kartu Keluarga','Kelola KK dan susunan anggota keluarga.','family','bg-sky-50 text-sky-600'],
        ['population_births','Pengajuan Kelahiran','Periksa laporan kelahiran yang masuk.','spark','bg-amber-50 text-amber-600'],
        ['population_movements','Pindah Datang','Kelola perpindahan masuk dan keluar desa.','arrow-right','bg-violet-50 text-violet-600'],
    ]);
    $quickActions = array_values(array_filter($quickActions, fn ($action) => in_array($action[0], $availablePages, true)));
    if (empty($quickActions)) {
        $quickActions = array_values(array_filter([
            ['complaint_list','Pengaduan Warga','Tinjau pengaduan dalam cakupan wilayah Anda.','file','bg-emerald-50 text-emerald-600'],
            ['administration_profile','Profil Desa','Lihat identitas dan informasi desa Anda.','building','bg-sky-50 text-sky-600'],
            ['administration_regions','Wilayah Administrasi','Lihat dusun, RW, dan RT di desa Anda.','map','bg-violet-50 text-violet-600'],
            ['administration_government','Pemerintah Desa','Lihat struktur dan aparat pemerintah desa.','users','bg-amber-50 text-amber-600'],
        ], fn ($action) => in_array($action[0], $availablePages, true)));
    }
@endphp

@if(!$village)
    <section class="rounded-[1.7rem] border border-rose-100 bg-rose-50 p-6 text-rose-800"><h2 class="text-xl font-bold">Cakupan desa belum ditentukan</h2><p class="mt-2 text-sm">Hubungi administrator untuk menghubungkan akun operator dengan desa.</p></section>
@else
    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-[2rem] bg-emerald-950 p-6 text-white shadow-2xl shadow-emerald-950/20 sm:p-8 lg:p-10">
            <img src="{{ asset('images/village-hero.png') }}" alt="Pemandangan {{ $village->name }}" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/75 to-emerald-900/30"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/60 via-transparent to-transparent"></div>
            <div class="relative max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-bold text-emerald-50 backdrop-blur"><span class="h-2 w-2 rounded-full bg-emerald-300"></span>{{ ($verificationWorkspace || $approvalWorkspace) ? 'Ruang Kerja '.$villageData['roleName'] : 'Dashboard Operasional Desa' }}</span>
                <p class="mt-5 text-sm font-semibold text-emerald-100/75">Selamat bertugas, {{ $userName }}</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight sm:text-5xl">{{ str($village->type)->headline() }} {{ $village->name }}</h2>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-emerald-50/75 sm:text-base">Pantau data kependudukan dan pengajuan administrasi yang berada dalam cakupan desa Anda.</p>
                <div class="mt-5 flex flex-wrap gap-2 text-xs font-semibold text-emerald-50/80"><span class="rounded-full bg-white/10 px-3 py-1.5">Kode {{ $village->code }}</span><span class="rounded-full bg-white/10 px-3 py-1.5">Kecamatan {{ $village->district?->name }}</span></div>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($villageData['stats'] as $stat)
                @php($tone = ['emerald'=>'from-emerald-500 to-emerald-600 shadow-emerald-600/25','sky'=>'from-sky-500 to-sky-600 shadow-sky-600/25','amber'=>'from-amber-400 to-amber-500 shadow-amber-500/25','violet'=>'from-violet-500 to-violet-600 shadow-violet-600/25'][$stat['tone']])
                <article class="flex items-center gap-4 rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg {{ $tone }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span><div><p class="text-2xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p><p class="text-xs font-semibold uppercase tracking-wide text-stone-400">{{ $stat['label'] }}</p></div></article>
            @endforeach
        </section>

        @if(!empty($villageData['administrationStats']))
            <section class="rounded-[1.7rem] border border-emerald-100 bg-emerald-950 p-5 text-white shadow-xl shadow-emerald-950/15 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-300">Administrasi Desa</p><h3 class="mt-1 text-xl font-bold">Ringkasan Persuratan, Arsip & Pendapatan</h3></div><div class="flex flex-wrap gap-2"><button type="button" wire:click="showPage('administration_incoming')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Surat Masuk</button><button type="button" wire:click="showPage('administration_outgoing')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Surat Keluar</button><button type="button" wire:click="showPage('administration_archives')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Arsip Digital</button>@if(auth()->user()?->hasPermission('pajak_retribusi.view'))<button type="button" wire:click="showPage('administration_revenues')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Pajak & Retribusi</button>@endif<button type="button" wire:click="showPage('administration_agendas')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Agenda</button><button type="button" wire:click="showPage('administration_announcements')" class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white ring-1 ring-white/15 hover:bg-white/20">Pengumuman</button></div></div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($villageData['administrationStats'] as $stat)
                        <article class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10"><p class="text-2xl font-bold tabular-nums">{{ number_format($stat['value'], 0, ',', '.') }}</p><p class="mt-1 text-xs font-semibold uppercase tracking-wide text-emerald-100/70">{{ $stat['label'] }}</p></article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($villageData['upcomingAgendas']->isNotEmpty() || $villageData['activeAnnouncements']->isNotEmpty())
            <section class="grid gap-5 lg:grid-cols-2">
                <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex justify-between"><h3 class="text-lg font-bold text-stone-900">Agenda Terdekat</h3>@if($canReadDashboardAgendas)<button type="button" wire:click="showUpcomingAgendas" class="text-xs font-bold text-emerald-700">Lihat semua</button>@endif</div>
                    <div class="mt-4 space-y-3">
                        @forelse($villageData['upcomingAgendas'] as $agenda)
                            <div class="rounded-2xl bg-emerald-50/60 p-3">
                                <p class="text-[.68rem] font-bold uppercase text-emerald-700">{{ $agenda->typeLabel() }} · {{ $agenda->ownerLabel() }}</p>
                                @if($canReadDashboardAgendas)<button type="button" wire:click="showDashboardAgenda('{{ $agenda->uid }}')" class="mt-1 text-left font-bold text-stone-800 underline-offset-4 hover:underline">{{ $agenda->title }}</button>@else<p class="mt-1 font-bold text-stone-800">{{ $agenda->title }}</p>@endif
                                <p class="mt-1 text-xs text-stone-500">{{ $agenda->starts_at->translatedFormat('d M Y · H:i') }} · {{ $agenda->location ?: 'Lokasi menyusul' }}</p>
                            </div>
                        @empty<p class="text-sm text-stone-400">Belum ada agenda mendatang.</p>@endforelse
                    </div>
                </article>
                <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5"><div class="flex justify-between"><h3 class="text-lg font-bold text-stone-900">Pengumuman Aktif</h3>@if(in_array('administration_announcements', $availablePages, true))<button wire:click="showPage('administration_announcements')" class="text-xs font-bold text-emerald-700">Lihat semua</button>@endif</div><div class="mt-4 space-y-3">@forelse($villageData['activeAnnouncements'] as $announcement)<div class="rounded-2xl bg-sky-50/60 p-3"><p class="font-bold text-stone-800">{{ $announcement->title }}</p><p class="mt-1 line-clamp-2 text-xs text-stone-500">{{ $announcement->content }}</p></div>@empty<p class="text-sm text-stone-400">Belum ada pengumuman aktif.</p>@endforelse</div></article>
            </section>
        @endif

        <section>
            <div class="mb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Akses Cepat</p><h3 class="mt-1 text-2xl font-bold text-stone-900">{{ $approvalWorkspace ? 'Antrean persetujuan' : ($verificationWorkspace ? 'Antrean verifikasi' : 'Kelola data desa') }}</h3></div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($quickActions as [$page,$title,$description,$icon,$tone])
                    <button type="button" wire:click="showPage('{{ $page }}')" class="group cursor-pointer rounded-[1.7rem] border border-white/80 bg-white/90 p-5 text-left shadow-lg shadow-emerald-950/5 transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl"><div class="flex items-start justify-between"><span class="grid h-11 w-11 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" class="h-5 w-5" /></span><x-icon name="arrow-right" class="h-4 w-4 text-stone-300 transition group-hover:translate-x-0.5 group-hover:text-emerald-600" /></div><h4 class="mt-4 font-bold text-stone-900">{{ $title }}</h4><p class="mt-1 text-sm leading-6 text-stone-500">{{ $description }}</p></button>
                @endforeach
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
            <article class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
                <div class="p-5 sm:p-6"><h3 class="text-xl font-bold text-stone-900">Pengajuan Terbaru</h3><p class="mt-1 text-sm text-stone-500">Pengajuan kependudukan dalam cakupan {{ $village->name }}.</p></div>
                <div class="divide-y divide-stone-100 border-t border-stone-100">
                    @forelse($villageData['recentSubmissions'] as $submission)
                        <button type="button" wire:click="showPage('{{ $submission['page'] }}')" class="group flex w-full cursor-pointer items-center gap-3 p-4 text-left transition hover:bg-emerald-50/40 sm:px-6"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-stone-50 text-stone-500"><x-icon :name="$submission['icon']" class="h-5 w-5" /></span><span class="min-w-0 flex-1"><span class="block truncate font-bold text-stone-800">{{ $submission['subject'] }}</span><span class="mt-0.5 block truncate text-xs text-stone-400">{{ $submission['type'] }} · {{ $submission['number'] }}</span></span><x-workflow-status :status="$submission['status']" context="public_service" :label="$statusLabels[$submission['status']] ?? null" :focusable="false" class="hidden sm:inline-flex" /><span class="w-16 text-right text-xs text-stone-400">{{ $submission['date']->diffForHumans(short: true) }}</span></button>
                    @empty
                        <div class="p-10 text-center"><p class="font-bold text-stone-700">Belum ada pengajuan</p><p class="mt-1 text-sm text-stone-400">Pengajuan baru akan tampil di sini.</p></div>
                    @endforelse
                </div>
            </article>

            <aside class="space-y-4">
                <button type="button" wire:click="showPage('village_profile')" class="group w-full cursor-pointer rounded-[1.7rem] border border-white/80 bg-white/90 p-5 text-left shadow-lg shadow-emerald-950/5 transition hover:border-emerald-200"><div class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="building" /></span><div class="min-w-0 flex-1"><p class="font-bold text-stone-900">Profil Desa</p><p class="truncate text-xs text-stone-400">Identitas dan struktur wilayah</p></div><x-icon name="arrow-right" class="h-4 w-4 text-stone-300 transition group-hover:translate-x-0.5" /></div><dl class="mt-4 grid grid-cols-2 gap-3 border-t border-stone-100 pt-4 text-center"><div><dt class="text-xl font-bold text-stone-800">{{ $village->hamlets->count() }}</dt><dd class="text-xs text-stone-400">Dusun</dd></div><div><dt class="text-xl font-bold text-stone-800">{{ $village->hamlets->sum('neighborhood_units_count') }}</dt><dd class="text-xs text-stone-400">RT/RW</dd></div></dl></button>
                <article class="rounded-[1.7rem] border border-sky-100 bg-sky-50/80 p-5"><div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-white text-sky-600"><x-icon name="shield" /></span><div><p class="font-bold text-sky-900">Cakupan Terbatas</p><p class="text-xs text-sky-700/70">Data otomatis dibatasi ke {{ $village->name }}.</p></div></div></article>
            </aside>
        </section>
    </div>
@endif
