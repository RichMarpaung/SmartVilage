<div class="space-y-6">
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-600">Kependudukan · Mode Lokal</p>
                <h2 class="mt-1 text-2xl font-bold text-stone-900">Dokumen Penduduk</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">Desa mencatat pengajuan dan serah terima. KTP, KK, KIA, dan akta tetap diterbitkan oleh Dukcapil; status eksternal diperbarui manual berdasarkan bukti.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($canUpload)<x-button variant="secondary" wire:click="openUploadForm"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Versi Dokumen</x-button>@endif
                @if($canCreate)<x-button wire:click="openApplicationForm"><x-icon name="file-plus" class="h-4 w-4" /> Buat Pengajuan</x-button>@endif
            </div>
        </div>
        @if($notice)<div class="mt-4 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        <div class="mt-5 flex flex-wrap gap-2 border-b border-stone-100 pb-4">
            <button type="button" wire:click="setTab('applications')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'applications' ? 'bg-emerald-700 text-white' : 'bg-stone-100 text-stone-600' }}">Pengajuan</button>
            <button type="button" wire:click="setTab('documents')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $tab === 'documents' ? 'bg-emerald-700 text-white' : 'bg-stone-100 text-stone-600' }}">Dokumen Resmi</button>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-[1fr_15rem]">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama penduduk..." label="Cari dokumen" loading-target="search" />
            @if($tab === 'applications')<x-filter.select wire:model.live="status" label="Filter status"><option value="">Semua status</option>@foreach(\App\Models\DocumentApplication::STATUSES as $value)<option value="{{ $value }}">{{ \App\Support\WorkflowStatus::resolve($value, 'document_application')['label'] }}</option>@endforeach</x-filter.select>@endif
        </div>

        @if($tab === 'applications')
            <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @forelse($applications as $item)
                    <x-action-card wire:click="showApplication('{{ $item->uid }}')">
                        <div class="flex items-start justify-between gap-3"><span class="text-xs font-bold text-emerald-700">{{ $types[$item->document_type] ?? $item->document_type }}</span><x-workflow-status :status="$item->status" context="document_application" compact :focusable="false" /></div>
                        <h3 class="mt-3 font-bold text-stone-900">{{ $item->resident->full_name }}</h3>
                        <p class="mt-1 text-xs text-stone-500">Dibuat {{ \App\Support\LocalTime::format($item->created_at, 'd M Y, H:i') }}</p>
                        @if($item->external_reference)<p class="mt-2 rounded-lg bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-700">Ref. Dukcapil: {{ $item->external_reference }}</p>@endif
                    </x-action-card>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-stone-200 p-10 text-center text-stone-400">Belum ada pengajuan dokumen.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $applications->links() }}</div>
        @else
            <div class="mt-5 overflow-x-auto rounded-2xl border border-stone-100">
                <table class="min-w-full divide-y divide-stone-100 text-sm"><thead class="bg-stone-50 text-left text-xs uppercase text-stone-500"><tr><th class="px-4 py-3">Penduduk</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Sumber</th><th class="px-4 py-3">Versi</th></tr></thead><tbody class="divide-y divide-stone-100">
                    @forelse($documents as $document)<tr><td class="px-4 py-3 font-bold text-stone-800">{{ $document->resident->full_name }}</td><td class="px-4 py-3">{{ $types[$document->type] ?? $document->type }}</td><td class="px-4 py-3">{{ \App\Support\SensitiveData::maskIdentifier($document->document_number) }}</td><td class="px-4 py-3"><span class="rounded-lg bg-amber-50 px-2 py-1 text-xs font-bold text-amber-700">Dokumen Dukcapil · unggah manual</span></td><td class="px-4 py-3"><div class="flex flex-wrap gap-2">@foreach($document->versions->where('is_current', true) as $version)@if($canDownload)<a href="{{ route('resident-document-versions.show', $version->uid) }}" class="rounded-lg bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-700">Unduh v{{ $version->version_number }}</a>@else<span>v{{ $version->version_number }}</span>@endif @endforeach</div></td></tr>@empty<tr><td colspan="5" class="px-4 py-10 text-center text-stone-400">Belum ada dokumen resmi yang diunggah.</td></tr>@endforelse
                </tbody></table>
            </div>
            <div class="mt-4">{{ $documents->links() }}</div>
        @endif
    </section>

    @if($detail)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase text-emerald-600">{{ $types[$detail->document_type] ?? $detail->document_type }}</p><h3 class="mt-1 text-xl font-bold">{{ $detail->resident->full_name }}</h3><p class="mt-1 text-sm text-stone-500">Status Dukcapil dicatat manual oleh petugas berdasarkan nomor referensi.</p></div><x-workflow-status :status="$detail->status" context="document_application" /></div>
            @if($detail->completeness_notes)<div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><strong>Kelengkapan:</strong> {{ $detail->completeness_notes }}</div>@endif
            @if($canProcess && count($nextStatuses))<div class="mt-5 grid gap-3 rounded-2xl bg-stone-50 p-4 md:grid-cols-2"><label><span class="mb-1 block text-xs font-bold text-stone-600">Status berikutnya</span><x-select wire:model="nextStatus"><option value="">Pilih status</option>@foreach($nextStatuses as $value)<option value="{{ $value }}">{{ \App\Support\WorkflowStatus::resolve($value, 'document_application')['label'] }}</option>@endforeach</x-select>@error('nextStatus')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-xs font-bold text-stone-600">Nomor Bukti/Referensi Manual</span><x-input wire:model="externalReference" placeholder="Wajib saat berkas diserahkan" />@error('externalReference')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label class="md:col-span-2"><span class="mb-1 block text-xs font-bold text-stone-600">Catatan</span><x-textarea wire:model="transitionNotes" rows="2" placeholder="Wajib bila dokumen belum lengkap" />@error('transitionNotes')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><div class="md:col-span-2"><x-button wire:click="updateApplicationStatus">Simpan Perubahan Status</x-button></div></div>@endif
            <div class="mt-5 space-y-3"><h4 class="font-bold text-stone-800">Riwayat append-only</h4>@foreach($detail->events as $event)<article class="rounded-xl border border-stone-100 p-3"><div class="flex flex-wrap justify-between gap-2"><p class="text-sm font-bold">{{ \App\Support\WorkflowStatus::resolve($event->to_status, 'document_application')['label'] }}</p><p class="text-xs text-stone-400">{{ \App\Support\LocalTime::format($event->occurred_at, 'd M Y, H:i') }}</p></div><p class="mt-1 text-xs text-stone-500">{{ $event->actor?->name ?? 'Sistem' }}{{ $event->notes ? ' · '.$event->notes : '' }}</p></article>@endforeach</div>
        </section>
    @endif

    @if($applicationFormOpen)<x-modal><form wire:submit="saveApplication"><header class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold">Buat Pengajuan Dokumen</h3><p class="mt-1 text-sm text-stone-500">Pengajuan dicatat lokal dan tidak otomatis terkirim ke Dukcapil.</p></header><div class="grid gap-4 p-5"><label><span class="mb-1 block text-sm font-bold">Penduduk</span><x-select wire:model="applicationForm.resident_id">@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }}</option>@endforeach</x-select>@error('applicationForm.resident_id')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold">Jenis dokumen</span><x-select wire:model="applicationForm.document_type">@foreach($types as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-1 block text-sm font-bold">Catatan kebutuhan</span><x-textarea wire:model="applicationForm.notes" rows="3" /></label></div><footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="$set('applicationFormOpen', false)">Batal</x-button><x-button type="submit">Simpan Draft</x-button></footer></form></x-modal>@endif

    @if($uploadFormOpen)<x-modal maxWidth="max-w-3xl"><form wire:submit="uploadDocument"><header class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold">Tambah Versi Dokumen Resmi</h3><p class="mt-1 text-sm text-stone-500">File disimpan privat; unggahan baru tidak menghapus versi lama.</p></header><div class="grid max-h-[65vh] gap-4 overflow-y-auto p-5 sm:grid-cols-2"><label><span class="mb-1 block text-sm font-bold">Penduduk</span><x-select wire:model="documentForm.resident_id">@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }}</option>@endforeach</x-select></label><label><span class="mb-1 block text-sm font-bold">Jenis</span><x-select wire:model="documentForm.type">@foreach($types as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-1 block text-sm font-bold">Nomor dokumen</span><x-input wire:model="documentForm.document_number" /></label><label><span class="mb-1 block text-sm font-bold">Referensi sumber</span><x-input wire:model="documentForm.source_reference" /></label><label><span class="mb-1 block text-sm font-bold">Tanggal terbit</span><x-input type="date" wire:model="documentForm.issued_on" /></label><label><span class="mb-1 block text-sm font-bold">Berlaku sampai</span><x-input type="date" wire:model="documentForm.expires_on" /></label><label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">File PDF/JPG/PNG (maks. 10 MB)</span><input type="file" wire:model="documentFile" class="block w-full rounded-xl border border-stone-200 p-3 text-sm">@error('documentFile')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">Catatan versi</span><x-textarea wire:model="documentForm.notes" rows="2" /></label></div><footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="$set('uploadFormOpen', false)">Batal</x-button><x-button type="submit">Simpan Privat</x-button></footer></form></x-modal>@endif
</div>
