@php
    $resident = $citizenHome['resident'];
    $recentSubmissions = $citizenHome['recentSubmissions'];
    $upcomingHealthPrograms = $citizenHome['upcomingHealthPrograms'] ?? collect();
    $unreadHealthNotificationsCount = (int) ($citizenHome['unreadHealthNotificationsCount'] ?? 0);
    $statusLabels = ['PENDING' => 'Menunggu Verifikasi', 'VERIFIED' => 'Menunggu Tanda Tangan', 'APPROVED' => 'Selesai', 'REJECTED' => 'Perlu Perbaikan'];
    $statusClasses = ['PENDING' => 'bg-amber-50 text-amber-700 ring-amber-100', 'VERIFIED' => 'bg-sky-50 text-sky-700 ring-sky-100', 'APPROVED' => 'bg-emerald-50 text-emerald-700 ring-emerald-100', 'REJECTED' => 'bg-rose-50 text-rose-700 ring-rose-100'];
@endphp

<div class="space-y-8">
    <span class="sr-only">Portal Layanan Warga</span>
    {{-- Profil Warga Utama (Dashboard Awal) --}}
    @include('livewire.partials.resident-profile-template', [
        'resident' => $resident,
        'mode' => 'citizen',
        'isHome' => true,
        'account' => $citizenHome['account'] ?? auth()->user(),
        'familyMembers' => $citizenHome['familyMembers'] ?? collect(),
        'profileCompletion' => $citizenHome['profileCompletion'] ?? 0,
        'missingProfileFields' => $citizenHome['missingProfileFields'] ?? [],
        'accountUsername' => $accountUsername ?? auth()->user()?->username,
        'currentPassword' => $currentPassword ?? '',
        'newPassword' => $newPassword ?? '',
        'newPasswordConfirmation' => $newPasswordConfirmation ?? '',
        'accountNotice' => $accountNotice ?? null,
        'accountError' => $accountError ?? null,
        'showPasswordForm' => $showPasswordForm ?? false,
    ])

    {{-- Info Jadwal Imunisasi & Kegiatan Kesehatan Terdekat --}}
    @if ($upcomingHealthPrograms->isNotEmpty())
        <section class="rounded-[2rem] border border-pink-100 bg-gradient-to-br from-pink-50/75 via-white to-emerald-50/40 p-6 shadow-xl shadow-pink-950/5 sm:p-7">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-pink-600 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white">
                            Jadwal Imunisasi &amp; Kesehatan Dibuka
                        </span>
                        @if ($unreadHealthNotificationsCount > 0)
                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                {{ $unreadHealthNotificationsCount }} pengumuman baru
                            </span>
                        @endif
                    </div>
                    <h3 class="mt-2 text-xl font-bold text-stone-900">Kegiatan Puskesmas &amp; Posyandu Terdekat</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Daftar antrean untuk diri sendiri atau anggota keluarga (balita/ibu hamil/lansia) langsung dari Portal Warga.</p>
                </div>
                <button type="button" wire:click="showPage('citizen_health')" class="shrink-0 cursor-pointer rounded-2xl bg-pink-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-pink-700">
                    Lihat Semua &amp; Daftar &rarr;
                </button>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ($upcomingHealthPrograms as $prog)
                    <button type="button" wire:click="showPage('citizen_health')" class="group cursor-pointer rounded-2xl border border-white bg-white/95 p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-pink-200 hover:shadow-md">
                        <span class="inline-flex rounded-full bg-pink-50 px-2.5 py-0.5 text-[10px] font-bold text-pink-700">{{ $prog->categoryLabel() }}</span>
                        <h4 class="mt-2 line-clamp-2 text-sm font-bold text-stone-900 group-hover:text-pink-700">{{ $prog->title }}</h4>
                        <p class="mt-1.5 text-xs font-semibold text-emerald-700">{{ $prog->event_date?->translatedFormat('d M Y') }} · {{ $prog->start_time }}–{{ $prog->end_time }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-stone-500">{{ $prog->location_name }}</p>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Layanan Utama Warga --}}
    <section class="rounded-[2rem] border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-950/5 sm:p-8">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Layanan Utama</p>
                <h3 class="mt-1 text-2xl font-bold text-stone-900">Apa yang Anda butuhkan?</h3>
            </div>
            <button type="button" wire:click="showPage('citizen_apply')" class="shrink-0 cursor-pointer text-sm font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                Semua Layanan (11) &rarr;
            </button>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['citizen_health','Kesehatan & Imunisasi','Cek jadwal imunisasi, Posyandu, cek kesehatan gratis, ambil antrean & lokasi Puskesmas.','heart','bg-pink-50 text-pink-600','Terhubung Puskesmas & Desa'],
                ['citizen_bansos','Bantuan Sosial','Cek kepesertaan bansos (PKH, BPNT, BLT) dan riwayat penerimaan.','gift','bg-purple-50 text-purple-600','Terhubung data KK & NIK'],
                ['citizen_births','Surat Kelahiran','Laporkan kelahiran anak dan lengkapi data orang tua.','spark','bg-emerald-50 text-emerald-600','Estimasi verifikasi 1–3 hari'],
                ['citizen_deaths','Surat Kematian','Laporkan peristiwa kematian anggota dalam keluarga.','file','bg-rose-50 text-rose-600','Data dibatasi sesuai KK'],
                ['citizen_movements','Surat Pindah Keluar','Ajukan perpindahan diri atau anggota keluarga.','arrow-right','bg-sky-50 text-sky-600','Tujuan dapat dicari cepat'],
                ['citizen_sktm','Surat Keterangan Tidak Mampu (SKTM)','Pengajuan SKTM untuk pendidikan, beasiswa, dan bantuan sosial.','file','bg-amber-50 text-amber-600','Terhubung data KK'],
                ['citizen_domicile','Surat Keterangan Domisili','Surat keterangan tempat tinggal / domisili resmi warga.','home','bg-teal-50 text-teal-600','Verifikasi aparat desa'],
                ['citizen_business','Surat Keterangan Usaha (SKU)','Keterangan usaha mikro/kecil untuk syarat modal atau legalitas.','spark','bg-blue-50 text-blue-600','Syarat bank & perizinan'],
            ] as [$page,$title,$description,$icon,$tone,$meta])
                <button type="button" wire:click="showPage('{{ $page }}')" @disabled(!$resident) class="group cursor-pointer rounded-2xl border border-stone-100 bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-55">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" class="h-6 w-6" /></span>
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-stone-50 text-stone-300 transition group-hover:bg-emerald-600 group-hover:text-white"><x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </div>
                    <h4 class="mt-4 text-base font-bold text-stone-900 group-hover:text-emerald-700">{{ $title }}</h4>
                    <p class="mt-1 text-xs leading-5 text-stone-500">{{ $description }}</p>
                    <p class="mt-3 flex items-center gap-1.5 text-[0.68rem] font-semibold text-stone-400"><x-icon name="shield" class="h-3 w-3" /> {{ $meta }}</p>
                </button>
            @endforeach
            <a href="{{ route('umkm.storefront', $resident?->village ? ['desa' => $resident->village->uid] : []) }}" target="_blank" rel="noopener" class="group rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50/70 via-white to-emerald-50/40 p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-amber-300 hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-amber-100 text-amber-700"><x-icon name="building" class="h-6 w-6" /></span>
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-amber-50 text-amber-600 transition group-hover:bg-amber-500 group-hover:text-white"><x-icon name="arrow-right" class="h-4 w-4" /></span>
                </div>
                <h4 class="mt-4 text-base font-bold text-stone-900 group-hover:text-amber-800">Etalase UMKM Desa</h4>
                <p class="mt-1 text-xs leading-5 text-stone-500">Jelajahi produk pangan, kerajinan, dan jasa warga desa terverifikasi serta pesan langsung via WhatsApp.</p>
                <p class="mt-3 flex items-center gap-1.5 text-[0.68rem] font-semibold text-amber-700"><x-icon name="spark" class="h-3 w-3" /> Katalog produk lokal desa</p>
            </a>
        </div>
    </section>

    {{-- Pengajuan Terbaru --}}
    <section class="overflow-hidden rounded-[2rem] border border-white/80 bg-white/90 shadow-xl shadow-emerald-950/5">
        <div class="flex items-center justify-between gap-4 p-6 border-b border-stone-100">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Aktivitas</p>
                <h3 class="mt-0.5 text-xl font-bold text-stone-900">Pengajuan Terbaru</h3>
            </div>
            <button type="button" wire:click="showPage('citizen_status')" class="shrink-0 cursor-pointer text-sm font-bold text-emerald-700 hover:underline">
                Lihat Semua Status &rarr;
            </button>
        </div>
        <div class="divide-y divide-stone-100">
            @forelse($recentSubmissions as $submission)
                <button type="button" wire:click="showPage('{{ $submission['page'] }}')" class="group flex w-full cursor-pointer items-center gap-4 p-5 text-left transition hover:bg-emerald-50/40">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-stone-50 text-stone-500 group-hover:bg-emerald-100 group-hover:text-emerald-700"><x-icon :name="$submission['icon']" class="h-5 w-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold text-stone-800">{{ $submission['subject'] }}</span>
                        <span class="mt-0.5 block truncate text-xs text-stone-400">{{ $submission['type'] }} · {{ $submission['number'] }}</span>
                    </span>
                    <x-workflow-status :status="$submission['status']" context="public_service" :label="$statusLabels[$submission['status']] ?? null" :focusable="false" class="hidden sm:inline-flex" />
                    <span class="w-20 shrink-0 text-right text-xs text-stone-400">{{ $submission['date']->diffForHumans(short: true) }}</span>
                </button>
            @empty
                <div class="p-10 text-center">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-500"><x-icon name="file" /></span>
                    <p class="mt-3 font-bold text-stone-700">Belum ada pengajuan</p>
                    <p class="mt-1 text-sm text-stone-400">Pilih salah satu layanan di atas untuk memulai.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
