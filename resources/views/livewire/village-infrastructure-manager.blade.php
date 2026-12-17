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
            'facility_type' => $item->facility_type ?? '',
            'religion_type' => $item->religion_type ?? '',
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
            'manager_name' => $item->manager_name ?? '',
            'leader_name' => $item->leader_name ?? '',
            'leader_role' => $item->leader_role ?? '',
            'leader_phone' => $item->leader_phone ?? '',
            'capacity' => $item->capacity ?? '',
            'hamlet_id' => $item->hamlet_id,
            'hamlet_name' => $item->hamlet?->name ?? 'Seluruh Desa / Umum',
            'village_land_parcel_id' => $item->village_land_parcel_id,
            'parcel_summary' => $parcelSummary,
            'location_text' => $item->location_text ?? '',
            'latitude' => $item->latitude !== null ? (string) $item->latitude : '',
            'longitude' => $item->longitude !== null ? (string) $item->longitude : '',
            'notes' => $item->notes ?? '',
        ];
    }

    $storePayload = [
        'defaultVillageId' => $defaultVillageId,
        'firstSubCategory' => $firstSubCategory,
        'defaultFacilityType' => $defaultFacilityType,
        'centerLat' => $centerLat,
        'centerLng' => $centerLng,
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
        _formMap: null,
        _formMarker: null,
        _detailMap: null,
        _detailMarker: null,
        form: {
            village_id: '',
            sub_category: '',
            name: '',
            facility_type: '',
            religion_type: '',
            good_qty: '1',
            damaged_qty: '0',
            unit: 'unit',
            availability_status: 'ADA',
            condition_status: 'BAIK',
            ownership: 'Pemerintah Desa',
            manager_name: '',
            leader_name: '',
            leader_role: '',
            leader_phone: '',
            capacity: '',
            hamlet_id: '',
            village_land_parcel_id: '',
            location_text: '',
            latitude: '',
            longitude: '',
            notes: ''
        },
        readStore() {
            const el = this.$refs.store;
            if (!el) return { defaultVillageId: '', firstSubCategory: '', centerLat: -2.14765, centerLng: 119.33985, items: {}, hamlets: [], landParcels: [] };
            try { return JSON.parse(el.textContent || '{}'); } catch (e) { return { defaultVillageId: '', firstSubCategory: '', centerLat: -2.14765, centerLng: 119.33985, items: {}, hamlets: [], landParcels: [] }; }
        },
        get filteredHamlets() {
            const s = this.readStore();
            return (s.hamlets || []).filter(h => !this.form.village_id || h.village_id === String(this.form.village_id));
        },
        get filteredParcels() {
            const s = this.readStore();
            return (s.landParcels || []).filter(p => !this.form.village_id || p.village_id === String(this.form.village_id));
        },
        _makePinIcon() {
            return window.L.divIcon({
                className: '',
                html: '<span class=sv-infra-pin></span>',
                iconSize: [20, 20],
                iconAnchor: [10, 10],
            });
        },
        _addBaseTileLayer(map) {
            return window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
                referrerPolicy: 'strict-origin-when-cross-origin',
            }).addTo(map);
        },
        initFormMap() {
            if (!window.L || !this.$refs.formMap) return;
            const s = this.readStore();
            const lat = this.form.latitude ? parseFloat(this.form.latitude) : (s.centerLat || -2.0864);
            const lng = this.form.longitude ? parseFloat(this.form.longitude) : (s.centerLng || 119.3400);
            if (!this._formMap) {
                this._formMap = window.L.map(this.$refs.formMap).setView([lat, lng], 15);
                this._addBaseTileLayer(this._formMap);
                this._formMap.on('click', (e) => {
                    this.setFormPin(e.latlng.lat, e.latlng.lng);
                });
            } else {
                this._formMap.setView([lat, lng], 15);
            }
            if (this.form.latitude && this.form.longitude) {
                this.setFormPin(parseFloat(this.form.latitude), parseFloat(this.form.longitude));
            } else if (this._formMarker) {
                this._formMap.removeLayer(this._formMarker);
                this._formMarker = null;
            }
            setTimeout(() => this._formMap?.invalidateSize(), 180);
        },
        setFormPin(lat, lng) {
            const rLat = Number(lat).toFixed(7);
            const rLng = Number(lng).toFixed(7);
            this.form.latitude = rLat;
            this.form.longitude = rLng;
            if (!this._formMap || !window.L) return;
            if (this._formMarker) {
                this._formMarker.setLatLng([lat, lng]);
            } else {
                this._formMarker = window.L.marker([lat, lng], { draggable: true, icon: this._makePinIcon() }).addTo(this._formMap);
                this._formMarker.on('dragend', () => {
                    const pos = this._formMarker.getLatLng();
                    this.form.latitude = pos.lat.toFixed(7);
                    this.form.longitude = pos.lng.toFixed(7);
                });
            }
        },
        clearFormPin() {
            this.form.latitude = '';
            this.form.longitude = '';
            if (this._formMarker && this._formMap) {
                this._formMap.removeLayer(this._formMarker);
                this._formMarker = null;
            }
        },
        initDetailMap() {
            if (!window.L || !this.$refs.detailMap || !this.detail.latitude || !this.detail.longitude) return;
            const lat = parseFloat(this.detail.latitude);
            const lng = parseFloat(this.detail.longitude);
            if (!this._detailMap) {
                this._detailMap = window.L.map(this.$refs.detailMap).setView([lat, lng], 16);
                this._addBaseTileLayer(this._detailMap);
            } else {
                this._detailMap.setView([lat, lng], 16);
            }
            if (this._detailMarker) {
                this._detailMarker.setLatLng([lat, lng]);
            } else {
                this._detailMarker = window.L.marker([lat, lng], { icon: this._makePinIcon() }).addTo(this._detailMap);
            }
            setTimeout(() => this._detailMap?.invalidateSize(), 180);
        },
        openDetail(id) {
            const s = this.readStore();
            const item = (s.items || {})[String(id)];
            if (!item) return;
            this.detail = item;
            this.formOpen = false;
            this.detailOpen = true;
            this.$nextTick(() => this.initDetailMap());
        },
        openCreate(presetSub = null, presetType = null) {
            const s = this.readStore();
            const subCat = presetSub ?? (s.firstSubCategory || '');
            const facType = presetType !== null ? (presetType === '__NONE__' ? '' : presetType) : (s.defaultFacilityType || '');
            let relType = '';
            if (facType === 'Masjid' || facType === 'Mushola / Langgar') relType = 'Islam';
            else if (facType === 'Gereja Kristen') relType = 'Kristen';
            else if (facType === 'Gereja Katolik') relType = 'Katolik';
            else if (facType === 'Pura') relType = 'Hindu';
            else if (facType === 'Vihara') relType = 'Buddha';
            else if (facType === 'Klenteng') relType = 'Konghucu';
            this.editingId = null;
            this.form = {
                village_id: s.defaultVillageId || '',
                sub_category: subCat,
                name: '',
                facility_type: facType,
                religion_type: relType,
                good_qty: '1',
                damaged_qty: '0',
                unit: 'unit',
                availability_status: 'ADA',
                condition_status: 'BAIK',
                ownership: 'Pemerintah Desa',
                manager_name: '',
                leader_name: '',
                leader_role: '',
                leader_phone: '',
                capacity: '',
                hamlet_id: '',
                village_land_parcel_id: '',
                location_text: '',
                latitude: '',
                longitude: '',
                notes: ''
            };
            this.detailOpen = false;
            this.formOpen = true;
            this.$nextTick(() => this.initFormMap());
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
                facility_type: item.facility_type || '',
                religion_type: item.religion_type || '',
                good_qty: String(item.good_qty ?? 0),
                damaged_qty: String(item.damaged_qty ?? 0),
                unit: item.unit || 'unit',
                availability_status: item.availability_status || 'ADA',
                condition_status: item.condition_status || 'BAIK',
                ownership: item.ownership || 'Pemerintah Desa',
                manager_name: item.manager_name || '',
                leader_name: item.leader_name || '',
                leader_role: item.leader_role || '',
                leader_phone: item.leader_phone || '',
                capacity: item.capacity || '',
                hamlet_id: item.hamlet_id ? String(item.hamlet_id) : '',
                village_land_parcel_id: item.village_land_parcel_id ? String(item.village_land_parcel_id) : '',
                location_text: item.location_text || '',
                latitude: item.latitude || '',
                longitude: item.longitude || '',
                notes: item.notes || ''
            };
            this.detailOpen = false;
            this.formOpen = true;
            this.$nextTick(() => this.initFormMap());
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
    <style>.sv-infra-pin{display:block;width:20px;height:20px;border-radius:9999px;border:3px solid #fff;background:#059669;box-shadow:0 2px 8px rgba(0,0,0,0.35);}</style>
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

        @if($isDrilldown)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-emerald-50/50 px-5 py-3 sm:px-6">
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($selectedSubCategory !== '')
                        <x-button type="button" size="sm" variant="secondary" wire:click="closeGroup">
                            ← Semua Kelompok
                        </x-button>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $selectedSubCategory }}</p>
                            <p class="text-sm font-bold text-stone-900">
                                Daftar {{ $selectedFacilityType !== '' && $selectedFacilityType !== '__NONE__' ? $selectedFacilityType : $selectedSubCategory }}
                                <span class="ml-1 font-normal text-stone-500">({{ $records->total() }} entri tercatat)</span>
                            </p>
                        </div>
                    @else
                        <p class="text-sm font-semibold text-stone-700">Hasil pencarian untuk: <strong class="text-emerald-800">"{{ $search }}"</strong> ({{ $records->total() }} data)</p>
                    @endif
                </div>
                @if($canManage && $selectedSubCategory !== '')
                    <x-button type="button" size="sm" @click="openCreate('{{ addslashes($selectedSubCategory) }}', '{{ addslashes($selectedFacilityType) }}')">
                        <x-icon name="plus" class="h-4 w-4" /> Tambah {{ $selectedFacilityType !== '' && $selectedFacilityType !== '__NONE__' ? $selectedFacilityType : 'Data' }}
                    </x-button>
                @endif
            </div>
        @endif

        <div class="overflow-x-auto">
            @if(! $isDrilldown)
                <table wire:key="infra-summary-table" class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Sub Kategori &amp; Jenis Sarana</th>
                            <th class="px-4 py-3 text-right">Jumlah Unit / Data</th>
                            <th class="px-4 py-3 text-right">Total Baik</th>
                            <th class="px-4 py-3 text-right">Total Rusak</th>
                            <th class="px-4 py-3 text-left">Titik GIS</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 bg-white">
                        @forelse($groupedSummary as $grp)
                            @php
                                $goodFmt = rtrim(rtrim(number_format((float) $grp['good_total'], 2, ',', '.'), '0'), ',');
                                $damagedFmt = rtrim(rtrim(number_format((float) $grp['damaged_total'], 2, ',', '.'), '0'), ',');
                            @endphp
                            <tr wire:key="grp-row-{{ md5($grp['sub_category'].'|'.$grp['facility_type']) }}" class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-semibold text-emerald-700">{{ $grp['sub_category'] }}</span>
                                        @if($grp['religion_type'])
                                            <span class="inline-flex rounded-md bg-indigo-50 px-1.5 py-0.5 text-[0.65rem] font-bold text-indigo-700">{{ $grp['religion_type'] }}</span>
                                        @endif
                                    </div>
                                    <p class="font-bold text-stone-900">{{ $grp['type_label'] }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $grp['sample_names'] }}{{ $grp['item_count'] > 3 ? ', dll.' : '' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-stone-900 tabular-nums">
                                    {{ $grp['item_count'] }} daftar
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-700 tabular-nums">
                                    {{ $goodFmt }} {{ $grp['unit'] }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums {{ $grp['damaged_total'] > 0 ? 'text-amber-700' : 'text-stone-400' }}">
                                    {{ $damagedFmt }} {{ $grp['unit'] }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($grp['gis_count'] > 0)
                                        <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700">
                                            {{ $grp['gis_count'] }} titik GIS
                                        </span>
                                    @else
                                        <span class="text-xs text-stone-400">Belum ditandai</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                            wire:click="openGroup('{{ addslashes($grp['sub_category']) }}', '{{ addslashes($grp['facility_type']) }}')"
                                            class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-stone-50">
                                            Lihat Daftar ({{ $grp['item_count'] }})
                                        </button>
                                        @if($canManage)
                                            <button type="button"
                                                @click="openCreate('{{ addslashes($grp['sub_category']) }}', '{{ addslashes($grp['facility_type']) }}')"
                                                class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                                + Tambah
                                            </button>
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
            @else
            <table wire:key="infra-detail-table" class="min-w-full divide-y divide-stone-200 text-sm">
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
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="text-xs font-semibold text-emerald-700">{{ $item->sub_category }}</p>
                                    @if($item->facility_type)
                                        <span class="inline-flex rounded-md bg-stone-100 px-1.5 py-0.5 text-[0.65rem] font-bold text-stone-700">{{ $item->facility_type }}</span>
                                    @endif
                                    @if($item->religion_type)
                                        <span class="inline-flex rounded-md bg-indigo-50 px-1.5 py-0.5 text-[0.65rem] font-bold text-indigo-700">{{ $item->religion_type }}</span>
                                    @endif
                                </div>
                                <p class="font-bold text-stone-900">{{ $item->name }}</p>
                                @if($item->leader_name || $item->manager_name)
                                    <p class="mt-0.5 text-xs text-stone-500">
                                        @if($item->leader_name)
                                            <span>{{ $item->leader_role ? $item->leader_role.': ' : '' }}<strong class="text-stone-700">{{ $item->leader_name }}</strong></span>
                                        @endif
                                        @if($item->leader_name && $item->manager_name) · @endif
                                        @if($item->manager_name)
                                            <span>Pengelola: {{ $item->manager_name }}</span>
                                        @endif
                                    </p>
                                @endif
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
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($item->landParcel)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[0.68rem] font-semibold text-emerald-700">
                                            Persil {{ $item->landParcel->parcel_number ?: '#'.$item->landParcel->id }}
                                        </span>
                                    @endif
                                    @if($item->latitude !== null && $item->longitude !== null)
                                        <span class="inline-flex rounded-full bg-teal-50 px-2 py-0.5 text-[0.68rem] font-semibold text-teal-700">
                                            GIS Terpasang
                                        </span>
                                    @endif
                                </div>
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
            @endif
        </div>

        @if($isDrilldown)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 text-xs text-stone-500 sm:px-6">
                <span>Halaman {{ $records->currentPage() }} dari {{ $records->lastPage() }}</span>
                <div class="flex items-center gap-2">
                    <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$records->onFirstPage()">Sebelumnya</x-button>
                    <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="! $records->hasMorePages()">Berikutnya</x-button>
                </div>
            </div>
        @endif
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
            <div class="max-h-[75vh] overflow-y-auto p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-xs font-bold uppercase text-stone-400">Desa</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.village_name"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Kepemilikan</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.ownership || '—'"></p></div>
                    <template x-if="detail.facility_type">
                        <div><p class="text-xs font-bold uppercase text-stone-400">Jenis Spesifik</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.facility_type"></p></div>
                    </template>
                    <template x-if="detail.religion_type">
                        <div><p class="text-xs font-bold uppercase text-stone-400">Agama / Peruntukan Ibadah</p><p class="mt-1 font-semibold text-indigo-700" x-text="detail.religion_type"></p></div>
                    </template>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Pengelola / Pengurus</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.manager_name || '—'"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Pemimpin Ibadah / Penanggung Jawab</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.leader_name ? ((detail.leader_role ? detail.leader_role + ': ' : '') + detail.leader_name) : '—'"></p></div>
                    <template x-if="detail.leader_phone">
                        <div><p class="text-xs font-bold uppercase text-stone-400">Kontak / Telepon</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.leader_phone"></p></div>
                    </template>
                    <template x-if="detail.capacity">
                        <div><p class="text-xs font-bold uppercase text-stone-400">Kapasitas / Ukuran</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.capacity"></p></div>
                    </template>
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
                <div x-show="detail.latitude && detail.longitude" class="overflow-hidden rounded-2xl border border-stone-200">
                    <div class="flex items-center justify-between bg-stone-50 px-4 py-2 text-xs font-bold text-stone-700">
                        <span>Lokasi GIS Sarana &amp; Prasarana</span>
                        <span class="font-mono text-stone-500" x-text="detail.latitude + ', ' + detail.longitude"></span>
                    </div>
                    <div x-ref="detailMap" wire:ignore class="h-52 w-full bg-stone-100"></div>
                </div>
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
                        <x-input x-model="form.name" required placeholder="Contoh: Masjid Raya Al-Ikhlas / Gereja Toraja / Lapangan Sepak Bola" />
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jenis Spesifik / Tipe (Opsional)</span>
                        <x-input x-model="form.facility_type" list="infra-facility-types" placeholder="Contoh: Masjid, Gereja Kristen, Lapangan Bola" />
                        <datalist id="infra-facility-types">
                            @foreach(\App\Support\VillageInfrastructureCatalog::WORSHIP_TYPES as $wt)
                                <option value="{{ $wt }}"></option>
                            @endforeach
                            <option value="Lapangan Sepak Bola"></option>
                            <option value="Lapangan Voli / Basket"></option>
                            <option value="Gedung Serbaguna"></option>
                            <option value="Kantor Pemerintah Desa"></option>
                            <option value="Jembatan Beton"></option>
                            <option value="Sumur Bor / PAM Desa"></option>
                        </datalist>
                        @error('facility_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block" x-show="form.sub_category === 'Prasarana Peribadatan'">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Agama (Khusus Peribadatan)</span>
                        <x-select x-model="form.religion_type">
                            <option value="">Pilih agama...</option>
                            @foreach(\App\Support\VillageInfrastructureCatalog::RELIGIONS as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('religion_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kapasitas / Ukuran (Opsional)</span>
                        <x-input x-model="form.capacity" placeholder="Contoh: 350 Jamaah / 105 x 68 meter" />
                        @error('capacity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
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
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kepemilikan</span>
                        <x-select x-model="form.ownership">
                            @foreach(\App\Support\VillageInfrastructureCatalog::OWNERSHIPS as $oKey => $oLabel)
                                <option value="{{ $oKey }}">{{ $oLabel }}</option>
                            @endforeach
                        </x-select>
                        @error('ownership')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Pengelola / Pengurus Sarana</span>
                        <x-input x-model="form.manager_name" placeholder="Contoh: Takmir Masjid / Majelis Jemaat / Karang Taruna" />
                        @error('manager_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jabatan Pemimpin / Penanggung Jawab</span>
                        <x-input x-model="form.leader_role" list="infra-leader-roles" placeholder="Contoh: Ustadz / Pendeta / Ketua Pengelola" />
                        <datalist id="infra-leader-roles">
                            @foreach(\App\Support\VillageInfrastructureCatalog::LEADER_ROLES as $lr)
                                <option value="{{ $lr }}"></option>
                            @endforeach
                        </datalist>
                        @error('leader_role')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Pemimpin Ibadah / Penanggung Jawab</span>
                        <x-input x-model="form.leader_name" placeholder="Contoh: Ust. Ahmad / Pdt. Yohanis / Nama Pengelola" />
                        @error('leader_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">No. Telepon / Kontak (Opsional)</span>
                        <x-input x-model="form.leader_phone" placeholder="Contoh: 0812xxxxxxxx" />
                        @error('leader_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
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

                    <div class="sm:col-span-2 space-y-2 rounded-2xl border border-stone-200 bg-stone-50/70 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-stone-700">Penandaan Lokasi di Peta GIS (Opsional)</p>
                                <p class="text-[0.7rem] text-stone-500">Klik peta di bawah untuk menandai titik lokasi sarana/prasarana, atau ketik koordinat secara manual.</p>
                            </div>
                            <button type="button" x-show="form.latitude || form.longitude" @click="clearFormPin()" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                Hapus Pin
                            </button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-bold text-stone-600">Latitude</span>
                                <x-input type="number" step="0.0000001" x-model="form.latitude" placeholder="-2.1476500" />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-bold text-stone-600">Longitude</span>
                                <x-input type="number" step="0.0000001" x-model="form.longitude" placeholder="119.3398500" />
                            </label>
                        </div>
                        <div x-ref="formMap" wire:ignore class="h-48 w-full rounded-xl border border-stone-200 bg-stone-100"></div>
                    </div>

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
