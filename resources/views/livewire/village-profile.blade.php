<div class="space-y-5">
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $village ? ($village->name . ' · ' . ucfirst($village->type)) : ($settingsContext ? 'Pengaturan' : 'Administrasi Desa') }}
                </span>
                <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Identitas & Wilayah Desa</h2>
                <p class="mt-1.5 text-sm text-stone-500">Informasi resmi kantor, kontak, hierarki wilayah, dan aparatur pemerintah desa.</p>
            </div>
            @if($village)<div class="flex flex-wrap gap-2">
                <a href="{{ \App\Support\PortalPages::url('administration_prodeskel') }}"><x-button variant="secondary"><x-icon name="clipboard" class="h-4 w-4" /> Input Data Prodeskel</x-button></a>
                @if($canExport)<a href="{{ route('village-profile.print', ['village' => $village->uid]) }}" target="_blank"><x-button variant="secondary"><x-icon name="file" class="h-4 w-4" /> Cetak</x-button></a>@endif
                @if($canManage)<x-button wire:click="openForm"><x-icon name="edit" class="h-4 w-4" /> @if($settingsContext) Ubah Profil @else Atur Profil & Logo @endif</x-button>@endif
            </div>@endif
        </div>
        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        @if($requiresVillageSelection)<x-filter.bar><div class="w-full max-w-xl"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$form['village_id'] ?? null" placeholder="Pilih desa..." /></div></x-filter.bar>@endif
    </section>

    @if($village)
        <section class="grid gap-5 xl:grid-cols-[1.45fr_.75fr]">
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                <div class="flex items-center gap-4">@if($display?->logo_path)<img src="{{ \App\Support\VillageLetterPresentation::image($display->logo_path, 'public') ?: Storage::disk('public')->url($display->logo_path) }}" class="h-20 w-20 rounded-2xl object-contain ring-1 ring-stone-100" alt="Logo desa">@else<div class="grid h-20 w-20 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="building" class="h-9 w-9" /></div>@endif<div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ ucfirst($village->type) }}</p><h3 class="text-2xl font-bold text-stone-900">{{ $village->name }}</h3><p class="mt-1 text-sm text-stone-500">Kode Kemendagri {{ $village->code }}</p></div></div>
                <dl class="mt-6 grid gap-4 sm:grid-cols-2">@foreach(['Kode Lokal' => $display?->local_code, 'Kecamatan' => $village->district?->name, 'Kabupaten/Kota' => $village->district?->regency?->name, 'Provinsi' => $village->district?->regency?->province?->name, 'Telepon' => $display?->phone, 'Email' => $display?->email, 'Website' => $display?->website, 'Hari Jadi' => $display?->anniversary_date?->translatedFormat('d F Y'), 'Luas Wilayah' => $display?->area_size ? $display->area_size.' '.$display->area_unit : null, 'Koordinat Kantor' => $display?->office_latitude ? $display->office_latitude.', '.$display->office_longitude : null] as $label => $value)<div><dt class="text-xs font-bold uppercase tracking-wide text-stone-400">{{ $label }}</dt><dd class="mt-1 font-semibold text-stone-800">{{ $value ?: '—' }}</dd></div>@endforeach</dl>
                <div class="mt-5 border-t border-stone-100 pt-5"><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Alamat Kantor</p><p class="mt-1 text-sm leading-6 text-stone-700">{{ $display?->office_address ?: 'Belum diisi.' }}</p></div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2"><div><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Visi</p><p class="mt-2 text-sm leading-6 text-stone-700">{{ $display?->vision ?: 'Belum diisi.' }}</p></div><div><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Misi</p><ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-stone-700">@forelse($display?->missions ?? [] as $mission)<li>{{ $mission }}</li>@empty<li class="list-none text-stone-400">Belum diisi.</li>@endforelse</ol></div></div>
            </article>
            <div class="space-y-5">
                {{-- Hierarki & Peta Batas Wilayah Desa --}}
                <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-stone-900">Hierarki & Batas Wilayah</h3>
                            <p class="mt-0.5 text-xs text-stone-400">Struktur Dusun, RT/RW, dan peta batas desa</p>
                        </div>
                        @if($polygon || ($display?->office_latitude && $display?->office_longitude))
                            <a href="{{ \App\Support\PortalPages::url('mapping') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                                Detail GIS &rarr;
                            </a>
                        @endif
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-2">
                        @foreach(['Dusun' => $counts['hamlets'], 'RW' => $counts['rw'], 'RT' => $counts['rt']] as $label => $count)
                            <div class="rounded-2xl bg-stone-50 p-3 text-center">
                                <p class="text-2xl font-bold text-emerald-700">{{ $count }}</p>
                                <p class="text-xs text-stone-500">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if($boundaryMapOptions)
                        <div class="mt-4 space-y-2">
                            <div wire:key="village-profile-boundary-map-{{ $village->id }}-{{ $polygon?->uid ?? 'none' }}-{{ $display?->office_latitude ?? 'no' }}-{{ $display?->office_longitude ?? 'no' }}"
                                 x-data="leafletAreaMap({{ Illuminate\Support\Js::from($boundaryMapOptions) }})"
                                 class="overflow-hidden rounded-2xl border border-stone-200 shadow-inner">
                                <div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100"></div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs">
                                <span class="font-semibold {{ $polygon ? 'text-emerald-700' : 'text-amber-700' }}">
                                    {{ $polygon ? '✓ Polygon batas wilayah tersedia (versi '.$polygon->version.').' : 'Batas polygon wilayah belum dipetakan.' }}
                                </span>
                                @if($display?->office_latitude && $display?->office_longitude)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                                        ✓ Titik Kantor Desa terpasang
                                    </span>
                                @elseif($polygon)
                                    <span class="text-[11px] text-stone-400">Peta Spasial Desa</span>
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-xs font-semibold {{ $polygon ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $polygon ? 'Polygon batas desa tersedia (versi '.$polygon->version.').' : 'Polygon batas desa belum dibuat.' }}
                        </p>
                    @endif
                </article>

                {{-- Akun Pejabat & Aparatur Desa --}}
                <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-stone-900">Akun Pejabat Desa <span class="sr-only">Perangkat yang Memiliki Akses</span></h3>
                            <p class="mt-0.5 text-xs text-stone-400">Perangkat aktif dan akun resmi pemerintahan desa</p>
                        </div>
                        <a href="{{ route('dashboard', ['page' => 'admin_governance']) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                            Struktur &rarr;
                        </a>
                    </div>

                    @if(empty($officials))
                        <div class="mt-4 rounded-2xl border border-dashed border-stone-200 p-5 text-center text-xs text-stone-400">
                            Belum ada akun perangkat atau aparat desa yang tercatat aktif.
                        </div>
                    @else
                        <div class="mt-4 divide-y divide-stone-100 max-h-88 overflow-y-auto pr-1">
                            @foreach($officials as $official)
                                <div class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                                    <div class="min-w-0 pr-2">
                                        <p class="text-xs font-medium text-stone-500">{{ $official['position'] }}</p>
                                        <p class="text-sm font-bold text-stone-900">{{ $official['name'] }}</p>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center rounded-md {{ $official['source'] === 'Akun Pengguna' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-stone-100 text-stone-600' }} px-2 py-0.5 text-[10px] font-semibold">
                                        {{ $official['source'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            </div>
        </section>
    @else<section class="rounded-[1.7rem] border border-dashed border-stone-200 bg-white/80 p-12 text-center"><x-icon name="building" class="mx-auto h-10 w-10 text-stone-300" /><p class="mt-3 font-bold text-stone-700">Pilih desa untuk melihat profil</p></section>@endif

    @if(!$settingsContext && $canManage)
        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-white p-5"><p class="text-sm text-stone-500">Logo, profil, template surat, dan tanda tangan kini dikelola melalui Pengaturan.</p><x-button variant="secondary" :href="route('dashboard', ['page' => 'settings_overview'])">Buka Pengaturan</x-button></section>
    @endif

    @if($formOpen)
    <div class="fixed inset-0 z-50 grid grid-cols-[minmax(0,1fr)] place-items-center overflow-y-auto bg-emerald-950/45 p-4 backdrop-blur-sm" role="presentation">
        <div role="dialog" aria-modal="true" aria-label="Perbarui Profil Desa" tabindex="-1" x-data x-init="$nextTick(() => $el.focus())" class="isolate flex max-h-[calc(100dvh-2rem)] min-w-0 w-full max-w-5xl flex-col overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
            <form wire:submit="save" class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Pengaturan Desa</p><h3 class="mt-1 text-xl font-bold">Perbarui Profil Desa</h3></div><button type="button" wire:click="$set('formOpen', false)" class="shrink-0"><x-icon name="close" /></button></div>
                @if($errors->any())<div role="alert" class="max-h-32 shrink-0 overflow-y-auto border-b border-rose-100 bg-rose-50 px-5 py-3 text-sm text-rose-700"><p class="font-bold">Periksa kembali data berikut:</p><ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div class="min-h-0 min-w-0 flex-1 overflow-y-auto p-5"><div class="grid min-w-0 gap-4 lg:grid-cols-2">
                    <label><span class="mb-1 block text-sm font-bold">Kode Desa Lokal</span><x-input wire:model="form.local_code" /></label>
                    <label><span class="mb-1 block text-sm font-bold">Logo Desa</span><x-input type="file" wire:model="logo" accept="image/*" />@if($logo)<div class="mt-2 flex items-center gap-2"><img src="{{ $logo->temporaryUrl() }}" class="h-12 w-12 rounded-xl object-contain ring-1 ring-stone-200" alt="Pratinjau logo baru"><span class="text-xs text-stone-500">Pratinjau logo baru</span></div>@elseif(!empty($form['logo_path']))<div class="mt-2 flex items-center gap-2"><img src="{{ \App\Support\VillageLetterPresentation::image($form['logo_path'], 'public') ?: Storage::disk('public')->url($form['logo_path']) }}" class="h-12 w-12 rounded-xl object-contain ring-1 ring-stone-200" alt="Logo saat ini"><span class="text-xs text-stone-500">Logo saat ini</span></div>@endif</label>
                    <label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">Alamat Kantor</span><x-textarea wire:model="form.office_address" /></label>
                    <label><span class="mb-1 block text-sm font-bold">Telepon</span><x-input wire:model="form.phone" /></label>
                    <label><span class="mb-1 block text-sm font-bold">Email</span><x-input type="email" wire:model="form.email" /></label>
                    <label><span class="mb-1 block text-sm font-bold">Website</span><x-input wire:model="form.website" placeholder="https://..." /></label>
                    <label><span class="mb-1 block text-sm font-bold">Moto</span><x-input wire:model="form.motto" /></label>
                    <label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">Visi</span><x-textarea wire:model="form.vision" rows="3" /></label>
                    <label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold">Misi (satu baris satu misi)</span><x-textarea wire:model="form.missions_text" rows="5" /></label>
                    <label><span class="mb-1 block text-sm font-bold">Hari Jadi</span><x-input type="date" wire:model="form.anniversary_date" /></label>
                    <div class="grid grid-cols-[1fr_8rem] gap-2">
                        <label><span class="mb-1 block text-sm font-bold">Luas Wilayah</span><x-input type="number" step="0.0001" wire:model="form.area_size" /></label>
                        <label><span class="mb-1 block text-sm font-bold">Satuan</span><x-select wire:model="form.area_unit"><option value="KM2">km²</option><option value="HA">ha</option><option value="M2">m²</option></x-select></label>
                    </div>

                    {{-- Map Coordinate Picker for Village Office --}}
                    <div class="sm:col-span-2 space-y-3 rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Peta Lokasi Kantor Desa</p>
                                <p class="text-xs text-stone-500">Klik lokasi pada peta atau cari jalan/dusun untuk menentukan titik koordinat kantor desa.</p>
                            </div>
                        </div>

                        @if($mapOptions && $village)
                            <div wire:key="village-office-map-picker-{{ $village->id }}" x-data="leafletCoordinatePicker({
                                ...{{ Illuminate\Support\Js::from($mapOptions) }},
                                latitude: $wire.entangle('form.office_latitude'),
                                longitude: $wire.entangle('form.office_longitude'),
                                editable: true
                            })" class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white p-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span class="text-[11px] font-bold text-stone-500 uppercase tracking-wider mr-1">Fokus Cepat:</span>
                                        <button type="button" @click="flyTo(-2.0558, 119.2941, 15)" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Topoyo</button>
                                        <button type="button" @click="flyTo(-2.0864, 119.3400, 15)" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Tobadak</button>
                                        <button type="button" @click="flyTo(-2.1481, 119.2312, 14)" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Budong-Budong</button>
                                        <button type="button" @click="flyTo(-2.2743, 119.2891, 14)" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Pangale</button>
                                        <button type="button" @click="flyTo(-1.8392, 119.4674, 14)" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm">📍 Karossa</button>
                                        <button type="button" @click="useCurrentLocation()" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition shadow-sm" title="Gunakan GPS perangkat">🧭 GPS Kantor</button>
                                    </div>
                                </div>
                                <div class="overflow-hidden rounded-2xl border border-stone-200">
                                    <div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100"></div>
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-3">
                            <label><span class="mb-1 block text-xs font-bold text-stone-600">Latitude Kantor</span><x-input type="number" step="0.0000001" wire:model="form.office_latitude" /></label>
                            <label><span class="mb-1 block text-xs font-bold text-stone-600">Longitude Kantor</span><x-input type="number" step="0.0000001" wire:model="form.office_longitude" /></label>
                        </div>
                    </div>
                </div></div>
                <div class="flex shrink-0 justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('formOpen', false)">Batal</x-button><x-button type="submit">Simpan Profil</x-button></div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal Impor Excel Profil Desa --}}
    @if ($importModalOpen)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="executeImport">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Impor Profil Desa</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">Impor Profil Desa dari Excel</h3>
                        <p class="mt-1 text-sm text-stone-500">Unggah berkas spreadsheet untuk memperbarui informasi resmi desa secara cepat.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100">
                        <x-icon name="close" />
                    </button>
                </div>
                <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 text-sm leading-6 text-emerald-900">
                        <div class="flex items-start gap-3">
                            <x-icon name="download" class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-700" />
                            <div>
                                <p class="font-bold">Unduh Template Resmi</p>
                                <p class="mt-0.5 text-xs text-emerald-800">
                                    Gunakan format kolom yang sudah disediakan agar sistem dapat memvalidasi dan memetakan informasi desa dengan tepat.
                                </p>
                                <a href="{{ route('village-profile.import-template') }}" class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold text-emerald-700 shadow-sm transition hover:bg-emerald-50">
                                    <x-icon name="download" class="h-3.5 w-3.5" />
                                    Unduh Template Excel Profil (.xlsx)
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wide text-stone-500" for="import-file">
                            Pilih Berkas Excel (.xlsx, .xls, .csv) <span class="text-rose-500">*</span>
                        </label>
                        <x-input type="file" id="import-file" wire:model="importFile" accept=".xlsx,.xls,.csv" />
                        <div wire:loading wire:target="importFile" class="text-xs font-medium text-emerald-600">
                            Mengunggah berkas...
                        </div>
                        @error('importFile')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5 sm:px-6">
                    <x-button type="button" variant="secondary" wire:click="closeImportModal">Batal</x-button>
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="executeImport,importFile">
                        Mulai Impor Profil
                    </x-button>
                </div>
            </form>
        </x-modal>
    @endif

</div>
