<div
    class="space-y-6"
    x-data="{
        activeTab: 'schedules',
        programs: @js($programsJson),
        registrations: @js($registrationsJson),
        facilities: @js($facilitiesJson),
        familyMembers: @js($familyMembersJson),
        mapConfig: @js($mapConfig),
        catFilter: '',
        search: '',
        bookingProgram: null,
        selectedResidentId: '',
        bookingNotes: '',
        submitting: false,

        lf() {
            if (!this.$el._lf) this.$el._lf = { mapInstance: null, markerLayer: null };
            return this.$el._lf;
        },

        syncData(payload) {
            this.programs = payload.programs || [];
            this.registrations = payload.registrations || [];
            this.facilities = payload.facilities || [];
            this.submitting = false;
            this.bookingProgram = null;
        },

        get filteredPrograms() {
            const q = this.search.trim().toLowerCase();
            return this.programs.filter(p => {
                if (this.catFilter && p.category !== this.catFilter) return false;
                if (q && !(p.title + ' ' + p.category_label + ' ' + p.location_name + ' ' + p.vaccine_or_service).toLowerCase().includes(q)) return false;
                return true;
            });
        },

        openBooking(program) {
            this.bookingProgram = program;
            this.bookingNotes = '';
            const firstUnbooked = this.familyMembers.find(m => !(program.family_booked_ids || []).includes(m.id));
            this.selectedResidentId = firstUnbooked ? String(firstUnbooked.id) : (this.familyMembers[0] ? String(this.familyMembers[0].id) : '');
        },

        async submitBooking() {
            if (!this.bookingProgram || !this.selectedResidentId) return;
            this.submitting = true;
            try {
                await this.$wire.register(this.bookingProgram.uid, Number(this.selectedResidentId), this.bookingNotes);
            } finally {
                this.submitting = false;
            }
        },

        async cancelTicket(uid) {
            this.submitting = true;
            try {
                await this.$wire.cancelRegistration(uid);
            } finally {
                this.submitting = false;
            }
        },

        switchTab(tab) {
            this.activeTab = tab;
            if (tab === 'facilities') {
                this.$nextTick(() => this.renderFacilityMap());
            }
        },

        renderFacilityMap() {
            if (!window.L || !this.$refs.citizenFaskesMap) return;
            const s = this.lf();
            if (!s.mapInstance) {
                const center = [
                    this.mapConfig.defaultLatitude ?? -2.0558,
                    this.mapConfig.defaultLongitude ?? 119.2941
                ];
                s.mapInstance = window.L.map(this.$refs.citizenFaskesMap, { scrollWheelZoom: false }).setView(center, this.mapConfig.defaultZoom ?? 14);
                window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    referrerPolicy: 'strict-origin-when-cross-origin',
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(s.mapInstance);
                s.markerLayer = window.L.layerGroup().addTo(s.mapInstance);
            }
            s.markerLayer.clearLayers();
            const bounds = [];
            this.facilities.forEach(f => {
                if (!f.has_coords) return;
                const color = f.has_igd ? '#dc2626' : (f.facility_type === 'PUSKESMAS' ? '#0d9488' : '#059669');
                const icon = window.L.divIcon({
                    className: 'citizen-health-pin',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    popupAnchor: [0, -15],
                    html: '<div style=\'width:30px;height:30px;border-radius:9999px;background:' + color + ';border:2.5px solid #ffffff;box-shadow:0 3px 8px rgba(15,23,42,0.3);display:flex;align-items:center;justify-content:center;color:#ffffff;\'><svg width=\'15\' height=\'15\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2.4\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><path d=\'M11 2a2 2 0 0 0-2 2v5H4a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h5v5c0 1.1.9 2 2 2h2a2 2 0 0 0 2-2v-5h5a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-5V4a2 2 0 0 0-2-2h-2z\'/></svg></div>'
                });
                const marker = window.L.marker([f.latitude, f.longitude], { icon });
                marker.bindPopup('<div style=\'min-width:200px;font-family:sans-serif\'><strong>' + f.name + '</strong><br><span style=\'font-size:11px;color:#0f766e;font-weight:700\'>' + f.type_label + (f.has_igd ? ' · IGD 24 Jam' : '') + '</span><br>' + (f.resource_summary ? '<span style=\'font-size:11px;color:#0369a1;font-weight:600\'>' + f.resource_summary + '</span><br>' : '') + '<span style=\'font-size:11px;color:#475569\'>' + f.address + '</span><br><span style=\'font-size:11px;color:#64748b\'>Jam: ' + f.operating_hours + '</span></div>');
                marker.addTo(s.markerLayer);
                bounds.push([f.latitude, f.longitude]);
            });
            if (bounds.length === 1) s.mapInstance.setView(bounds[0], 16);
            else if (bounds.length > 1) s.mapInstance.fitBounds(bounds, { padding: [32, 32], maxZoom: 16 });
            setTimeout(() => s.mapInstance && s.mapInstance.invalidateSize(), 150);
        },

        ticketBadge(status) {
            if (status === 'SERVED') return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            if (status === 'ATTENDED') return 'bg-sky-50 text-sky-700 ring-sky-200';
            if (status === 'CANCELLED' || status === 'NO_SHOW') return 'bg-rose-50 text-rose-700 ring-rose-200';
            return 'bg-amber-50 text-amber-800 ring-amber-200';
        }
    }"
    x-on:citizen-health-modal-closed.window="bookingProgram = null; submitting = false"
