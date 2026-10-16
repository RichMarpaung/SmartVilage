<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <header class="p-5 sm:p-6"><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Khusus superadmin</span><h2 class="mt-3 text-2xl font-bold text-stone-900">Logo Provinsi & Kabupaten/Kota</h2><p class="mt-1 text-sm text-stone-500">Unggah logo resmi sesuai wilayah. Logo ini dapat dipilih pada pengaturan kop surat desa di wilayah tersebut.</p></header>
        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        <div class="flex gap-2 border-t border-stone-100 px-5 py-4 sm:px-6"><x-button variant="{{ $type === 'province' ? 'primary' : 'secondary' }}" wire:click="setType('province')">Provinsi</x-button><x-button variant="{{ $type === 'regency' ? 'primary' : 'secondary' }}" wire:click="setType('regency')">Kabupaten/Kota</x-button></div>
        <x-filter.bar><div class="w-full max-w-xl"><x-searchable-select :label="$type === 'province' ? 'Cari provinsi' : 'Cari kabupaten/kota'" search-model="search" select-action="selectRegion" :options="$options" :search-value="$search" :selected-value="$selectedId" placeholder="Ketik nama atau kode wilayah..." /></div></x-filter.bar>
        @if($region)
            <div class="grid gap-5 border-t border-stone-100 p-5 sm:grid-cols-[9rem_1fr] sm:p-6">
                <div class="grid h-36 w-36 place-items-center rounded-2xl border border-stone-200 bg-stone-50">@if($logoImage)<img src="{{ $logoImage }}" alt="Logo {{ $region->name }}" class="max-h-28 max-w-28 object-contain">@else<x-icon name="building" class="h-10 w-10 text-stone-300" />@endif</div>
                <form wire:submit="save" class="space-y-4"><div><h3 class="text-lg font-bold text-stone-900">{{ $region->name }}</h3><p class="text-sm text-stone-500">Kode wilayah {{ $region->code }} · {{ $logoImage ? 'Logo sudah tersedia' : 'Logo belum diunggah' }}</p></div><label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Unggah logo baru</span><x-input type="file" wire:model="logo" accept="image/png,image/jpeg" /><span class="mt-1 block text-xs text-stone-500">PNG/JPG, maksimal 2 MB. Logo lama tetap tersimpan untuk dokumen yang sudah diterbitkan.</span></label>@error('logo')<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror<x-button type="submit" wire:loading.attr="disabled" wire:target="logo,save">Simpan Logo</x-button></form>
            </div>
        @else
            <div class="border-t border-stone-100 px-5 py-12 text-center"><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="building" class="h-6 w-6" /></span><p class="mt-4 font-bold text-stone-800">Pilih wilayah</p><p class="mt-1 text-sm text-stone-500">Cari provinsi atau kabupaten/kota untuk mengatur logonya.</p></div>
        @endif
    </section>
</div>
