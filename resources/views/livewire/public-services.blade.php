@php
    $sectionMeta = [
        'public_service_dashboard' => ['Dashboard Pelayanan Publik', 'Ringkasan seluruh permohonan layanan masyarakat dalam cakupan wilayah Anda.'],
        'public_service_applications' => ['Permohonan Layanan', 'Telusuri dan proses pengajuan kelahiran, kematian, pindah datang atau keluar, serta SKTM dari satu antrean.'],
        'public_service_verification' => ['Verifikasi Berkas', 'Permohonan baru yang perlu diperiksa oleh operator pelayanan.'],
        'public_service_approval' => ['Menunggu Tanda Tangan', 'Permohonan terverifikasi yang menunggu tanda tangan pejabat yang ditugaskan.'],
        'public_service_documents' => ['Dokumen Terbit', 'Permohonan selesai yang dokumennya sudah dapat dicetak.'],
    ][$section];
    $statusLabels = ['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Diterbitkan','REJECTED'=>'Perlu Perbaikan','DRAFT'=>'Draft','SIGNED'=>'Menunggu Penomoran'];
@endphp

<div class="space-y-6">
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Pelayanan Publik</span>
                <h2 class="mt-2.5 text-2xl font-bold text-stone-900">{{ $sectionMeta[0] }}</h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">{{ $sectionMeta[1] }}</p>
            </div>
            @if(auth()->user()->hasPermission('profil_desa.manage') || auth()->user()->hasPermission('profil_desa.approve'))
                <x-button variant="secondary" :href="route('dashboard', ['page' => 'public_service_numbers'])"><x-icon name="settings" class="h-4 w-4" /> Pengaturan Nomor Surat</x-button>
            @endif
            @if($canVerify && $stats['pending'] > 0)
                <a href="{{ route('dashboard', ['page'=>'public_service_applications', 'status'=>'PENDING']) }}" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700"><x-icon name="check" class="h-4 w-4" /> {{ $stats['pending'] }} perlu diverifikasi</a>
            @elseif($canApprove && $stats['verified'] > 0)
                <a href="{{ route('dashboard', ['page'=>'public_service_applications', 'status'=>'VERIFIED']) }}" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700"><x-icon name="shield" class="h-4 w-4" /> {{ $stats['verified'] }} perlu disetujui</a>
            @endif
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Semua Permohonan',$stats['total'],'file','bg-stone-100 text-stone-600'],
            ['Draft',$stats['draft'],'file','bg-stone-100 text-stone-600'],
            ['Menunggu Penomoran',$stats['signed'],'clock','bg-sky-50 text-sky-600'],
            ['Menunggu Verifikasi',$stats['pending'],'clock','bg-amber-50 text-amber-600'],
            ['Menunggu Tanda Tangan',$stats['verified'],'shield','bg-sky-50 text-sky-600'],
            ['Diterbitkan',$stats['approved'],'check','bg-emerald-50 text-emerald-600'],
            ['Perlu Perbaikan',$stats['rejected'],'alert','bg-rose-50 text-rose-600'],
        ] as [$label,$value,$icon,$classes])
            <article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between gap-3"><div><p class="text-[0.68rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-stone-900">{{ $value }}</p></div><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $classes }}"><x-icon :name="$icon" class="h-5 w-5" /></span></div>
            </article>
        @endforeach
    </section>

    @if($section === 'public_service_dashboard')
        <section>
            <div class="mb-4"><h3 class="text-lg font-bold text-stone-900">Daftar Layanan Aktif</h3><p class="mt-1 text-sm text-stone-500">Hanya layanan yang disebutkan dalam dokumentasi sistem yang ditampilkan.</p></div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach($serviceCatalog as $service)
                    <a href="{{ route('dashboard', ['page'=>$service['page']]) }}" class="group rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon :name="$service['icon']" class="h-6 w-6" /></span>
                        <h4 class="mt-4 text-lg font-bold text-stone-900 group-hover:text-emerald-700">{{ $service['name'] }}</h4><p class="mt-1 text-sm leading-6 text-stone-500">{{ $service['description'] }}</p>
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-700">Buka layanan <x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-end justify-between gap-4 p-5 sm:p-6">
            <div><h3 class="text-lg font-bold text-stone-900">{{ $section === 'public_service_dashboard' ? 'Permohonan Terbaru' : 'Daftar Permohonan' }}</h3><p class="mt-1 text-sm text-stone-500">Satu antrean untuk seluruh layanan yang sudah terhubung.</p></div>
        </div>
        <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
        <x-filter.bar>
            @if($section !== 'public_service_dashboard')
                <div class="grid w-full gap-3 md:grid-cols-[minmax(14rem,1fr)_12rem_13rem] lg:w-auto">
                    <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, nama, atau desa..." label="Cari permohonan" loading-target="search" />
                    <x-filter.select wire:model.live="serviceFilter" label="Jenis layanan"><option value="">Semua layanan</option><option value="BIRTH">Surat Kelahiran</option><option value="DEATH">Surat Kematian</option><option value="MOVEMENT">Pindah Datang/Keluar</option><option value="SKTM">Surat Tidak Mampu (SKTM)</option></x-filter.select>
                    <x-filter.select wire:model.live="statusFilter" label="Tahap proses"><option value="">Semua tahap</option>@foreach($statusLabels as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select>
                </div>
            @endif
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wide text-stone-400"><tr><th class="px-5 py-3">Layanan</th><th class="px-5 py-3">Pemohon/Subjek</th><th class="px-5 py-3">Wilayah</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Diajukan</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($table['rows'] as $item)
                        <tr class="odd:bg-stone-50/30 transition hover:bg-emerald-50/30">
                            <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon :name="$item['icon']" class="h-5 w-5" /></span><div><p class="font-bold text-stone-800">{{ $item['serviceLabel'] }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $item['number'] }}</p></div></div></td>
                            <td class="px-5 py-4"><p class="font-semibold text-stone-800">{{ $item['subject'] }}</p><p class="mt-0.5 text-xs text-stone-400">Diajukan oleh {{ $item['submitter'] }}</p></td>
                            <td class="px-5 py-4 text-stone-600">{{ $item['village'] }}</td>
                            <td class="px-5 py-4"><x-workflow-status :status="$item['display_status'] ?? $item['status']" :context="$item['status_context'] ?? 'public_service'" :label="isset($item['display_status']) ? null : ($statusLabels[$item['status']] ?? null)" /></td>
                            <td class="px-5 py-4 text-stone-500">{{ $item['date']->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('dashboard', ['page'=>$item['page']]) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">Buka proses <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center"><p class="font-bold text-stone-700">Tidak ada permohonan</p><p class="mt-1 text-sm text-stone-400">Belum ada data yang sesuai dengan tahapan atau filter ini.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($section !== 'public_service_dashboard')
            <div class="flex items-center justify-between gap-4 border-t border-stone-100 p-4 text-sm text-stone-500"><p>Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button></div></div>
        @elseif($section === 'public_service_dashboard' && $table['total'] > 8)
            <div class="border-t border-stone-100 p-4 text-center"><a href="{{ route('dashboard', ['page'=>'public_service_applications']) }}" class="text-sm font-bold text-emerald-700">Lihat semua permohonan</a></div>
        @endif
    </section>
</div>