>
    <span class="hidden" wire:key="citizen-health-sync-{{ $flash }}" x-init="syncData({ programs: @js($programsJson), registrations: @js($registrationsJson), facilities: @js($facilitiesJson) })"></span>
    <x-toast :notice="$notice" :error="$error" :flash="$flash" />

    @if (! empty($unreadNotifications))
        <section class="rounded-[1.6rem] border border-pink-200 bg-gradient-to-r from-pink-50 via-rose-50/70 to-white p-5 shadow-md shadow-pink-950/5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-pink-600 px-3 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white">
                        Pengumuman Baru Puskesmas / Desa
                    </span>
                    <ul class="mt-2.5 space-y-1.5 text-sm text-stone-700">
                        @foreach ($unreadNotifications as $notif)
                            <li class="flex items-start gap-2">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-pink-500"></span>
                                <span><strong class="text-stone-900">{{ $notif['title'] }}</strong> — {{ $notif['message'] }} <span class="text-xs text-stone-400">({{ $notif['created_at'] }})</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" wire:click="markNotificationsRead" class="cursor-pointer rounded-xl border border-pink-200 bg-white px-3 py-1.5 text-xs font-bold text-pink-700 hover:bg-pink-50">
                    Tandai Sudah Dibaca
                </button>
            </div>
        </section>
    @endif

    {{-- Header & Navigasi Tab Kesehatan Warga --}}
    <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-pink-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-pink-700 ring-1 ring-pink-100">
                    Layanan Kesehatan Warga · Puskesmas &amp; Posyandu
                </span>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Kesehatan &amp; Imunisasi Warga</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">
                    Cek jadwal imunisasi bayi/balita, Posyandu, pemeriksaan ibu hamil, dan cek kesehatan gratis di wilayah Anda. Daftarkan diri atau anggota keluarga dalam 1 KK untuk mendapatkan nomor antrean.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-2.5 text-center">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Kegiatan Dibuka</p>
                    <p class="text-xl font-extrabold tabular-nums text-emerald-900" x-text="programs.filter(p => p.can_register).length"></p>
                </div>
                <div class="rounded-2xl border border-sky-100 bg-sky-50/60 px-4 py-2.5 text-center">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Tiket Keluarga</p>
                    <p class="text-xl font-extrabold tabular-nums text-sky-900" x-text="registrations.filter(r => r.status !== 'CANCELLED').length"></p>
                </div>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
            <button type="button" @click="switchTab('schedules')" :class="activeTab === 'schedules' ? 'bg-emerald-600 text-white border-transparent shadow-sm' : 'border-stone-200 bg-stone-50 text-stone-600 hover:bg-emerald-50'" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition">
                <x-icon name="spark" class="h-3.5 w-3.5" />
                <span>Jadwal Imunisasi &amp; Kegiatan</span>
                <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px]" x-text="programs.filter(p => p.can_register).length"></span>
            </button>
            <button type="button" @click="switchTab('tickets')" :class="activeTab === 'tickets' ? 'bg-emerald-600 text-white border-transparent shadow-sm' : 'border-stone-200 bg-stone-50 text-stone-600 hover:bg-emerald-50'" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition">
                <x-icon name="file" class="h-3.5 w-3.5" />
                <span>Tiket Antrean Saya</span>
                <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px]" x-text="registrations.length"></span>
            </button>
            <button type="button" @click="switchTab('facilities')" :class="activeTab === 'facilities' ? 'bg-emerald-600 text-white border-transparent shadow-sm' : 'border-stone-200 bg-stone-50 text-stone-600 hover:bg-emerald-50'" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition">
                <x-icon name="map" class="h-3.5 w-3.5" />
                <span>Faskes &amp; Puskesmas Terdekat</span>
                <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px]" x-text="facilities.length"></span>
            </button>
            <button type="button" @click="switchTab('history')" :class="activeTab === 'history' ? 'bg-emerald-600 text-white border-transparent shadow-sm' : 'border-stone-200 bg-stone-50 text-stone-600 hover:bg-emerald-50'" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition">
                <x-icon name="heart" class="h-3.5 w-3.5" />
                <span>Riwayat Kesehatan Keluarga</span>
            </button>
        </div>
    </section>

    {{-- TAB 1: JADWAL IMUNISASI & KEGIATAN --}}
    <div x-show="activeTab === 'schedules'" x-cloak class="space-y-4">
        <div class="grid gap-3 rounded-[1.5rem] border border-white/80 bg-white/95 p-4 shadow-sm sm:grid-cols-2">
            <input type="text" x-model="search" placeholder="Cari jadwal imunisasi, Posyandu, vaksin, atau lokasi..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3.5 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
            <select x-model="catFilter" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                <option value="">Semua jenis kegiatan kesehatan</option>
                @foreach ($programCategories as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <template x-for="p in filteredPrograms" :key="p.uid">
                <article class="flex flex-col justify-between rounded-[1.6rem] border border-white/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5 transition hover:border-emerald-200">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex rounded-full bg-pink-50 px-2.5 py-0.5 text-[11px] font-bold text-pink-700 ring-1 ring-pink-100" x-text="p.category_label"></span>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="p.can_register ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-stone-100 text-stone-600'" x-text="p.status_label"></span>
                        </div>

                        <h3 class="mt-3 text-lg font-bold text-stone-900" x-text="p.title"></h3>
                        <p class="mt-1 text-xs font-semibold text-stone-500" x-text="'Sasaran: ' + p.target_group_label"></p>

                        <div class="mt-3 space-y-1.5 rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5 text-xs text-stone-700">
                            <p><strong class="text-stone-900">Waktu:</strong> <span x-text="p.event_date_fmt + ' · ' + p.start_time + '–' + p.end_time"></span></p>
                            <p><strong class="text-stone-900">Lokasi:</strong> <span class="font-semibold text-emerald-700" x-text="p.location_name"></span> <span x-show="p.location_address" class="text-stone-500" x-text="'(' + p.location_address + ')'"></span></p>
                            <p x-show="p.vaccine_or_service"><strong class="text-stone-900">Layanan / Vaksin:</strong> <span x-text="p.vaccine_or_service"></span></p>
                            <p x-show="p.requirements"><strong class="text-stone-900">Syarat / Bawa:</strong> <span x-text="p.requirements"></span></p>
                        </div>

                        <p x-show="p.description" class="mt-3 text-xs leading-5 text-stone-500" x-text="p.description"></p>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3.5">
                        <div class="text-xs">
                            <template x-if="p.quota">
                                <span class="font-bold" :class="p.is_full ? 'text-rose-600' : 'text-emerald-700'" x-text="p.is_full ? 'Kuota Penuh' : ('Sisa kuota: ' + p.remaining_quota + ' dari ' + p.quota)"></span>
                            </template>
                            <template x-if="!p.quota">
                                <span class="font-bold text-emerald-700" x-text="p.registered_count + ' warga terdaftar (Tanpa batas kuota)'"></span>
                            </template>
                            <p x-show="(p.family_booked_ids || []).length > 0" class="text-[11px] font-semibold text-sky-700" x-text="(p.family_booked_ids || []).length + ' anggota keluarga Anda sudah terdaftar'"></p>
                        </div>

                        <div class="flex items-center gap-2">
                            <a x-show="p.latitude && p.longitude" :href="'https://www.google.com/maps?q=' + p.latitude + ',' + p.longitude" target="_blank" rel="noopener" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Rute Peta</a>
                            <button type="button" x-show="p.can_register && !p.is_full" @click="openBooking(p)" class="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                                Daftar / Ambil Antrean
                            </button>
                        </div>
                    </div>
                </article>
            </template>

            <div x-show="filteredPrograms.length === 0" class="col-span-full rounded-[1.7rem] border border-white/80 bg-white/95 px-6 py-14 text-center shadow-sm">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-pink-50 text-pink-500"><x-icon name="spark" class="h-7 w-7" /></span>
                <p class="mt-4 text-base font-bold text-stone-800">Belum ada jadwal kegiatan kesehatan yang dibuka</p>
                <p class="mt-1 text-sm text-stone-500">Jadwal imunisasi, Posyandu, atau cek kesehatan gratis dari Puskesmas dan Desa akan tampil otomatis di sini.</p>
            </div>
        </div>
    </div>

    {{-- TAB 2: TIKET ANTREAN SAYA --}}
    <div x-show="activeTab === 'tickets'" x-cloak>
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 p-5 sm:p-6">
                <h3 class="text-lg font-bold text-stone-900">Tiket Antrean &amp; Pendaftaran Keluarga</h3>
                <p class="mt-0.5 text-xs text-stone-500">Tunjukkan kode tiket atau nomor antrean ini kepada petugas Puskesmas / Kader Posyandu saat tiba di lokasi.</p>
            </div>
            <div class="divide-y divide-stone-100">
                <template x-for="r in registrations" :key="r.uid">
                    <div class="flex flex-wrap items-center justify-between gap-4 p-5 hover:bg-emerald-50/30">
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                                <span class="text-[9px] font-bold uppercase opacity-80">No.</span>
                                <span class="text-lg font-extrabold leading-none" x-text="r.queue_number"></span>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-emerald-700" x-text="r.ticket_code"></span>
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1" :class="ticketBadge(r.status)" x-text="r.status_label"></span>
                                </div>
                                <p class="mt-1 font-bold text-stone-900" x-text="r.program_title"></p>
                                <p class="text-xs text-stone-600">Peserta: <strong x-text="r.resident_name"></strong> · <span x-text="r.event_date_fmt + ' (' + r.time_range + ')'"></span></p>
                                <p class="text-xs text-stone-500" x-text="'Lokasi: ' + r.location_name"></p>
                                <p x-show="r.citizen_notes" class="mt-0.5 text-[11px] text-stone-400" x-text="'Catatan: ' + r.citizen_notes"></p>
                            </div>
                        </div>
                        <div x-show="r.can_cancel">
                            <button type="button" @click="cancelTicket(r.uid)" :disabled="submitting" class="cursor-pointer rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 disabled:opacity-50">
                                Batalkan
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="registrations.length === 0" class="px-6 py-12 text-center text-sm text-stone-500">
                    Anda belum mendaftar ke jadwal imunisasi atau kegiatan kesehatan mana pun.
                </div>
            </div>
        </section>
    </div>

    {{-- TAB 3: FASKES & PUSKESMAS TERDEKAT --}}
    <div x-show="activeTab === 'facilities'" x-cloak class="space-y-4">
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
            <h3 class="text-lg font-bold text-stone-900">Peta &amp; Daftar Puskesmas, Pustu, dan Poskesdes Terdekat</h3>
            <p class="mt-0.5 text-xs text-stone-500">Klik pin palang medis pada peta atau tombol Rute Google Maps untuk petunjuk arah ke fasilitas kesehatan.</p>
            <div wire:ignore class="mt-4 overflow-hidden rounded-2xl border border-stone-200">
                <div x-ref="citizenFaskesMap" class="h-72 w-full bg-stone-100"></div>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="f in facilities" :key="f.uid">
                    <div class="rounded-2xl border border-stone-200 bg-stone-50/50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-bold text-teal-700" x-text="f.type_label"></span>
                            <div class="flex gap-1">
                                <span x-show="f.has_igd" class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">IGD 24 Jam</span>
                                <span x-show="f.bpjs_partner" class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">BPJS</span>
                            </div>
                        </div>
                        <p class="mt-2 font-bold text-stone-900" x-text="f.name"></p>
                        <p class="mt-0.5 text-xs text-stone-500" x-text="f.address"></p>
                        <div class="mt-2.5 flex flex-wrap gap-1 text-[10px] font-bold">
                            <span x-show="f.ambulance_count > 0" class="rounded-md bg-sky-50 px-2 py-0.5 text-sky-700 ring-1 ring-sky-200" x-text="f.ambulance_count + ' Ambulans'"></span>
                            <span x-show="f.bed_count > 0" class="rounded-md bg-emerald-50 px-2 py-0.5 text-emerald-700 ring-1 ring-emerald-200" x-text="f.bed_count + ' Tempat Tidur'"></span>
                            <span x-show="f.doctor_count > 0" class="rounded-md bg-white px-2 py-0.5 text-stone-700 ring-1 ring-stone-200" x-text="f.doctor_count + ' Dokter'"></span>
                            <span x-show="f.midwife_count > 0" class="rounded-md bg-white px-2 py-0.5 text-stone-700 ring-1 ring-stone-200" x-text="f.midwife_count + ' Bidan'"></span>
                            <span x-show="f.has_inpatient" class="rounded-md bg-indigo-50 px-2 py-0.5 text-indigo-700">Rawat Inap</span>
                            <span x-show="f.has_maternity" class="rounded-md bg-pink-50 px-2 py-0.5 text-pink-700">Persalinan</span>
                            <span x-show="f.has_lab" class="rounded-md bg-amber-50 px-2 py-0.5 text-amber-700">Lab</span>
                            <span x-show="f.has_pharmacy" class="rounded-md bg-teal-50 px-2 py-0.5 text-teal-700">Apotek</span>
                        </div>
                        <p x-show="(f.service_labels || []).length > 0" class="mt-2 text-[11px] text-stone-500">
                            <strong class="text-stone-700">Layanan:</strong> <span x-text="(f.service_labels || []).join(', ')"></span>
                        </p>
                        <p class="mt-2 text-xs text-stone-600">Jam Layanan: <strong x-text="f.operating_hours"></strong></p>
                        <p x-show="f.phone" class="text-xs text-stone-600">Telepon: <strong x-text="f.phone"></strong></p>
                        <div class="mt-3" x-show="f.has_coords">
                            <a :href="'https://www.google.com/maps?q=' + f.latitude + ',' + f.longitude" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50">
                                Buka Rute di Google Maps &rarr;
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>

    {{-- TAB 4: RIWAYAT KESEHATAN KELUARGA (KK) --}}
    <div x-show="activeTab === 'history'" x-cloak class="grid gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 p-5">
                <h3 class="text-base font-bold text-stone-900">Riwayat Kunjungan Puskesmas Keluarga</h3>
                <p class="mt-0.5 text-xs text-stone-500">Hanya menampilkan anggota dalam Kartu Keluarga (KK) Anda.</p>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($familyVisits as $v)
                    <div class="p-4 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="text-sm text-stone-900">{{ $v['resident_name'] }}</strong>
                            <span class="font-semibold text-stone-500">{{ $v['visit_date_fmt'] }}</span>
                        </div>
                        <p class="mt-1 font-semibold text-emerald-700">{{ $v['facility'] }} · {{ $v['service_unit'] }}</p>
                        <p class="mt-1 text-stone-600">Diagnosa/Keluhan: {{ $v['diagnosis'] }}</p>
                        <p class="text-stone-500">Tindakan: {{ $v['treatment'] }} ({{ $v['referral'] }})</p>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-stone-400">Belum ada riwayat kunjungan Puskesmas yang tercatat untuk keluarga Anda.</div>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
            <div class="border-b border-stone-100 p-5">
                <h3 class="text-base font-bold text-stone-900">Riwayat Pengukuran Kesehatan Keluarga</h3>
                <p class="mt-0.5 text-xs text-stone-500">Catatan tinggi badan, berat badan, dan IMT anggota keluarga.</p>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($familyMeasurements as $m)
                    <div class="p-4 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="text-sm text-stone-900">{{ $m['resident_name'] }}</strong>
                            <span class="font-semibold text-stone-500">{{ $m['measured_at_fmt'] }}</span>
                        </div>
                        <p class="mt-1 text-stone-700">TB: <strong>{{ $m['height_cm'] }} cm</strong> · BB: <strong>{{ $m['weight_kg'] }} kg</strong> · IMT: <strong>{{ $m['bmi'] }}</strong></p>
                        <p class="mt-0.5 text-stone-500">{{ $m['notes'] }}</p>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-stone-400">Belum ada riwayat pengukuran kesehatan untuk keluarga Anda.</div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- MODAL PENDAFTARAN / AMBIL ANTREAN --}}
    <div x-show="bookingProgram" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">Pendaftaran Kegiatan Kesehatan</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="bookingProgram?.title"></h3>
                </div>
                <button type="button" @click="bookingProgram = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form @submit.prevent="submitBooking()" class="space-y-4 p-6 text-sm">
                <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5 text-xs text-stone-600">
                    <p><strong class="text-stone-900">Jadwal:</strong> <span x-text="bookingProgram?.event_date_fmt + ' (' + bookingProgram?.start_time + '–' + bookingProgram?.end_time + ')'"></span></p>
                    <p class="mt-1"><strong class="text-stone-900">Lokasi:</strong> <span x-text="bookingProgram?.location_name"></span></p>
                </div>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-stone-700">Pilih Anggota Keluarga (KK) yang Didaftarkan *</span>
                    <select x-model="selectedResidentId" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <option value="">-- Pilih anggota keluarga --</option>
                        <template x-for="m in familyMembers" :key="m.id">
                            <option :value="String(m.id)" :disabled="(bookingProgram?.family_booked_ids || []).includes(m.id)" x-text="m.full_name + ' (' + m.age_label + ')' + ((bookingProgram?.family_booked_ids || []).includes(m.id) ? ' — Sudah Terdaftar' : '')"></option>
                        </template>
                    </select>
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-bold text-stone-700">Catatan / Kebutuhan Khusus (Opsional)</span>
                    <textarea rows="2" x-model="bookingNotes" placeholder="Contoh: Imunisasi Polio dosis ke-2 / anak usia 9 bulan / riwayat alergi..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></textarea>
                </label>

                <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                    <button type="button" @click="bookingProgram = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="!selectedResidentId || submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Mendaftarkan...' : 'Konfirmasi & Ambil Nomor Antrean'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
