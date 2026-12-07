<div class="space-y-6">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Pengajuan kematian tidak dapat diproses" />

    @if ($openedFromCatalog && $formOpen)
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="closeForm" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border border-stone-200 bg-white px-4 py-2 text-sm font-bold text-stone-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-800">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Kembali ke Pelayanan Publik</span>
                </button>
                <span class="inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-rose-800 ring-1 ring-rose-600/20">Pencatatan Sipil</span>
            </div>
            <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                @include('livewire.partials.death-registration-form', ['fullPage' => true])
            </section>
        </div>
    @else
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Pengajuan', 'value' => $stats['total'], 'icon' => 'file', 'classes' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Menunggu Verifikasi', 'value' => $stats['pending'], 'icon' => 'clock', 'classes' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Menunggu Tanda Tangan', 'value' => $stats['verified'], 'icon' => 'shield', 'classes' => 'bg-sky-50 text-sky-600'],
            ['label' => 'Peristiwa Bulan Ini', 'value' => $stats['thisMonth'], 'icon' => 'chart', 'classes' => 'bg-violet-50 text-violet-600'],
        ] as $stat)
            <article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.12em] text-stone-400">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p></div>
                    <span class="grid h-11 w-11 place-items-center rounded-2xl {{ $stat['classes'] }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Pengajuan Surat Kematian</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Verifikasi laporan kematian penduduk dan terbitkan Surat Keterangan Kematian desa/kelurahan.</p>
            </div>
            @if ($canCreate)<x-button variant="primary" wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Buat Pengajuan</x-button>@endif
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="pengajuan kematian" />
            <div class="flex w-full flex-wrap gap-3 sm:w-auto">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIK, no. KK..." label="Cari pengajuan" loading-target="search" wrapper-class="w-full sm:w-72" />
                <x-filter.select wire:model.live="statusFilter" label="Filter status"><option value="">Semua status</option><option value="PENDING">Menunggu Verifikasi</option><option value="VERIFIED">Menunggu Tanda Tangan</option><option value="APPROVED">Diterbitkan</option><option value="REJECTED">Perlu Perbaikan</option></x-filter.select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full">
                <thead><tr class="bg-stone-50/70 text-left"><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Penduduk</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Peristiwa</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Pelapor</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Status</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wide text-stone-500">Aksi</th></tr></thead>
                <tbody>
                @forelse ($table['rows'] as $registration)
                    <tr class="border-t border-stone-100 transition hover:bg-emerald-50/40">
                        <td class="px-5 py-4"><p class="font-bold text-stone-800">{{ $registration->resident->full_name }}</p><p class="mt-0.5 text-xs tabular-nums text-stone-400">{{ \App\Support\SensitiveData::maskIdentifier($registration->resident->nik) }} · KK {{ \App\Support\SensitiveData::maskIdentifier($registration->resident->family_card_number) }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $registration->death_place }}, {{ $registration->death_date->format('d/m/Y') }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $causeOptions[$registration->cause_category] }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $registration->reporter_name }}</p><p class="mt-0.5 text-xs text-stone-400">{{ str($registration->reporter_relationship)->headline() }}</p></td>
                        <td class="px-5 py-4"><x-workflow-status :status="$registration->status" context="population_letter" :label="['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Diterbitkan','REJECTED'=>'Perlu Perbaikan'][$registration->status]" /><x-letter-workflow-progress :source="$registration" :compact="true" /></td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-2"><x-button variant="soft" size="sm" wire:click="openDetail('{{ $registration->uid }}')">Detail</x-button>@if(($registration->status === 'PENDING' && app(\App\Support\LetterWorkflow::class)->canAct(auth()->user(), $registration, 'verify')) || ($registration->status === 'VERIFIED' && app(\App\Support\LetterWorkflow::class)->canAct(auth()->user(), $registration, 'sign')))<x-button variant="primary" size="sm" wire:click="openReview('{{ $registration->uid }}')">{{ $registration->status === 'PENDING' ? 'Verifikasi' : 'Tanda Tangani' }}</x-button>@endif @if($registration->status === 'REJECTED' && $canUpdate)<x-button variant="warning" size="sm" wire:click="openEdit('{{ $registration->uid }}')">Perbaiki</x-button>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-16 text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-stone-100 text-stone-500"><x-icon name="file" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-700">Belum ada pengajuan kematian</p><p class="mt-1 text-sm text-stone-400">Mulai dengan membuat pengajuan pertama.</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($table['lastPage'] > 1)<div class="flex items-center justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="soft" size="sm" wire:click="previousPage" :disabled="$table['page'] === 1">Sebelumnya</x-button><x-button variant="soft" size="sm" wire:click="nextPage" :disabled="$table['page'] === $table['lastPage']">Berikutnya</x-button></div></div>@endif
    </section>

    @if ($formOpen)
        <x-modal maxWidth="max-w-4xl">
            @include('livewire.partials.death-registration-form', ['fullPage' => false])
        </x-modal>
    @endif
    @endif

    @if ($detail)
        <x-modal maxWidth="max-w-3xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><div class="flex items-center gap-2"><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $detail->letter_number ?: $detail->registration_number }}</p><x-workflow-status :status="$detail->status" context="population_letter" :label="['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Diterbitkan','REJECTED'=>'Perlu Perbaikan'][$detail->status]" /></div><h3 class="mt-2 text-xl font-bold text-stone-900">{{ $detail->resident->full_name }}</h3><p class="mt-1 text-sm text-stone-500">NIK {{ $detail->resident->nik }} · KK {{ $detail->resident->family_card_number }}</p></div><button type="button" wire:click="closeDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6"><div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">Meninggal:</span> {{ $detail->death_place }}, {{ $detail->death_date->format('d/m/Y') }}{{ $detail->death_time ? ' pukul '.substr($detail->death_time, 0, 5) : '' }}</p><p><span class="font-bold">Kategori:</span> {{ $causeOptions[$detail->cause_category] }}</p><p class="sm:col-span-2"><span class="font-bold">Penyebab:</span> {{ $detail->death_cause }}</p><p><span class="font-bold">Pelapor:</span> {{ $detail->reporter_name }}@if($detail->reporter_nik) (NIK {{ \App\Support\SensitiveData::maskIdentifier($detail->reporter_nik) }})@endif @if($detail->reporterResident)<span class="ml-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[0.65rem] font-bold text-emerald-700 ring-1 ring-emerald-100">Warga Terdaftar</span>@endif</p><p><span class="font-bold">Akta:</span> {{ $detail->death_certificate_number ?: 'Belum diterbitkan' }}</p></div><x-letter-workflow-progress :source="$detail" />@if($detail->status === 'REJECTED')<div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Catatan Perbaikan</p><p class="mt-1">{{ $detail->review_note }}</p></div>@endif @if($detail->status === 'APPROVED')<div class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800"><p class="font-bold">Surat Keterangan Kematian siap dicetak</p><p class="mt-1">Status penduduk telah otomatis diperbarui menjadi Meninggal Dunia (tersimpan pada tab Meninggal di Data Penduduk), dicatat ke Buku Mutasi, dan akun warga dinonaktifkan.</p></div>@endif</div>
            <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>@if($detail->status === 'APPROVED')<x-button :href="route('death-registrations.print', $detail->uid)" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak Surat Kematian</x-button>@endif</div>
        </x-modal>
    @endif

    @if ($review)
        <x-modal maxWidth="max-w-2xl">
            <div class="flex items-center justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $review->status === 'PENDING' ? 'Verifikasi Pengajuan Surat' : 'Penandatanganan Surat' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $review->resident->full_name }}</h3></div><button type="button" wire:click="closeReview" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="space-y-4 p-5"><div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">NIK:</span> {{ $review->resident->nik }}</p><p><span class="font-bold">Nomor KK:</span> {{ $review->resident->family_card_number }}</p><p><span class="font-bold">Meninggal:</span> {{ $review->death_place }}, {{ $review->death_date->format('d/m/Y') }}</p><p><span class="font-bold">Pelapor:</span> {{ $review->reporter_name }}</p><p class="sm:col-span-2"><span class="font-bold">Penyebab:</span> {{ $review->death_cause }}</p></div><div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800"><p class="font-bold">Dampak persetujuan</p><p class="mt-1">Saat disetujui &amp; ditandatangani Kepala Desa, Surat Keterangan Kematian siap dicetak dan status penduduk otomatis diperbarui menjadi Meninggal Dunia (data tetap tersimpan sebagai arsip di tab Meninggal, akun warga dinonaktifkan, dan Kepala Keluarga disesuaikan).</p></div><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan penolakan</span><x-textarea rows="3" wire:model="reviewNote" />@error('reviewNote')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div>
            <x-approval-decision :review="$review" :can-verify="$canVerify" :can-approve="$canApprove" />
        </x-modal>
    @endif
</div>
