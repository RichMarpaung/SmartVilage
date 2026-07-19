<div class="space-y-6">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Mutasi penduduk tidak dapat diproses" />

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Pengajuan', 'value' => $stats['total'], 'icon' => 'settings', 'classes' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Menunggu Verifikasi', 'value' => $stats['pending'], 'icon' => 'clock', 'classes' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Disetujui', 'value' => $stats['approved'], 'icon' => 'check', 'classes' => 'bg-sky-50 text-sky-600'],
            ['label' => 'Ditolak', 'value' => $stats['rejected'], 'icon' => 'close', 'classes' => 'bg-rose-50 text-rose-600'],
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
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Mutasi Penduduk</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Ajukan koreksi data pribadi, perubahan hubungan keluarga, atau perpindahan alamat. Data resmi berubah setelah pengajuan disetujui.</p>
            </div>
            @if ($canUpdate)
                <div class="flex flex-wrap gap-2">
                    <x-button variant="soft" wire:click="openCreate('PERSONAL_DATA')">Data Pribadi</x-button>
                    <x-button variant="soft" wire:click="openCreate('FAMILY_STATUS')">Hubungan Keluarga</x-button>
                    <x-button wire:click="openCreate('ADDRESS')"><x-icon name="map" class="h-4 w-4" /> Perubahan Alamat</x-button>
                </div>
            @endif
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="pengajuan mutasi" />
            <div class="flex w-full flex-wrap gap-3 sm:w-auto">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIK, no. KK..." label="Cari mutasi" loading-target="search" wrapper-class="w-full sm:w-72" />
                <x-filter.select wire:model.live="categoryFilter" label="Filter jenis"><option value="">Semua jenis</option>@foreach($categories as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select>
                <x-filter.select wire:model.live="statusFilter" label="Filter status"><option value="">Semua status</option><option value="PENDING">Menunggu</option><option value="APPROVED">Disetujui</option><option value="REJECTED">Ditolak</option></x-filter.select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full">
                <thead><tr class="bg-stone-50/70 text-left"><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Penduduk</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Jenis Mutasi</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Diajukan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-stone-500">Status</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wide text-stone-500">Aksi</th></tr></thead>
                <tbody>
                @forelse ($table['rows'] as $request)
                    @php($statusStyle = ['PENDING' => 'bg-amber-50 text-amber-700', 'APPROVED' => 'bg-emerald-50 text-emerald-700', 'REJECTED' => 'bg-rose-50 text-rose-700'][$request->status])
                    <tr class="border-t border-stone-100 transition hover:bg-emerald-50/40">
                        <td class="px-5 py-4"><p class="font-bold text-stone-800">{{ $request->resident->full_name }}</p><p class="mt-0.5 text-xs tabular-nums text-stone-400">{{ $request->resident->nik }} · KK {{ $request->resident->family_card_number }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $categories[$request->category] }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $request->resident->village?->name }}</p></td>
                        <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-700">{{ $request->created_at->format('d/m/Y H:i') }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $request->submitter?->name }}</p></td>
                        <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyle }}">{{ ['PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak'][$request->status] }}</span></td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-2"><x-button variant="soft" size="sm" wire:click="openDetail('{{ $request->uid }}')">Detail</x-button>@if($request->status === 'PENDING' && $canReview)<x-button size="sm" wire:click="openReview('{{ $request->uid }}')">Verifikasi</x-button>@endif @if($request->status === 'REJECTED' && $canUpdate)<x-button variant="warning" size="sm" wire:click="openRetry('{{ $request->uid }}')">Ajukan Ulang</x-button>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-16 text-center"><span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-stone-100 text-stone-500"><x-icon name="settings" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-700">Belum ada pengajuan mutasi</p><p class="mt-1 text-sm text-stone-400">Pilih jenis perubahan untuk membuat pengajuan pertama.</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($table['lastPage'] > 1)<div class="flex items-center justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="soft" size="sm" wire:click="previousPage" :disabled="$table['page'] === 1">Sebelumnya</x-button><x-button variant="soft" size="sm" wire:click="nextPage" :disabled="$table['page'] === $table['lastPage']">Berikutnya</x-button></div></div>@endif
    </section>

    @if ($formOpen)
        <x-modal maxWidth="max-w-4xl">
            <form wire:submit="save">
                <div class="flex items-center justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Pengajuan Mutasi</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $categories[$category] }}</h3></div><button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button></div>
                <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    @if($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Pengajuan belum dapat dikirim</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

                    <section class="rounded-3xl border border-stone-100 bg-stone-50/70 p-4 sm:p-5">
                        <div class="mb-4"><h4 class="font-bold text-stone-800">1. Pilih Penduduk</h4><p class="text-xs text-stone-400">Pencarian dimuat bertahap agar tetap cepat pada data penduduk yang besar.</p></div>
                        <x-searchable-select label="Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$mutationForm['resident_id']" placeholder="Ketik nama, NIK, atau nomor KK..." empty-text="Penduduk tidak ditemukan atau masih memiliki pengajuan aktif." />
                        @error('mutationForm.resident_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </section>

                    @if($mutationForm['resident_id'])
                        <section class="rounded-3xl border border-stone-100 p-4 sm:p-5">
                            <div class="mb-4"><h4 class="font-bold text-stone-800">2. Data Perubahan</h4><p class="text-xs text-stone-400">Ubah hanya data yang sesuai dengan dokumen pendukung.</p></div>
                            @if($category === 'PERSONAL_DATA')
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Nama Lengkap</span><x-input wire:model="mutationForm.full_name" />@error('mutationForm.full_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input wire:model="mutationForm.birth_place" /></label>
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="mutationForm.birth_date" /></label>
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Agama/Kepercayaan</span><x-select wire:model="mutationForm.religion"><option value="">Belum diisi</option>@foreach($religionOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Pekerjaan</span><x-input wire:model="mutationForm.occupation" /></label>
                                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Pendidikan</span><x-select wire:model="mutationForm.education"><option value="">Belum diisi</option>@foreach($educationOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                </div>
                            @elseif($category === 'FAMILY_STATUS')
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Perkawinan</span><x-select wire:model.live="mutationForm.marital_status">@foreach($maritalOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Pencatatan Perkawinan</span><x-select wire:model="mutationForm.marriage_registration_status">@foreach($marriageRegistrationOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan dalam Keluarga</span><x-select wire:model="mutationForm.family_relationship">@foreach($relationshipOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select><p class="mt-2 text-xs text-stone-400">Jika dijadikan kepala keluarga, kepala keluarga lama pada nomor KK yang sama akan disesuaikan saat pengajuan disetujui.</p></label>
                                </div>
                            @else
                                <div class="space-y-4">
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Sekarang</span><x-textarea rows="3" wire:model="mutationForm.current_address" />@error('mutationForm.current_address')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                    <x-searchable-select label="Desa/Kelurahan" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$mutationForm['village_id']" placeholder="Ketik minimal 2 karakter..." empty-text="Desa/kelurahan tidak ditemukan dalam cakupan Anda." />
                                    @error('mutationForm.village_id')<span class="block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Dusun</span><x-select wire:model.live="mutationForm.hamlet_id"><option value="">Belum ditentukan</option>@foreach($hamletOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('mutationForm.hamlet_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                        <label><span class="mb-2 block text-sm font-bold text-stone-700">RT/RW</span><x-select wire:model="mutationForm.neighborhood_unit_id"><option value="">Belum ditentukan</option>@foreach($neighborhoodOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('mutationForm.neighborhood_unit_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                    </div>
                                </div>
                            @endif
                        </section>
                    @endif
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5"><div>@if($errors->any())<p class="max-w-md text-sm font-semibold text-rose-600">{{ $errors->first() }} Periksa kolom bertanda merah.</p>@else<p class="text-xs text-stone-400">Data penduduk tetap seperti semula sampai pengajuan disetujui.</p>@endif</div><div class="flex gap-3"><x-button variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">Ajukan Mutasi</span><span wire:loading wire:target="save">Mengirim...</span></x-button></div></div>
            </form>
        </x-modal>
    @endif

    @if ($detail)
        @php($statusStyle = ['PENDING' => 'bg-amber-50 text-amber-700', 'APPROVED' => 'bg-emerald-50 text-emerald-700', 'REJECTED' => 'bg-rose-50 text-rose-700'][$detail->status])
        <x-modal maxWidth="max-w-3xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><div class="flex items-center gap-2"><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $categories[$detail->category] }}</p><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyle }}">{{ ['PENDING'=>'Menunggu','APPROVED'=>'Disetujui','REJECTED'=>'Ditolak'][$detail->status] }}</span></div><h3 class="mt-2 text-xl font-bold text-stone-900">{{ $detail->resident->full_name }}</h3><p class="mt-1 text-sm text-stone-500">NIK {{ $detail->resident->nik }} · KK {{ $detail->resident->family_card_number }}</p></div><button type="button" wire:click="closeDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5 sm:p-6">
                <div class="overflow-hidden rounded-2xl border border-stone-100"><div class="grid grid-cols-[1.1fr_1fr_1fr] bg-stone-50 px-4 py-3 text-xs font-bold uppercase tracking-wide text-stone-500"><span>Data</span><span>Sebelum</span><span>Usulan</span></div>@foreach($detailRows as $row)<div class="grid grid-cols-[1.1fr_1fr_1fr] gap-3 border-t border-stone-100 px-4 py-3 text-sm"><span class="font-bold text-stone-700">{{ $row['label'] }}</span><span class="text-stone-500">{{ $row['before'] }}</span><span class="font-semibold text-emerald-700">{{ $row['after'] }}</span></div>@endforeach</div>
                @if($detail->status === 'REJECTED')<div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Alasan Penolakan</p><p class="mt-1">{{ $detail->review_note }}</p></div>@endif
            </div>
            <div class="flex justify-end border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button></div>
        </x-modal>
    @endif

    @if ($review)
        <x-modal maxWidth="max-w-3xl">
            <div class="flex items-center justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Verifikasi {{ $categories[$review->category] }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $review->resident->full_name }}</h3></div><button type="button" wire:click="closeReview" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5">
                <div class="overflow-hidden rounded-2xl border border-stone-100"><div class="grid grid-cols-[1.1fr_1fr_1fr] bg-stone-50 px-4 py-3 text-xs font-bold uppercase tracking-wide text-stone-500"><span>Data</span><span>Sebelum</span><span>Usulan</span></div>@foreach($reviewRows as $row)<div class="grid grid-cols-[1.1fr_1fr_1fr] gap-3 border-t border-stone-100 px-4 py-3 text-sm"><span class="font-bold text-stone-700">{{ $row['label'] }}</span><span class="text-stone-500">{{ $row['before'] }}</span><span class="font-semibold text-emerald-700">{{ $row['after'] }}</span></div>@endforeach</div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800"><p class="font-bold">Dampak persetujuan</p><p class="mt-1">Nilai usulan di atas langsung menjadi data aktif penduduk. Pastikan sudah sesuai dokumen pendukung.</p></div>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan penolakan</span><x-textarea rows="3" wire:model="reviewNote" placeholder="Wajib diisi jika pengajuan ditolak" />@error('reviewNote')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
            </div>
            <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeReview">Batal</x-button><x-button variant="danger" wire:click="reject">Tolak</x-button><x-button wire:click="approve"><x-icon name="check" class="h-4 w-4" /> Setujui Perubahan</x-button></div>
        </x-modal>
    @endif
</div>
