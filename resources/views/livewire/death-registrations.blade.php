<div class="space-y-6">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Pengajuan kematian tidak dapat diproses" />

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Pengajuan', 'value' => $stats['total'], 'icon' => 'file', 'classes' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Menunggu Verifikasi', 'value' => $stats['pending'], 'icon' => 'clock', 'classes' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Menunggu Kepala Desa', 'value' => $stats['verified'], 'icon' => 'shield', 'classes' => 'bg-sky-50 text-sky-600'],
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
                <x-filter.select wire:model.live="statusFilter" label="Filter status"><option value="">Semua status</option><option value="PENDING">Menunggu Verifikasi</option><option value="VERIFIED">Menunggu Kepala Desa</option><option value="APPROVED">Surat siap</option><option value="REJECTED">Ditolak</option></x-filter.select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full">
                <thead><tr class="bg-stone-50/70 text-left"><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Penduduk</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Peristiwa</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Pelapor</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Status</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wide text-stone-500">Aksi</th></tr></thead>
                <tbody>
                @forelse ($table['rows'] as $registration)
                    @php($statusStyle = ['PENDING' => 'bg-amber-50 text-amber-700', 'VERIFIED' => 'bg-sky-50 text-sky-700', 'APPROVED' => 'bg-emerald-50 text-emerald-700', 'REJECTED' => 'bg-rose-50 text-rose-700'][$registration->status])
                    <tr class="border-t border-stone-100 transition hover:bg-emerald-50/40">
                        <td class="px-5 py-4"><p class="font-bold text-stone-800">{{ $registration->resident->full_name }}</p><p class="mt-0.5 text-xs tabular-nums text-stone-400">{{ $registration->resident->nik }} · KK {{ $registration->resident->family_card_number }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $registration->death_place }}, {{ $registration->death_date->format('d/m/Y') }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $causeOptions[$registration->cause_category] }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $registration->reporter_name }}</p><p class="mt-0.5 text-xs text-stone-400">{{ str($registration->reporter_relationship)->headline() }}</p></td>
                        <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyle }}">{{ ['PENDING' => 'Menunggu Verifikasi', 'VERIFIED' => 'Menunggu Kepala Desa', 'APPROVED' => 'Surat siap', 'REJECTED' => 'Ditolak'][$registration->status] }}</span></td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-2"><x-button variant="soft" size="sm" wire:click="openDetail('{{ $registration->uid }}')">Detail</x-button>@if(($registration->status === 'PENDING' && $canVerify) || ($registration->status === 'VERIFIED' && $canApprove))<x-button variant="primary" size="sm" wire:click="openReview('{{ $registration->uid }}')">{{ $registration->status === 'PENDING' ? 'Verifikasi' : 'Setujui' }}</x-button>@endif @if($registration->status === 'REJECTED' && $canUpdate)<x-button variant="warning" size="sm" wire:click="openEdit('{{ $registration->uid }}')">Perbaiki</x-button>@endif</div></td>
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
            <form wire:submit="save">
                <div class="flex items-center justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $editingUid ? 'Perbaiki Pengajuan' : 'Pengajuan Baru' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">Surat Keterangan Kematian</h3></div><button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button></div>
                <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    @if($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Pengajuan belum dapat dikirim</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

                    <section class="rounded-3xl border border-stone-100 bg-stone-50/70 p-4 sm:p-5">
                        <div class="mb-4"><h4 class="font-bold text-stone-800">1. Data Penduduk</h4><p class="text-xs text-stone-400">Cari penduduk terverifikasi berdasarkan nama, NIK, atau nomor KK.</p></div>
                        <x-searchable-select label="Penduduk yang Meninggal" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$deathForm['resident_id']" placeholder="Ketik nama, NIK, atau nomor KK..." empty-text="Penduduk tidak ditemukan atau sudah memiliki pengajuan kematian." />
                        @error('deathForm.resident_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </section>

                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
                        <div class="mb-4"><h4 class="font-bold text-stone-800">2. Peristiwa Kematian</h4><p class="text-xs text-stone-400">Isi berdasarkan keterangan keluarga atau tenaga kesehatan.</p></div>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Meninggal</span><x-input type="date" wire:model="deathForm.death_date" />@error('deathForm.death_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Waktu Meninggal</span><x-input type="time" wire:model="deathForm.death_time" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Meninggal</span><x-input wire:model="deathForm.death_place" />@error('deathForm.death_place')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori Penyebab</span><x-select wire:model="deathForm.cause_category">@foreach($causeOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Penyebab Kematian</span><x-textarea rows="2" wire:model="deathForm.death_cause" />@error('deathForm.death_cause')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Pemeriksa/Penerang</span><x-input wire:model="deathForm.certifier_name" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Surat Medis</span><x-input wire:model="deathForm.medical_certificate_number" /></label>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
                        <div class="mb-4"><h4 class="font-bold text-stone-800">3. {{ $isCitizen ? 'Data Pelapor' : 'Pelapor & Data Dukcapil' }}</h4><p class="text-xs text-stone-400">{{ $isCitizen ? 'Identitas pelapor mengikuti akun masyarakat yang sedang digunakan.' : 'Nomor akta hanya diisi apabila sudah diterbitkan Dukcapil.' }}</p></div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Pelapor</span><x-input wire:model="deathForm.reporter_name" :disabled="$isCitizen" />@error('deathForm.reporter_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">NIK Pelapor</span><x-input wire:model="deathForm.reporter_nik" inputmode="numeric" maxlength="16" :disabled="$isCitizen" />@error('deathForm.reporter_nik')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Pelapor</span><x-select wire:model="deathForm.reporter_relationship"><option value="SPOUSE">Suami/Istri</option><option value="CHILD">Anak</option><option value="PARENT">Orang Tua</option><option value="FAMILY">Keluarga</option><option value="OTHER">Lainnya</option></x-select></label>
                            @unless($isCitizen)<label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Akta Kematian</span><x-input wire:model="deathForm.death_certificate_number" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Akta</span><x-input type="date" wire:model="deathForm.death_certificate_date" /></label>@endunless
                        </div>
                    </section>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5"><div>@if($errors->any())<p class="max-w-md text-sm font-semibold text-rose-600">{{ $errors->first() }} Periksa kolom bertanda merah.</p>@else<p class="text-xs text-stone-400">Persetujuan menerbitkan surat desa, bukan Akta Kematian Dukcapil.</p>@endif</div><div class="flex gap-3"><x-button variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">{{ $editingUid ? 'Ajukan Kembali' : 'Ajukan Surat' }}</span><span wire:loading wire:target="save">Mengirim...</span></x-button></div></div>
            </form>
        </x-modal>
    @endif

    @if ($detail)
        @php($statusStyle = ['PENDING' => 'bg-amber-50 text-amber-700', 'VERIFIED' => 'bg-sky-50 text-sky-700', 'APPROVED' => 'bg-emerald-50 text-emerald-700', 'REJECTED' => 'bg-rose-50 text-rose-700'][$detail->status])
        <x-modal maxWidth="max-w-3xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><div class="flex items-center gap-2"><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $detail->registration_number }}</p><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyle }}">{{ ['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Kepala Desa','APPROVED'=>'Surat siap','REJECTED'=>'Ditolak'][$detail->status] }}</span></div><h3 class="mt-2 text-xl font-bold text-stone-900">{{ $detail->resident->full_name }}</h3><p class="mt-1 text-sm text-stone-500">NIK {{ $detail->resident->nik }} · KK {{ $detail->resident->family_card_number }}</p></div><button type="button" wire:click="closeDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6"><div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">Meninggal:</span> {{ $detail->death_place }}, {{ $detail->death_date->format('d/m/Y') }}{{ $detail->death_time ? ' pukul '.substr($detail->death_time, 0, 5) : '' }}</p><p><span class="font-bold">Kategori:</span> {{ $causeOptions[$detail->cause_category] }}</p><p class="sm:col-span-2"><span class="font-bold">Penyebab:</span> {{ $detail->death_cause }}</p><p><span class="font-bold">Pelapor:</span> {{ $detail->reporter_name }}</p><p><span class="font-bold">Akta:</span> {{ $detail->death_certificate_number ?: 'Belum diterbitkan' }}</p></div>@if($detail->status === 'REJECTED')<div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Alasan Penolakan</p><p class="mt-1">{{ $detail->review_note }}</p></div>@endif @if($detail->status === 'APPROVED')<div class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800"><p class="font-bold">Surat Keterangan Kematian siap dicetak</p><p class="mt-1">Status Data Penduduk tidak diubah otomatis sampai ada pencatatan resmi Dukcapil.</p></div>@endif</div>
            <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>@if($detail->status === 'APPROVED')<x-button :href="route('death-registrations.print', $detail->uid)" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak Surat Kematian</x-button>@endif</div>
        </x-modal>
    @endif

    @if ($review)
        <x-modal maxWidth="max-w-2xl">
            <div class="flex items-center justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $review->status === 'PENDING' ? 'Verifikasi Pengajuan Surat' : 'Persetujuan Kepala Desa' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $review->resident->full_name }}</h3></div><button type="button" wire:click="closeReview" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="space-y-4 p-5"><div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold">NIK:</span> {{ $review->resident->nik }}</p><p><span class="font-bold">Nomor KK:</span> {{ $review->resident->family_card_number }}</p><p><span class="font-bold">Meninggal:</span> {{ $review->death_place }}, {{ $review->death_date->format('d/m/Y') }}</p><p><span class="font-bold">Pelapor:</span> {{ $review->reporter_name }}</p><p class="sm:col-span-2"><span class="font-bold">Penyebab:</span> {{ $review->death_cause }}</p></div><div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800"><p class="font-bold">Dampak persetujuan</p><p class="mt-1">Surat Keterangan Kematian siap dicetak. Status penduduk dan Akta Kematian tidak diubah otomatis.</p></div><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan penolakan</span><x-textarea rows="3" wire:model="reviewNote" />@error('reviewNote')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div>
            <x-approval-decision :review="$review" :can-verify="$canVerify" :can-approve="$canApprove" />
        </x-modal>
    @endif
</div>
