<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="p-5 sm:p-6">
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan · Data Privat</span>
            <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Lokasi Alamat KK</h2>
            <p class="mt-1.5 max-w-3xl text-sm leading-6 text-stone-500">Koordinat dicatat manual pada tingkat Kartu Keluarga setelah persetujuan privasi. Titik hanya dapat dilihat petugas berizin dan tidak dipublikasikan.</p>
        </div>
        @if ($notice)<div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        <x-filter.bar><div class="w-full max-w-2xl"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari kepala keluarga, KK, atau alamat..." label="Cari alamat KK" loading-target="search" /></div></x-filter.bar>
        <div class="border-y border-stone-100 bg-stone-50/70 px-5 py-3 text-xs font-semibold text-stone-500 sm:px-6">Menampilkan {{ $cards->total() }} Kartu Keluarga dalam cakupan akses Anda</div>
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3 sm:px-6">No.</th><th class="px-4 py-3">Kepala keluarga</th><th class="px-4 py-3">Nomor KK</th><th class="px-4 py-3">Alamat</th><th class="px-4 py-3">Status lokasi</th><th class="px-5 py-3 text-right sm:px-6">Aksi</th></tr></thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($cards as $card)
                    @php($current = $card->locations->firstWhere('is_current', true))
                    <tr wire:key="family-location-{{ $card->uid }}" class="transition hover:bg-emerald-50/30">
                        <td class="px-5 py-4 tabular-nums text-stone-400 sm:px-6">{{ $cards->firstItem() + $loop->index }}</td><td class="px-4 py-4 font-bold text-stone-900">{{ $card->head?->full_name ?? 'Belum ditetapkan' }}</td><td class="px-4 py-4 font-mono text-stone-600">{{ \App\Support\SensitiveData::maskIdentifier($card->number) }}</td><td class="max-w-sm px-4 py-4 text-stone-500">{{ $card->address }}</td>
                        <td class="px-4 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $current ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $current ? 'Titik tercatat' : 'Belum dipetakan' }}</span></td>
                        <td class="px-5 py-4 sm:px-6"><div class="flex justify-end gap-2"><x-button size="sm" variant="secondary" wire:click="showDetail('{{ $card->uid }}')">Detail</x-button>@if($canManage)<x-button size="sm" wire:click="openForm('{{ $card->uid }}')">{{ $current ? 'Perbarui' : 'Pilih Titik' }}</x-button>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-14 text-center"><div class="mx-auto max-w-md"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400"><x-icon name="map" class="h-6 w-6" /></div><p class="mt-3 font-bold text-stone-700">Data KK tidak ditemukan</p><p class="mt-1 text-sm text-stone-400">Ubah kata pencarian atau periksa cakupan akses pengguna.</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-stone-100 px-5 py-4 sm:px-6">{{ $cards->links() }}</div>
    </section>

    @if($detail)
        @php($current = $detail->locations->firstWhere('is_current', true))
        <x-modal maxWidth="max-w-5xl">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-600">Detail Lokasi Privat</p><h3 class="mt-1 text-xl font-bold">{{ $detail->head?->full_name ?? 'Kartu Keluarga' }}</h3><p class="mt-1 text-sm text-stone-500">KK {{ \App\Support\SensitiveData::maskIdentifier($detail->number) }} · {{ $detail->address }}</p></div><button type="button" wire:click="$set('detailUid', null)" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if($current)
                    <div wire:key="family-map-detail-{{ $current->uid }}" x-data="leafletCoordinatePicker({ latitude: {{ Illuminate\Support\Js::from($current->latitude) }}, longitude: {{ Illuminate\Support\Js::from($current->longitude) }}, editable: false, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[25rem] w-full bg-stone-100"></div></div>
                    <div class="grid gap-3 sm:grid-cols-3"><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Latitude</p><p class="mt-1 font-mono font-bold">{{ $current->latitude }}</p></div><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Longitude</p><p class="mt-1 font-mono font-bold">{{ $current->longitude }}</p></div><div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs text-stone-400">Akurasi</p><p class="mt-1 font-bold">{{ $current->accuracy_meters ? $current->accuracy_meters.' meter' : 'Tidak dicatat' }}</p></div></div>
                @else<div class="rounded-2xl border border-dashed border-stone-200 p-10 text-center text-stone-400">Belum ada koordinat yang disetujui.</div>@endif
                <div><h4 class="font-bold">Riwayat koordinat</h4><div class="mt-3 space-y-2">@forelse($detail->locations as $location)<article class="rounded-xl border border-stone-100 p-3 text-sm"><div class="flex flex-wrap justify-between gap-2"><span class="font-bold">{{ $location->is_current ? 'Aktif' : 'Versi lama' }} · sumber manual</span><span class="text-xs text-stone-400">{{ \App\Support\LocalTime::format($location->recorded_at, 'd M Y, H:i') }}</span></div><p class="mt-1 text-xs text-stone-500">Persetujuan: {{ $location->privacy_consent_reference }} · {{ $location->recorder?->name ?? 'Sistem' }}</p></article>@empty<p class="text-sm text-stone-400">Belum ada riwayat koordinat.</p>@endforelse</div></div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="$set('detailUid', null)">Tutup</x-button>@if($canManage)<x-button wire:click="openForm('{{ $detail->uid }}')">{{ $current ? 'Perbarui Koordinat' : 'Pilih Titik' }}</x-button>@endif</div>
        </x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-5xl"><form wire:submit="save">
            <header class="border-b border-stone-100 p-5 sm:p-6"><h3 class="text-xl font-bold">Catat Koordinat Privat</h3><p class="mt-1 text-sm text-stone-500">Klik lokasi pada peta atau geser penanda. Pastikan persetujuan pemilik data telah diperoleh.</p></header>
            <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                <div wire:key="family-map-editor-{{ $detailUid }}" x-data="leafletCoordinatePicker({ latitude: $wire.entangle('form.latitude').live, longitude: $wire.entangle('form.longitude').live, editable: true, useBrowserLocation: true, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[27rem] w-full bg-stone-100"></div></div>
                <p class="text-xs text-stone-500">Peta dasar berasal dari OpenStreetMap dan membutuhkan internet. Koordinat disimpan privat di aplikasi desa.</p>
                <div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-1 block text-sm font-bold">Latitude</span><x-input wire:model.live.debounce.400ms="form.latitude" inputmode="decimal" />@error('form.latitude')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold">Longitude</span><x-input wire:model.live.debounce.400ms="form.longitude" inputmode="decimal" />@error('form.longitude')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold">Akurasi (meter)</span><x-input type="number" min="1" wire:model="form.accuracy_meters" /></label><label><span class="mb-1 block text-sm font-bold">Referensi persetujuan privasi</span><x-input wire:model="form.privacy_consent_reference" placeholder="Contoh: FORM-PERSETUJUAN/2026/001" />@error('form.privacy_consent_reference')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label><label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">Catatan</span><x-textarea wire:model="form.notes" rows="2" /></label></div>
            </div>
            <footer class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center"><p class="flex-1 text-xs text-stone-400">Versi sebelumnya dipertahankan dalam riwayat Audit Trail.</p><div class="flex justify-end gap-2"><x-button type="button" variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save">Simpan dengan Audit</x-button></div></footer>
        </form></x-modal>
    @endif
</div>
