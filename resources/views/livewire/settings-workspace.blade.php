<div class="space-y-6">
    @if($section === 'settings_overview')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <header class="p-5 sm:p-6"><h2 class="text-2xl font-bold text-stone-900">Pengaturan</h2><p class="mt-1.5 text-sm text-stone-500">Atur identitas desa, surat, dan layanan dalam satu tempat. Pilih pengaturan yang ingin diubah.</p></header>
            <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari logo, kop, nomor surat, hak akses..." label="Cari pengaturan" loading-target="search" /></x-filter.bar>
            <div class="grid gap-4 border-t border-stone-100 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                @forelse($items as $item)
                    <a href="{{ route('dashboard', ['page' => $item['key']]) }}" class="group rounded-2xl border border-stone-100 bg-white p-5 transition hover:border-emerald-200 hover:bg-emerald-50/30">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon :name="$item['icon']" class="h-5 w-5" /></span>
                        <h3 class="mt-4 font-bold text-stone-900">{{ $item['label'] }}</h3><p class="mt-2 text-sm leading-6 text-stone-500">{{ $item['description'] }}</p>
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-700">Buka pengaturan <x-icon name="arrow-right" class="h-4 w-4" /></span>
                    </a>
                @empty
                    <div class="col-span-full py-10 text-center"><x-icon name="search" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-800">Pengaturan tidak ditemukan</p><p class="mt-1 text-sm text-stone-500">Gunakan kata kunci lain atau tampilkan semua pengaturan.</p><x-button variant="secondary" class="mt-4" wire:click="$set('search', '')">Tampilkan Semua</x-button></div>
                @endforelse
            </div>
        </section>
    @elseif($section === 'settings_regional_logos')
        <livewire:regional-logos key="settings-regional-logos" />
    @elseif($section === 'settings_profile')
        <livewire:village-profile :settings-context="true" key="settings-village-profile" />
    @elseif($section === 'settings_letters')
        @if(auth()->user()->scope_type !== 'village')<section class="rounded-[1.7rem] border border-stone-100 bg-white p-5"><x-searchable-select label="Desa yang diatur" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari dan pilih desa..." /></section>@endif
        @if($villageId)<livewire:village-letter-assets :village-id="$villageId" :key="'settings-letter-assets-'.$villageId" />
        @else<section class="rounded-[1.7rem] border border-dashed border-stone-200 bg-white p-12 text-center"><x-icon name="building" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-800">Pilih desa untuk mengatur kop dan tanda tangan</p><p class="mt-1 text-sm text-stone-500">Pengaturan akan disimpan untuk desa yang dipilih.</p></section>@endif
    @endif
</div>
