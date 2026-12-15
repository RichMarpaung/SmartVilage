@php
    $rowPayloads = [];
    foreach ($records as $item) {
        $goodFmt = rtrim(rtrim(number_format((float) $item->good_qty, 2, ',', '.'), '0'), ',');
        $damagedFmt = rtrim(rtrim(number_format((float) $item->damaged_qty, 2, ',', '.'), '0'), ',');
        $availLabel = \App\Support\VillageInfrastructureCatalog::AVAILABILITY[$item->availability_status] ?? $item->availability_status;
        $condLabel = \App\Support\VillageInfrastructureCatalog::CONDITIONS[$item->condition_status] ?? $item->condition_status;
        $parcelSummary = $item->landParcel
            ? 'Persil '.($item->landParcel->parcel_number ?: '#'.$item->landParcel->id).' ('.$item->landParcel->owner_type.') · '.number_format((float) $item->landParcel->total_area_sqm, 0, ',', '.').' m²'
            : 'Tidak terhubung ke persil tertentu';

        $rowPayloads[(string) $item->id] = [
            'id' => $item->id,
            'village_id' => $item->village_id,
            'village_name' => $item->village?->name ?? '—',
            'sub_category' => $item->sub_category,
            'name' => $item->name,
            'good_qty' => (float) $item->good_qty,
            'damaged_qty' => (float) $item->damaged_qty,
            'good_label' => $goodFmt.' '.$item->unit,
            'damaged_label' => $damagedFmt.' '.$item->unit,
            'unit' => $item->unit,
            'availability_status' => $item->availability_status,
            'availability_label' => $availLabel,
            'condition_status' => $item->condition_status,
            'condition_label' => $condLabel,
            'ownership' => $item->ownership ?? '',
            'hamlet_id' => $item->hamlet_id,
            'hamlet_name' => $item->hamlet?->name ?? 'Seluruh Desa / Umum',
            'village_land_parcel_id' => $item->village_land_parcel_id,
            'parcel_summary' => $parcelSummary,
            'location_text' => $item->location_text ?? '',
            'notes' => $item->notes ?? '',
        ];
    }

    $storePayload = [
        'defaultVillageId' => $defaultVillageId,
        'firstSubCategory' => $firstSubCategory,
        'items' => $rowPayloads,
        'hamlets' => $hamlets->map(fn ($h) => ['id' => (string) $h->id, 'village_id' => (string) $h->village_id, 'name' => $h->name])->values()->all(),
        'landParcels' => $landParcels->map(fn ($lp) => ['id' => (string) $lp->id, 'village_id' => (string) $lp->village_id, 'label' => 'Persil '.($lp->parcel_number ?: '#'.$lp->id).' · '.$lp->owner_type.($lp->owner_name ? ' ('.$lp->owner_name.')' : '').' · '.number_format((float) $lp->total_area_sqm, 0, ',', '.').' m²'])->values()->all(),
    ];
@endphp

