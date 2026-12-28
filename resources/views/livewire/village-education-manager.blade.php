@php
    $rowPayloads = [];
    foreach ($records as $item) {
        $categoryLabel = \App\Support\VillageEducationCatalog::CATEGORIES[$item->category] ?? $item->category;
        $accredLabel = \App\Support\VillageEducationCatalog::ACCREDITATIONS[$item->accreditation_status] ?? $item->accreditation_status;
        $ownerLabel = \App\Support\VillageEducationCatalog::OWNERSHIPS[$item->ownership] ?? $item->ownership;
        $condLabel = \App\Support\VillageEducationCatalog::CONDITIONS[$item->condition_status] ?? $item->condition_status;

        $rowPayloads[(string) $item->id] = [
            'id' => $item->id,
            'village_id' => $item->village_id,
            'village_name' => $item->village?->name ?? '—',
            'category' => $item->category,
            'category_label' => $categoryLabel,
            'level' => $item->level,
            'name' => $item->name,
            'npsn_or_code' => $item->npsn_or_code ?? '',
            'accreditation_status' => $item->accreditation_status,
            'accreditation_label' => $accredLabel,
            'ownership' => $item->ownership,
            'ownership_label' => $ownerLabel,
            'teacher_count' => $item->teacher_count,
            'student_count' => $item->student_count,
            'classroom_count' => $item->classroom_count,
            'condition_status' => $item->condition_status,
            'condition_label' => $condLabel,
            'hamlet_id' => $item->hamlet_id,
            'hamlet_name' => $item->hamlet?->name ?? 'Umum / Desa',
            'address' => $item->address ?? '',
            'latitude' => $item->latitude !== null ? (string) $item->latitude : '',
            'longitude' => $item->longitude !== null ? (string) $item->longitude : '',
            'is_active' => (bool) $item->is_active,
            'notes' => $item->notes ?? '',
            'supporting_document_url' => $item->supporting_document_path ? route('village-education.document', ['uid' => $item->uid]) : '',
            'supporting_document_name' => $item->supporting_document_name ?? '',
        ];
    }

    $storePayload = [
        'defaultVillageId' => $defaultVillageId,
        'defaultCategory' => $defaultCategory,
        'defaultLevel' => $defaultLevel,
        'centerLat' => $centerLat,
        'centerLng' => $centerLng,
        'items' => $rowPayloads,
        'hamlets' => $hamlets->map(fn ($h) => ['id' => (string) $h->id, 'village_id' => (string) $h->village_id, 'name' => $h->name])->values()->all(),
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
            category: 'FORMAL',
            level: 'SD / MI',
            name: '',
            npsn_or_code: '',
            accreditation_status: 'TERDAFTAR',
            ownership: 'Pemerintah',
            teacher_count: 0,
            student_count: 0,
            classroom_count: 0,
            condition_status: 'BAIK',
            hamlet_id: '',
            address: '',
            latitude: '',
            longitude: '',
            is_active: true,
            notes: ''
        },
        readStore() {
            const el = this.$refs.store;
            if (!el) return { defaultVillageId: '', defaultCategory: 'FORMAL', defaultLevel: 'SD / MI', centerLat: -2.0864, centerLng: 119.3400, items: {}, hamlets: [] };
            try { return JSON.parse(el.textContent || '{}'); } catch (e) { return { defaultVillageId: '', defaultCategory: 'FORMAL', defaultLevel: 'SD / MI', centerLat: -2.0864, centerLng: 119.3400, items: {}, hamlets: [] }; }
        },
        get filteredHamlets() {
            const s = this.readStore();
            return (s.hamlets || []).filter(h => !this.form.village_id || h.village_id === String(this.form.village_id));
        },
        _makePinIcon() {
            return window.L.divIcon({
                className: '',
                html: '<span class=sv-edu-pin></span>',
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
        openCreate(presetCat = null, presetLevel = null) {
            const s = this.readStore();
            this.editingId = null;
            this.form = {
                village_id: s.defaultVillageId || '',
                category: presetCat || s.defaultCategory || 'FORMAL',
                level: presetLevel || s.defaultLevel || 'SD / MI',
                name: '',
                npsn_or_code: '',
                accreditation_status: 'TERDAFTAR',
                ownership: 'Pemerintah',
                teacher_count: 0,
                student_count: 0,
                classroom_count: 0,
                condition_status: 'BAIK',
                hamlet_id: '',
                address: '',
                latitude: '',
                longitude: '',
                is_active: true,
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
                category: item.category || 'FORMAL',
                level: item.level || 'SD / MI',
                name: item.name || '',
                npsn_or_code: item.npsn_or_code || '',
                accreditation_status: item.accreditation_status || 'TERDAFTAR',
                ownership: item.ownership || 'Pemerintah',
                teacher_count: item.teacher_count ?? 0,
                student_count: item.student_count ?? 0,
                classroom_count: item.classroom_count ?? 0,
                condition_status: item.condition_status || 'BAIK',
                hamlet_id: item.hamlet_id ? String(item.hamlet_id) : '',
                address: item.address || '',
                latitude: item.latitude || '',
                longitude: item.longitude || '',
                is_active: !!item.is_active,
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
    @education-saved.window="closeAll()"
    @keydown.escape.window="closeAll()"
    @infrastructure-saved-noop="null"
>
    <style>.sv-edu-pin{display:block;width:20px;height:20px;border-radius:9999px;border:3px solid #fff;background:#059669;box-shadow:0 2px 8px rgba(0,0,0,0.35);}</style>
    <script type="application/json" x-ref="store">@json($storePayload)</script>

    <x-toast :notice="$notice" :error="$errorNotice" :seq="$flash" error-title="Gagal memproses data" />

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                    PRODESKEL &bull; BAB III.E &amp; BAB VIII PENDIDIKAN
                </span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Sarana &amp; Lembaga Pendidikan</h2>
                <p class="mt-1 text-sm text-stone-500">Pendataan lembaga pendidikan formal, keagamaan, non-formal/kursus, tenaga pengajar, peserta didik, dan lokasi GIS sekolah.</p>
            </div>
            @if($canManage)
                <x-button type="button" @click="openCreate()">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Lembaga Pendidikan
                </x-button>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3 border-t border-stone-100 bg-stone-50/50 px-5 py-4 sm:grid-cols-4 sm:px-6">
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-stone-400">Jumlah Lembaga</p>
                <p class="mt-1 text-xl font-bold text-stone-900">{{ number_format($summary['total_units']) }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-emerald-600">Tenaga Pengajar</p>
                <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['total_teachers']) }} guru</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-teal-600">Peserta Didik</p>
                <p class="mt-1 text-xl font-bold text-teal-700">{{ number_format($summary['total_students']) }} siswa</p>
            </div>
            <div class="rounded-2xl border border-stone-200/70 bg-white p-3.5">
                <p class="text-[0.68rem] font-bold uppercase tracking-wider text-sky-600">Rasio Guru : Murid</p>
                <p class="mt-1 text-xl font-bold text-sky-700">{{ $summary['ratio'] }}</p>
            </div>
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$records->total()" label="lembaga pendidikan" />
            <div class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-filter.search wire:model.live.debounce.350ms="search" placeholder="Cari nama sekolah, NPSN, alamat..." label="Cari" />
                <x-filter.select wire:model.change="categoryFilter" label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach(\App\Support\VillageEducationCatalog::CATEGORIES as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </x-filter.select>
                <x-filter.select wire:model.change="levelFilter" label="Jenjang">
                    <option value="">Semua jenjang</option>
                    @foreach(\App\Support\VillageEducationCatalog::LEVELS as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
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
                    @if($selectedCategory !== '')
                        <x-button type="button" size="sm" variant="secondary" wire:click="closeGroup">
                            ← Semua Kelompok
                        </x-button>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ \App\Support\VillageEducationCatalog::CATEGORIES[$selectedCategory] ?? $selectedCategory }}</p>
                            <p class="text-sm font-bold text-stone-900">
                                Daftar {{ $selectedLevel }}
                                <span class="ml-1 font-normal text-stone-500">({{ $records->total() }} lembaga tercatat)</span>
                            </p>
                        </div>
                    @else
                        <p class="text-sm font-semibold text-stone-700">Hasil pencarian untuk: <strong class="text-emerald-800">"{{ $search }}"</strong> ({{ $records->total() }} data)</p>
                    @endif
                </div>
                @if($canManage && $selectedCategory !== '')
                    <x-button type="button" size="sm" @click="openCreate('{{ addslashes($selectedCategory) }}', '{{ addslashes($selectedLevel) }}')">
                        <x-icon name="plus" class="h-4 w-4" /> Tambah {{ $selectedLevel }}
                    </x-button>
                @endif
            </div>
        @endif

        <div class="overflow-x-auto">
            @if(! $isDrilldown)
                <table wire:key="edu-summary-table" class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Kategori &amp; Jenjang Pendidikan</th>
                            <th class="px-4 py-3 text-right">Jumlah Lembaga</th>
                            <th class="px-4 py-3 text-right">Total Guru</th>
                            <th class="px-4 py-3 text-right">Total Siswa</th>
                            <th class="px-4 py-3 text-left">Titik GIS</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 bg-white">
                        @forelse($groupedSummary as $grp)
                            <tr wire:key="edu-grp-{{ md5($grp['category'].'|'.$grp['level']) }}" class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40 transition">
                                <td class="px-5 py-3.5">
                                    <p class="text-xs font-semibold text-emerald-700">{{ $grp['category_label'] }}</p>
                                    <p class="font-bold text-stone-900">{{ $grp['level'] }}</p>
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $grp['sample_names'] }}{{ $grp['item_count'] > 3 ? ', dll.' : '' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-stone-900 tabular-nums">{{ $grp['item_count'] }} lembaga</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-stone-800 tabular-nums">{{ number_format($grp['teacher_total']) }} guru</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-700 tabular-nums">{{ number_format($grp['student_total']) }} siswa</td>
                                <td class="px-4 py-3.5">
                                    @if($grp['gis_count'] > 0)
                                        <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700">{{ $grp['gis_count'] }} titik GIS</span>
                                    @else
                                        <span class="text-xs text-stone-400">Belum ditandai</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                            wire:click="openGroup('{{ addslashes($grp['category']) }}', '{{ addslashes($grp['level']) }}')"
                                            class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-stone-50">
                                            Lihat Daftar ({{ $grp['item_count'] }})
                                        </button>
                                        @if($canManage)
                                            <button type="button"
                                                @click="openCreate('{{ addslashes($grp['category']) }}', '{{ addslashes($grp['level']) }}')"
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
                                            <x-icon name="folder" class="h-6 w-6" />
                                        </div>
                                        <h3 class="mt-3 text-base font-bold text-stone-900">Belum ada data lembaga pendidikan</h3>
                                        <p class="mt-1 text-sm text-stone-500">Tambahkan data sekolah formal, keagamaan, maupun lembaga kursus yang ada di desa.</p>
                                        @if($canManage)
                                            <x-button type="button" class="mt-4" @click="openCreate()">
                                                <x-icon name="plus" class="h-4 w-4" /> Tambah Lembaga Pendidikan
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
            <table wire:key="edu-detail-table" class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Sekolah / Lembaga</th>
                        <th class="px-4 py-3 text-left">Jenjang &amp; Akreditasi</th>
                        <th class="px-4 py-3 text-right">Guru</th>
                        <th class="px-4 py-3 text-right">Siswa</th>
                        <th class="px-4 py-3 text-left">Kepemilikan &amp; GIS</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse($records as $item)
                        @php($row = $rowPayloads[(string) $item->id])
                        <tr wire:key="edu-row-{{ $item->id }}" class="odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40 transition">
                            <td class="px-5 py-3.5">
                                <p class="text-xs font-semibold text-emerald-700">{{ $row['category_label'] }}</p>
                                <p class="font-bold text-stone-900">{{ $item->name }}</p>
                                @if($item->npsn_or_code)
                                    <p class="text-xs text-stone-400">NPSN/Kode: {{ $item->npsn_or_code }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-stone-800">{{ $item->level }}</p>
                                <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ $row['accreditation_label'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-stone-800 tabular-nums">{{ number_format($item->teacher_count) }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-stone-800 tabular-nums">{{ number_format($item->student_count) }}</td>
                            <td class="px-4 py-3.5 text-xs text-stone-600">
                                <p class="font-medium text-stone-800">{{ $row['ownership_label'] }}</p>
                                <p class="text-stone-400">{{ $item->hamlet?->name ?: ($item->address ?: '—') }}</p>
                                @if($item->latitude !== null && $item->longitude !== null)
                                    <span class="mt-1 inline-flex rounded-full bg-teal-50 px-2 py-0.5 text-[0.68rem] font-semibold text-teal-700">GIS Terpasang</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <button type="button"
                                        wire:click="openMembers({{ $item->id }})"
                                        class="inline-flex cursor-pointer items-center justify-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100">
                                        Guru &amp; Murid ({{ ($item->teachers_count ?? 0) + ($item->students_count ?? 0) }})
                                    </button>
                                    <x-button type="button" size="sm" variant="secondary" @click="openDetail({{ $item->id }})">Detail</x-button>
                                    @if($canManage)
                                        <x-button type="button" size="sm" variant="secondary" @click="openEdit({{ $item->id }})">Edit</x-button>
                                        <x-button type="button" size="sm" variant="danger" wire:click="deleteRecord({{ $item->id }})" wire:confirm="Hapus data lembaga pendidikan ini?">Hapus</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="mx-auto flex max-w-md flex-col items-center">
                                    <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                        <x-icon name="folder" class="h-6 w-6" />
                                    </div>
                                    <h3 class="mt-3 text-base font-bold text-stone-900">Belum ada data lembaga pendidikan</h3>
                                    <p class="mt-1 text-sm text-stone-500">Tambahkan data sekolah formal, keagamaan, maupun lembaga kursus yang ada di desa.</p>
                                    @if($canManage)
                                        <x-button type="button" class="mt-4" @click="openCreate()">
                                            <x-icon name="plus" class="h-4 w-4" /> Tambah Lembaga Pendidikan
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
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700" x-text="detail.category_label + ' · ' + (detail.level || '')"></p>
                    <h3 class="mt-1 text-lg font-bold text-stone-900" x-text="detail.name"></h3>
                </div>
                <button type="button" @click="closeAll()" aria-label="Tutup" class="grid h-8 w-8 place-items-center rounded-lg text-lg text-stone-400 hover:bg-stone-100 hover:text-stone-700">&times;</button>
            </div>
<<<<<<< HEAD
            <div class="max-h-[75vh] overflow-y-auto p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-xs font-bold uppercase text-stone-400">Desa</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.village_name"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">NPSN / Kode</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.npsn_or_code || '—'"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Akreditasi / Status</p><p class="mt-1 font-semibold text-emerald-700" x-text="detail.accreditation_label"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Kepemilikan</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.ownership_label"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Tenaga Pengajar</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.teacher_count ?? 0) + ' guru'"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Peserta Didik</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.student_count ?? 0) + ' siswa'"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Ruang Kelas &amp; Kondisi</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.classroom_count ?? 0) + ' ruang (' + (detail.condition_label || '') + ')'"></p></div>
                    <div><p class="text-xs font-bold uppercase text-stone-400">Koordinat GIS</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.latitude && detail.longitude) ? (detail.latitude + ', ' + detail.longitude) : 'Belum dipasang'"></p></div>
                    <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Alamat / Dusun</p><p class="mt-1 text-stone-700" x-text="(detail.address || '—') + ' (' + (detail.hamlet_name || 'Desa') + ')'"></p></div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-bold uppercase text-stone-400">Dokumen Pendukung / SK / Izin Operasional</p>
                        <template x-if="detail.supporting_document_url">
                            <a :href="detail.supporting_document_url" target="_blank" class="mt-1 inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 hover:bg-sky-100" x-text="'Lihat / Unduh ' + (detail.supporting_document_name || 'Dokumen')"></a>
                        </template>
                        <template x-if="!detail.supporting_document_url">
                            <p class="mt-1 text-stone-400">Belum diunggah</p>
                        </template>
                    </div>
                    <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-1 text-stone-700" x-text="detail.notes || 'Tidak ada keterangan tambahan.'"></p></div>
                </div>
                <div x-show="detail.latitude && detail.longitude" class="overflow-hidden rounded-2xl border border-stone-200">
                    <div class="flex items-center justify-between bg-stone-50 px-4 py-2 text-xs font-bold text-stone-700">
                        <span>Lokasi GIS Sekolah / Lembaga (Satelit)</span>
                        <span class="font-mono text-stone-500" x-text="detail.latitude + ', ' + detail.longitude"></span>
                    </div>
                    <div x-ref="detailMap" wire:ignore class="h-52 w-full bg-stone-100"></div>
                </div>
=======
            <div class="grid gap-4 p-6 sm:grid-cols-2 text-sm">
                <div><p class="text-xs font-bold uppercase text-stone-400">Desa</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.village_name"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">NPSN / Kode</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.npsn_or_code || '—'"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Akreditasi / Status</p><p class="mt-1 font-semibold text-emerald-700" x-text="detail.accreditation_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Kepemilikan</p><p class="mt-1 font-semibold text-stone-800" x-text="detail.ownership_label"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Tenaga Pengajar</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.teacher_count ?? 0) + ' guru'"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Peserta Didik</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.student_count ?? 0) + ' siswa'"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Ruang Kelas &amp; Kondisi</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.classroom_count ?? 0) + ' ruang (' + (detail.condition_label || '') + ')'"></p></div>
                <div><p class="text-xs font-bold uppercase text-stone-400">Koordinat GIS</p><p class="mt-1 font-semibold text-stone-800" x-text="(detail.latitude && detail.longitude) ? (detail.latitude + ', ' + detail.longitude) : 'Belum dipasang'"></p></div>
                <template x-if="detailOpen && detail.latitude && detail.longitude">
                    <div class="sm:col-span-2">
                        <p class="mb-1.5 text-xs font-bold uppercase text-stone-400">Lokasi pada Peta GIS</p>
                        <div
                            x-data="leafletCoordinatePicker({ ...{{ \Illuminate\Support\Js::from(array_merge($mapPickerOptions, ['editable' => false])) }}, latitude: detail.latitude, longitude: detail.longitude })"
                            class="overflow-hidden rounded-2xl border border-stone-200"
                        >
                            <div x-ref="map" wire:ignore class="relative z-0 h-52 w-full bg-stone-100"></div>
                        </div>
                    </div>
                </template>
                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Alamat / Dusun</p><p class="mt-1 text-stone-700" x-text="(detail.address || '—') + ' (' + (detail.hamlet_name || 'Desa') + ')'"></p></div>
                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-1 text-stone-700" x-text="detail.notes || 'Tidak ada keterangan tambahan.'"></p></div>
>>>>>>> f1e6b785b51cf7ab353959d3c572f79b30eb6ce0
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
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">PRODESKEL &bull; PENDIDIKAN MASYARAKAT</p>
                        <h3 class="mt-1 text-lg font-bold text-stone-900" x-text="editingId ? 'Edit Lembaga Pendidikan' : 'Tambah Lembaga Pendidikan'"></h3>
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
                        </label>
                    @endif

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kategori</span>
                        <x-select x-model="form.category">
                            @foreach(\App\Support\VillageEducationCatalog::CATEGORIES as $k => $l)
                                <option value="{{ $k }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jenjang</span>
                        <x-select x-model="form.level">
                            @foreach(\App\Support\VillageEducationCatalog::LEVELS as $k => $l)
                                <option value="{{ $k }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Nama Sekolah / Lembaga</span>
                        <x-input x-model="form.name" required placeholder="Contoh: SDN 01 Tobadak / TK Pembina / Ponpes Al-Ikhlas" />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">NPSN / Kode Izin</span>
                        <x-input x-model="form.npsn_or_code" placeholder="Opsional" />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Akreditasi / Status</span>
                        <x-select x-model="form.accreditation_status">
                            @foreach(\App\Support\VillageEducationCatalog::ACCREDITATIONS as $k => $l)
                                <option value="{{ $k }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kepemilikan</span>
                        <x-select x-model="form.ownership">
                            @foreach(\App\Support\VillageEducationCatalog::OWNERSHIPS as $k => $l)
                                <option value="{{ $k }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Kondisi Bangunan</span>
                        <x-select x-model="form.condition_status">
                            @foreach(\App\Support\VillageEducationCatalog::CONDITIONS as $k => $l)
                                <option value="{{ $k }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah Guru / Pendidik</span>
                        <x-input type="number" min="0" x-model="form.teacher_count" readonly disabled class="bg-stone-100 text-stone-600 cursor-not-allowed" />
                        <span class="mt-1 block text-[11px] text-stone-400">Otomatis tersinkron dari data Guru &amp; Murid.</span>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah Siswa / Peserta Didik</span>
                        <x-input type="number" min="0" x-model="form.student_count" readonly disabled class="bg-stone-100 text-stone-600 cursor-not-allowed" />
                        <span class="mt-1 block text-[11px] text-stone-400">Otomatis tersinkron dari data Guru &amp; Murid.</span>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah Ruang Kelas</span>
                        <x-input type="number" min="0" x-model="form.classroom_count" required />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Wilayah Dusun (Opsional)</span>
                        <x-select x-model="form.hamlet_id">
                            <option value="">Umum / Wilayah Desa</option>
                            <template x-for="h in filteredHamlets" :key="h.id">
                                <option :value="h.id" x-text="h.name"></option>
                            </template>
                        </x-select>
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Alamat Sekolah / Lembaga</span>
                        <x-input x-model="form.address" placeholder="Contoh: Jl. Poros Tobadak Km. 3" />
                    </label>

<<<<<<< HEAD
                    <div class="sm:col-span-2 space-y-2 rounded-2xl border border-stone-200 bg-stone-50/70 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-stone-700">Penandaan Lokasi di Peta GIS Satelit (Opsional)</p>
                                <p class="text-[0.7rem] text-stone-500">Klik peta di bawah untuk menandai titik lokasi sekolah/lembaga, atau ketik koordinat secara manual.</p>
                            </div>
                            <button type="button" x-show="form.latitude || form.longitude" @click="clearFormPin()" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                Hapus Pin
                            </button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-bold text-stone-600">Latitude</span>
                                <x-input type="number" step="0.0000001" x-model="form.latitude" placeholder="-2.0864000" />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-bold text-stone-600">Longitude</span>
                                <x-input type="number" step="0.0000001" x-model="form.longitude" placeholder="119.3400000" />
                            </label>
                        </div>
                        <div x-ref="formMap" wire:ignore class="h-48 w-full rounded-xl border border-stone-200 bg-stone-100"></div>
                    </div>
=======
                    <div class="sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Titik Lokasi Peta GIS (Opsional)</span>
                        <p class="mb-2 text-xs text-stone-500">Klik peta atau geser penanda untuk mengisi koordinat Latitude dan Longitude secara otomatis.</p>
                        <template x-if="formOpen">
                            <div
                                x-data="leafletCoordinatePicker({ ...{{ \Illuminate\Support\Js::from($mapPickerOptions) }}, latitude: form.latitude, longitude: form.longitude })"
                                x-init="
                                    $watch('latitude', value => { if (form.latitude !== value) form.latitude = value; });
                                    $watch('longitude', value => { if (form.longitude !== value) form.longitude = value; });
                                    $watch('form.latitude', value => { if (latitude !== value) latitude = value; });
                                    $watch('form.longitude', value => { if (longitude !== value) longitude = value; });
                                "
                                class="overflow-hidden rounded-2xl border border-stone-200"
                            >
                                <div x-ref="map" wire:ignore class="relative z-0 h-64 w-full bg-stone-100"></div>
                            </div>
                        </template>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Latitude GIS (Opsional)</span>
                        <x-input type="number" step="0.0000001" x-model="form.latitude" placeholder="-2.1480000" />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Longitude GIS (Opsional)</span>
                        <x-input type="number" step="0.0000001" x-model="form.longitude" placeholder="119.3400000" />
                    </label>
>>>>>>> f1e6b785b51cf7ab353959d3c572f79b30eb6ce0

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Dokumen Pendukung / SK / Izin Operasional (Opsional — PDF/JPG/PNG, maks 5 MB)</span>
                        <input type="file" accept="application/pdf,image/png,image/jpeg,image/webp" wire:model="supportingDocument" class="block w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1 file:text-xs file:font-bold file:text-emerald-700" />
                        <span wire:loading wire:target="supportingDocument" class="mt-1 block text-xs text-emerald-700">Mengunggah dokumen...</span>
                    </label>

                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Catatan</span>
                        <x-textarea x-model="form.notes" rows="2" placeholder="Catatan fasilitas pendukung, perpustakaan, atau program..." />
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

    {{-- Modal Data Guru & Murid Sekolah --}}
    @if($membersInstitution)
        <x-modal maxWidth="max-w-4xl">
            <div class="flex items-start justify-between border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ \App\Support\VillageEducationCatalog::CATEGORIES[$membersInstitution->category] ?? $membersInstitution->category }} &bull; {{ $membersInstitution->level }}</p>
                    <h3 class="mt-1 text-lg font-bold text-stone-900">Data Guru &amp; Murid — {{ $membersInstitution->name }}</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Pilih dari Data Penduduk Kab. Mamuju Tengah, atau input manual bila berdomisili di luar daerah / belum terdata.</p>
                </div>
                <button type="button" wire:click="closeMembers" aria-label="Tutup" class="grid h-8 w-8 cursor-pointer place-items-center rounded-lg text-lg text-stone-400 hover:bg-stone-100 hover:text-stone-700">&times;</button>
            </div>

            <div class="max-h-[75vh] space-y-5 overflow-y-auto p-6">
                {{-- Tabs Guru / Murid --}}
                <div class="flex flex-wrap gap-2 border-b border-stone-200 pb-3">
                    <button type="button"
                        wire:click="switchMemberTab('TEACHER')"
                        class="cursor-pointer rounded-xl px-4 py-2 text-xs font-bold transition {{ $memberTab === 'TEACHER' ? 'bg-emerald-600 text-white shadow-sm' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                        Guru / Pendidik ({{ $membersInstitution->teachers_count ?? 0 }})
                    </button>
                    <button type="button"
                        wire:click="switchMemberTab('STUDENT')"
                        class="cursor-pointer rounded-xl px-4 py-2 text-xs font-bold transition {{ $memberTab === 'STUDENT' ? 'bg-emerald-600 text-white shadow-sm' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                        Murid / Peserta Didik ({{ $membersInstitution->students_count ?? 0 }})
                    </button>
                </div>

                @if($canManage)
                    <form wire:submit="addMember" class="space-y-4 rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-stone-700">
                                Tambah {{ $memberTab === 'TEACHER' ? 'Guru / Pendidik' : 'Murid / Peserta Didik' }}
                            </p>
                            <div class="flex gap-1.5">
                                <button type="button" wire:click="$set('memberSourceType', 'RESIDENT')"
                                    class="cursor-pointer rounded-lg px-3 py-1 text-xs font-semibold transition {{ $memberSourceType === 'RESIDENT' ? 'bg-emerald-600 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-100' }}">
                                    Penduduk Mamuju Tengah
                                </button>
                                <button type="button" wire:click="$set('memberSourceType', 'MANUAL')"
                                    class="cursor-pointer rounded-lg px-3 py-1 text-xs font-semibold transition {{ $memberSourceType === 'MANUAL' ? 'bg-amber-600 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-100' }}">
                                    Input Manual (Non-Penduduk)
                                </button>
                            </div>
                        </div>

                        @if($memberSourceType === 'RESIDENT')
                            <div class="space-y-2">
                                <x-searchable-select
                                    label="Cari Penduduk Mamuju Tengah (Nama / NIK)"
                                    search-model="residentSearch"
                                    select-action="selectResident"
                                    :options="$residentOptions"
                                    :search-value="$residentSearch"
                                    :selected-value="$selectedResidentId"
                                    placeholder="Ketik nama atau NIK penduduk..."
                                />
                                @if($selectedResidentPreview)
                                    <div class="grid gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs sm:grid-cols-3">
                                        <div><span class="text-stone-500">Nama:</span> <strong class="text-stone-900">{{ $selectedResidentPreview->full_name }}</strong></div>
                                        <div><span class="text-stone-500">NIK:</span> <strong class="font-mono text-stone-900">{{ $selectedResidentPreview->nik }}</strong></div>
                                        <div><span class="text-stone-500">Desa Asal:</span> <strong class="text-emerald-800">{{ $selectedResidentPreview->village?->name ?? '—' }}</strong></div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="mb-1 block text-xs font-bold text-stone-600">Nama Lengkap *</span>
                                    <x-input wire:model="memberManualName" placeholder="Nama lengkap guru / murid" />
                                </label>
                                <label class="block">
                                    <span class="mb-1 block text-xs font-bold text-stone-600">NIK (Opsional)</span>
                                    <x-input wire:model="memberManualNik" placeholder="16 digit NIK jika ada" />
                                </label>
                                <label class="block">
                                    <span class="mb-1 block text-xs font-bold text-stone-600">Jenis Kelamin</span>
                                    <x-select wire:model="memberManualGender">
                                        <option value="MALE">Laki-laki</option>
                                        <option value="FEMALE">Perempuan</option>
                                    </x-select>
                                </label>
                                <label class="block">
                                    <span class="mb-1 block text-xs font-bold text-stone-600">Alasan Input Manual *</span>
                                    <x-input wire:model="memberManualReason" placeholder="Contoh: Domisili luar Kab. Mamuju Tengah" />
                                </label>
                            </div>
                        @endif

                        <div class="grid gap-3 sm:grid-cols-4">
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-600">{{ $memberTab === 'TEACHER' ? 'Jabatan / Mapel' : 'Kelas / Rombel' }}</span>
                                <x-input wire:model="memberRoleOrClass" placeholder="{{ $memberTab === 'TEACHER' ? 'Guru Kelas IV' : 'Kelas VI A' }}" />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-600">{{ $memberTab === 'TEACHER' ? 'NIP / NUPTK' : 'NISN / NIS' }}</span>
                                <x-input wire:model="memberNipOrNisn" placeholder="Opsional" />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-600">Status</span>
                                <x-input wire:model="memberEmploymentOrStatus" placeholder="{{ $memberTab === 'TEACHER' ? 'ASN / PPPK / Honorer' : 'Aktif / Mutasi' }}" />
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-600">No. HP (Opsional)</span>
                                <x-input wire:model="memberPhone" placeholder="08xxxxxxxx" />
                            </label>
                        </div>

                        @if($errors->any())
                            <p class="text-xs font-semibold text-rose-600">{{ $errors->first() }}</p>
                        @endif

                        <div class="flex justify-end">
                            <x-button type="submit" size="sm">
                                <x-icon name="plus" class="h-4 w-4" /> Tambah ke Daftar {{ $memberTab === 'TEACHER' ? 'Guru' : 'Murid' }}
                            </x-button>
                        </div>
                    </form>
                @endif

                {{-- Daftar Guru / Murid Terdaftar --}}
                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="min-w-full divide-y divide-stone-200 text-xs">
                        <thead class="bg-stone-50 font-bold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Nama &amp; NIK</th>
                                <th class="px-4 py-2.5 text-left">Sumber Data</th>
                                <th class="px-4 py-2.5 text-left">{{ $memberTab === 'TEACHER' ? 'Jabatan & NIP/NUPTK' : 'Kelas & NISN' }}</th>
                                <th class="px-4 py-2.5 text-left">Status</th>
                                @if($canManage)<th class="px-4 py-2.5 text-right">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 bg-white">
                            @forelse($memberRows as $m)
                                <tr wire:key="edu-member-{{ $m->id }}" class="hover:bg-emerald-50/30">
                                    <td class="px-4 py-2.5">
                                        <p class="font-bold text-stone-900">{{ $m->displayName() }}</p>
                                        <p class="text-[11px] text-stone-500">NIK: {{ $m->displayNik() }} &bull; {{ $m->displayGender() }}</p>
                                        @if($m->phone)<p class="text-[11px] text-stone-400">HP: {{ $m->phone }}</p>@endif
                                    </td>
                                    <td class="px-4 py-2.5">
                                        @if($m->source_type === 'RESIDENT')
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Penduduk Mateng</span>
                                            @if($m->resident?->village)
                                                <p class="mt-0.5 text-[11px] text-stone-400">Desa {{ $m->resident->village->name }}</p>
                                            @endif
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">Input Manual</span>
                                            @if($m->manual_reason)
                                                <p class="mt-0.5 text-[11px] text-stone-400">{{ $m->manual_reason }}</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-stone-700">
                                        <p class="font-semibold">{{ $m->role_or_class ?: '—' }}</p>
                                        @if($m->nip_or_nisn)<p class="text-[11px] text-stone-400">{{ $m->nip_or_nisn }}</p>@endif
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex rounded-full bg-stone-100 px-2 py-0.5 text-[11px] font-semibold text-stone-700">{{ $m->employment_or_status ?: 'Aktif' }}</span>
                                    </td>
                                    @if($canManage)
                                        <td class="px-4 py-2.5 text-right">
                                            <button type="button" wire:click="deleteMember({{ $m->id }})" wire:confirm="Hapus data ini?" class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">Hapus</button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManage ? 5 : 4 }}" class="px-4 py-8 text-center text-stone-400">
                                        Belum ada data {{ $memberTab === 'TEACHER' ? 'guru / pendidik' : 'murid / peserta didik' }} yang tercatat di sekolah ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end border-t border-stone-100 px-6 py-3">
                <x-button type="button" variant="secondary" wire:click="closeMembers">Tutup</x-button>
            </div>
        </x-modal>
    @endif
</div>
