<div>
    <x-toast :notice="$notice" :seq="$flash" />

    @if ($formOpen)
        {{-- Halaman Khusus Buat / Edit Pengaduan (Dedicated Page View, Bukan Modal) --}}
        <div class="space-y-6">
            {{-- Tombol Navigasi Kembali --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="closeForm" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-bold text-stone-700 shadow-sm ring-1 ring-stone-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Daftar Pengaduan
                </button>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">
                        <x-icon name="bell" class="h-3.5 w-3.5" />
                        {{ $editingUid ? 'Mode Ubah Draf' : 'Form Pengaduan Baru' }}
                    </span>
                </div>
            </div>

            {{-- Kartu Utama Form --}}
            <section class="overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="border-b border-stone-100 p-6 sm:p-7">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Pengaduan Masyarakat</span>
                            <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                                {{ $editingUid ? 'Ubah Draf Pengaduan' : 'Formulir Pengaduan Masyarakat' }}
                            </h2>
                            <p class="mt-1.5 text-sm text-stone-500">
                                {{ $editingUid ? 'Perbarui data laporan, sesuaikan kategori, atau lengkapi titik koordinat kejadian.' : 'Sampaikan aspirasi, laporan fasilitas, atau keluhan layanan Anda secara lengkap beserta titik lokasi kejadian dan berkas pendukung.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <form wire:submit="save" class="space-y-6 p-6 sm:p-8">
                    <div class="grid gap-6 sm:grid-cols-2">
                        @if(!auth()->user()->isCitizen() && auth()->user()->scope_type !== 'village' && !$editingUid)
                            <div class="sm:col-span-2">
                                <x-searchable-select label="Desa pengaduan" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa tujuan..." />
                                @if(!$villageId)
                                    <p class="mt-2 text-sm font-semibold text-amber-700">Pilih desa sebelum mengisi pengaduan.</p>
                                @endif
                            </div>
                        @endif

                        @if(!auth()->user()->isCitizen())
                            <div class="sm:col-span-2">
                                <x-searchable-select label="Pelapor dari Data Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['reporter_resident_id'] ?? null" placeholder="Ketik minimal 2 huruf nama pelapor..." />
                            </div>
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Kanal Penerimaan</span>
                                <x-select wire:model="form.submission_channel">
                                    <option value="COUNTER">Loket Kantor Desa</option>
                                    <option value="PHONE">Telepon / WhatsApp</option>
                                    <option value="LETTER">Surat Fisik</option>
                                    <option value="OTHER">Lainnya</option>
                                </x-select>
                            </label>
                        @endif

                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Tipe Pengaduan</span>
                            <x-select wire:model.live="form.urgency">
                                <option value="NORMAL">Normal</option>
                                <option value="EMERGENCY">Darurat</option>
                            </x-select>
                        </label>

                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Jenis Laporan</span>
                            <x-select wire:model="form.type">
                                <option value="COMPLAINT">Pengaduan</option>
                                <option value="ASPIRATION">Aspirasi</option>
                                <option value="SUGGESTION">Saran</option>
                                <option value="CRITICISM">Kritik</option>
                                <option value="INFORMATION_REQUEST">Permohonan Informasi</option>
                            </x-select>
                        </label>

                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span>
                            <x-select wire:model.live="form.complaint_category_id" :disabled="!$villageId && !$editingUid">
                                <option value="">Pilih kategori laporan</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </x-select>
                        </label>

                        <div
                            wire:key="complaint-confidentiality-card"
                            x-data="{
                                isConfidential: {{ ($form['confidentiality'] ?? 'NORMAL') === 'CONFIDENTIAL' ? 'true' : 'false' }},
                                toggle() {
                                    this.isConfidential = !this.isConfidential;
                                    if (typeof $wire !== 'undefined') {
                                        $wire.set('form.confidentiality', this.isConfidential ? 'CONFIDENTIAL' : 'NORMAL', false);
                                    }
                                }
                            }"
                            @click="toggle()"
                            class="flex cursor-pointer select-none flex-col justify-between rounded-2xl border p-4 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                            :class="isConfidential ? 'border-emerald-400 bg-emerald-50/70 shadow-sm ring-1 ring-emerald-300/50' : 'border-stone-200/80 bg-stone-50/60 hover:bg-stone-100/70'"
                            role="button"
                            tabindex="0"
                            aria-label="Toggle kerahasiaan identitas"
                            @keydown.space.prevent="toggle()"
                            @keydown.enter.prevent="toggle()"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    {{-- Icon status avatar (Shield Hijau vs User Abu-abu) --}}
                                    <div
                                        class="grid h-11 w-11 shrink-0 place-items-center rounded-xl shadow-sm transition-all duration-200"
                                        :class="isConfidential ? 'bg-emerald-600 text-white shadow-emerald-600/30 ring-2 ring-emerald-400' : 'bg-stone-200 text-stone-500 ring-1 ring-stone-300'"
                                    >
                                        <div x-show="isConfidential" class="flex items-center justify-center text-white">
                                            <x-icon name="shield" class="h-6 w-6 stroke-[2.2]" />
                                        </div>
                                        <div x-show="!isConfidential" class="flex items-center justify-center text-stone-500">
                                            <x-icon name="user" class="h-6 w-6" />
                                        </div>
                                    </div>

                                    <div class="space-y-0.5">
                                        <span class="block text-sm font-bold text-stone-800">Kerahasiaan Identitas</span>
                                        <p
                                            class="text-xs transition-colors duration-200"
                                            :class="isConfidential ? 'font-semibold text-emerald-800' : 'text-stone-500'"
                                            x-text="isConfidential ? 'Identitas pelapor dirahasiakan dari publik.' : 'Identitas pelapor terbuka secara normal.'"
                                        >
                                            {{ ($form['confidentiality'] ?? 'NORMAL') === 'CONFIDENTIAL' ? 'Identitas pelapor dirahasiakan dari publik.' : 'Identitas pelapor terbuka secara normal.' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Switch Knob Murni JS/CSS --}}
                                <div
                                    class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent shadow-inner transition-colors duration-200 ease-in-out focus:outline-none"
                                    :class="isConfidential ? 'bg-emerald-600 ring-2 ring-emerald-400/50' : 'bg-stone-300'"
                                    role="switch"
                                    :aria-checked="isConfidential ? 'true' : 'false'"
                                >
                                    <span class="sr-only">Kerahasiaan identitas</span>
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none inline-flex h-6 w-6 transform items-center justify-center rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                                        :class="isConfidential ? 'translate-x-5' : 'translate-x-0'"
                                    >
                                        <div x-show="isConfidential" class="flex items-center justify-center text-emerald-600">
                                            <x-icon name="shield" class="h-3.5 w-3.5 stroke-[2.2]" />
                                        </div>
                                        <div x-show="!isConfidential" class="flex items-center justify-center text-stone-400">
                                            <x-icon name="user" class="h-3.5 w-3.5" />
                                        </div>
                                    </span>
                                </div>
                            </div>

                            {{-- Badge Penjelasan Status yang berganti warna & icon seketika --}}
                            <div class="mt-3">
                                <div x-show="isConfidential" class="flex items-center gap-2 rounded-xl bg-emerald-100/90 px-3 py-2 text-xs font-bold text-emerald-900 ring-1 ring-inset ring-emerald-300">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-600 text-white shadow-sm">
                                        <x-icon name="shield" class="h-3 w-3 stroke-[2.4]" />
                                    </span>
                                    <span>Mode Rahasia Aktif: Identitas disamarkan dari non-petugas</span>
                                </div>
                                <div x-show="!isConfidential" class="flex items-center gap-2 rounded-xl bg-stone-100 px-3 py-2 text-xs font-semibold text-stone-600 ring-1 ring-inset ring-stone-200">
                                    <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-stone-300 text-stone-600">
                                        <x-icon name="user" class="h-3 w-3" />
                                    </span>
                                    <span>Mode Normal: Identitas terlihat untuk verifikasi & tindak lanjut</span>
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-5">
                            <h4 class="font-bold text-stone-800">Tujuan Pengajuan Sesuai Kategori</h4>
                            @if($routing)
                                <ul class="mt-2 space-y-1 text-sm text-stone-700">
                                    @foreach($routing->recipients as $recipient)
                                        <li class="flex items-center gap-2">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $recipient->institution?->name ?? 'Pimpinan / Perangkat' }} · {{ $recipient->user?->name }}
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="mt-3 text-sm text-stone-600">
                                    SLA sejak pengajuan: respons {{ $this->formatSlaDays($routing->response_sla_minutes) }} · penyelesaian {{ $this->formatSlaDays($routing->resolution_sla_minutes) }}.
                                </p>
                            @elseif(($form['urgency'] ?? 'NORMAL') === 'EMERGENCY')
                                <p class="mt-2 text-sm font-semibold text-rose-700">Tujuan darurat kategori ini belum diatur. Administrator perlu mengatur penerima sebelum pengaduan dapat diajukan.</p>
                            @else
                                <p class="mt-2 text-sm text-stone-500">Pengaduan akan diverifikasi dan ditugaskan oleh petugas. Tujuan otomatis dapat diatur per kategori.</p>
                            @endif
                            <p class="mt-2 text-xs text-stone-400">
                                {{ ($form['urgency'] ?? 'NORMAL') === 'EMERGENCY' ? 'Darurat langsung diteruskan ke seluruh penerima saat diajukan.' : 'Normal diteruskan ke penerima setelah verifikasi.' }}
                            </p>
                        </div>

                        <label class="sm:col-span-2">
                            <span class="mb-2 block text-sm font-bold text-stone-700">Judul</span>
                            <x-input wire:model="form.title" placeholder="Tuliskan pokok pengaduan secara singkat dan jelas..." />
                        </label>

                        <label class="sm:col-span-2">
                            <span class="mb-2 block text-sm font-bold text-stone-700">Uraian Lengkap</span>
                            <x-textarea rows="5" wire:model="form.description" placeholder="Jelaskan secara rinci kronologi kejadian, dampak yang dirasakan, dan pihak terkait..." />
                        </label>

                        <label class="sm:col-span-2">
                            <span class="mb-2 block text-sm font-bold text-stone-700">Lokasi Kejadian</span>
                            <x-textarea rows="2" wire:model="form.location_text" placeholder="Tuliskan nama jalan, dusun, patokan lokasi kejadian..." />
                        </label>

                        <section class="sm:col-span-2 space-y-3 rounded-2xl border border-stone-200/80 bg-stone-50/50 p-5" aria-label="Koordinat lokasi kejadian">
                            <div>
                                <h4 class="text-sm font-bold text-stone-800">Titik Lokasi Kejadian</h4>
                                <p class="mt-1 text-xs text-stone-500">Klik peta atau geser penanda untuk menentukan titik kejadian. Peta akan otomatis memperbesar lokasi yang dipilih.</p>
                            </div>
                            <div wire:key="complaint-location-editor-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), null, data_get($form, 'location_text'), ['editable' => true, 'selectionZoom' => 16])) }}, latitude: $wire.entangle('form.latitude').live, longitude: $wire.entangle('form.longitude').live })" class="overflow-hidden rounded-2xl border border-stone-200">
                                <div x-ref="map" wire:ignore class="h-72 w-full bg-stone-100 sm:h-96"></div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label>
                                    <span class="mb-1 block text-sm font-bold text-stone-700">Latitude</span>
                                    <x-input type="number" step="0.0000001" min="-90" max="90" wire:model.live.debounce.400ms="form.latitude" placeholder="Contoh: -2.1234567" />
                                </label>
                                <label>
                                    <span class="mb-1 block text-sm font-bold text-stone-700">Longitude</span>
                                    <x-input type="number" step="0.0000001" min="-180" max="180" wire:model.live.debounce.400ms="form.longitude" placeholder="Contoh: 119.1234567" />
                                </label>
                            </div>
                            <p class="text-xs text-stone-500">Kosongkan kedua koordinat jika titik belum diketahui. Peta dasar membutuhkan internet.</p>
                        </section>

                        <label class="sm:col-span-2">
                            <span class="mb-2 block text-sm font-bold text-stone-700">Lampiran PDF/foto (maks. 5 MB)</span>
                            <input type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full rounded-2xl border border-stone-200 bg-white p-3 text-sm file:mr-4 file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-xs file:font-bold file:text-emerald-700 hover:file:bg-emerald-100">
                        </label>

                        @foreach($errors->all() as $message)
                            <p class="text-sm font-semibold text-rose-600 sm:col-span-2">{{ $message }}</p>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-100 pt-6">
                        <x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button>
                        <x-button type="submit">
                            <x-icon name="check" class="h-4 w-4" />
                            {{ $editingUid ? 'Simpan Perubahan' : 'Simpan Draf' }}
                        </x-button>
                    </div>
                </form>
            </section>
        </div>
    @else
        @if($section === 'complaint_dashboard')
            {{-- Banner Layanan Pengaduan Masyarakat --}}
            <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-teal-900 to-emerald-900 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
                <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-emerald-100 backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_8px_2px] shadow-emerald-400/60"></span>
                            Pelayanan Aspirasi & Pengaduan Warga
                        </span>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Pusat Kendali Pengaduan & Disposisi OPD</h2>
                        <p class="mt-1 text-xs text-emerald-100/80 sm:text-sm">Pantau antrean aduan masyarakat, auto-routing kategori darurat, serta kecepatan tindak lanjut OPD & desa.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                            <p class="text-xs font-medium text-emerald-200">Total Masuk</p>
                            <p class="text-xl font-bold">{{ number_format($stats['total'], 0, ',', '.') }} Tiket</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                            <p class="text-xs font-medium text-emerald-200">Selesai Ditangani</p>
                            <p class="text-xl font-bold text-emerald-300">{{ number_format($stats['resolved'], 0, ',', '.') }} Kasus</p>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="{{ $section === 'complaint_dashboard' ? 'mt-6' : '' }} grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['label' => 'Total Pengaduan', 'value' => $stats['total'], 'desc' => 'Semua laporan warga terdaftar', 'icon' => 'file', 'tone' => 'emerald'],
                ['label' => 'Menunggu Proses', 'value' => $stats['waiting'], 'desc' => 'Antrean verifikasi & disposisi', 'icon' => 'clock', 'tone' => 'amber'],
                ['label' => 'Dalam Tindak Lanjut', 'value' => $stats['progress'], 'desc' => 'Sedang dikerjakan bidang OPD', 'icon' => 'arrow-right', 'tone' => 'blue'],
                ['label' => 'Selesai & Ditutup', 'value' => $stats['resolved'], 'desc' => 'Kasus berhasil dituntaskan', 'icon' => 'check', 'tone' => 'emerald_solid'],
            ] as $stat)
                @php($tone = match($stat['tone']) {
                    'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
                    'blue' => 'bg-sky-50 text-sky-600 ring-sky-100',
                    'emerald_solid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                    default => 'bg-emerald-50 text-emerald-600 ring-emerald-100'
                })
                <article class="group rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-3xl font-extrabold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-stone-400">{{ $stat['desc'] }}</p>
                        </div>
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl ring-1 ring-inset {{ $tone }} transition duration-300 group-hover:scale-105">
                            <x-icon :name="$stat['icon']" class="h-6 w-6" />
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        @if(!auth()->user()->isCitizen() && $charts)
            <div x-data="{ showCharts: {{ $section === 'complaint_dashboard' ? 'true' : 'false' }} }" class="mt-6">
                <div class="flex justify-end">
                    <button type="button" @click="showCharts = !showCharts" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border border-stone-200/80 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 shadow-sm transition hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200">
                        <x-icon name="chart" class="h-4 w-4" />
                        <span x-text="showCharts ? 'Sembunyikan Grafik Statistik' : 'Tampilkan Grafik & Tren'"></span>
                    </button>
                </div>
                <div x-show="showCharts" x-cloak x-transition class="mt-3 grid gap-4 xl:grid-cols-2" aria-label="Grafik statistik pengaduan">
                    <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <h3 class="text-lg font-bold text-stone-900">Tren Pengaduan</h3>
                        <p class="mt-1 text-sm text-stone-500">Pengaduan yang diajukan dalam enam bulan terakhir.</p>
                        <div class="mt-6 flex h-52 items-end gap-2 border-b border-stone-200 pb-3 sm:gap-4">
                            @foreach($charts['months'] as $month)
                                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2" title="{{ $month['label'] }}: {{ $month['count'] }} pengaduan">
                                    <span class="text-xs font-bold tabular-nums text-stone-700">{{ number_format($month['count'], 0, ',', '.') }}</span>
                                    <div class="w-full max-w-12 rounded-t-lg bg-emerald-500" style="height: {{ $month['count'] ? max(6, round($month['count'] / $charts['maxMonth'] * 100)) : 0 }}%"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2 flex gap-2 sm:gap-4">@foreach($charts['months'] as $month)<span class="min-w-0 flex-1 text-center text-[.65rem] font-semibold text-stone-500 sm:text-xs">{{ $month['label'] }}</span>@endforeach</div>
                    </article>
                    <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <h3 class="text-lg font-bold text-stone-900">Status Pengaduan</h3>
                        <p class="mt-1 text-sm text-stone-500">Komposisi {{ number_format($charts['total'], 0, ',', '.') }} pengaduan yang telah diajukan.</p>
                        <div class="mt-6 space-y-5">
                            @foreach($charts['statuses'] as $status)
                                <div>
                                    <div class="mb-2 flex items-center justify-between gap-3 text-sm"><span class="font-semibold text-stone-700">{{ $status['label'] }}</span><span class="font-bold tabular-nums text-stone-900">{{ number_format($status['count'], 0, ',', '.') }}</span></div>
                                    <div class="h-3 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full {{ $status['color'] }}" style="width: {{ $charts['total'] ? round($status['count'] / $charts['total'] * 100, 1) : 0 }}%"></div></div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                </div>
            </div>
        @endif

        <section class="mt-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Pengaduan Masyarakat</span><h2 class="mt-2.5 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2><p class="mt-1.5 text-sm text-stone-500">{{ $sectionDescription }}</p></div>
                <div class="flex flex-wrap gap-2">@if(auth()->user()->hasPermission('pengaduan.export'))<a href="{{ route('complaints.reports.print', ['village_id'=>$villageId,'status'=>$statusFilter,'urgency'=>$urgencyFilter]) }}" target="_blank"><x-button type="button" variant="secondary">Cetak</x-button></a><a href="{{ route('complaints.reports.csv', ['village_id'=>$villageId,'status'=>$statusFilter,'urgency'=>$urgencyFilter]) }}"><x-button type="button" variant="secondary">Unduh CSV</x-button></a>@endif @if(auth()->user()->hasPermission(auth()->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'))<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Buat Pengaduan</x-button>@endif</div>
            </div>

            <x-filter.bar>
                <x-filter.summary :total="$total" :from="$from" :to="$to" noun="pengaduan" />
                @if(!auth()->user()->isCitizen())<div class="w-full sm:w-56"><x-filter.select wire:model.live="assignmentFilter" label="Filter penugasan"><option value="">Semua penugasan</option><option value="mine">Tugas aktif saya</option></x-filter.select></div>@endif
            </x-filter.bar>
            <x-filter.bar layout="population">
                <x-filter.search wire:model.live.debounce.500ms="search" placeholder="Cari nomor tiket atau judul..." label="Cari pengaduan" />
                <x-filter.select wire:model.live="urgencyFilter" label="Tipe pengaduan"><option value="">Semua tipe</option><option value="NORMAL">Normal</option><option value="EMERGENCY">Darurat</option></x-filter.select>
                <x-filter.select wire:model.live="statusFilter" label="Filter status"><option value="">Semua status</option>@foreach(['DRAFT'=>'Draf','SUBMITTED'=>'Menunggu Verifikasi','REVISION_REQUIRED'=>'Perlu Perbaikan','VERIFIED'=>'Terverifikasi','ASSIGNED'=>'Ditugaskan','IN_PROGRESS'=>'Ditindaklanjuti','RESOLVED'=>'Diselesaikan','CLOSED'=>'Ditutup','REOPENED'=>'Dibuka Kembali','REJECTED'=>'Ditolak','CANCELLED'=>'Dibatalkan'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select>
                @if(!auth()->user()->isCitizen())<x-searchable-select compact label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa..." />@endif
            </x-filter.bar>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full">
                    <thead><tr class="bg-stone-50/70 text-left"><th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-400">#</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Tiket & Pengaduan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Kategori</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Status / SLA</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-stone-500">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50">
                                <td class="px-5 py-3.5 text-sm font-semibold text-stone-400">{{ $from + $loop->index }}</td>
                                <td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $row->title }}</p><p class="mt-1 text-xs font-semibold text-emerald-700">{{ $row->ticket_number ?: 'Draf belum bernomor' }}</p>@if(!auth()->user()->isCitizen())<p class="mt-1 text-xs text-stone-400">{{ $row->confidentiality==='CONFIDENTIAL' && !auth()->user()->hasPermission('pengaduan.view_identity') ? 'Identitas dirahasiakan' : ($row->reporterResident?->full_name ?? 'Pelapor belum dipilih') }}</p>@endif</td>
                                <td class="px-5 py-3.5 text-sm text-stone-600"><p class="font-semibold">{{ $row->category->name }}</p><p class="mt-1"><x-badge :tone="$row->urgency === 'EMERGENCY' ? 'rose' : 'emerald'">{{ $row->urgency === 'EMERGENCY' ? 'Darurat' : 'Normal' }}</x-badge></p><p class="mt-1 text-xs">{{ ['COMPLAINT'=>'Pengaduan','ASPIRATION'=>'Aspirasi','SUGGESTION'=>'Saran','CRITICISM'=>'Kritik','INFORMATION_REQUEST'=>'Permohonan Informasi'][$row->type] ?? $row->type }}</p></td>
                                <td class="px-5 py-3.5"><x-workflow-status context="complaint" :status="$row->status" /><p class="mt-2 text-xs text-stone-500">{{ $row->response_due_at ? 'Respons '.$row->response_due_at->format('d/m/Y H:i') : 'Belum diajukan' }}</p>@if($row->resolution_due_at)<p class="mt-1 text-xs text-stone-500">Penyelesaian {{ $row->resolution_due_at->format('d/m/Y H:i') }}</p>@endif @if($row->responseIsOverdue())<p class="mt-1 text-xs font-bold text-rose-700">SLA respons terlewati</p>@endif @if($row->resolutionIsOverdue())<p class="mt-1 text-xs font-bold text-rose-700">SLA penyelesaian terlewati</p>@endif</td>
                                <td class="px-5 py-3.5"><div class="flex flex-wrap justify-end gap-2"><x-button size="sm" variant="soft" wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>@if(in_array($row->status,['DRAFT','REVISION_REQUIRED']) && $canManageDrafts && (!auth()->user()->isCitizen() || (int) $row->reporter_user_id === (int) auth()->id()))<x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button><x-button size="sm" wire:click="submit('{{ $row->uid }}')">Ajukan</x-button>@endif</div></td>
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100"><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="file" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada pengaduan</p><p class="mt-1 text-sm text-stone-500">Buat pengaduan pertama atau ubah filter pencarian.</p>@if(auth()->user()->hasPermission(auth()->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'))<x-button wire:click="openCreate" class="mt-5">Buat Pengaduan</x-button>@endif</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-stone-100 px-5 py-4"><p class="text-sm font-medium text-stone-500">Halaman {{ $page }} dari {{ $lastPage }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page<=1">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$page>=$lastPage">Berikutnya</x-button></div></div>
        </section>
    @endif

    @if($detail)
        <x-modal maxWidth="max-w-4xl" class="max-h-[calc(100vh-2rem)] overflow-y-auto">
            <div class="flex items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $detail->ticket_number ?: 'Draf Pengaduan' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detail->category->name }} · {{ App\Support\WorkflowStatus::resolve($detail->status, 'complaint')['label'] }}</p></div><button wire:click="closeDetail" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div>
            <div class="grid gap-5 p-5 sm:grid-cols-2"><div class="sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wider text-stone-400">Uraian</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-stone-700">{{ $detail->description }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Pelapor</p><p class="mt-1 text-sm font-semibold text-stone-700">{{ $detail->confidentiality==='CONFIDENTIAL' && !auth()->user()->hasPermission('pengaduan.view_identity') && !auth()->user()->isCitizen() ? 'Identitas dirahasiakan' : ($detail->reporterResident?->full_name ?? 'Tidak tercatat') }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Penanggung jawab</p><p class="mt-1 text-sm font-semibold text-stone-700">{{ $detail->currentAssignment?->assignee?->name ?? 'Belum ditugaskan' }}</p>@if($detail->currentAssignment?->institution || $detail->currentAssignment?->division)<p class="mt-0.5 text-xs text-stone-500">{{ collect([$detail->currentAssignment?->institution?->name, $detail->currentAssignment?->division?->name])->filter()->join(' · ') }}</p>@endif</div>
                <section class="sm:col-span-2 space-y-3 rounded-2xl border border-stone-100 p-4" aria-label="Lokasi kejadian pengaduan">
                    <h4 class="font-bold text-stone-800">Lokasi Kejadian</h4>
                    <p class="whitespace-pre-line text-sm text-stone-600">{{ $detail->location_text ?: 'Keterangan lokasi belum dicatat.' }}</p>
                    @if($detail->latitude !== null && $detail->longitude !== null)
                        <div wire:key="complaint-location-detail-{{ $detail->uid }}" x-data="leafletCoordinatePicker({{ Illuminate\Support\Js::from(\App\Support\MapConfiguration::options(auth()->user(), $detail->village_id ?? null, $detail->location_text, ['latitude' => $detail->latitude, 'longitude' => $detail->longitude, 'editable' => false])) }})" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100"></div></div>
                        <p class="font-mono text-xs text-stone-500">{{ $detail->latitude }}, {{ $detail->longitude }}</p>
                    @else
                        <p class="text-xs text-stone-400">Titik koordinat belum dicatat.</p>
                    @endif
                </section>
                <section class="sm:col-span-2 rounded-2xl border border-stone-100 p-4">
                    <h4 class="font-bold text-stone-800">Penerima & Batas Tindak Lanjut</h4>
                    <p class="mt-2 text-sm text-stone-600">Tipe: {{ $detail->urgency === 'EMERGENCY' ? 'Darurat' : 'Normal' }}@if($detail->response_due_at) · Batas respons {{ $detail->response_due_at->format('d/m/Y H:i') }}@endif @if($detail->resolution_due_at) · Batas penyelesaian {{ $detail->resolution_due_at->format('d/m/Y H:i') }}@endif</p>
                    <div class="mt-3 space-y-3">@forelse($detail->assignments->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS', 'COMPLETED']) as $assignment)
                        <div class="rounded-xl bg-stone-50 p-3"><p class="text-sm font-bold text-stone-800">{{ collect([$assignment->institution?->name ?? 'Pimpinan / Perangkat', $assignment->division?->name, $assignment->assignee?->name])->filter()->join(' · ') }}</p><p class="mt-1 text-xs text-stone-500">{{ ['PENDING'=>'Menunggu respons','READ'=>'Sudah dibaca','IN_PROGRESS'=>'Ditindaklanjuti','COMPLETED'=>'Selesai'][$assignment->status] ?? $assignment->status }} · Batas {{ $assignment->due_at?->format('d/m/Y H:i') }}</p>
                        @if(!$assignment->started_at && $assignment->status !== 'COMPLETED' && $assignment->response_due_at?->isPast())<p class="mt-1 text-xs font-bold text-rose-700">SLA respons penerima terlewati</p>@endif
                        @if($assignment->status !== 'COMPLETED' && $assignment->due_at?->isPast())<p class="mt-1 text-xs font-bold text-rose-700">SLA penyelesaian penerima terlewati</p>@endif
                        @if($assignment->completion_note)<p class="mt-2 text-sm text-stone-700">{{ $assignment->completion_note }}</p>@endif</div>
                    @empty<p class="text-sm text-stone-500">Belum diteruskan ke penerima.</p>@endforelse</div>
                </section>
                @if($detail->public_resolution_summary)<div class="sm:col-span-2 rounded-2xl bg-emerald-50 p-4"><p class="text-xs font-bold uppercase text-emerald-700">Ringkasan Penyelesaian</p><p class="mt-2 text-sm text-emerald-900">{{ $detail->public_resolution_summary }}</p></div>@endif
                @if($detail->attachments->isNotEmpty())<div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Lampiran</p><div class="mt-2 flex flex-wrap gap-2">@foreach($detail->attachments as $file)<a href="{{ route('complaints.attachments.show',$file->uid) }}" class="rounded-xl bg-stone-100 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-emerald-50">{{ $file->original_name }}</a>@endforeach</div></div>@endif
                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Riwayat</p><div class="mt-2 space-y-2">@foreach($detail->events as $event)<div class="rounded-xl border border-stone-100 p-3"><p class="text-sm font-semibold text-stone-700">{{ str($event->action)->replace('_',' ')->title() }}</p><p class="text-xs text-stone-400">{{ $event->occurred_at?->format('d/m/Y H:i') }}</p></div>@endforeach</div></div>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 p-5">
                @if(auth()->user()->hasPermission('pengaduan.verify') && $detail->status==='SUBMITTED')<x-button variant="soft" wire:click="openAction('{{ $detail->uid }}','revision')">Minta Perbaikan</x-button><x-button variant="danger" wire:click="openAction('{{ $detail->uid }}','reject')">Tolak</x-button><x-button wire:click="openAction('{{ $detail->uid }}','verify')">Verifikasi</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.assign') && in_array($detail->status,['VERIFIED','ASSIGNED','IN_PROGRESS','REOPENED']))<x-button wire:click="openAction('{{ $detail->uid }}','assign')">{{ auth()->user()->hasActiveRole('operator_dinas') ? 'Disposisi ke Bidang' : ($detail->current_assignment_id ? 'Tugaskan Ulang' : 'Tugaskan') }}</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.follow_up') && $canActOnAssignment && in_array($detail->status,['ASSIGNED','IN_PROGRESS','REOPENED']))<x-button wire:click="openAction('{{ $detail->uid }}','follow_up')">Catat Tindak Lanjut</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.resolve') && $canActOnAssignment && in_array($detail->status,['IN_PROGRESS','REOPENED']))<x-button wire:click="openAction('{{ $detail->uid }}','resolve')">Selesaikan</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.close') && $detail->status==='RESOLVED')<x-button wire:click="openAction('{{ $detail->uid }}','close')">Tutup</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.close') && in_array($detail->status,['RESOLVED','CLOSED']))<x-button variant="soft" wire:click="openAction('{{ $detail->uid }}','reopen')">Buka Kembali</x-button>@endif
                @if(auth()->user()->hasPermission('pengaduan.rate') && in_array($detail->status,['RESOLVED','CLOSED']) && !$detail->rating)<x-button wire:click="openAction('{{ $detail->uid }}','rate')">Beri Penilaian</x-button>@endif
                @if(auth()->user()->hasPermission(auth()->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register') && in_array($detail->status,['DRAFT','SUBMITTED','REVISION_REQUIRED']))<x-button variant="danger" wire:click="openAction('{{ $detail->uid }}','cancel')">Batalkan</x-button>@endif
            </div>
        </x-modal>
    @endif

    @if($actionOpen)
        @php($isAgencyOperator = auth()->user()->hasActiveRole('operator_dinas'))
        <x-modal maxWidth="max-w-xl" class="overflow-hidden"><div class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-900">{{ $actionType === 'assign' ? ($isAgencyOperator ? 'Disposisi ke Bidang Terkait' : ($detail?->current_assignment_id ? 'Tugaskan Ulang Pengaduan' : 'Tugaskan Pengaduan')) : 'Tindakan Pengaduan' }}</h3></div><form wire:submit="executeAction"><div class="grid gap-4 p-5">
            @if(in_array($actionType, ['follow_up', 'resolve']) && $detail)
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tugas penerima</span><x-select wire:model="actionForm.complaint_assignment_id">@foreach($detail->assignments->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS']) as $assignment)@if((int)$assignment->to_user_id === (int)auth()->id() || ($isAgencyOperator && auth()->user()->institution_id && (int)$assignment->institution_id === (int)auth()->user()->institution_id) || (! $isAgencyOperator && auth()->user()->hasPermission('pengaduan.assign')))<option value="{{ $assignment->id }}">{{ collect([$assignment->institution?->name ?? 'Pimpinan / Perangkat', $assignment->division?->name, $assignment->assignee?->name])->filter()->join(' · ') }}</option>@endif @endforeach</x-select></label>
            @endif
            @if($actionType==='assign')@if($detail?->current_assignment_id)<p class="rounded-2xl bg-amber-50 p-3 text-sm leading-6 text-amber-900">{{ $isAgencyOperator ? 'Pilih bidang / petugas teknis di dalam dinas Anda untuk menindaklanjuti pengaduan ini. Riwayat penerimaan Operator Dinas tetap tercatat.' : 'Gunakan penugasan ulang jika pengaduan belum direspons atau perlu ditangani petugas lain. Tugas penerima utama sebelumnya diteruskan ke penerima baru dan riwayat penugasan tetap tersimpan.' }}</p>@endif<x-searchable-select :label="$isAgencyOperator ? 'Bidang / Petugas dalam dinas' : 'Petugas penerima'" search-model="assigneeSearch" select-action="selectAssignee" :options="$assigneeOptions" :search-value="$assigneeSearch" :selected-value="$actionForm['to_user_id'] ?? null" :minimum-characters="$isAgencyOperator ? 0 : 2" :placeholder="$isAgencyOperator ? 'Pilih atau ketik nama bidang / petugas...' : 'Cari nama petugas...'" /><label><span class="mb-2 block text-sm font-bold text-stone-700">Instruksi</span><x-textarea wire:model="actionForm.instruction" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Batas waktu</span><x-input type="datetime-local" wire:model="actionForm.due_at" /></label>
            @elseif($actionType==='follow_up')<p class="text-sm text-stone-500">Tindak lanjut pertama sekaligus mencatat penerimaan tugas dan waktu respons.</p><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis tindakan</span><x-select wire:model="actionForm.action_type"><option value="FIELD_CHECK">Pemeriksaan Lapangan</option><option value="COORDINATION">Koordinasi</option><option value="SERVICE">Pelayanan</option><option value="REPAIR">Perbaikan</option><option value="CLARIFICATION">Klarifikasi</option><option value="OTHER">Lainnya</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Ringkasan untuk pelapor</span><x-textarea wire:model="actionForm.public_summary" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan internal</span><x-textarea wire:model="actionForm.internal_notes" /></label>
            @elseif($actionType==='rate')<label><span class="mb-2 block text-sm font-bold text-stone-700">Nilai layanan</span><x-select wire:model="actionForm.rating">@foreach(range(5,1) as $rating)<option value="{{ $rating }}">{{ $rating }} dari 5</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Ulasan</span><x-textarea wire:model="actionForm.review" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Saran perbaikan</span><x-textarea wire:model="actionForm.improvement_suggestion" /></label>
            @else<label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan {{ in_array($actionType,['revision','reject','resolve','reopen','cancel']) ? '(wajib)' : '' }}</span><x-textarea wire:model="actionForm.notes" /></label>@endif
            @if(in_array($actionType,['follow_up','resolve']))<label><span class="mb-2 block text-sm font-bold text-stone-700">Bukti foto/PDF {{ $actionType==='resolve' ? 'penyelesaian' : 'tindak lanjut' }}</span><input type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full rounded-2xl border border-stone-200 p-3 text-sm"></label>@endif
            @foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@endforeach
        </div><div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('actionOpen',false)">Batal</x-button><x-button type="submit">Simpan Tindakan</x-button></div></form></x-modal>
    @endif
</div>