<div
    class="space-y-5"
    x-data="{
        detailOpen: false,
        formOpen: false,
        saving: false,
        editingId: null,
        detail: {},
        form: {
            village_id: '',
            sub_category: '',
            name: '',
            good_qty: '0',
            damaged_qty: '0',
            unit: 'unit',
            availability_status: 'ADA',
            condition_status: 'BAIK',
            ownership: 'Pemerintah Desa',
            hamlet_id: '',
            village_land_parcel_id: '',
            location_text: '',
            notes: ''
        },
        readStore() {
            const el = this.$refs.store;
            if (!el) return { defaultVillageId: '', firstSubCategory: '', items: {}, hamlets: [], landParcels: [] };
            try { return JSON.parse(el.textContent || '{}'); } catch (e) { return { defaultVillageId: '', firstSubCategory: '', items: {}, hamlets: [], landParcels: [] }; }
        },
        get filteredHamlets() {
            const s = this.readStore();
            return (s.hamlets || []).filter(h => !this.form.village_id || h.village_id === String(this.form.village_id));
        },
        get filteredParcels() {
            const s = this.readStore();
            return (s.landParcels || []).filter(p => !this.form.village_id || p.village_id === String(this.form.village_id));
        },
        openDetail(id) {
            const s = this.readStore();
            const item = (s.items || {})[String(id)];
            if (!item) return;
            this.detail = item;
            this.formOpen = false;
            this.detailOpen = true;
        },
        openCreate() {
            const s = this.readStore();
            this.editingId = null;
            this.form = {
                village_id: s.defaultVillageId || '',
                sub_category: s.firstSubCategory || '',
                name: '',
                good_qty: '0',
                damaged_qty: '0',
                unit: 'unit',
                availability_status: 'ADA',
                condition_status: 'BAIK',
                ownership: 'Pemerintah Desa',
                hamlet_id: '',
                village_land_parcel_id: '',
                location_text: '',
                notes: ''
            };
            this.detailOpen = false;
            this.formOpen = true;
        },
        openEdit(id) {
            const s = this.readStore();
            const item = (s.items || {})[String(id)];
            if (!item) return;
            this.editingId = item.id;
            this.form = {
                village_id: String(item.village_id || s.defaultVillageId || ''),
                sub_category: item.sub_category || s.firstSubCategory || '',
                name: item.name || '',
                good_qty: String(item.good_qty ?? 0),
                damaged_qty: String(item.damaged_qty ?? 0),
                unit: item.unit || 'unit',
                availability_status: item.availability_status || 'ADA',
                condition_status: item.condition_status || 'BAIK',
                ownership: item.ownership || 'Pemerintah Desa',
                hamlet_id: item.hamlet_id ? String(item.hamlet_id) : '',
                village_land_parcel_id: item.village_land_parcel_id ? String(item.village_land_parcel_id) : '',
                location_text: item.location_text || '',
                notes: item.notes || ''
            };
            this.detailOpen = false;
            this.formOpen = true;
        },
        closeAll() {
            this.detailOpen = false;
            this.formOpen = false;
        },
        async submitForm() {
            if (this.saving) return;
            this.saving = true;
            try {
                await $wire.saveForm(this.form, this.editingId);
            } finally {
                this.saving = false;
            }
        }
    }"
    @infrastructure-saved.window="closeAll()"
    @keydown.escape.window="closeAll()"
