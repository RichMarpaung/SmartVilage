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
        ];
    }

    $storePayload = [
        'defaultVillageId' => $defaultVillageId,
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
            if (!el) return { defaultVillageId: '', items: {}, hamlets: [] };
            try { return JSON.parse(el.textContent || '{}'); } catch (e) { return { defaultVillageId: '', items: {}, hamlets: [] }; }
        },
        get filteredHamlets() {
            const s = this.readStore();
            return (s.hamlets || []).filter(h => !this.form.village_id || h.village_id === String(this.form.village_id));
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
>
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

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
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
                                <div class="inline-flex items-center justify-end gap-1.5">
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
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700" x-text="detail.category_label + ' · ' + (detail.level || '')"></p>
                    <h3 class="mt-1 text-lg font-bold text-stone-900" x-text="detail.name"></h3>
                </div>
                <button type="button" @click="closeAll()" aria-label="Tutup" class="grid h-8 w-8 place-items-center rounded-lg text-lg text-stone-400 hover:bg-stone-100 hover:text-stone-700">&times;</button>
            </div>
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
                        <x-input type="number" min="0" x-model="form.teacher_count" required />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-500">Jumlah Siswa / Peserta Didik</span>
                        <x-input type="number" min="0" x-model="form.student_count" required />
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
</div>
