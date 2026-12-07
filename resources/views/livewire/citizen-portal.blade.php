<div class="space-y-6" x-data="{
    activeTab: 'status',
    searchService: '',
    selectedCategory: 'all',
    matchesService(title, desc, category) {
        if (this.selectedCategory !== 'all' && category !== this.selectedCategory) return false;
        if (!this.searchService.trim()) return true;
        const q = this.searchService.toLowerCase();
        return title.toLowerCase().includes(q) || desc.toLowerCase().includes(q) || (category && category.toLowerCase().includes(q));
    }
}">
    @if(in_array($section, ['services', 'status', 'apply'], true))
        <x-toast :notice="$serviceNotice" :error="$serviceError" error-title="Permohonan belum dapat dikirim" />

        @if($orderModalOpen)
            {{-- HALAMAN FORM PENGAJUAN SURAT WARGA (FULL PAGE, BUKAN MODAL) --}}
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button
                        type="button"
                        wire:click="closeOrderModal"
                        @click="activeTab = 'catalog'"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border border-stone-200 bg-white px-4 py-2 text-sm font-bold text-stone-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-800"
                    >
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        <span>Kembali ke Daftar Layanan</span>
                    </button>
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-800 ring-1 ring-emerald-600/20">
                        {{ \App\Support\PublicServiceCatalog::find($orderServiceCode ?? '')['category'] ?? 'Pelayanan Publik' }}
                    </span>
                </div>

                <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                    <form wire:submit="submitCitizenOrder" @submit="activeTab = 'status'">
                        <header class="border-b border-stone-100 bg-gradient-to-r from-emerald-50/70 via-white to-white p-6 sm:px-8">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Formulir Permohonan Surat</p>
                            <h2 class="mt-1 text-2xl font-bold text-stone-900">Ajukan: {{ \App\Support\PublicServiceCatalog::nameFor($orderServiceCode ?? '') }}</h2>
                            <p class="mt-1 text-sm text-stone-500">
                                {{ \App\Support\PublicServiceCatalog::find($orderServiceCode ?? '')['description'] ?? 'Lengkapi keperluan pengajuan. Permohonan akan diperiksa petugas desa dan disahkan oleh Kepala Desa.' }}
                            </p>
                        </header>

                        <div class="p-6 sm:p-8 space-y-6">
                            @if($serviceError)
                                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
                                    {{ $serviceError }}
                                </div>
                            @endif

                            {{-- Bagian 1: Identitas Pemohon --}}
                            <div class="rounded-3xl border border-stone-100 bg-stone-50/70 p-5 sm:p-6 space-y-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-sm font-bold text-emerald-700">1</span>
                                    <div>
                                        <h3 class="font-bold text-stone-900">Identitas Pemohon</h3>
                                        <p class="text-xs text-stone-500">Data diambil langsung dari Kartu Keluarga (KK {{ $resident?->family_card_number }}) yang terhubung dengan akun Anda.</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 mb-1.5">Pilih Pemohon / Anggota Keluarga</label>
                                    <x-select wire:model="orderResidentId">
                                        @foreach($familyMembers as $member)
                                            <option value="{{ $member->id }}">{{ $member->full_name }} (NIK: {{ \App\Support\SensitiveData::maskIdentifier($member->nik) }})</option>
                                        @endforeach
                                    </x-select>
                                    @error('orderResidentId')
                                        <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if($resident)
                                    <div class="grid gap-3 rounded-2xl border border-stone-200/70 bg-white p-4 text-xs sm:grid-cols-3">
                                        <div>
                                            <span class="block font-medium text-stone-400">Desa / Kelurahan</span>
                                            <span class="font-bold text-stone-800">{{ $resident->village?->name ?? '-' }}</span>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <span class="block font-medium text-stone-400">Alamat Domisili</span>
                                            <span class="font-semibold text-stone-700">{{ $resident->current_address ?: '-' }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Bagian 2: Rincian & Keperluan Pengajuan --}}
                            <div class="rounded-3xl border border-stone-100 p-5 sm:p-6 space-y-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-100 text-sm font-bold text-sky-700">2</span>
                                    <div>
                                        <h3 class="font-bold text-stone-900">Rincian & Keperluan Pengajuan</h3>
                                        <p class="text-xs text-stone-500">Isi alasan pengajuan surat dengan jelas agar petugas desa dapat segera memverifikasi.</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 mb-1.5">Keperluan / Alasan Pengajuan <span class="text-rose-500">*</span></label>
                                    <x-textarea wire:model="orderPurpose" rows="3" placeholder="Contoh: Persyaratan pendaftaran sekolah, pengurusan administrasi bank, atau melamar pekerjaan..." />
                                    @error('orderPurpose')
                                        <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Field Spesifik Sesuai Jenis Surat --}}
                                @if($orderServiceCode === 'SKTM')
                                    <div class="grid gap-4 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Keterangan Kondisi Ekonomi Keluarga <span class="text-rose-500">*</span></label>
                                            <x-textarea wire:model="orderSpecific.economic_condition" rows="3" placeholder="Jelaskan pekerjaan, penghasilan rata-rata, dan jumlah tanggungan keluarga..." />
                                            @error('orderSpecific.economic_condition')<p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Dasar Keterangan / Pengantar RT-RW <span class="text-rose-500">*</span></label>
                                            <x-textarea wire:model="orderSpecific.supporting_reference" rows="3" placeholder="Contoh: Pengantar Ketua RT 02 / RW 01 tanggal ..." />
                                            @error('orderSpecific.supporting_reference')<p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                @elseif($orderServiceCode === 'BUSINESS')
                                    <div class="grid gap-4 sm:grid-cols-2 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Nama Usaha</label>
                                            <x-input wire:model="orderSpecific.business_name" placeholder="Contoh: Warung Sembako Berkah" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Bidang / Jenis Usaha</label>
                                            <x-input wire:model="orderSpecific.business_type" placeholder="Contoh: Perdagangan / Kuliner" />
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Alamat Lokasi Usaha</label>
                                            <x-input wire:model="orderSpecific.business_address" placeholder="Alamat tempat usaha berada" />
                                        </div>
                                    </div>
                                @elseif($orderServiceCode === 'INCOME')
                                    <div class="rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Rata-rata Penghasilan per Bulan</label>
                                        <x-input wire:model="orderSpecific.income_amount" placeholder="Contoh: Rp 2.500.000 / bulan" />
                                    </div>
                                @elseif($orderServiceCode === 'MARRIAGE_INTRO')
                                    <div class="rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Nama Lengkap Calon Pasangan</label>
                                        <x-input wire:model="orderSpecific.prospective_spouse_name" placeholder="Ketik nama lengkap calon suami/istri" />
                                    </div>
                                @elseif($orderServiceCode === 'LOSS')
                                    <div class="rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Dokumen / Barang yang Hilang</label>
                                        <x-input wire:model="orderSpecific.lost_item" placeholder="Contoh: KTP-el / Buku Tabungan / STNK" />
                                    </div>
                                @elseif($orderServiceCode === 'LAND')
                                    <div class="grid gap-4 sm:grid-cols-2 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Lokasi / Dusun Bidang Tanah</label>
                                            <x-input wire:model="orderSpecific.land_location" placeholder="Contoh: Dusun Tabolang RT 01" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Perkiraan Luas Tanah</label>
                                            <x-input wire:model="orderSpecific.land_area" placeholder="Contoh: 500 m²" />
                                        </div>
                                    </div>
                                @elseif(in_array($orderServiceCode, ['POWER_ATT_LAND', 'POWER_ATT_HEIR', 'POWER_ATT_DOCS'], true))
                                    <div class="grid gap-4 sm:grid-cols-2 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4">
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">Nama Penerima Kuasa</label>
                                            <x-input wire:model="orderSpecific.attorney_name" placeholder="Nama lengkap penerima kuasa" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-stone-700 mb-1.5">NIK Penerima Kuasa</label>
                                            <x-input wire:model="orderSpecific.attorney_nik" placeholder="16 digit NIK penerima kuasa" />
                                        </div>
                                        @if($orderServiceCode === 'POWER_ATT_DOCS')
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-stone-700 mb-1.5">Jenis Dokumen yang Diambil</label>
                                                <x-input wire:model="orderSpecific.doc_type" placeholder="Contoh: Ijazah / Kartu Keluarga / Sertifikat" />
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 mb-1.5">Catatan Tambahan (Opsional)</label>
                                    <x-textarea wire:model="orderNotes" rows="2" placeholder="Tambahkan keterangan pendukung jika diperlukan..." />
                                </div>
                            </div>
                        </div>

                        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-stone-50/70 p-5 sm:px-8">
                            <p class="text-xs text-stone-500">Setelah dikirim, progres permohonan dapat dipantau langsung di tab <strong>Status & Riwayat Pengajuan</strong>.</p>
                            <div class="flex items-center gap-2.5">
                                <x-button type="button" variant="secondary" wire:click="closeOrderModal" @click="activeTab = 'catalog'">Batal</x-button>
                                <x-button type="submit">
                                    <x-icon name="check" class="h-4 w-4" /> Kirim Permohonan Surat
                                </x-button>
                            </div>
                        </footer>
                    </form>
                </section>
            </div>
        @else
        {{-- Ringkasan Status Pengajuan Warga --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([['Total',$counts['total'],'file','bg-sky-50 text-sky-600'],['Menunggu',$counts['pending'],'clock','bg-amber-50 text-amber-600'],['Selesai',$counts['approved'],'check','bg-emerald-50 text-emerald-600'],['Ditolak',$counts['rejected'],'close','bg-rose-50 text-rose-600']] as [$label,$value,$icon,$classes])
                <article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone-400">{{ $label }}</p>
                            <p class="mt-2 text-3xl font-bold text-stone-900">{{ $value }}</p>
                        </div>
                        <span class="grid h-11 w-11 place-items-center rounded-2xl {{ $classes }}">
                            <x-icon :name="$icon" />
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Tab Navigasi Terpadu: Riwayat Pengajuan vs Pilih Layanan --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-2xl border border-stone-200/80 bg-white/90 p-1.5 shadow-sm backdrop-blur">
                <button
                    type="button"
                    @click="activeTab = 'status'"
                    class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition"
                    :class="activeTab === 'status' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900 hover:bg-stone-100/70'"
                >
                    <x-icon name="file" class="h-4 w-4" />
                    <span>Status & Riwayat Pengajuan</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                        :class="activeTab === 'status' ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600'"
                    >{{ $counts['total'] }}</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'catalog'"
                    class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition"
                    :class="activeTab === 'catalog' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900 hover:bg-stone-100/70'"
                >
                    <x-icon name="file-plus" class="h-4 w-4" />
                    <span>Pilih Layanan Surat</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs font-semibold"
                        :class="activeTab === 'catalog' ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600'"
                    >{{ count($availableServices) }}</span>
                </button>
            </div>

            {{-- Tombol Aksi Cepat Buat Surat saat di Tab Status --}}
            <div x-show="activeTab === 'status'">
                <button
                    type="button"
                    @click="activeTab = 'catalog'"
                    @disabled(!$resident)
                    class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-700/20 transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <x-icon name="file-plus" class="h-4 w-4" />
                    <span>+ Buat Pengajuan Surat</span>
                </button>
            </div>

            {{-- Tombol Kembali ke Status saat di Tab Katalog --}}
            <div x-show="activeTab === 'catalog'" x-cloak>
                <button
                    type="button"
                    @click="activeTab = 'status'"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border border-stone-200 bg-white/90 px-4 py-2.5 text-sm font-semibold text-stone-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700"
                >
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Lihat Riwayat Pengajuan</span>
                </button>
            </div>
        </div>

        {{-- TAB 1: STATUS & RIWAYAT PENGAJUAN SURAT --}}
        <section x-show="activeTab === 'status'" class="rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6 border-b border-stone-100">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Pelayanan Publik</span>
                    <h2 class="mt-2 text-2xl font-bold text-stone-900">Status Pengajuan Surat</h2>
                    <p class="mt-1 text-sm text-stone-500">Pantau seluruh permohonan surat Anda atau ajukan surat baru melalui tombol pilihan layanan.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-filter.select wire:model.live="statusFilter" label="Status">
                        <option value="">Semua status</option>
                        <option value="PENDING">Menunggu Verifikasi</option>
                        <option value="VERIFIED">Menunggu Tanda Tangan</option>
                        <option value="APPROVED">Selesai</option>
                        <option value="REJECTED">Perlu Perbaikan</option>
                    </x-filter.select>
                </div>
            </div>

            @if(!$resident)
                <div class="m-5 rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700">
                    <p class="font-bold">Akun belum terhubung dengan Data Penduduk</p>
                    <p class="mt-1">Hubungi operator desa sebelum membuat pengajuan layanan.</p>
                </div>
            @endif

            {{-- Daftar Riwayat & Status Pengajuan --}}
            <div class="divide-y divide-stone-100 overflow-hidden rounded-b-[1.7rem]">
                @forelse($submissions as $item)
                    @php
                        $style = ['PENDING'=>'bg-amber-50 text-amber-700','VERIFIED'=>'bg-sky-50 text-sky-700','APPROVED'=>'bg-emerald-50 text-emerald-700','REJECTED'=>'bg-rose-50 text-rose-700'][$item['status']] ?? 'bg-stone-50 text-stone-700';
                    @endphp
                    <article class="flex flex-wrap items-center gap-4 p-5 hover:bg-stone-50/40 transition">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-stone-50 text-stone-500">
                            <x-icon name="file" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-stone-900">{{ $item['type'] }} · {{ $item['subject'] }}</p>
                                <x-workflow-status :status="$item['status']" context="public_service" :label="['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Selesai','REJECTED'=>'Perlu Perbaikan'][$item['status']] ?? null" />
                            </div>
                            <p class="mt-1 text-xs text-stone-400">{{ $item['number'] }} · {{ $item['date']->format('d/m/Y H:i') }}</p>
                            @if($item['note'])
                                <p class="mt-2 text-sm text-rose-600 font-medium">Catatan Petugas: {{ $item['note'] }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if(($item['status'] === 'APPROVED' || $item['status'] === 'SIGNED' || $item['status'] === 'NUMBERED') && !empty($item['print_url']))
                                <a href="{{ $item['print_url'] }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                                    <x-icon name="document" class="h-3.5 w-3.5" /> Unduh Surat Balasan
                                </a>
                            @endif
                            @if(($item['kind'] ?? 'CIVIL') === 'OUTGOING' && !empty($item['uid']))
                                <x-button variant="soft" size="sm" wire:click="openSubmissionDetail('{{ $item['uid'] }}')">Lihat Detail</x-button>
                            @else
                                <x-button variant="soft" size="sm" :href="\App\Support\PortalPages::url($item['page']).(!empty($item['uid']) ? '?detail='.$item['uid'] : '')">Lihat Detail</x-button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="p-12 text-center">
                        <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 shadow-sm">
                            <x-icon name="file-plus" class="h-7 w-7" />
                        </div>
                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada pengajuan surat</p>
                        <p class="mt-1 text-sm text-stone-500">Silakan pilih layanan surat yang Anda butuhkan untuk membuat permohonan baru.</p>
                        <div class="mt-5">
                            <button
                                type="button"
                                @click="activeTab = 'catalog'"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-700/20 transition hover:bg-emerald-700"
                            >
                                <x-icon name="file-plus" class="h-4 w-4" />
                                <span>Pilih Layanan Surat Sekarang</span>
                            </button>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- TAB 2: KATALOG PILIH LAYANAN SURAT (FORMAT TABEL TERPADU) --}}
        <section x-show="activeTab === 'catalog'" x-cloak class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6 border-b border-stone-100">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Katalog Permohonan</span>
                    <h2 class="mt-1 text-2xl font-bold text-stone-900">Pilih Jenis Layanan Surat</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Daftar lengkap 22 layanan persuratan dan pencatatan sipil resmi desa untuk warga.</p>
                </div>

                {{-- Kotak Pencarian Layanan Cepat --}}
                <div class="relative w-full sm:w-72">
                    <input
                        type="text"
                        x-model="searchService"
                        placeholder="Cari surat... (cth: domisili, usaha, sktm)"
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50/70 py-2 pl-9 pr-4 text-xs text-stone-900 transition focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    >
                    <span class="pointer-events-none absolute left-3 top-2.5 text-stone-400">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <button
                        type="button"
                        x-show="searchService"
                        @click="searchService = ''"
                        class="absolute right-3 top-2 text-stone-400 hover:text-stone-600"
                    >
                        <x-icon name="close" class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>

            {{-- Filter Kategori Cepat --}}
            <div class="bg-stone-50/50 p-4 sm:px-6 border-b border-stone-100 flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-stone-400 mr-1">Kategori:</span>
                @foreach(['all' => 'Semua Layanan', 'Surat Keterangan' => 'Surat Keterangan', 'Surat Pengantar' => 'Surat Pengantar', 'Surat Pernyataan' => 'Surat Pernyataan', 'Surat Kuasa' => 'Surat Kuasa', 'Pencatatan Sipil' => 'Pencatatan Sipil'] as $catKey => $catLabel)
                    <button
                        type="button"
                        @click="selectedCategory = '{{ $catKey }}'"
                        class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition"
                        :class="selectedCategory === '{{ $catKey }}' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white border border-stone-200 text-stone-600 hover:bg-stone-100'"
                    >
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            {{-- Tabel Daftar 22 Layanan Surat Warga --}}
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-xs">
                    <thead class="bg-stone-50/80 font-bold uppercase tracking-wider text-stone-500 border-b border-stone-200">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center">No</th>
                            <th class="w-36 px-4 py-3">Kategori</th>
                            <th class="w-64 px-4 py-3">Nama Layanan</th>
                            <th class="px-4 py-3">Deskripsi & Peruntukan</th>
                            <th class="w-36 px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-stone-700">
                        @foreach($availableServices as $service)
                            <tr class="hover:bg-emerald-50/40 transition"
                                x-show="matchesService('{{ addslashes($service['title']) }}', '{{ addslashes($service['desc']) }}', '{{ addslashes($service['category'] ?? '') }}')">
                                <td class="px-4 py-3 text-center font-bold text-stone-400">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $service['tone'] }}">
                                        {{ $service['category'] ?? 'Surat' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-stone-100 text-stone-600 shrink-0">
                                            <x-icon :name="$service['icon']" class="h-4 w-4" />
                                        </span>
                                        <p class="font-bold text-stone-900 text-xs">{{ $service['title'] }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-stone-600 leading-relaxed text-xs">
                                    {{ $service['desc'] }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if(in_array($service['code'], ['BIRTH', 'DEATH', 'MOVEMENT'], true))
                                        <a
                                            href="{{ \App\Support\PortalPages::url($service['page']).'?create=1' }}"
                                            wire:navigate
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm shadow-emerald-700/20 hover:bg-emerald-700 transition"
                                        >
                                            <x-icon name="file-plus" class="h-3.5 w-3.5" />
                                            <span>Pesan Layanan</span>
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="openOrderModal('{{ $service['code'] }}')"
                                            @disabled(!$resident)
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm shadow-emerald-700/20 hover:bg-emerald-700 transition disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <x-icon name="file-plus" class="h-3.5 w-3.5" />
                                            <span>Pesan Layanan</span>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 bg-stone-50/50 p-4 sm:px-6 flex flex-wrap items-center justify-between gap-3 text-xs text-stone-500">
                <p>Surat balasan resmi dari desa akan bernomor register resmi dan dilengkapi QR Tanda Tangan Kepala Desa.</p>
                <p>Status pengerjaan dapat dipantau langsung pada tab <strong>Status Pengajuan Surat</strong>.</p>
            </div>
        </section>
        @endif

        {{-- MODAL DETAIL STATUS PENGAJUAN WARGA (IN-PLACE) --}}
        @if($detailModalOpen && $detailItem)
            <x-modal maxWidth="max-w-2xl">
                <header class="border-b border-stone-100 p-5 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-800 ring-1 ring-emerald-600/20">
                                    {{ $detailItem['category'] }}
                                </span>
                                <x-workflow-status :status="$detailItem['serviceStatus']" context="public_service" :label="['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Selesai','REJECTED'=>'Perlu Perbaikan'][$detailItem['serviceStatus']] ?? null" />
                            </div>
                            <h3 class="mt-1.5 text-lg font-bold text-stone-900 truncate">{{ $detailItem['serviceLabel'] }}</h3>
                            <p class="font-mono text-xs text-stone-500 font-semibold">{{ $detailItem['number'] }} · {{ $detailItem['date'] }}</p>
                        </div>
                        <button type="button" wire:click="closeSubmissionDetail" class="rounded-xl p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 transition cursor-pointer">
                            <x-icon name="close" class="h-5 w-5" />
                        </button>
                    </div>
                </header>

                <div class="max-h-[68vh] overflow-y-auto p-5 sm:px-6 space-y-4">
                    @if(!empty($detailItem['revision_note']))
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                            <strong>Catatan Petugas Desa:</strong> {{ $detailItem['revision_note'] }}
                        </div>
                    @endif

                    <div class="rounded-2xl border border-stone-200/80 bg-white p-4 space-y-3">
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider border-b border-stone-100 pb-2">Data Pemohon</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <span class="text-stone-400 block font-medium">Nama Lengkap</span>
                                <span class="font-bold text-stone-900">{{ $detailItem['resident_name'] }}</span>
                            </div>
                            <div>
                                <span class="text-stone-400 block font-medium">NIK</span>
                                <span class="font-mono font-bold text-stone-800">{{ \App\Support\SensitiveData::maskIdentifier($detailItem['resident_nik']) }}</span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-stone-400 block font-medium">Alamat</span>
                                <span class="font-semibold text-stone-700">{{ $detailItem['resident_address'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-stone-200/80 bg-white p-4 space-y-2 text-xs">
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider border-b border-stone-100 pb-2">Keperluan & Keterangan</h4>
                        <p class="font-semibold text-stone-900">{{ $detailItem['purpose'] }}</p>
                        @if(!empty($detailItem['notes']) && $detailItem['notes'] !== '-')
                            <p class="whitespace-pre-line text-stone-600 leading-relaxed bg-stone-50 rounded-xl p-3 border border-stone-100">{{ $detailItem['notes'] }}</p>
                        @endif
                    </div>

                    <div class="rounded-2xl border border-stone-200/80 bg-stone-50/70 p-4 text-xs flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-stone-400 block">Pejabat Penandatangan</span>
                            <span class="font-bold text-stone-800">{{ $detailItem['signer_name'] }} · Desa {{ $detailItem['village_name'] }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-stone-400 block">Status Pengesahan TTE</span>
                            <span class="font-semibold {{ $detailItem['signed_at'] ? 'text-emerald-700' : 'text-stone-500' }}">{{ $detailItem['signed_at'] ?? 'Sedang diproses petugas desa' }}</span>
                        </div>
                    </div>
                </div>

                <footer class="border-t border-stone-100 bg-stone-50/70 p-4 sm:px-6 flex flex-wrap items-center justify-between gap-3">
                    <x-button type="button" variant="secondary" wire:click="closeSubmissionDetail">Tutup</x-button>
                    @if($detailItem['is_completed'])
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ $detailItem['verify_url'] }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50 transition">
                                <x-icon name="external-link" class="h-4 w-4 text-stone-400" /> Cek Keabsahan QR
                            </a>
                            <a href="{{ $detailItem['print_url'] }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                                <x-icon name="document" class="h-4 w-4" /> Unduh / Cetak Surat Resmi (PDF)
                            </a>
                        </div>
                    @endif
                </footer>
            </x-modal>
        @endif
    @elseif($section === 'profile')
        @include('livewire.partials.resident-profile-template', [
            'resident' => $resident,
            'mode' => 'citizen',
            'account' => $account,
            'familyMembers' => $familyMembers,
            'profileCompletion' => $profileCompletion,
            'missingProfileFields' => $missingProfileFields,
            'accountUsername' => $accountUsername,
            'currentPassword' => $currentPassword,
            'newPassword' => $newPassword,
            'newPasswordConfirmation' => $newPasswordConfirmation,
            'accountNotice' => $accountNotice,
            'accountError' => $accountError,
            'showPasswordForm' => $showPasswordForm,
        ])
    @else
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6"><h2 class="text-2xl font-bold text-stone-900">Bantuan Layanan</h2><p class="mt-1 text-sm text-stone-500">Panduan singkat penggunaan portal masyarakat.</p><div class="mt-6 space-y-3">@foreach([['Bagaimana membuat pengajuan?','Buka menu Pelayanan Publik, pilih jenis layanan, lengkapi data, lalu tekan Ajukan Surat.'],['Bagaimana mengetahui hasilnya?','Status Menunggu, Selesai, atau Ditolak dapat dipantau melalui menu Status Pengajuan.'],['Pengajuan saya ditolak, apa yang dilakukan?','Buka jenis layanan terkait, baca alasan penolakan, lalu tekan Perbaiki untuk mengajukan kembali.'],['Mengapa data keluarga tidak dapat dipilih?','Akun hanya dapat mengakses anggota keluarga pada nomor KK yang terhubung. Hubungi operator jika data tidak sesuai.']] as [$question,$answer])<details class="group rounded-2xl border border-stone-100 p-4"><summary class="cursor-pointer list-none font-bold text-stone-800">{{ $question }}</summary><p class="mt-2 text-sm leading-6 text-stone-500">{{ $answer }}</p></details>@endforeach</div></section>
    @endif
</div>