>
    <script type="application/json" x-ref="store">@json($storePayload)</script>

    <x-toast :notice="$notice" :error="$errorNotice" :seq="$flash" error-title="Gagal memproses data" />

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    {{ $meta['prodeskel_ref'] }}
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">{{ $meta['title'] }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $meta['subtitle'] }}</p>
            </div>
            @if($canManage)
                <x-button type="button" @click="openCreate()">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Data Sarana
                </x-button>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3 border-t border-stone-100 bg-stone-50/50 px-5 py-4 sm:grid-cols-4 sm:px-6">
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-stone-400">Total Item</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($summary['total_items']) }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-emerald-600">Tersedia / Ada</p>
                <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['available_items']) }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-teal-600">Kondisi Baik</p>
                <p class="mt-1 text-xl font-bold text-teal-700">{{ number_format($summary['good_items']) }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-amber-600">Perlu Perbaikan</p>
                <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['damaged_items']) }}</p>
            </div>
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$records->total()" label="data sarana & prasarana" />
            <div class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-filter.search wire:model.live.debounce.350ms="search" placeholder="Cari nama sarana, lokasi, catatan..." label="Cari" />
                <x-filter.select wire:model.change="subCategoryFilter" label="Sub Kategori">
                    <option value="">Semua sub kategori</option>
                    @foreach($meta['sub_categories'] as $subKey => $subLabel)
                        <option value="{{ $subKey }}">{{ $subLabel }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.change="conditionFilter" label="Kondisi">
                    <option value="">Semua kondisi</option>
                    @foreach(\App\Support\VillageInfrastructureCatalog::CONDITIONS as $condKey => $condLabel)
                        <option value="{{ $condKey }}">{{ $condLabel }}</option>
                    @endforeach
                </x-filter.select>
                @if($requiresVillageFilter)
                    <x-filter.select wire:model.change="villageFilter" label="Desa">
                        <option value="">Semua desa</option>
                        @foreach($villages as $v)
                            <option value="{{ $v->id }}">{{ $v->name }}</option>
                        @endforeach
                    </x-filter.select>
                @endif
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Sub Kategori &amp; Nama Sarana</th>
                        <th class="px-4 py-3 text-right">Kondisi Baik</th>
                        <th class="px-4 py-3 text-right">Kondisi Rusak</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Lokasi / Kepemilikan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse($records as $item)
                        @php
                            $row = $rowPayloads[(string) $item->id];
                        @endphp
                        <tr wire:key="infra-row-{{ $item->id }}" class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40 transition">
                            <td class="px-5 py-3.5">
                                <p class="text-xs font-semibold text-emerald-700">{{ $item->sub_category }}</p>
                                <p class="font-bold text-stone-900">{{ $item->name }}</p>
                                @if($requiresVillageFilter && $item->village)
                                    <p class="text-xs text-stone-400">{{ $item->village->name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-stone-800 tabular-nums">
                                {{ $row['good_label'] }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold tabular-nums {{ (float) $item->damaged_qty > 0 ? 'text-amber-700' : 'text-stone-400' }}">
                                {{ $row['damaged_label'] }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->availability_status === 'ADA' ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">
                                        {{ $row['availability_label'] }}
                                    </span>
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->condition_status === 'BAIK' ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $row['condition_label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-stone-600">
                                <p class="font-medium text-stone-800">{{ $item->hamlet?->name ?: ($item->location_text ?: 'Wilayah Desa') }}</p>
                                <p class="text-stone-400">{{ $item->ownership ?: '—' }}</p>
                                @if($item->landParcel)
                                    <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[0.68rem] font-semibold text-emerald-700">
                                        Persil {{ $item->landParcel->parcel_number ?: '#'.$item->landParcel->id }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <x-button type="button" size="sm" variant="secondary" @click="openDetail({{ $item->id }})">Detail</x-button>
                                    @if($canManage)
                                        <x-button type="button" size="sm" variant="secondary" @click="openEdit({{ $item->id }})">Edit</x-button>
                                        <x-button type="button" size="sm" variant="danger" wire:click="deleteRecord({{ $item->id }})" wire:confirm="Hapus data sarana ini?">Hapus</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="mx-auto flex max-w-md flex-col items-center">
                                    <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                        <x-icon name="building" class="h-6 w-6" />
                                    </div>
                                    <h3 class="mt-3 text-base font-bold text-stone-900">Belum ada data {{ strtolower($meta['title']) }}</h3>
                                    <p class="mt-1 text-sm text-stone-500">Tambahkan data sarana dan prasarana sesuai kondisi lapangan agar masuk ke laporan Profil Desa.</p>
                                    @if($canManage)
                                        <x-button type="button" class="mt-4" @click="openCreate()">
                                            <x-icon name="plus" class="h-4 w-4" /> Tambah Data Sarana
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 text-xs text-stone-500 sm:px-6">
            <span>Halaman {{ $records->currentPage() }} dari {{ $records->lastPage() }}</span>
            <div class="flex items-center gap-2">
                <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$records->onFirstPage()">Sebelumnya</x-button>
                <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="! $records->hasMorePages()">Berikutnya</x-button>
            </div>
        </div>
    </section>

    {{-- Modal Detail --}}
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm" role="presentation" @click.self="closeAll()">
        <div role="dialog" aria-modal="true" class="w-full max-w-xl rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
            <div class="flex items-start justify-between border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700" x-text="detail.sub_category"></p>
                    <h3 class="mt-1 text-lg font-bold text-stone-900" x-text="detail.name"></h3>
                </div>
                <button type="button" @click="closeAll()" aria-label="Tutup" class="grid h-8 w-8 place-items-center rounded-lg text-lg text-stone-400 hover:bg-stone-100 hover:text-stone-700">&times;</button>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2 text-sm">
                <div><p class="text-xs font-bold uppercase text-stone-400">Desa</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.village_name"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Kepemilikan / Pengelola</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.ownership || '—'"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Kondisi Baik</p><p class="mt-1 font-semibold text-emerald-700" x-text="detail.good_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Kondisi Rusak</p><p class="mt-1 font-semibold text-amber-700" x-text="detail.damaged_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Ketersediaan</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.availability_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Kondisi Umum</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.condition_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Dusun</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.hamlet_name"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Lokasi Detail</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.location_text || '—'"></p></div>
                <div class="sm:col-span-2">
                    <p class="text-xs font-bold uppercase text-stone-400">Referensi Persil / Tanah Kas Desa</p>
                    <p class="mt-1 font-semibold text-stone-800" x-text="detail.parcel_summary"></p>
                </div>
                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-1 text-stone-700" x-text="detail.notes || 'Tidak ada keterangan tambahan.'"></p></div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 px-6 py-3">
                @if($canManage)
                    <x-button type="button" variant="secondary" @click="openEdit(detail.id)">Edit</x-button>
                @endif
                <x-button type="button" variant="secondary" @click="closeAll()">Tutup</x-button>
            </div>
        </div>
    </div>

    {{-- Modal Tambah / Edit --}}
    <div x-show="formOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm" role="presentation" @click.self="closeAll()">
        <div role="dialog" aria-modal="true" class="w-full max-w-2xl rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
            <form @submit.prevent="submitForm()" class="flex max-h-[85vh] flex-col">
                <div class="flex items-start justify-between border-b border-stone-100 px-6 py-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $meta['prodeskel_ref'] }}</p>
                        <h3 class="mt-1 text-lg font-bold text-stone-900" x-text="editingId ? 'Edit Data Sarana & Prasarana' : 'Tambah Data Sarana & Prasarana'"></h3>
                    </div>
                    <button type="button" @click="closeAll()" aria-label="Tutup" class="grid h-8 w-8 place-items-center rounded-lg text-lg text-stone-400 hover:bg-stone-100 hover:text-stone-700">&times;</button>
                </div>

                <div class="grid flex-1 gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                    @if($villages->count() > 1)
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Desa</span>
                            <x-select x-model="form.village_id">
                                <option value="">Pilih desa...</option>
                                @foreach($villages as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </x-select>
                            @error('village_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </label>
                    @endif

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Sub Kategori</span>
                        <x-select x-model="form.sub_category">
                            @foreach($meta['sub_categories'] as $subKey => $subLabel)
                                <option value="{{ $subKey }}">{{ $subLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('sub_category')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Sarana / Prasarana</span>
                        <x-input x-model="form.name" required placeholder="Contoh: Jalan Aspal Poros Desa / Masjid Raya / Sumur Bor" />
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah / Panjang Baik</span>
                        <x-input type="number" step="0.01" min="0" x-model="form.good_qty" required />
                        @error('good_qty')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah / Panjang Rusak</span>
                        <x-input type="number" step="0.01" min="0" x-model="form.damaged_qty" required />
                        @error('damaged_qty')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Satuan</span>
                        <x-select x-model="form.unit">
                            @foreach(\App\Support\VillageInfrastructureCatalog::UNITS as $uKey => $uLabel)
                                <option value="{{ $uKey }}">{{ $uLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('unit')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Status Ketersediaan</span>
                        <x-select x-model="form.availability_status">
                            @foreach(\App\Support\VillageInfrastructureCatalog::AVAILABILITY as $aKey => $aLabel)
                                <option value="{{ $aKey }}">{{ $aLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('availability_status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kondisi Umum</span>
                        <x-select x-model="form.condition_status">
                            @foreach(\App\Support\VillageInfrastructureCatalog::CONDITIONS as $cKey => $cLabel)
                                <option value="{{ $cKey }}">{{ $cLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('condition_status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kepemilikan / Pengelola</span>
                        <x-select x-model="form.ownership">
                            @foreach(\App\Support\VillageInfrastructureCatalog::OWNERSHIPS as $oKey => $oLabel)
                                <option value="{{ $oKey }}">{{ $oLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('ownership')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Wilayah Dusun (Opsional)</span>
                        <x-select x-model="form.hamlet_id">
                            <option value="">Seluruh Desa / Umum</option>
                            <template x-for="h in filteredHamlets" :key="h.id">
                                <option :value="h.id" x-text="h.name"></option>
                            </template>
                        </x-select>
                        @error('hamlet_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Lokasi Detail</span>
                        <x-input x-model="form.location_text" placeholder="Contoh: Dusun Tobadak Induk" />
                        @error('location_text')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Persil Tanah / Tanah Kas Desa (Opsional)</span>
                        <x-select x-model="form.village_land_parcel_id">
                            <option value="">Tidak terhubung ke persil (sarana umum/jaringan)</option>
                            <template x-for="lp in filteredParcels" :key="lp.id">
                                <option :value="lp.id" x-text="lp.label"></option>
                            </template>
                        </x-select>
                        @error('village_land_parcel_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Keterangan / Catatan</span>
                        <x-textarea x-model="form.notes" rows="2" placeholder="Catatan kondisi, kapasitas, atau pemanfaat (KK)..." />
                        @error('notes')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-stone-100 px-6 py-3">
                    <x-button type="button" variant="secondary" @click="closeAll()">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="saving">
                        <span x-show="!saving">Simpan Data</span>
                        <span x-show="saving">Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</div>
