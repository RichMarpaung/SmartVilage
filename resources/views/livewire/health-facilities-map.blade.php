<div
    class="space-y-6"
    x-data="{
        facilities: @js($facilitiesJson),
        hamletsByVillage: @js($hamletsByVillage),
        defaultVillageId: @js($defaultVillageId),
        tileUrl: @js($mapOptions['tileUrl']),
        tileAttribution: @js($mapOptions['attribution']),
        basemapMode: 'street',
        search: '',
        typeFilter: '',
        coordFilter: '',
        page: 1,
        perPage: 10,
        detailItem: null,
        deleteItem: null,
        modalOpen: false,
        editingUid: null,
        submitting: false,
        form: {},

        lf() {
            if (!this.$el._lf) {
                this.$el._lf = {
                    mapInstance: null,
                    overviewTileLayer: null,
                    markerLayer: null,
                    pickerMap: null,
                    pickerTileLayer: null,
                    pickerMarker: null
                };
            }
            return this.$el._lf;
        },

        init() {
            this.resetFormData();
            this.$nextTick(() => this.renderOverviewMap());
            window.addEventListener('resize', () => {
                const s = this.lf();
                if (s.mapInstance) s.mapInstance.invalidateSize();
                if (s.pickerMap) s.pickerMap.invalidateSize();
            });
        },
        resetFormData() {
            this.form = {
                village_id: this.defaultVillageId || '',
                hamlet_id: '',
                institution_id: '',
                name: '',
                facility_type: 'PUSKESMAS',
                address: '',
                phone: '',
                operating_hours: 'Senin–Sabtu 08:00–14:00',
                has_igd: false,
                bpjs_partner: true,
                ambulance_count: 0,
                bed_count: 0,
                doctor_count: 0,
                midwife_count: 0,
                nurse_count: 0,
                has_inpatient: false,
                has_maternity: false,
                has_lab: false,
                has_pharmacy: false,
                available_services: [],
                is_active: true,
                latitude: '',
                longitude: '',
                notes: ''
            };
        },
        toggleService(code) {
            const list = Array.isArray(this.form.available_services) ? [...this.form.available_services] : [];
            const idx = list.indexOf(code);
            if (idx >= 0) list.splice(idx, 1);
            else list.push(code);
            this.form.available_services = list;
        },
        syncFacilities(list) {
            this.facilities = list;
            this.deleteItem = null;
            this.modalOpen = false;
            this.editingUid = null;
            this.submitting = false;
            this.$nextTick(() => this.renderOverviewMap());
        },
        get currentHamlets() {
            return this.hamletsByVillage[this.form.village_id] || [];
        },
        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.facilities.filter(f => {
                if (this.typeFilter && f.facility_type !== this.typeFilter) return false;
                if (this.coordFilter === 'pinned' && !f.has_coords) return false;
                if (this.coordFilter === 'unpinned' && f.has_coords) return false;
                if (q && !f.search_blob.includes(q)) return false;
                return true;
            });
        },
        get lastPage() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
        get paged() {
            const p = Math.min(this.page, this.lastPage);
            const start = (p - 1) * this.perPage;
            return this.filtered.slice(start, start + this.perPage);
        },
        openCreateModal() {
            this.editingUid = null;
            this.resetFormData();
            this.modalOpen = true;
            this.$nextTick(() => this.initPickerMap());
        },
        openEditModal(f) {
            this.editingUid = f.uid;
            this.form = {
                village_id: f.village_id || this.defaultVillageId || '',
                hamlet_id: f.hamlet_id || '',
                institution_id: f.institution_id || '',
                name: f.name || '',
                facility_type: f.facility_type || 'PUSKESMAS',
                address: f.address || '',
                phone: f.phone || '',
                operating_hours: f.operating_hours || '',
                has_igd: !!f.has_igd,
                bpjs_partner: !!f.bpjs_partner,
                ambulance_count: Number(f.ambulance_count || 0),
                bed_count: Number(f.bed_count || 0),
                doctor_count: Number(f.doctor_count || 0),
                midwife_count: Number(f.midwife_count || 0),
                nurse_count: Number(f.nurse_count || 0),
                has_inpatient: !!f.has_inpatient,
                has_maternity: !!f.has_maternity,
                has_lab: !!f.has_lab,
                has_pharmacy: !!f.has_pharmacy,
                available_services: Array.isArray(f.available_services) ? [...f.available_services] : [],
                is_active: !!f.is_active,
                latitude: f.latitude !== null ? Number(f.latitude).toFixed(7) : '',
                longitude: f.longitude !== null ? Number(f.longitude).toFixed(7) : '',
                notes: f.notes || ''
            };
            this.modalOpen = true;
            this.$nextTick(() => this.initPickerMap());
        },
        closeModal() {
            this.modalOpen = false;
            this.editingUid = null;
        },
        createTileLayer(mode = 'street') {
            if (mode === 'satellite') {
                return window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri'
                });
            }
            return window.L.tileLayer(this.tileUrl || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: this.tileAttribution || '&copy; OpenStreetMap contributors',
                referrerPolicy: 'strict-origin-when-cross-origin'
            });
        },
        setBasemap(mode) {
            this.basemapMode = mode;
            const s = this.lf();
            if (s.mapInstance) {
                if (s.overviewTileLayer) s.mapInstance.removeLayer(s.overviewTileLayer);
                s.overviewTileLayer = this.createTileLayer(mode).addTo(s.mapInstance);
            }
            if (s.pickerMap) {
                if (s.pickerTileLayer) s.pickerMap.removeLayer(s.pickerTileLayer);
                s.pickerTileLayer = this.createTileLayer(mode).addTo(s.pickerMap);
            }
        },
        initPickerMap() {
            const el = this.$refs.pickerMapEl;
            if (!el || typeof window.L === 'undefined') return;
            const s = this.lf();
            const lat = parseFloat(this.form.latitude);
            const lng = parseFloat(this.form.longitude);
            const hasPoint = !isNaN(lat) && !isNaN(lng);
            const center = hasPoint ? [lat, lng] : [-2.0558, 119.2941];
            const zoom = hasPoint ? 16 : 13;

            if (!s.pickerMap) {
                s.pickerMap = window.L.map(el).setView(center, zoom);
                s.pickerTileLayer = this.createTileLayer(this.basemapMode).addTo(s.pickerMap);
                s.pickerMap.on('click', (e) => {
                    this.setPickerPoint(e.latlng.lat, e.latlng.lng);
                });
            } else {
                s.pickerMap.setView(center, zoom);
            }

            if (hasPoint) {
                this.setPickerPoint(lat, lng, false);
            } else if (s.pickerMarker) {
                s.pickerMap.removeLayer(s.pickerMarker);
                s.pickerMarker = null;
            }
            setTimeout(() => s.pickerMap && s.pickerMap.invalidateSize(), 120);
        },
        setPickerPoint(lat, lng, syncInputs = true) {
            const s = this.lf();
            if (!s.pickerMap || typeof window.L === 'undefined') return;
            if (syncInputs) {
                this.form.latitude = Number(lat).toFixed(7);
                this.form.longitude = Number(lng).toFixed(7);
            }
            if (!s.pickerMarker) {
                s.pickerMarker = window.L.marker([lat, lng], { draggable: true }).addTo(s.pickerMap);
                s.pickerMarker.on('dragend', () => {
                    const pos = s.pickerMarker.getLatLng();
                    this.form.latitude = Number(pos.lat).toFixed(7);
                    this.form.longitude = Number(pos.lng).toFixed(7);
                });
            } else {
                s.pickerMarker.setLatLng([lat, lng]);
            }
        },
        flyPicker(lat, lng, zoom = 15) {
            const s = this.lf();
            if (s.pickerMap) s.pickerMap.flyTo([lat, lng], zoom, { duration: 0.5 });
        },
        useGps() {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition((pos) => {
                this.setPickerPoint(pos.coords.latitude, pos.coords.longitude);
                this.flyPicker(pos.coords.latitude, pos.coords.longitude, 17);
            });
        },
        syncManualCoords() {
            const lat = parseFloat(this.form.latitude);
            const lng = parseFloat(this.form.longitude);
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                this.setPickerPoint(lat, lng, false);
                this.flyPicker(lat, lng, 16);
            }
        },
        async submitForm() {
            this.submitting = true;
            try { await this.$wire.save(this.form, this.editingUid); }
            finally { this.submitting = false; }
        },
        renderOverviewMap() {
            const el = this.$refs.overviewMap;
            if (!el || typeof window.L === 'undefined') return;
            const s = this.lf();
            if (!s.mapInstance) {
                s.mapInstance = window.L.map(el).setView([-2.0558, 119.2941], 13);
                s.overviewTileLayer = this.createTileLayer(this.basemapMode).addTo(s.mapInstance);
                s.markerLayer = window.L.layerGroup().addTo(s.mapInstance);
            }
            s.markerLayer.clearLayers();
            const bounds = [];
            this.filtered.forEach(f => {
                if (!f.has_coords) return;
                const color = f.has_igd ? '#dc2626' : (f.facility_type === 'PUSKESMAS' ? '#0d9488' : '#059669');
                const icon = window.L.divIcon({
                    className: 'health-facility-pin',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    popupAnchor: [0, -15],
                    tooltipAnchor: [0, -15],
                    html: '<div style=\'width:30px;height:30px;border-radius:9999px;background:' + color + ';border:2.5px solid #ffffff;box-shadow:0 3px 8px rgba(15,23,42,0.32);display:flex;align-items:center;justify-content:center;color:#ffffff;\'><svg width=\'15\' height=\'15\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2.4\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><path d=\'M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z\'/></svg></div>'
                });
                const marker = window.L.marker([f.latitude, f.longitude], { icon });
                marker.bindTooltip('<strong>' + f.name + '</strong><br><span style=\'font-size:10px\'>' + f.type_label + '</span>', { direction: 'top', opacity: 0.95 });
                const popup = '<div style=\'min-width:210px;font-family:sans-serif\'>'
                    + '<strong style=\'font-size:13px;color:#0f172a\'>' + f.name + '</strong><br>'
                    + '<span style=\'font-size:11px;color:#0f766e;font-weight:700\'>' + f.type_label + (f.has_igd ? ' · IGD 24 Jam' : '') + '</span><br>'
                    + (f.resource_summary ? '<span style=\'font-size:11px;color:#0369a1;font-weight:600\'>' + f.resource_summary + '</span><br>' : '')
                    + (f.address ? '<span style=\'font-size:11px;color:#475569\'>' + f.address + '</span><br>' : '')
                    + (f.operating_hours ? '<span style=\'font-size:11px;color:#64748b\'>Jam: ' + f.operating_hours + '</span><br>' : '')
                    + '<span style=\'font-size:10px;color:#94a3b8\'>' + f.latitude.toFixed(6) + ', ' + f.longitude.toFixed(6) + '</span></div>';
                marker.bindPopup(popup).addTo(s.markerLayer);
                bounds.push([f.latitude, f.longitude]);
            });
            if (bounds.length === 1) s.mapInstance.setView(bounds[0], 16);
            else if (bounds.length > 1) s.mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 16 });
            setTimeout(() => s.mapInstance && s.mapInstance.invalidateSize(), 150);
        },
        focusOnMap(f) {
            const s = this.lf();
            if (!f.has_coords || !s.mapInstance) return;
            s.mapInstance.flyTo([f.latitude, f.longitude], 17, { duration: 0.6 });
            this.$refs.overviewMap.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }"
    x-on:health-facility-modal-closed.window="modalOpen = false; editingUid = null; submitting = false"
