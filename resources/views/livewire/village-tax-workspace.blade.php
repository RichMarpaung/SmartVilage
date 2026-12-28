<div class="space-y-5">
    <x-toast :notice="$notice" />

    <section class="overflow-hidden rounded-[2rem] border border-white bg-white/95 shadow-xl shadow-emerald-950/5">
        <div class="bg-gradient-to-r from-emerald-700 to-teal-600 p-6 text-white sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-100">Catatan Internal Desa</p>
            <h2 class="mt-1 text-3xl font-bold">Pajak & Retribusi</h2>
            <div class="flex flex-wrap items-end justify-between gap-4"><p class="mt-2 max-w-3xl text-sm text-emerald-50">Pendataan wajib pajak dan objek, pemantauan kewajiban, serta penerimaan retribusi desa. Bukan penetapan atau bukti pembayaran pajak daerah resmi.</p>@if(auth()->user()->hasPermission('pajak_retribusi.export'))<div class="flex gap-2"><a href="{{ route('village-tax.report','taxpayers') }}" class="rounded-xl bg-white/15 px-3 py-2 text-xs font-bold ring-1 ring-white/30">CSV Wajib Pajak</a><a href="{{ route('village-tax.report','objects') }}" class="rounded-xl bg-white/15 px-3 py-2 text-xs font-bold ring-1 ring-white/30">CSV Objek</a></div>@endif</div>
        </div>
        <nav class="flex gap-1 overflow-x-auto border-b border-stone-100 bg-white px-4 pt-3" aria-label="Bagian Pajak Desa">
            @foreach(['dashboard'=>'Ringkasan','taxpayers'=>'Wajib Pajak','objects'=>'Objek Pajak','map'=>'Peta Objek','surveys'=>'Pendataan Lapangan','types'=>'Jenis Pungutan','obligations'=>'Kewajiban & Pembayaran'] as $key=>$label)
                <button wire:click="showSection('{{ $key }}')" class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-bold {{ $section === $key ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-stone-500 hover:text-stone-800' }}">{{ $label }}</button>
            @endforeach
        </nav>
    </section>

    @if($section === 'dashboard')
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([['Wajib Pajak',$summary['taxpayers'],'Profil internal'],['Terverifikasi',$summary['verifiedTaxpayers'],'Siap ditautkan'],['Objek Pajak',$summary['objects'],'Objek terdaftar'],['Perlu Ditindaklanjuti',$summary['pendingObjects'],'Verifikasi/revisi']] as $card)
                <div class="rounded-2xl border border-stone-100 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-stone-400">{{ $card[0] }}</p><p class="mt-2 text-3xl font-bold text-stone-800">{{ $card[1] }}</p><p class="mt-1 text-xs text-stone-500">{{ $card[2] }}</p></div>
            @endforeach
        </section>
        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5 text-sm text-sky-900"><p class="font-bold">Batas kewenangan</p><p class="mt-1">PBB-P2 dan pajak daerah hanya dipantau sebagai referensi internal. Hanya retribusi desa dengan dasar hukum yang disetujui dapat menerima pembayaran dan diproses ke Keuangan Desa.</p></div>
    @elseif($section === 'taxpayers')
        <div
            x-data="{
                open: @js((bool) $taxpayerFormOpen),
                tpType: @js($taxpayer['type'] ?? 'RESIDENT'),
                sourceQuery: '',
                selectedId: @js((string) ($taxpayer['source_id'] ?? '')),
                selectedLabel: '',
                dropdownOpen: false,
                choices: {{ Illuminate\Support\Js::from($taxpayerChoices) }},
                openModal() {
                    this.tpType = 'RESIDENT';
                    this.sourceQuery = '';
                    this.selectedId = '';
                    this.selectedLabel = '';
                    this.dropdownOpen = false;
                    this.open = true;
                },
                closeModal() {
                    this.open = false;
                    this.dropdownOpen = false;
                },
                filteredChoices() {
                    const q = this.sourceQuery.trim().toLowerCase();
                    if (q.length < 2) return [];
                    const list = this.choices[this.tpType] || [];
                    return list.filter(i => i.label.toLowerCase().includes(q) || (i.sub && i.sub.toLowerCase().includes(q))).slice(0, 20);
                },
                pickChoice(item) {
                    this.selectedId = item.id;
                    this.selectedLabel = item.label;
                    this.sourceQuery = item.label;
                    this.dropdownOpen = false;
                },
                submitTaxpayer() {
                    $wire.set('taxpayer.type', this.tpType, false);
                    $wire.set('taxpayer.source_id', this.selectedId, false);
                    $wire.saveTaxpayer();
                }
            }"
            @taxpayer-saved.window="closeModal()"
            @keydown.escape.window="closeModal()"
        >
        <section class="overflow-hidden rounded-[1.7rem] border border-white bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><h3 class="text-xl font-bold text-stone-800">Wajib Pajak Internal</h3><p class="mt-1 text-sm text-stone-500">Profil peran yang selalu merujuk data identitas pada modul sumber.</p></div>@if($canManageTaxpayer)<x-button type="button" @click="openModal()">+ Tambah Profil</x-button>@endif</div>
            <x-filter.bar>
                <x-filter.summary :total="$taxpayers->total()" :from="$taxpayers->firstItem()" :to="$taxpayers->lastItem()" noun="profil" />
                <div class="grid gap-3 sm:grid-cols-2"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama wajib pajak..." /><x-filter.select wire:model.live="status"><option value="">Semua status</option><option value="DRAFT">Draf</option><option value="VERIFIED">Terverifikasi</option><option value="INACTIVE">Tidak aktif</option></x-filter.select></div>
            </x-filter.bar>
            <div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Wajib Pajak</th><th class="px-5 py-3">Sumber</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($taxpayers as $item)<tr class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40"><td class="px-5 py-4"><p class="font-bold text-stone-800">{{ $item->displayName() }}</p><p class="text-xs text-stone-500">@if($item->resident)NIK {{ $canViewIdentity ? $item->resident->nik : $maskIdentifier($item->resident->nik) }}@elseif($item->familyCard)KK {{ $canViewIdentity ? $item->familyCard->number : $maskIdentifier($item->familyCard->number) }}@else Identitas domain {{ strtolower($item->type) }}@endif</p></td><td class="px-5 py-4 text-stone-600">{{ ['RESIDENT'=>'Penduduk','FAMILY'=>'Kartu Keluarga','BUSINESS'=>'UMKM','BUMDES_UNIT'=>'Unit BUMDes','EXTERNAL'=>'Eksternal'][$item->type] ?? $item->type }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $item->status === 'VERIFIED' ? 'bg-emerald-100 text-emerald-700' : ($item->status === 'INACTIVE' ? 'bg-stone-200 text-stone-600' : 'bg-amber-100 text-amber-700') }}">{{ $item->status === 'VERIFIED' ? 'Terverifikasi' : ($item->status === 'INACTIVE' ? 'Tidak aktif' : 'Draf') }}</span></td><td class="px-5 py-4 text-right"><div class="flex justify-end gap-2">@if($canVerify && $item->status === 'DRAFT')<x-button size="sm" wire:click="verifyTaxpayer('{{ $item->uid }}')">Verifikasi</x-button>@elseif($canManageTaxpayer && $item->status === 'VERIFIED')<x-button size="sm" variant="secondary" wire:click="setTaxpayerStatus('{{ $item->uid }}', 'INACTIVE')">Nonaktifkan</x-button>@elseif($canManageTaxpayer && $item->status === 'INACTIVE')<x-button size="sm" variant="soft" wire:click="setTaxpayerStatus('{{ $item->uid }}', 'VERIFIED')">Aktifkan</x-button>@else<span class="text-xs text-stone-400">—</span>@endif</div></td></tr>@empty<tr><td colspan="4" class="px-6 py-14 text-center"><div class="mx-auto max-w-sm"><x-icon name="users" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-700">Belum ada profil wajib pajak</p><p class="mt-1 text-sm text-stone-500">Tambahkan profil dari Penduduk atau Kartu Keluarga tanpa menyalin identitasnya.</p>@if($canManageTaxpayer)<x-button type="button" class="mt-4" @click="openModal()">Tambah Profil</x-button>@endif</div></td></tr>@endforelse</tbody></table></div>
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4 text-sm"><span>Halaman {{ $taxpayers->currentPage() }} dari {{ $taxpayers->lastPage() }}</span><div class="flex gap-2">{{ $taxpayers->links() }}</div></div>
        </section>

        @if($canManageTaxpayer)
            <div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/45 p-4 backdrop-blur-xs">
                <div class="w-full max-w-3xl overflow-hidden rounded-[1.8rem] bg-white shadow-2xl" @click.stop>
                    <form @submit.prevent="submitTaxpayer()" class="flex max-h-[90vh] flex-col">
                        <header class="flex items-center justify-between border-b border-stone-100 bg-white p-5">
                            <div>
                                <h3 class="text-xl font-bold text-stone-900">Tambah Wajib Pajak</h3>
                                <p class="text-sm text-stone-500">Pilih identitas canonical; jangan mengetik ulang data warga.</p>
                            </div>
                            <x-button type="button" variant="ghost" @click="closeModal()">Tutup</x-button>
                        </header>
                        <div class="grid gap-4 overflow-y-auto p-5 sm:grid-cols-2">
                            <label class="text-sm font-bold text-stone-700 sm:col-span-2">
                                Jenis Profil
                                <select x-model="tpType" @change="selectedId = ''; selectedLabel = ''; sourceQuery = ''; dropdownOpen = false;" class="mt-1 h-12 w-full rounded-2xl border border-stone-200 bg-white px-4 text-sm font-medium text-stone-700 outline-none focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100">
                                    <option value="RESIDENT">Penduduk</option>
                                    <option value="FAMILY">Kartu Keluarga</option>
                                    <option value="EXTERNAL">Pihak Eksternal</option>
                                </select>
                            </label>

                            <template x-if="tpType !== 'EXTERNAL'">
                                <div class="relative sm:col-span-2">
                                    <label class="block text-sm font-bold text-stone-700">
                                        Sumber Identitas
                                        <input type="text" x-model="sourceQuery" @focus="dropdownOpen = sourceQuery.trim().length >= 2" @input="selectedId = ''; dropdownOpen = sourceQuery.trim().length >= 2" placeholder="Ketik minimal 2 karakter NIK/KK atau nama..." class="mt-1 h-12 w-full rounded-2xl border border-stone-200 bg-white px-4 text-sm font-medium text-stone-700 outline-none placeholder:text-stone-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100" />
                                    </label>
                                    <div x-show="dropdownOpen && sourceQuery.trim().length >= 2" @click.away="dropdownOpen = false" class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-2xl border border-stone-200 bg-white p-1.5 shadow-xl">
                                        <template x-for="item in filteredChoices()" :key="item.id">
                                            <button type="button" @click="pickChoice(item)" class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm hover:bg-emerald-50">
                                                <span class="font-semibold text-stone-800" x-text="item.label"></span>
                                                <span class="text-xs text-stone-400" x-text="item.sub"></span>
                                            </button>
                                        </template>
                                        <p x-show="filteredChoices().length === 0" class="px-3 py-4 text-center text-xs text-stone-400">Data tidak ditemukan pada desa ini.</p>
                                    </div>
                                </div>
                            </template>

                            <template x-if="tpType === 'EXTERNAL'">
                                <div class="grid gap-4 sm:col-span-2">
                                    <label class="text-sm font-bold text-stone-700">Nama Pihak Eksternal<x-input class="mt-1" wire:model="taxpayer.external_name" /></label>
                                    <label class="text-sm font-bold text-stone-700">Alasan Identitas Manual<x-textarea class="mt-1" wire:model="taxpayer.external_identity_reason" /></label>
                                </div>
                            </template>

                            <label class="text-sm font-bold text-stone-700">Identitas Pajak (opsional)<x-input class="mt-1" wire:model="taxpayer.tax_identifier" /></label>
                            <label class="text-sm font-bold text-stone-700">Kontak Alternatif<x-input class="mt-1" wire:model="taxpayer.contact_phone_override" /></label>
                            <label class="sm:col-span-2 text-sm font-bold text-stone-700">Alasan Kontak Alternatif<x-textarea class="mt-1" wire:model="taxpayer.contact_override_reason" placeholder="Wajib diisi jika mengisi Kontak Alternatif" /></label>

                            @if($errors->any())
                                <div class="sm:col-span-2 rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-semibold text-rose-700">
                                    <ul class="list-inside list-disc space-y-1">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-stone-100 bg-white p-5">
                            <x-button type="button" variant="secondary" @click="closeModal()">Batal</x-button>
                            <x-button type="submit" wire:loading.attr="disabled" wire:target="saveTaxpayer">
                                <span wire:loading.remove wire:target="saveTaxpayer">Simpan Profil</span>
                                <span wire:loading wire:target="saveTaxpayer">Menyimpan...</span>
                            </x-button>
                        </footer>
                    </form>
                </div>
            </div>
        @endif
        </div>
    @elseif($section === 'objects')
        <section class="overflow-hidden rounded-[1.7rem] border border-white bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><h3 class="text-xl font-bold text-stone-800">Objek Pajak</h3><p class="mt-1 text-sm text-stone-500">Lokasi objek berdiri sendiri dan tidak mengambil titik rumah KK.</p></div>@if($canManageObject)<x-button wire:click="openObjectForm">+ Tambah Objek</x-button>@endif</div>
            <x-filter.bar><x-filter.summary :total="$objects->total()" :from="$objects->firstItem()" :to="$objects->lastItem()" noun="objek" /></x-filter.bar><x-filter.bar><div class="grid gap-3 sm:grid-cols-2"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor atau nama objek..." /><x-filter.select wire:model.live="status"><option value="">Semua status</option><option value="DRAFT">Draf</option><option value="SUBMITTED">Diajukan</option><option value="VERIFIED">Terverifikasi</option><option value="REVISION_REQUIRED">Perlu revisi</option></x-filter.select></div></x-filter.bar>
            <div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Objek</th><th class="px-5 py-3">Klasifikasi</th><th class="px-5 py-3">Penanggung Jawab</th><th class="px-5 py-3 text-right">Nilai Pajak</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($objects as $item)<tr class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40"><td class="px-5 py-4"><p class="font-bold text-emerald-700">{{ $item->object_number }}</p><p class="text-xs text-stone-500">{{ $item->name }}</p></td><td class="px-5 py-4">{{ $item->classification->name }}</td><td class="px-5 py-4">{{ $item->ownerships->firstWhere('is_active', true)?->taxpayer?->displayName() ?? '—' }}</td><td class="px-5 py-4 text-right font-semibold text-stone-800">{{ $item->tax_value !== null ? 'Rp '.number_format((float) $item->tax_value, 0, ',', '.') : '—' }}</td><td class="px-5 py-4"><span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-bold text-stone-700">{{ str_replace('_',' ',$item->verification_status) }}</span></td><td class="px-5 py-4 text-right"><div class="flex justify-end gap-2">@if($canManageObject)<x-button size="sm" variant="soft" wire:click="openTaxValueForm('{{ $item->uid }}')">Nilai Pajak</x-button>@endif @if($canViewMapDetail)<x-button size="sm" variant="soft" wire:click="showObjectMap('{{ $item->uid }}')">Peta</x-button>@endif @if($canSurvey)<x-button size="sm" variant="soft" wire:click="openSurveyForm('{{ $item->uid }}')">Survei</x-button>@endif @if($canManageObject && in_array($item->verification_status,['DRAFT','REVISION_REQUIRED']))<x-button size="sm" variant="secondary" wire:click="submitObject('{{ $item->uid }}')">Ajukan</x-button>@endif @if($canVerify && $item->verification_status === 'SUBMITTED')<x-button size="sm" wire:click="verifyObject('{{ $item->uid }}')">Verifikasi</x-button>@endif</div></td></tr>@empty<tr><td colspan="6" class="px-6 py-14 text-center"><x-icon name="map" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-700">Belum ada objek pajak</p><p class="mt-1 text-sm text-stone-500">Tambahkan objek dan tautkan dengan wajib pajak terverifikasi.</p>@if($canManageObject)<x-button class="mt-4" wire:click="openObjectForm">Tambah Objek</x-button>@endif</td></tr>@endforelse</tbody></table></div>
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4 text-sm"><span>Halaman {{ $objects->currentPage() }} dari {{ $objects->lastPage() }}</span><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$objects->onFirstPage()">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="!$objects->hasMorePages()">Berikutnya</x-button></div></div>
        </section>
    @elseif($section === 'map')
        <section class="overflow-hidden rounded-[1.7rem] border border-white bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-800">Peta Objek Pajak</h3><p class="mt-1 text-sm text-stone-500">Geser atau perbesar peta untuk melihat objek dalam wilayah Anda.</p></div>
            <div wire:key="tax-overview-map" x-data="taxObjectMap({{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), null, null, ['url' => route('village-tax.map')])) }})">
                <p class="px-5 py-3 text-sm text-stone-500" x-text="message" role="status"></p>
                <div x-ref="map" wire:ignore class="relative z-0 h-[32rem] w-full bg-stone-100"></div>
            </div>
        </section>
    @elseif($section === 'surveys')
        <section class="overflow-hidden rounded-[1.7rem] border border-white bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 p-5 sm:p-6"><h3 class="text-xl font-bold text-stone-800">Pendataan Lapangan</h3><p class="mt-1 text-sm text-stone-500">Snapshot survei baru diterapkan ke objek setelah diverifikasi.</p></div>
            <x-filter.bar><x-filter.summary :total="$surveys->total()" :from="$surveys->firstItem()" :to="$surveys->lastItem()" noun="survei" /><div class="grid gap-3 sm:grid-cols-2"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari objek..." /><x-filter.select wire:model.live="status"><option value="">Semua status</option><option value="DRAFT">Draf</option><option value="SUBMITTED">Diajukan</option><option value="VERIFIED">Terverifikasi</option><option value="REVISION_REQUIRED">Perlu revisi</option></x-filter.select></div></x-filter.bar>
            <div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Objek</th><th class="px-5 py-3">Waktu Survei</th><th class="px-5 py-3">Koordinat</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($surveys as $item)<tr class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40"><td class="px-5 py-4"><p class="font-bold text-emerald-700">{{ $item->taxObject->object_number }}</p><p class="text-xs text-stone-500">{{ $item->taxObject->name }}</p></td><td class="px-5 py-4">{{ $item->surveyed_at->translatedFormat('d M Y H:i') }}</td><td class="px-5 py-4 text-xs">{{ $item->latitude && $item->longitude ? $item->latitude.', '.$item->longitude : '—' }}</td><td class="px-5 py-4">{{ str_replace('_',' ',$item->status) }}</td><td class="px-5 py-4"><div class="flex justify-end gap-2">@if($canSurvey && $item->status === 'DRAFT')<x-button size="sm" variant="secondary" wire:click="submitSurvey('{{ $item->uid }}')">Ajukan</x-button>@endif @if($canVerify && $item->status === 'SUBMITTED')<x-button size="sm" wire:click="verifySurvey('{{ $item->uid }}')">Verifikasi</x-button>@endif</div></td></tr>@empty<tr><td colspan="5" class="px-6 py-14 text-center"><p class="font-bold text-stone-700">Belum ada survei lapangan</p><p class="mt-1 text-sm text-stone-500">Mulai survei dari aksi pada tabel Objek Pajak.</p></td></tr>@endforelse</tbody></table></div>
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4 text-sm"><span>Halaman {{ $surveys->currentPage() }} dari {{ $surveys->lastPage() }}</span>{{ $surveys->links() }}</div>
        </section>
    @elseif($section === 'types')
        <livewire:village-revenue-types :key="'tax-revenue-types'" />
    @else
        <livewire:village-revenues :embedded="true" :key="'tax-obligations'" />
    @endif

    @if($mapObject)
        <x-modal maxWidth="max-w-5xl">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5"><div><h3 class="text-xl font-bold text-stone-800">Peta {{ $mapObject->object_number }}</h3><p class="mt-1 text-sm text-stone-500">{{ $mapObject->name }}</p></div><x-button variant="ghost" wire:click="closeObjectMap">Tutup</x-button></header>
            <div class="max-h-[68vh] space-y-4 overflow-y-auto p-5">
                @if($canLinkParcel)<x-searchable-select label="Tautkan Persil" search-model="parcelSearch" select-action="linkMapParcel" :options="$parcelOptions" :search-value="$parcelSearch" selected-value="" placeholder="Cari nomor persil (minimal 2 karakter)..." /><p class="text-xs text-stone-500">Batas bidang dikelola pada modul Persil dan ditampilkan di sini setelah ditautkan.</p>@endif
                @if(count($mapGeoJson['features']))
                    <div wire:key="tax-detail-map-{{ $mapObject->uid }}-{{ $mapVersion }}" x-data="stuntingMap({ geojson: {{ Illuminate\Support\Js::from($mapGeoJson) }}, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="relative z-0 h-96 w-full bg-stone-100"></div></div>
                    <p class="mt-3 text-sm text-stone-500">Titik menunjukkan lokasi objek. Batas persil terkait ditampilkan bila tersedia dan Anda memiliki izin melihatnya.</p>
                @else
                    <div class="rounded-2xl bg-stone-50 p-8 text-center"><x-icon name="map" class="mx-auto h-10 w-10 text-stone-300" /><h4 class="mt-3 font-bold text-stone-800">Lokasi belum dipetakan</h4><p class="mt-1 text-sm text-stone-500">Catat koordinat melalui survei lapangan.</p>@if($canSurvey)<x-button class="mt-4" wire:click="openSurveyForm('{{ $mapObject->uid }}')">Catat Survei</x-button>@endif</div>
                @endif
            </div>
        </x-modal>
    @endif

    @if($objectFormOpen)
        <x-modal maxWidth="max-w-4xl"><form wire:submit="saveObject" class="max-h-[90vh] overflow-y-auto"><header class="sticky top-0 z-10 flex items-center justify-between border-b bg-white p-5"><div><h3 class="text-xl font-bold">Tambah Objek Pajak</h3><p class="text-sm text-stone-500">Koordinat adalah lokasi objek, bukan titik rumah warga.</p></div><x-button variant="ghost" wire:click="$set('objectFormOpen',false)">Tutup</x-button></header><div class="grid gap-4 p-5 sm:grid-cols-2"><div class="sm:col-span-2"><x-searchable-select label="Wajib Pajak Terverifikasi" search-model="ownerSearch" select-action="selectOwner" :options="$ownerOptions" :search-value="$ownerSearch" :selected-value="(string)($object['taxpayer_id'] ?? '')" placeholder="Cari nama wajib pajak..." /></div><label class="text-sm font-bold">Klasifikasi<x-select class="mt-1" wire:model="object.classification_id"><option value="">Pilih klasifikasi</option>@foreach($classifications as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</x-select></label><label class="text-sm font-bold">Peran<x-select class="mt-1" wire:model="object.ownership_role"><option value="OWNER">Pemilik</option><option value="OCCUPANT">Penghuni</option><option value="OPERATOR">Pengelola</option><option value="RESPONSIBLE_PARTY">Penanggung Jawab</option></x-select></label><label class="text-sm font-bold">Nomor Objek<x-input class="mt-1" wire:model="object.object_number" /></label><label class="text-sm font-bold">Nama Objek<x-input class="mt-1" wire:model="object.name" /></label><label class="sm:col-span-2 text-sm font-bold">Alamat/Keterangan Lokasi<x-textarea class="mt-1" wire:model="object.address_text" /></label><label class="text-sm font-bold">Luas Tanah (m²)<x-input type="number" min="0" step="0.01" class="mt-1" wire:model="object.land_area_sqm" /></label><label class="text-sm font-bold">Luas Bangunan (m²)<x-input type="number" min="0" step="0.01" class="mt-1" wire:model="object.building_area_sqm" /></label><label class="sm:col-span-2 text-sm font-bold">Nilai Pajak (Rp)<x-input type="number" min="0" step="100" class="mt-1" wire:model="object.tax_value" placeholder="Contoh: 150000" /></label><div class="sm:col-span-2"><p class="mb-2 text-sm font-semibold text-stone-700">Klik peta atau geser penanda untuk memilih lokasi objek.</p><div wire:key="tax-object-picker" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), null, data_get($object, 'address_text'), ['editable' => true])) }}, latitude: $wire.entangle('object.latitude').live, longitude: $wire.entangle('object.longitude').live })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="relative z-0 h-80 w-full bg-stone-100"></div></div></div><label class="text-sm font-bold">Latitude<x-input type="number" step="0.0000001" class="mt-1" wire:model.live.debounce.300ms="object.latitude" /></label><label class="text-sm font-bold">Longitude<x-input type="number" step="0.0000001" class="mt-1" wire:model.live.debounce.300ms="object.longitude" /></label>@if($errors->any())<div class="sm:col-span-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-700">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</div>@endif</div><footer class="sticky bottom-0 flex justify-end gap-2 border-t bg-white p-5"><x-button variant="secondary" wire:click="$set('objectFormOpen',false)">Batal</x-button><x-button type="submit">Simpan Objek</x-button></footer></form></x-modal>
    @endif

    @if($surveyFormOpen)
        <x-modal maxWidth="max-w-3xl"><form wire:submit="saveSurvey" class="max-h-[90vh] overflow-y-auto"><header class="sticky top-0 z-10 flex items-center justify-between border-b bg-white p-5"><div><h3 class="text-xl font-bold">Catat Survei Lapangan</h3><p class="text-sm text-stone-500">Hasil baru diterapkan ke objek setelah verifikasi.</p></div><x-button variant="ghost" wire:click="$set('surveyFormOpen',false)">Tutup</x-button></header><div class="grid gap-4 p-5 sm:grid-cols-2"><label class="sm:col-span-2 text-sm font-bold">Waktu Survei<x-input type="datetime-local" class="mt-1" wire:model="survey.surveyed_at" /></label><div class="sm:col-span-2"><p class="mb-2 text-sm font-semibold text-stone-700">Klik peta atau geser penanda untuk memilih lokasi objek.</p><div wire:key="tax-survey-picker" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), null, null, ['editable' => true])) }}, latitude: $wire.entangle('survey.latitude').live, longitude: $wire.entangle('survey.longitude').live })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="relative z-0 h-80 w-full bg-stone-100"></div></div></div><label class="text-sm font-bold">Latitude<x-input type="number" step="0.0000001" class="mt-1" wire:model.live.debounce.300ms="survey.latitude" /></label><label class="text-sm font-bold">Longitude<x-input type="number" step="0.0000001" class="mt-1" wire:model.live.debounce.300ms="survey.longitude" /></label><label class="text-sm font-bold">Luas Tanah (m²)<x-input type="number" min="0" step="0.01" class="mt-1" wire:model="survey.land_area_sqm" /></label><label class="text-sm font-bold">Luas Bangunan (m²)<x-input type="number" min="0" step="0.01" class="mt-1" wire:model="survey.building_area_sqm" /></label><label class="sm:col-span-2 text-sm font-bold">Kondisi Objek<x-textarea class="mt-1" wire:model="survey.object_condition" /></label><label class="sm:col-span-2 text-sm font-bold">Hasil Observasi<x-textarea class="mt-1" wire:model="survey.observations" /></label>@if($errors->any())<div class="sm:col-span-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-700">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</div>@endif</div><footer class="sticky bottom-0 flex justify-end gap-2 border-t bg-white p-5"><x-button variant="secondary" wire:click="$set('surveyFormOpen',false)">Batal</x-button><x-button type="submit">Simpan Draf</x-button></footer></form></x-modal>
    @endif

    @if($taxValueObjectUid)
        <x-modal maxWidth="max-w-md">
            <form wire:submit="saveTaxValue">
                <header class="flex items-center justify-between border-b border-stone-100 p-5">
                    <div><h3 class="text-lg font-bold">Atur Nilai Pajak</h3><p class="text-xs text-stone-500">Masukkan estimasi atau nilai ketetapan pajak (Rp).</p></div>
                    <x-button variant="ghost" size="sm" wire:click="closeTaxValueForm">Tutup</x-button>
                </header>
                <div class="p-5">
                    <label class="text-sm font-bold">Nilai Pajak (Rp)<x-input type="number" min="0" step="100" class="mt-1" wire:model="taxValueInput" placeholder="Contoh: 150000" /></label>
                    @error('tax_value')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-5">
                    <x-button variant="secondary" wire:click="closeTaxValueForm">Batal</x-button>
                    <x-button type="submit">Simpan Nilai Pajak</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
