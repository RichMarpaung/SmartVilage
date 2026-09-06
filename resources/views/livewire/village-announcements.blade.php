<div class="space-y-6">
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6"><div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-600">Administrasi Desa</p><h2 class="mt-1 text-2xl font-bold">Pengumuman</h2><p class="mt-1 text-sm text-stone-500">Review berjenjang, jadwal publikasi, masa tayang, dan pencabutan.</p></div>@if($canCreate)<x-button wire:click="openCreate"><x-icon name="bell" class="h-4 w-4" /> Buat Pengumuman</x-button>@endif</div>@if($notice)<div class="mt-4 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif<div class="mt-5 grid gap-3 sm:grid-cols-[1fr_14rem]"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari judul atau isi..." label="Cari pengumuman" loading-target="search" /><x-filter.select wire:model.live="status" label="Filter status pengumuman"><option value="">Semua status</option>@foreach(['DRAFT','IN_REVIEW','REVISION_REQUIRED','READY_TO_PUBLISH','SCHEDULED','PUBLISHED','EXPIRED','RETRACTED'] as $value)<option value="{{ $value }}">{{ str($value)->replace('_',' ')->headline() }}</option>@endforeach</x-filter.select></div><div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">@forelse($announcements as $item)<x-action-card wire:click="showDetail('{{ $item->uid }}')"><div class="flex justify-between"><span class="text-xs font-bold text-emerald-700">{{ $item->audience==='PUBLIC' ? 'Publik' : 'Internal' }}</span><x-workflow-status :status="$item->status" context="announcement" compact :focusable="false" /></div><h3 class="mt-3 font-bold">{{ $item->title }}</h3><p class="mt-2 line-clamp-2 text-sm text-stone-500">{{ $item->content }}</p></x-action-card>@empty<div class="col-span-full rounded-2xl bg-stone-50 p-10 text-center text-stone-400">Belum ada pengumuman.</div>@endforelse</div><div class="mt-4">{{ $announcements->links() }}</div></section>
    @if($detail)<section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6"><div class="flex justify-between gap-3"><div><p class="text-xs font-bold uppercase text-emerald-600">{{ $detail->audience }}</p><h3 class="mt-1 text-xl font-bold">{{ $detail->title }}</h3></div><x-workflow-status :status="$detail->status" context="announcement" /></div><div class="mt-4 whitespace-pre-line rounded-2xl bg-stone-50 p-4 text-sm leading-7">{{ $detail->content }}</div><p class="mt-3 text-xs text-stone-400">Tayang {{ $detail->starts_at?->translatedFormat('d M Y H:i') ?: 'segera' }} sampai {{ $detail->ends_at?->translatedFormat('d M Y H:i') ?: 'tanpa batas' }}</p>@if($detail->review_note)<p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Catatan review: {{ $detail->review_note }}</p>@endif<div class="mt-5 space-y-3">@if($canCreate && in_array($detail->status,['DRAFT','REVISION_REQUIRED'],true))<div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="openEdit">Edit Draft</x-button><x-button size="sm" wire:click="submit">Ajukan Review</x-button></div>@endif @if($canReview && $detail->status==='IN_REVIEW')<textarea wire:model="reviewNote" placeholder="Catatan review (wajib jika ditolak)" class="w-full rounded-xl border-stone-200"></textarea><div class="flex gap-2"><x-button variant="danger" size="sm" wire:click="review(false)">Minta Revisi</x-button><x-button size="sm" wire:click="review(true)">Setujui Review</x-button></div>@endif @if($canPublish && $detail->status==='READY_TO_PUBLISH')<x-button size="sm" wire:click="publish">Publikasikan / Jadwalkan</x-button>@endif @if($canPublish && in_array($detail->status,['SCHEDULED','PUBLISHED'],true))<div class="flex gap-2"><input wire:model="retractionReason" placeholder="Alasan pencabutan" class="flex-1 rounded-xl border-stone-200"><x-button variant="danger" size="sm" wire:click="retract">Cabut</x-button></div>@endif</div></section>@endif
    @if($formOpen)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Administrasi Desa</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Edit' : 'Buat' }} Pengumuman</h3>
                        <p class="mt-1 text-sm text-stone-500">Simpan sebagai draft sebelum diajukan ke proses review.</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="$set('formOpen', false)" aria-label="Tutup" class="!p-2">
                        <x-icon name="close" class="h-5 w-5" />
                    </x-button>
                </header>

                <div class="grid max-h-[65vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @if($requiresVillageSelection && !$editingUid)<div class="sm:col-span-2"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>@elseif($requiresVillageSelection)<label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Desa</span><x-input :value="$selectedVillageLabel" disabled /></label>@endif
                    <label class="block sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Judul</span>
                        <x-input wire:model="form.title" placeholder="Masukkan judul pengumuman" />
                        @error('form.title')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Isi pengumuman</span>
                        <x-textarea rows="6" wire:model="form.content" placeholder="Tulis informasi yang akan disampaikan" />
                        @error('form.content')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Audiens</span>
                        <x-select wire:model="form.audience">
                            <option value="INTERNAL">Internal perangkat desa</option>
                            <option value="PUBLIC">Publik / warga</option>
                        </x-select>
                        @error('form.audience')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Mulai tayang</span>
                        <x-input type="datetime-local" wire:model="form.starts_at" />
                        @error('form.starts_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Selesai tayang</span>
                        <x-input type="datetime-local" wire:model="form.ends_at" />
                        @error('form.ends_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                </div>

                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 p-5 sm:flex-row sm:justify-end sm:px-6">
                    <x-button variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button>
                    <x-button type="submit"><x-icon name="check" class="h-4 w-4" /> Simpan Draft</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
