<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">Administrasi Desa</p>
                <h2 class="mt-1 text-2xl font-bold text-stone-900">Surat Masuk</h2>
                <p class="mt-1 text-sm text-stone-500">Registrasi, disposisi, tindak lanjut, dan arsip surat dalam satu riwayat.</p>
            </div>
            @if ($canCreate)
                <x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Catat Surat Masuk</x-button>
            @endif
        </div>

        @if ($notice)
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>
        @endif

        <x-filter.bar class="mt-5"><x-filter.summary :total="$letters->total()" :from="$letters->firstItem() ?? 0" :to="$letters->lastItem() ?? 0" noun="surat masuk" /></x-filter.bar>
        <x-filter.bar>
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, pengirim, atau perihal..." label="Cari surat masuk" loading-target="search" />
            <x-filter.select wire:model.live="status" label="Filter status surat masuk">
                <option value="">Semua status</option>
                @foreach (['RECEIVED' => 'Diterima', 'REGISTERED' => 'Teregistrasi', 'DISPOSITIONED' => 'Didisposisikan', 'IN_PROGRESS' => 'Diproses', 'COMPLETED' => 'Selesai', 'ARCHIVED' => 'Diarsipkan'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filter.select>
        </x-filter.bar>

        <div class="mt-5 overflow-x-auto border-t border-stone-100">
            <table class="min-w-full divide-y divide-stone-100 text-sm">
                <thead class="bg-stone-50 text-left text-xs font-bold uppercase tracking-wide text-stone-500">
                    <tr><th class="px-4 py-3">Agenda</th><th class="px-4 py-3">Surat/Pengirim</th><th class="px-4 py-3">Perihal</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse ($letters as $letter)
                        <tr wire:key="incoming-{{ $letter->uid }}" class="odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-stone-800">{{ $letter->agenda_number ?: 'Belum terbit' }}<div class="mt-1 text-xs font-normal text-stone-400">{{ $letter->received_date->translatedFormat('d M Y') }}</div></td>
                            <td class="px-4 py-3"><div class="font-semibold text-stone-800">{{ $letter->letter_number }}</div><div class="mt-1 text-xs text-stone-500">{{ $letter->sender_name }}</div></td>
                            <td class="max-w-xs px-4 py-3 text-stone-600">{{ $letter->subject }}</td>
                            <td class="px-4 py-3"><x-workflow-status :status="$letter->status" context="incoming_letter" /></td>
                            <td class="px-4 py-3 text-right"><x-button variant="ghost" size="sm" wire:click="showDetail('{{ $letter->uid }}')">Detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="file" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada surat masuk</p><p class="mt-1 text-sm text-stone-500">Catat surat yang diterima agar dapat diregistrasi dan didisposisikan.</p>@if($canCreate)<x-button wire:click="openCreate" class="mt-5">Catat Surat Masuk</x-button>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4"><p class="text-sm text-stone-500">Halaman {{ $letters->currentPage() }} dari {{ $letters->lastPage() }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$letters->onFirstPage()">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="!$letters->hasMorePages()">Berikutnya</x-button></div></div>
    </section>

    @if ($detail)
        <x-modal maxWidth="max-w-5xl"><div class="max-h-[85vh] overflow-y-auto p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><div class="flex flex-wrap items-center gap-2"><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Detail surat</p><x-workflow-status :status="$detail->status" context="incoming_letter" /></div><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->subject }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detail->letter_number }} · {{ $detail->sender_name }}</p></div>
                <div class="flex flex-wrap gap-2">
                    @if ($canRegister && $detail->status === 'RECEIVED')<x-button size="sm" wire:click="register">Terbitkan Nomor Agenda</x-button>@endif
                    @if ($canArchive && $detail->status === 'COMPLETED')<div class="flex flex-wrap items-center gap-2"><x-select wire:model="archiveFolderId" class="min-w-52"><option value="">Pilih folder arsip</option>@foreach($archiveFolderOptions as $folderOption)<option value="{{ $folderOption['id'] }}">{{ $folderOption['label'] }}</option>@endforeach</x-select><x-button variant="secondary" size="sm" wire:click="archive">Arsipkan</x-button></div>@endif
                </div>
            </div>
            <dl class="mt-5 grid gap-4 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div><dt class="text-xs font-bold uppercase text-stone-400">Nomor agenda</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detail->agenda_number ?: 'Belum terbit' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-stone-400">Tanggal surat</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detail->letter_date->translatedFormat('d F Y') }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-stone-400">Prioritas</dt><dd class="mt-1 font-semibold text-stone-800">{{ str($detail->priority)->headline() }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-stone-400">Klasifikasi</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detail->classification_code ?: '-' }}</dd></div>
            </dl>

            @if ($detail->attachments->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">@foreach ($detail->attachments as $file)<a href="{{ route('incoming-letter-attachments.show', $file->uid) }}" target="_blank" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800">{{ $file->original_name }}</a>@endforeach</div>
            @endif

            @if ($canDisposition && in_array($detail->status, ['REGISTERED', 'DISPOSITIONED', 'IN_PROGRESS'], true))
                <form wire:submit="createDisposition" class="mt-6 grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 lg:grid-cols-4">
                    <x-select wire:model="dispositionForm.recipient_id"><option value="">Tujuan disposisi</option>@foreach ($recipients as $recipient)<option value="{{ $recipient->id }}">{{ $recipient->name }}</option>@endforeach</x-select>
                    <x-input wire:model="dispositionForm.instruction" class="lg:col-span-2" placeholder="Instruksi disposisi" />
                    <x-button type="submit" size="sm">Buat Disposisi</x-button>
                    @error('dispositionForm.recipient_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    @error('dispositionForm.instruction')<p class="text-xs text-rose-600 lg:col-span-2">{{ $message }}</p>@enderror
                </form>
            @endif

            <div class="mt-6 space-y-3">
                <h4 class="font-bold text-stone-900">Riwayat Disposisi</h4>
                @forelse ($detail->dispositions->sortBy('created_at') as $disposition)
                    <article class="rounded-2xl border border-stone-100 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2"><div><p class="font-semibold text-stone-800">{{ $disposition->sender->name }} → {{ $disposition->recipient->name }}</p><p class="mt-1 text-sm text-stone-600">{{ $disposition->instruction }}</p></div><x-workflow-status :status="$disposition->status" context="disposition" :assignee="$disposition->recipient->name" /></div>
                        @if ($disposition->to_user_id === auth()->id() && in_array($disposition->status, ['PENDING', 'READ'], true) && auth()->user()->hasPermission('disposisi.complete'))
                            <x-button size="sm" wire:click="startDisposition('{{ $disposition->uid }}')" class="mt-3">Mulai Proses</x-button>
                        @elseif ($disposition->to_user_id === auth()->id() && $disposition->status === 'IN_PROGRESS' && auth()->user()->hasPermission('disposisi.complete'))
                            <div class="mt-3 flex gap-2"><x-input wire:model="completionNote" class="min-w-0 flex-1" placeholder="Catatan penyelesaian" /><x-button size="sm" wire:click="completeDisposition('{{ $disposition->uid }}')">Selesaikan</x-button></div>
                        @endif
                    </article>
                @empty
                    <p class="rounded-2xl bg-stone-50 px-4 py-6 text-center text-sm text-stone-400">Belum ada disposisi.</p>
                @endforelse
            </div>
            <div class="mt-6 flex justify-end"><x-button variant="secondary" wire:click="$set('detailUid',null)">Tutup</x-button></div></div></x-modal>
    @endif

    @if ($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Administrasi Desa</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">Catat Surat Masuk</h3>
                        <p class="mt-1 text-sm text-stone-500">Lengkapi identitas surat dan lampiran yang diterima.</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="$set('formOpen', false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>

                <div class="grid max-h-[65vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 {{ $requiresVillageSelection ? '' : 'sm:col-span-2' }}">
                        <p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Nomor surat</p>
                        <p class="mt-1 text-sm font-semibold text-emerald-900">Dibuat otomatis saat surat disimpan</p>
                    </div>

                    @if($requiresVillageSelection)
                        <div><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    @endif

                    @foreach ([['sender_name','Nama pengirim','text'],['sender_institution','Instansi pengirim','text'],['letter_date','Tanggal surat','date'],['received_date','Tanggal diterima','date'],['subject','Perihal','text'],['classification_code','Kode klasifikasi','text']] as [$name,$label,$type])
                        <label class="block {{ $name === 'subject' ? 'sm:col-span-2' : '' }}">
                            <span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>
                            <x-input type="{{ $type }}" wire:model="form.{{ $name }}" />
                            @error('form.'.$name)<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                        </label>
                    @endforeach

                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Prioritas</span>
                        <x-select wire:model="form.priority"><option value="NORMAL">Normal</option><option value="HIGH">Tinggi</option><option value="URGENT">Mendesak</option></x-select>
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Lampiran (PDF/JPG/PNG)</span>
                        <x-file-input wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png" />
                        @error('attachment')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Ringkasan</span>
                        <x-textarea wire:model="form.summary" rows="3" placeholder="Ringkasan singkat isi surat" />
                    </label>
                </div>

                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 p-5 sm:flex-row sm:justify-end sm:px-6">
                    <x-button variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button>
                    <x-button type="submit"><x-icon name="check" class="h-4 w-4" /> Simpan Surat</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