>
    <span class="hidden" wire:key="health-fac-sync-{{ $flash }}" x-init="syncFacilities(@js($facilitiesJson))"></span>
    <x-toast :notice="$notice" :error="$error" :flash="$flash" />

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-teal-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-teal-700 ring-1 ring-teal-100">
                    GIS Kesehatan · Puskesmas · Pustu · Poskesdes
                </span>
                <h3 class="mt-2 text-xl font-bold text-stone-900 sm:text-2xl">Pemetaan &amp; Penitikan Fasilitas Kesehatan</h3>
                <p class="mt-1 max-w-3xl text-sm text-stone-500">
                    Kelola titik koordinat Puskesmas, Pustu, Poskesdes, Polindes, Posyandu, Klinik, dan Rumah Sakit. Seluruh titik aktif otomatis tampil pada layer Kesehatan di <strong>WebGIS Tematik Desa</strong>.
                </p>
            </div>
            @if ($canManage)
                <button type="button" @click="openCreateModal()" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm shadow-emerald-700/20 hover:bg-emerald-700">
                    <x-icon name="map" class="h-4 w-4" /> Tambah Faskes &amp; Titik Peta
                </button>
            @endif
        </div>

        <div class="grid gap-3 border-t border-stone-100 bg-stone-50/50 px-5 py-3.5 sm:grid-cols-2 lg:grid-cols-4 sm:px-6">
            <div class="rounded-2xl border border-stone-100 bg-white px-4 py-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Faskes</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-stone-900">{{ $totalFacilities }}</p>
                <p class="mt-0.5 text-[11px] text-emerald-700">{{ $pinnedFacilities }} sudah dititik peta</p>
            </div>
            <div class="rounded-2xl border border-stone-100 bg-white px-4 py-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Ambulans</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-sky-700">{{ $totalAmbulances }}</p>
                <p class="mt-0.5 text-[11px] text-stone-400">Unit ambulans siaga</p>
            </div>
            <div class="rounded-2xl border border-stone-100 bg-white px-4 py-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Tempat Tidur</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700">{{ $totalBeds }}</p>
                <p class="mt-0.5 text-[11px] text-stone-400">Kapasitas rawat inap / bersalin</p>
            </div>
            <div class="rounded-2xl border border-stone-100 bg-white px-4 py-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Layanan IGD / Darurat</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-rose-600">{{ $igdCount }}</p>
                <p class="mt-0.5 text-[11px] text-stone-400">Faskes siaga gawat darurat</p>
            </div>
        </div>

        <div class="border-t border-stone-100 p-4 sm:px-6">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-stone-700">Peta Sebaran Fasilitas Kesehatan</span>
                    <div class="inline-flex rounded-lg border border-stone-200 bg-stone-50 p-0.5 text-[11px] font-bold">
                        <button type="button" @click="setBasemap('street')" :class="basemapMode === 'street' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-500'" class="cursor-pointer rounded-md px-2 py-0.5 transition">Peta Jalan</button>
                        <button type="button" @click="setBasemap('satellite')" :class="basemapMode === 'satellite' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-500'" class="cursor-pointer rounded-md px-2 py-0.5 transition">Satelit</button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-white shadow-xs ring-1 ring-white">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/></svg>
                        </span>
                        IGD / Darurat
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-teal-600 text-white shadow-xs ring-1 ring-white">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/></svg>
                        </span>
                        Puskesmas
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xs ring-1 ring-white">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z"/></svg>
                        </span>
                        Pustu / Poskesdes / Posyandu
                    </span>
                </div>
            </div>
            <div wire:ignore class="overflow-hidden rounded-2xl border border-stone-200">
                <div x-ref="overviewMap" class="h-80 w-full bg-stone-100"></div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/50 px-5 py-2.5 text-xs text-stone-500 sm:px-6">
            <p><strong class="text-stone-800" x-text="filtered.length"></strong> fasilitas kesehatan ditemukan</p>
            <button type="button" x-show="search || typeFilter || coordFilter" @click="search=''; typeFilter=''; coordFilter=''; page=1; renderOverviewMap()" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Filter</button>
        </div>

        <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-3 sm:px-6">
            <input type="text" x-model="search" @input="page=1; renderOverviewMap()" placeholder="Cari nama Puskesmas, Pustu, alamat, dusun..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
            <select x-model="typeFilter" @change="page=1; renderOverviewMap()" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                <option value="">Semua jenis fasilitas</option>
                @foreach ($facilityTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
            </select>
            <select x-model="coordFilter" @change="page=1; renderOverviewMap()" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                <option value="">Semua status koordinat</option>
                <option value="pinned">Sudah Dititik Peta</option>
                <option value="unpinned">Belum Dititik</option>
            </select>
        </div>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="bg-stone-50/70">
                        <th class="w-12 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Nama &amp; Jenis Faskes</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Alamat &amp; Wilayah</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Sarana, Nakes &amp; Jam</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Koordinat</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(f, idx) in paged" :key="f.uid">
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="((Math.min(page, lastPage) - 1) * perPage) + idx + 1"></td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-bold text-stone-900" x-text="f.name"></p>
                                    <span x-show="f.has_igd" class="rounded-md bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">IGD</span>
                                    <span x-show="f.bpjs_partner" class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">BPJS</span>
                                </div>
                                <p class="mt-0.5 text-xs font-semibold text-teal-700" x-text="f.type_label"></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-sm text-stone-700" x-text="f.address || '-'"></p>
                                <p class="mt-0.5 text-xs text-stone-400" x-text="'Desa ' + f.village_name + (f.hamlet_name !== '-' ? ' · ' + f.hamlet_name : '')"></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-600">
                                <div class="flex flex-wrap gap-1">
                                    <span x-show="f.ambulance_count > 0" class="rounded-md bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 ring-1 ring-sky-200" x-text="f.ambulance_count + ' Ambulans'"></span>
                                    <span x-show="f.bed_count > 0" class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200" x-text="f.bed_count + ' TT'"></span>
                                    <span x-show="(f.doctor_count + f.midwife_count + f.nurse_count) > 0" class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-bold text-stone-700" x-text="(f.doctor_count + f.midwife_count + f.nurse_count) + ' Nakes'"></span>
                                    <span x-show="f.has_inpatient" class="rounded-md bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700">Rawat Inap</span>
                                    <span x-show="f.has_lab" class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">Lab</span>
                                    <span x-show="f.has_pharmacy" class="rounded-md bg-teal-50 px-1.5 py-0.5 text-[10px] font-bold text-teal-700">Apotek</span>
                                </div>
                                <p class="mt-1" x-text="f.operating_hours || '-'"></p>
                                <p x-show="f.phone" class="mt-0.5 text-stone-400" x-text="'Telp: ' + f.phone"></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <button type="button" x-show="f.has_coords" @click="focusOnMap(f)" class="cursor-pointer rounded-xl bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-700 hover:bg-emerald-100" x-text="f.latitude.toFixed(5) + ', ' + f.longitude.toFixed(5)"></button>
                                <span x-show="!f.has_coords" class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">Belum Dititik</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <button type="button" @click="detailItem = f" class="cursor-pointer rounded-xl bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Detail</button>
                                    @if ($canManage)
                                        <button type="button" @click="openEditModal(f)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-bold text-stone-700 hover:bg-stone-50">Edit Titik</button>
                                        <button type="button" @click="deleteItem = f" class="cursor-pointer rounded-xl bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="paged.length === 0">
                        <td colspan="6" class="px-6 py-14 text-center">
                            <div class="mx-auto flex max-w-sm flex-col items-center">
                                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-teal-50 text-teal-600"><x-icon name="map" class="h-7 w-7" /></span>
                                <p class="mt-4 text-base font-bold text-stone-800">Belum ada fasilitas kesehatan dititik</p>
                                <p class="mt-1 text-sm text-stone-500">Klik <strong>Tambah Faskes &amp; Titik Peta</strong> untuk menandai lokasi Puskesmas, Pustu, atau Poskesdes.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums" x-text="Math.min(page, lastPage)"></span> dari <span class="tabular-nums" x-text="lastPage"></span></p>
            <div class="flex gap-2">
                <button type="button" @click="if (page > 1) page--" :disabled="page <= 1" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Sebelumnya</button>
                <button type="button" @click="if (page < lastPage) page++" :disabled="page >= lastPage" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </section>

    {{-- MODAL DETAIL READ-ONLY (0ms JS) --}}
    <div x-show="detailItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="detailItem = null" class="w-full max-w-xl overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.15em] text-teal-700" x-text="detailItem?.type_label"></p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900" x-text="detailItem?.name"></h3>
                </div>
                <button type="button" @click="detailItem = null" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5 text-sm">
                <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Wilayah</span><p class="mt-1 font-semibold text-stone-800" x-text="'Desa ' + (detailItem?.village_name || '-') + ' · ' + (detailItem?.hamlet_name || '-')"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Jam Layanan</span><p class="mt-1 font-semibold text-stone-800" x-text="detailItem?.operating_hours || '-'"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Telepon</span><p class="mt-1 font-semibold text-stone-800" x-text="detailItem?.phone || '-'"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Koordinat</span><p class="mt-1 font-mono text-xs font-bold text-emerald-700" x-text="detailItem?.has_coords ? detailItem.latitude.toFixed(6) + ', ' + detailItem.longitude.toFixed(6) : 'Belum Dititik'"></p></div>
                    <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Alamat</span><p class="mt-1 text-stone-700" x-text="detailItem?.address || '-'"></p></div>
                </div>

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Sarana, Prasarana &amp; Tenaga Kesehatan</p>
                    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-5">
                        <div class="rounded-xl bg-white p-2.5 text-center ring-1 ring-stone-100">
                            <p class="text-[10px] font-bold uppercase text-stone-400">Ambulans</p>
                            <p class="mt-0.5 text-lg font-extrabold text-sky-700" x-text="detailItem?.ambulance_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl bg-white p-2.5 text-center ring-1 ring-stone-100">
                            <p class="text-[10px] font-bold uppercase text-stone-400">Tempat Tidur</p>
                            <p class="mt-0.5 text-lg font-extrabold text-emerald-700" x-text="detailItem?.bed_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl bg-white p-2.5 text-center ring-1 ring-stone-100">
                            <p class="text-[10px] font-bold uppercase text-stone-400">Dokter</p>
                            <p class="mt-0.5 text-lg font-extrabold text-stone-800" x-text="detailItem?.doctor_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl bg-white p-2.5 text-center ring-1 ring-stone-100">
                            <p class="text-[10px] font-bold uppercase text-stone-400">Bidan</p>
                            <p class="mt-0.5 text-lg font-extrabold text-stone-800" x-text="detailItem?.midwife_count ?? 0"></p>
                        </div>
                        <div class="rounded-xl bg-white p-2.5 text-center ring-1 ring-stone-100">
                            <p class="text-[10px] font-bold uppercase text-stone-400">Perawat</p>
                            <p class="mt-0.5 text-lg font-extrabold text-stone-800" x-text="detailItem?.nurse_count ?? 0"></p>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                        <span x-show="detailItem?.has_igd" class="rounded-full bg-rose-600 px-2.5 py-0.5 font-bold text-white">IGD 24 Jam</span>
                        <span x-show="detailItem?.bpjs_partner" class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">Mitra BPJS</span>
                        <span x-show="detailItem?.has_inpatient" class="rounded-full bg-indigo-100 px-2.5 py-0.5 font-bold text-indigo-800">Rawat Inap</span>
                        <span x-show="detailItem?.has_maternity" class="rounded-full bg-pink-100 px-2.5 py-0.5 font-bold text-pink-800">Ruang Persalinan / PONED</span>
                        <span x-show="detailItem?.has_lab" class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-800">Laboratorium</span>
                        <span x-show="detailItem?.has_pharmacy" class="rounded-full bg-teal-100 px-2.5 py-0.5 font-bold text-teal-800">Apotek / Farmasi</span>
                    </div>
                    <div x-show="(detailItem?.service_labels || []).length > 0" class="mt-3 border-t border-emerald-100 pt-2.5">
                        <p class="text-[11px] font-bold uppercase text-stone-400">Poli &amp; Layanan Tersedia</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <template x-for="srv in (detailItem?.service_labels || [])" :key="srv">
                                <span class="rounded-lg bg-white px-2 py-0.5 text-xs font-semibold text-stone-700 ring-1 ring-stone-200" x-text="srv"></span>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                    <span class="block text-xs font-bold uppercase text-stone-400">Catatan</span>
                    <p class="mt-1 text-stone-700" x-text="detailItem?.notes || '-'"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 p-5">
                <a x-show="detailItem?.has_coords" :href="detailItem?.has_coords ? 'https://www.google.com/maps?q=' + detailItem.latitude + ',' + detailItem.longitude : '#'" target="_blank" class="rounded-2xl bg-emerald-50 px-4 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Buka di Google Maps</a>
                <button type="button" @click="detailItem = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS (0ms JS) --}}
    <div x-show="deleteItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="deleteItem = null" class="w-full max-w-md rounded-3xl border border-white/80 bg-white p-6 shadow-2xl">
            <h3 class="text-base font-bold text-stone-900">Hapus Fasilitas Kesehatan?</h3>
            <p class="mt-1 text-sm text-stone-500">Anda yakin ingin menghapus titik <strong x-text="deleteItem?.name"></strong> dari peta?</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="deleteItem = null" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700">Batal</button>
                <button type="button" @click="$wire.deleteFacility(deleteItem.uid)" class="cursor-pointer rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-rose-700">Ya, Hapus</button>
            </div>
        </div>
    </div>

    {{-- MODAL FORM PENITIKAN KOORDINAT FASKES (100% Pure Alpine JS + Leaflet JS, 1 request saat Simpan) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="closeModal()" class="flex max-h-[calc(100vh-3rem)] w-full max-w-5xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <header class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 bg-white p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.15em] text-teal-700">Penitikan Koordinat Faskes</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900" x-text="editingUid ? 'Edit Fasilitas Kesehatan & Titik Peta' : 'Tambah Puskesmas / Fasilitas Kesehatan'"></h3>
                    <p class="mt-1 text-xs text-stone-500">Klik lokasi di peta, geser penanda, atau gunakan tombol GPS Saya untuk mendapatkan koordinat akurat (tanpa reload server).</p>
                </div>
                <button type="button" @click="closeModal()" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </header>

            <form @submit.prevent="submitForm()" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5 sm:p-6">
                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700">
                            @foreach ($errors->all() as $msg)<p>{{ $msg }}</p>@endforeach
                        </div>
                    @endif

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-1.5 rounded-2xl border border-stone-200 bg-stone-50/80 p-3 text-xs">
                            <span class="mr-1 text-[11px] font-bold uppercase tracking-wider text-stone-500">Fokus Cepat:</span>
                            <button type="button" @click="flyPicker(-2.0558, 119.2941, 15)" class="cursor-pointer rounded-lg border border-stone-200 bg-white px-2.5 py-1 font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50">Topoyo</button>
                            <button type="button" @click="flyPicker(-2.0864, 119.3400, 15)" class="cursor-pointer rounded-lg border border-stone-200 bg-white px-2.5 py-1 font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50">Tobadak</button>
                            <button type="button" @click="flyPicker(-2.1481, 119.2312, 14)" class="cursor-pointer rounded-lg border border-stone-200 bg-white px-2.5 py-1 font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50">Budong-Budong</button>
                            <button type="button" @click="flyPicker(-2.2743, 119.2891, 14)" class="cursor-pointer rounded-lg border border-stone-200 bg-white px-2.5 py-1 font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50">Pangale</button>
                            <button type="button" @click="flyPicker(-1.8392, 119.4674, 14)" class="cursor-pointer rounded-lg border border-stone-200 bg-white px-2.5 py-1 font-semibold text-stone-700 hover:border-emerald-300 hover:bg-emerald-50">Karossa</button>
                            <button type="button" @click="useGps()" class="cursor-pointer rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700 hover:bg-emerald-100">GPS Saya</button>
                        </div>
                        <div wire:ignore class="overflow-hidden rounded-2xl border border-stone-200">
                            <div x-ref="pickerMapEl" class="h-72 w-full bg-stone-100"></div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Latitude *</span><input type="text" x-model="form.latitude" @change="syncManualCoords()" required inputmode="decimal" placeholder="-2.0558000" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Longitude *</span><input type="text" x-model="form.longitude" @change="syncManualCoords()" required inputmode="decimal" placeholder="119.2941000" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>

                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Nama Fasilitas Kesehatan *</span><input type="text" x-model="form.name" required placeholder="Contoh: Puskesmas Topoyo / Pustu Salulekbo" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Jenis Fasilitas *</span>
                            <select x-model="form.facility_type" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @foreach ($facilityTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Desa *</span>
                            <select x-model="form.village_id" @change="form.hamlet_id = ''" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @foreach ($villages as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Dusun (Opsional)</span>
                            <select x-model="form.hamlet_id" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                <option value="">Pilih dusun...</option>
                                <template x-for="h in currentHamlets" :key="h.id"><option :value="h.id" x-text="h.name"></option></template>
                            </select>
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Tautan Master Instansi</span>
                            <select x-model="form.institution_id" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                <option value="">Tidak ditautkan / Mandiri</option>
                                @foreach ($institutions as $id => $instName)<option value="{{ $id }}">{{ $instName }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Jam Operasional</span><input type="text" x-model="form.operating_hours" placeholder="24 Jam (UGD) / 08:00–14:00" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>

                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Alamat Lengkap</span><input type="text" x-model="form.address" placeholder="Jl. Poros Topoyo..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Nomor Telepon / Darurat</span><input type="text" x-model="form.phone" placeholder="08xx / (0426)..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                    </div>

                    <div class="space-y-4 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Sarana, Prasarana &amp; Tenaga Kesehatan</p>
                            <p class="mt-0.5 text-xs text-stone-500">Catat jumlah armada ambulans, kapasitas tempat tidur, tenaga medis, ruang penunjang, serta layanan yang tersedia di fasilitas ini.</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-5">
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Jumlah Ambulans</span>
                                <input type="number" min="0" max="500" x-model.number="form.ambulance_count" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Tempat Tidur</span>
                                <input type="number" min="0" max="5000" x-model.number="form.bed_count" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Jumlah Dokter</span>
                                <input type="number" min="0" max="500" x-model.number="form.doctor_count" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Jumlah Bidan</span>
                                <input type="number" min="0" max="500" x-model.number="form.midwife_count" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Jumlah Perawat</span>
                                <input type="number" min="0" max="1000" x-model.number="form.nurse_count" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                            </label>
                        </div>

                        <div class="grid gap-2.5 sm:grid-cols-3">
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-rose-100 bg-white px-3 py-2 text-xs font-semibold text-rose-700">
                                <input type="checkbox" x-model="form.has_igd" class="h-4 w-4 rounded border-stone-300 text-rose-600">
                                <span>IGD / Gawat Darurat</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-emerald-100 bg-white px-3 py-2 text-xs font-semibold text-emerald-900">
                                <input type="checkbox" x-model="form.bpjs_partner" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                <span>Melayani BPJS / JKN</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700">
                                <input type="checkbox" x-model="form.has_inpatient" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                <span>Ruang Rawat Inap</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700">
                                <input type="checkbox" x-model="form.has_maternity" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                <span>Persalinan / PONED</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700">
                                <input type="checkbox" x-model="form.has_lab" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                <span>Laboratorium</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700">
                                <input type="checkbox" x-model="form.has_pharmacy" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                                <span>Apotek / Farmasi</span>
                            </label>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-bold text-stone-700">Poli &amp; Layanan Penunjang Tersedia</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($serviceOptions as $srvCode => $srvLabel)
                                    <button
                                        type="button"
                                        @click="toggleService('{{ $srvCode }}')"
                                        :class="(form.available_services || []).includes('{{ $srvCode }}') ? 'border-emerald-600 bg-emerald-600 text-white shadow-xs' : 'border-stone-200 bg-white text-stone-700 hover:border-emerald-300 hover:bg-emerald-50'"
                                        class="cursor-pointer rounded-xl border px-3 py-1.5 text-xs font-semibold transition"
                                    >
                                        {{ $srvLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Catatan Tambahan</span><textarea rows="2" x-model="form.notes" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></textarea></label>
                </div>

                <footer class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <button type="button" @click="closeModal()" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan Titik Faskes'"></button>
                </footer>
            </form>
        </div>
    </div>
</div>
