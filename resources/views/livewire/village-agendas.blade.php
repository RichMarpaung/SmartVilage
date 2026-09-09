<div class="space-y-5">
    @php
        $statusLabels = ['DRAFT' => 'Draf', 'SCHEDULED' => 'Terjadwal', 'IN_PROGRESS' => 'Berlangsung', 'COMPLETED' => 'Selesai', 'CANCELLED' => 'Dibatalkan'];
        $levelLabels = ['VILLAGE' => 'Desa', 'DISTRICT' => 'Kecamatan', 'REGENCY' => 'Kabupaten'];
    @endphp
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <header class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Administrasi Desa</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">Agenda Desa</h2>
                <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">Kelola musyawarah, rapat, jadwal pelayanan, agenda Kepala Desa, serta agenda Kecamatan dan Kabupaten.</p>
            </div>
            @if($canCreate)<x-button wire:click="openCreate"><x-icon name="calendar" class="h-4 w-4" /> Buat Agenda</x-button>@endif
        </header>

        <x-toast :notice="$notice" />

        <x-filter.bar class="border-t border-stone-100">
            <x-filter.summary :total="$agendas->total()" :from="$agendas->firstItem() ?? 0" :to="$agendas->lastItem() ?? 0" />
        </x-filter.bar>
        <x-filter.bar>
            <div class="min-w-[15rem] flex-1"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari judul atau lokasi..." label="Cari agenda" loading-target="search" /></div>
            <div class="w-full sm:w-48"><x-filter.select wire:model.live="agendaType" label="Jenis agenda"><option value="">Semua jenis</option>@foreach($agendaTypes as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select></div>
            <div class="w-full sm:w-44"><x-filter.select wire:model.live="ownerLevel" label="Asal agenda"><option value="">Semua asal</option>@foreach($levelLabels as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select></div>
            <div class="w-full sm:w-44"><x-filter.select wire:model.live="status" label="Status agenda"><option value="">Semua status</option>@foreach($statusLabels as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select></div>
        </x-filter.bar>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Waktu</th><th class="px-4 py-3">Jenis & Agenda</th><th class="px-4 py-3">Asal</th><th class="px-4 py-3">Penanggung Jawab</th><th class="px-4 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($agendas as $agenda)
                        <tr class="odd:bg-white even:bg-stone-50/35 hover:bg-emerald-50/30">
                            <td class="whitespace-nowrap px-5 py-4"><p class="font-bold text-stone-800">{{ $agenda->starts_at->translatedFormat('d M Y') }}</p><p class="mt-1 text-xs text-stone-400">{{ $agenda->starts_at->format('H:i') }}{{ $agenda->ends_at ? '–'.$agenda->ends_at->format('H:i') : '' }}</p></td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[.68rem] font-bold text-emerald-700">{{ $agenda->typeLabel() }}</span><p class="mt-2 font-bold text-stone-900">{{ $agenda->title }}</p><p class="mt-1 text-xs text-stone-400">{{ $agenda->location ?: 'Lokasi belum ditentukan' }}</p></td>
                            <td class="px-4 py-4 text-stone-600">{{ $agenda->ownerLabel() }}</td>
                            <td class="px-4 py-4 font-semibold text-stone-700">{{ $agenda->responsibleUser->name }}</td>
                            <td class="px-4 py-4"><x-workflow-status :status="$agenda->status" context="agenda" :label="$statusLabels[$agenda->status] ?? $agenda->status" compact /></td>
                            <td class="px-5 py-4 text-right"><x-button size="sm" variant="secondary" wire:click="showDetail('{{ $agenda->uid }}')">Detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-16 text-center"><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-stone-100 text-stone-400"><x-icon name="calendar" class="h-6 w-6" /></span><p class="mt-4 font-bold text-stone-700">Belum ada agenda</p><p class="mx-auto mt-1 max-w-md text-sm text-stone-400">Agenda yang sesuai dengan pencarian dan cakupan wilayah Anda akan tampil di sini.</p>@if($canCreate)<x-button class="mt-5" wire:click="openCreate"><x-icon name="plus" class="h-4 w-4" /> Buat Agenda Pertama</x-button>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-col gap-3 border-t border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $agendas->currentPage() }}</span> dari <span class="tabular-nums">{{ $agendas->lastPage() }}</span></p>
            <div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$agendas->onFirstPage()">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="!$agendas->hasMorePages()">Berikutnya</x-button></div>
        </footer>
    </section>

    @if($detail)
        <x-modal maxWidth="max-w-3xl">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                <div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">{{ $detail->typeLabel() }} · {{ $detail->ownerLabel() }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detail->starts_at->translatedFormat('l, d F Y · H:i') }}</p></div>
                <x-button variant="ghost" size="sm" wire:click="$set('detailUid', null)" aria-label="Tutup detail" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
            </header>
            <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if(!$canManageDetail && $detail->ownerLevel() !== 'VILLAGE')<div class="rounded-2xl border border-sky-100 bg-sky-50 p-4 text-sm text-sky-800"><p class="font-bold">Agenda dari instansi induk</p><p class="mt-1">Agenda ini berlaku untuk wilayah Anda dan hanya dapat diubah oleh {{ $detail->ownerLabel() }}.</p></div>@endif
                <dl class="grid gap-4 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><div><dt class="text-xs font-bold uppercase text-stone-400">Status</dt><dd class="mt-1 font-bold">{{ $statusLabels[$detail->status] ?? $detail->status }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Penanggung jawab</dt><dd class="mt-1 font-bold">{{ $detail->responsibleUser->name }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Lokasi</dt><dd class="mt-1">{{ $detail->location ?: 'Belum ditentukan' }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Reminder</dt><dd class="mt-1">{{ $detail->reminders->where('status','SENT')->count() }}/{{ $detail->reminders->count() }} terkirim</dd></div>@if($detail->description)<div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-stone-400">Deskripsi</dt><dd class="mt-1 whitespace-pre-line leading-6">{{ $detail->description }}</dd></div>@endif</dl>
                @if($detail->outcome)<div class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800"><p class="font-bold">Hasil kegiatan</p><p class="mt-1 whitespace-pre-line">{{ $detail->outcome }}</p></div>@endif
                @if($detail->cancellation_reason)<div class="rounded-2xl bg-rose-50 p-4 text-sm text-rose-800"><p class="font-bold">Alasan pembatalan</p><p class="mt-1">{{ $detail->cancellation_reason }}</p></div>@endif
                @if($canManageDetail && $detail->status==='IN_PROGRESS')<label><span class="mb-2 block text-sm font-bold text-stone-700">Hasil kegiatan</span><x-textarea wire:model="outcome" rows="3" placeholder="Catat hasil atau keputusan kegiatan..." />@error('outcome')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endif
                @if($canManageDetail && in_array($detail->status,['DRAFT','SCHEDULED','IN_PROGRESS'],true))<label><span class="mb-2 block text-sm font-bold text-stone-700">Alasan pembatalan</span><x-textarea wire:model="cancellationReason" rows="2" placeholder="Wajib diisi jika agenda dibatalkan" />@error('cancellationReason')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endif
            </div>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-stone-100 p-5 sm:px-6">
                <x-button variant="secondary" wire:click="$set('detailUid', null)">Tutup</x-button>
                @if($canManageDetail && $detail->status==='DRAFT')<x-button variant="secondary" wire:click="openEdit">Ubah Draft</x-button><x-button wire:click="schedule">Jadwalkan & Buat Reminder</x-button>@endif
                @if($canManageDetail && $detail->status==='SCHEDULED')<x-button wire:click="start">Mulai Kegiatan</x-button>@endif
                @if($canManageDetail && $detail->status==='IN_PROGRESS')<x-button wire:click="complete">Selesaikan</x-button>@endif
                @if($canManageDetail && in_array($detail->status,['DRAFT','SCHEDULED','IN_PROGRESS'],true))<x-button variant="danger" wire:click="cancel">Batalkan</x-button>@endif
            </footer>
        </x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Administrasi Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Ubah Draft Agenda' : 'Buat Agenda' }}</h3><p class="mt-1 text-sm text-stone-500">Atur jenis, cakupan, waktu, dan penanggung jawab agenda.</p></div><x-button variant="ghost" size="sm" wire:click="$set('formOpen', false)" aria-label="Tutup form" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid max-h-[68vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Agenda</span><x-select wire:model.live="form.agenda_type" :disabled="(bool) $editingUid"><option value="">Pilih jenis agenda</option>@foreach($allowedAgendaTypes as $value)<option value="{{ $value }}">{{ $agendaTypes[$value] }}</option>@endforeach</x-select>@error('form.agenda_type')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @if($requiresOwnerSelection && !$editingUid)
                        <div class="sm:col-span-2"><x-searchable-select label="Wilayah Pemilik" search-model="ownerSearch" select-action="selectOwner" :options="$ownerOptions" :search-value="$ownerSearch" :selected-value="data_get($form, 'village_id') ?: data_get($form, 'district_id') ?: data_get($form, 'regency_id')" placeholder="Cari desa, kecamatan, atau kabupaten..." empty-text="Wilayah tidak ditemukan." />@error('form.village_id')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror @error('form.district_id')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror @error('form.regency_id')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    @else
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Wilayah Pemilik</span><x-input :value="$selectedOwnerLabel" disabled /></label>
                    @endif
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Judul</span><x-input wire:model="form.title" placeholder="Nama kegiatan" />@error('form.title')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi</span><x-textarea wire:model="form.description" rows="4" placeholder="Tujuan atau keterangan kegiatan" /></label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Lokasi</span><x-input wire:model="form.location" placeholder="Lokasi kegiatan" /></label>
                    <div><x-searchable-select label="Penanggung Jawab" search-model="responsibleSearch" select-action="selectResponsible" :options="$responsibleOptions" :search-value="$responsibleSearch" :selected-value="data_get($form, 'responsible_user_id')" placeholder="Cari pengguna aktif..." option-icon="user" empty-text="Pengguna aktif tidak ditemukan pada wilayah ini." />@error('form.responsible_user_id')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Mulai</span><x-input type="datetime-local" wire:model="form.starts_at" />@error('form.starts_at')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Selesai</span><x-input type="datetime-local" wire:model="form.ends_at" />@error('form.ends_at')<span class="mt-1 text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 p-5 sm:flex-row sm:justify-end sm:px-6"><x-button type="button" variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="h-4 w-4" /> Simpan Draft</x-button></footer>
            </form>
        </x-modal>
    @endif
</div>
