<div class="space-y-6" x-data="{
    activeProgramTab: @entangle('programSubTab')
}">
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak dapat diproses" />

    {{-- Filter Cakupan Wilayah untuk Role di Luar Desa --}}
    @if(auth()->user()->scope_type !== 'village')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Cakupan Wilayah</p>
            <div class="mt-3 max-w-xl">
                <x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />
            </div>
        </section>
    @endif

    @if(!$villageId)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 px-5 py-16 text-center shadow-lg shadow-emerald-950/5">
            <x-icon name="map" class="mx-auto h-10 w-10 text-emerald-500" />
            <h2 class="mt-4 text-lg font-bold text-stone-800">Pilih desa terlebih dahulu</h2>
            <p class="mt-1 text-sm text-stone-500">Program dan calon penerima dibatasi sesuai cakupan wilayah desa.</p>
        </section>
    @else
        {{-- ============================================================== --}}
        {{-- KONDISI 1: JIKA MEMBUKA 1 PROGRAM TERTENTU (TAMPILAN TERPADU) --}}
        {{-- ============================================================== --}}
        @if($selectedProgram)
            <div class="space-y-6">
                {{-- Header Program & Navigasi Kembali --}}
                <section class="overflow-hidden rounded-[1.7rem] border border-emerald-100 bg-white p-6 shadow-lg shadow-emerald-950/5">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-100 pb-5">
                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="clearSelectedProgram" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-bold text-stone-700 transition hover:bg-stone-100 hover:text-stone-900 cursor-pointer">
                                <x-icon name="arrow-right" class="h-3.5 w-3.5 rotate-180" />
                                Kembali ke Daftar Program
                            </button>
                            <span class="text-xs text-stone-300">|</span>
                            <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-800 ring-1 ring-inset ring-emerald-600/20">
                                {{ $catalog['categories'][$selectedProgram->category] ?? $selectedProgram->category }}
                            </span>
                        </div>

                        {{-- Aksi Status Program --}}
                        <div class="flex flex-wrap items-center gap-2">
                            @if(auth()->user()->hasPermission('bansos.manage'))
                                <x-button size="sm" variant="soft" wire:click="openEdit('{{ $selectedProgram->uid }}')">
                                    <x-icon name="pencil" class="h-3.5 w-3.5" /> Edit Program
                                </x-button>

                                @if($selectedProgram->status === 'DRAFT')
                                    <x-button size="sm" wire:click="transitionProgram('{{ $selectedProgram->uid }}', 'OPEN')">
                                        <x-icon name="check" class="h-3.5 w-3.5" /> Buka Pendaftaran
                                    </x-button>
                                @elseif($selectedProgram->status === 'OPEN')
                                    <x-button size="sm" variant="warning" wire:click="confirmCloseProgram('{{ $selectedProgram->uid }}')">
                                        <x-icon name="lock" class="h-3.5 w-3.5" /> Tutup Pendaftaran
                                    </x-button>
                                @elseif($selectedProgram->status === 'CLOSED')
                                    <x-button size="sm" variant="secondary" wire:click="transitionProgram('{{ $selectedProgram->uid }}', 'OPEN')">
                                        <x-icon name="refresh" class="h-3.5 w-3.5" /> Buka Kembali Program
                                    </x-button>
                                    <x-button size="sm" wire:click="transitionProgram('{{ $selectedProgram->uid }}', 'COMPLETED')">
                                        <x-icon name="check" class="h-3.5 w-3.5" /> Selesaikan Program
                                    </x-button>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Judul & Metadata Program --}}
                    <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <h2 class="text-2xl font-bold text-stone-900">{{ $selectedProgram->name }}</h2>
                                <x-badge :tone="in_array($selectedProgram->status, ['OPEN','APPROVED','DISTRIBUTED']) ? 'emerald' : ($selectedProgram->status === 'CLOSED' ? 'amber' : 'stone')">
                                    {{ $catalog['programStatuses'][$selectedProgram->status] ?? $selectedProgram->status }}
                                </x-badge>
                            </div>
                            <p class="mt-1 text-xs text-stone-500 font-mono">
                                Kode: {{ $selectedProgram->code }} · Sumber: {{ $selectedProgram->source_name ?: $selectedProgram->source_level }} · Periode {{ $selectedProgram->period_label }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <div class="rounded-xl bg-stone-50 px-3.5 py-2 border border-stone-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Nilai Manfaat</p>
                                <p class="text-sm font-bold text-emerald-800">
                                    {{ $selectedProgram->default_benefit_value ? 'Rp '.number_format($selectedProgram->default_benefit_value, 0, ',', '.') : '-' }}
                                    <span class="text-xs font-normal text-stone-500">/ {{ $selectedProgram->distribution_unit }}</span>
                                </p>
                            </div>
                            <div class="rounded-xl bg-stone-50 px-3.5 py-2 border border-stone-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Batas Kuota</p>
                                <p class="text-sm font-bold text-stone-800">
                                    {{ $selectedProgram->recipient_quota ? number_format($selectedProgram->recipient_quota, 0, ',', '.').' KPM' : 'Tidak Dibatasi' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- KPI Cards Ringkasan Alur Penerima --}}
                    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <div class="rounded-2xl border border-stone-200/70 bg-stone-50/70 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-stone-500">Total Terdaftar</p>
                            <p class="mt-1 text-xl font-bold text-stone-800 tabular-nums">{{ $selectedProgramStats['total'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-amber-800">1. Draf Usulan</p>
                            <p class="mt-1 text-xl font-bold text-amber-900 tabular-nums">{{ $selectedProgramStats['draft'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-sky-200/80 bg-sky-50/50 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-sky-800">2. Menunggu Verif</p>
                            <p class="mt-1 text-xl font-bold text-sky-900 tabular-nums">{{ $selectedProgramStats['submitted'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-indigo-200/80 bg-indigo-50/50 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-indigo-800">3. Siap ACC / SK</p>
                            <p class="mt-1 text-xl font-bold text-indigo-900 tabular-nums">{{ $selectedProgramStats['verified'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-emerald-800">4. Disetujui (ACC)</p>
                            <p class="mt-1 text-xl font-bold text-emerald-900 tabular-nums">{{ $selectedProgramStats['approved'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-teal-200/80 bg-teal-50/50 p-3.5 text-center">
                            <p class="text-[10px] font-bold uppercase text-teal-800">5. Disalurkan</p>
                            <p class="mt-1 text-xl font-bold text-teal-900 tabular-nums">{{ $selectedProgramStats['distributed'] ?? 0 }}</p>
                        </div>
                    </div>
                </section>

                {{-- Sub-Tabs Khusus Program (Alpine.js Client-Side Instant Switching) --}}
                <div class="flex flex-wrap gap-2 border-b border-stone-200/80 pb-2">
                    <button type="button" @click="activeProgramTab = 'recipients'; $wire.switchProgramSubTab('recipients')"
                        :class="activeProgramTab === 'recipients' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200'"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold transition">
                        <x-icon name="users" class="h-4 w-4" />
                        Calon & Penerima (Alur ACC)
                        <span class="rounded-full px-1.5 py-0.2 text-[10px]" :class="activeProgramTab === 'recipients' ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-600'">
                            {{ $selectedProgramStats['total'] ?? 0 }}
                        </span>
                    </button>
                    <button type="button" @click="activeProgramTab = 'screening'; $wire.switchProgramSubTab('screening')"
                        :class="activeProgramTab === 'screening' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200'"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold transition">
                        <x-icon name="spark" class="h-4 w-4" />
                        Jaring Calon Otomatis (Screening)
                    </button>
                    <button type="button" @click="activeProgramTab = 'info'; $wire.switchProgramSubTab('info')"
                        :class="activeProgramTab === 'info' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200'"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold transition">
                        <x-icon name="folder" class="h-4 w-4" />
                        Syarat & Ketentuan Program
                    </button>
                </div>

                {{-- TAB 1: CALON & PENERIMA SERTA ALUR ACC TERPADU --}}
                <div x-show="activeProgramTab === 'recipients'" x-cloak class="space-y-6">
                    {{-- Banner Penjelasan Alur ACC --}}
                    <div class="rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-50/80 via-teal-50/40 to-white p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-600 text-white shadow-sm">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                            </span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-950">Tahapan Alur Persetujuan (ACC) Penerima</h4>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 text-xs">
                            <div class="p-2.5 rounded-xl border {{ ($programStatusFilter === 'DRAFT') ? 'border-emerald-300 bg-white ring-2 ring-emerald-400' : 'border-stone-200 bg-white/70' }}">
                                <p class="font-bold text-stone-900">1. Draf Usulan</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">Kandidat terjaring/diinput. Klik <strong>Ajukan Verifikasi</strong> untuk meneruskan.</p>
                            </div>
                            <div class="p-2.5 rounded-xl border {{ ($programStatusFilter === 'SUBMITTED') ? 'border-emerald-300 bg-white ring-2 ring-emerald-400' : 'border-stone-200 bg-white/70' }}">
                                <p class="font-bold text-stone-900">2. Diajukan</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">Pemeriksaan berkas & kelayakan oleh verifikator (Sekretaris Desa / Kasi Kesejahteraan).</p>
                            </div>
                            <div class="p-2.5 rounded-xl border {{ ($programStatusFilter === 'VERIFIED') ? 'border-emerald-300 bg-white ring-2 ring-emerald-400' : 'border-stone-200 bg-white/70' }}">
                                <p class="font-bold text-stone-900">3. Terverifikasi</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">Berkas valid, siap di-ACC / diputuskan lewat SK Kades / Musdes.</p>
                            </div>
                            <div class="p-2.5 rounded-xl border {{ ($programStatusFilter === 'APPROVED') ? 'border-emerald-300 bg-white ring-2 ring-emerald-400' : 'border-stone-200 bg-white/70' }}">
                                <p class="font-bold text-stone-900">4. Disetujui (ACC)</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">Resmi tercatat sebagai penerima bantuan dan siap salur.</p>
                            </div>
                            <div class="p-2.5 rounded-xl border {{ ($programStatusFilter === 'DISTRIBUTED') ? 'border-emerald-300 bg-white ring-2 ring-emerald-400' : 'border-stone-200 bg-white/70' }}">
                                <p class="font-bold text-stone-900">5. Penyaluran</p>
                                <p class="text-[11px] text-stone-500 mt-0.5">Bantuan diserahkan ke warga dan bukti serah dicatat.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Peringatan Jika Jadwal Pendaftaran Tidak Aktif / Program Ditutup --}}
                    @php
                        $todayDate = today()->toDateString();
                        $isProgramClosed = $selectedProgram->status !== 'OPEN';
                        $isRegistrationOutOfWindow = $todayDate < $selectedProgram->application_opens_at->toDateString() || $todayDate > $selectedProgram->application_closes_at->toDateString();
                    @endphp
                    @if($isProgramClosed || $isRegistrationOutOfWindow)
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/90 p-4 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <x-icon name="alert-triangle" class="h-4 w-4 text-amber-600 shrink-0 mt-0.5" />
                                <div>
                                    @if($isProgramClosed)
                                        <p class="font-bold">Program sedang berstatus {{ $catalog['programStatuses'][$selectedProgram->status] ?? $selectedProgram->status }}</p>
                                        <p class="mt-0.5 text-amber-800">Calon penerima berstatus Draf baru dapat diajukan ke verifikasi setelah program dibuka kembali. Calon yang sudah diajukan tetap dapat diverifikasi oleh Sekretaris Desa / Kasi Kesejahteraan.</p>
                                    @else
                                        <p class="font-bold">Masa pendaftaran program ({{ $selectedProgram->application_opens_at->format('d/m/Y') }} s/d {{ $selectedProgram->application_closes_at->format('d/m/Y') }}) telah berakhir</p>
                                        <p class="mt-0.5 text-amber-800">Perpanjang tanggal tutup pendaftaran melalui tombol <strong>Edit Program</strong> di atas agar calon penerima berstatus Draf dapat diajukan ke verifikasi.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Tabel Calon & Penerima Program --}}
                    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white shadow-lg shadow-emerald-950/5">
                        <div class="flex flex-wrap items-center justify-between gap-4 p-6">
                            <div>
                                <h3 class="text-xl font-bold text-stone-900">Daftar Calon & Penerima Program</h3>
                                <p class="text-xs text-stone-500">Kelola dan proses persetujuan penerima bantuan untuk {{ $selectedProgram->name }}.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if(auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage'))
                                    <x-button variant="secondary" wire:click="openCandidateScreening('{{ $selectedProgram->uid }}')">
                                        <x-icon name="spark" class="h-4 w-4" /> Jaring Calon Otomatis
                                    </x-button>
                                    <x-button wire:click="openCreateApplicationForProgram">
                                        <x-icon name="plus" class="h-4 w-4" /> Tambah Calon Manual
                                    </x-button>
                                @endif
                                @if(($selectedProgramStats['draft'] ?? 0) > 0 && auth()->user()->hasPermission('bansos.submit'))
                                    <x-button variant="primary" wire:click="confirmSubmitAllDrafts" class="bg-emerald-700 hover:bg-emerald-800">
                                        <x-icon name="arrow-right" class="h-4 w-4" /> Ajukan Semua Draf ke Verifikasi ({{ $selectedProgramStats['draft'] }})
                                    </x-button>
                                @endif
                            </div>
                        </div>

                        {{-- Filter Status & Pencarian --}}
                        <x-filter.bar>
                            <x-filter.search wire:model.live.debounce.500ms="search" placeholder="Cari nama, NIK, atau nomor KK penerima..." loading-target="search" wrapper-class="min-w-[16rem] flex-1" />
                            <x-select wire:model.live="programStatusFilter" class="max-w-64">
                                <option value="">Semua Tahap Status</option>
                                <option value="DRAFT">1. Draf Usulan ({{ $selectedProgramStats['draft'] ?? 0 }})</option>
                                <option value="SUBMITTED">2. Menunggu Verifikasi ({{ $selectedProgramStats['submitted'] ?? 0 }})</option>
                                <option value="VERIFIED">3. Siap ACC / Penetapan ({{ $selectedProgramStats['verified'] ?? 0 }})</option>
                                <option value="APPROVED">4. Disetujui (Siap Salur) ({{ $selectedProgramStats['approved'] ?? 0 }})</option>
                                <option value="DISTRIBUTED">5. Disalurkan ({{ $selectedProgramStats['distributed'] ?? 0 }})</option>
                                <option value="REJECTED">Ditolak ({{ $selectedProgramStats['rejected'] ?? 0 }})</option>
                            </x-select>
                        </x-filter.bar>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                                    <tr>
                                        <th class="px-5 py-3.5">Calon / Penerima</th>
                                        <th class="px-5 py-3.5">KK & Wilayah</th>
                                        <th class="px-5 py-3.5">Nilai Bantuan</th>
                                        <th class="px-5 py-3.5">Tahap & Status</th>
                                        <th class="px-5 py-3.5 text-right">Aksi Alur ACC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($table['rows'] as $row)
                                        <tr class="border-t border-stone-100 odd:bg-white even:bg-stone-50/35 hover:bg-emerald-50/40">
                                            <td class="px-5 py-3.5">
                                                <p class="font-bold text-stone-900">{{ $row->recipient_type === 'INDIVIDUAL' ? $row->resident?->full_name : ($row->familyCard->head?->full_name ?? 'Keluarga tanpa kepala') }}</p>
                                                <p class="text-xs text-stone-400 font-mono">
                                                    {{ $row->recipient_type === 'INDIVIDUAL' ? 'NIK: '.($row->resident?->nik ?? '-') : 'Sasaran Keluarga' }}
                                                </p>
                                            </td>
                                            <td class="px-5 py-3.5 text-stone-600">
                                                <p class="font-semibold text-stone-800">KK {{ $row->familyCard->number }}</p>
                                                <p class="text-xs text-stone-400">{{ $row->familyCard->hamlet?->name ?? 'Dusun -' }}</p>
                                            </td>
                                            <td class="px-5 py-3.5 text-stone-600">
                                                <p class="font-bold text-stone-800">
                                                    {{ $row->approved_value ? 'Rp '.number_format($row->approved_value, 0, ',', '.') : 'Rp '.number_format($row->requested_value, 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-stone-400">
                                                    {{ $row->approved_value ? 'Disetujui' : 'Diajukan' }}
                                                    @if($row->distributed_value > 0)
                                                        · Salur: Rp {{ number_format($row->distributed_value, 0, ',', '.') }}
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <x-badge :tone="in_array($row->status, ['APPROVED','DISTRIBUTED']) ? 'emerald' : ($row->status === 'REJECTED' ? 'rose' : ($row->status === 'DRAFT' ? 'amber' : 'sky'))">
                                                    {{ $catalog['applicationStatuses'][$row->status] ?? $row->status }}
                                                </x-badge>
                                                <p class="mt-0.5 text-[11px] text-stone-500">
                                                    @if(in_array($row->status, ['DRAFT', 'REVISION_REQUIRED']))
                                                        Belum diajukan
                                                    @elseif($row->status === 'SUBMITTED')
                                                        Menunggu verifikasi
                                                    @elseif($row->status === 'VERIFIED')
                                                        Menunggu penetapan/ACC
                                                    @elseif($row->status === 'APPROVED')
                                                        Siap disalurkan
                                                    @elseif($row->status === 'DISTRIBUTED')
                                                        Selesai disalurkan
                                                    @elseif($row->status === 'REJECTED')
                                                        Ditolak
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="px-5 py-3.5 text-right">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    {{-- Tombol Aksi Sesuai Alur ACC --}}
                                                    @if(in_array($row->status, ['DRAFT', 'REVISION_REQUIRED']) && auth()->user()->hasPermission('bansos.submit'))
                                                        <x-button size="sm" variant="primary" wire:click="confirmSubmitApplication('{{ $row->uid }}')" class="bg-emerald-600 hover:bg-emerald-700">
                                                            Ajukan Verifikasi →
                                                        </x-button>
                                                        <x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>
                                                        <x-button size="sm" variant="danger" wire:click="confirmRemoveCandidate('{{ $row->uid }}')">Hapus</x-button>
                                                    @elseif($row->status === 'SUBMITTED')
                                                        @if(auth()->user()->hasPermission('bansos.verify') && $row->submitted_by !== auth()->id())
                                                            <x-button size="sm" variant="primary" wire:click="reviewDirectly('{{ $row->uid }}', 'VERIFY')">
                                                                Verifikasi
                                                            </x-button>
                                                            <x-button size="sm" variant="warning" wire:click="reviewDirectly('{{ $row->uid }}', 'REVISION')">
                                                                Perbaikan
                                                            </x-button>
                                                        @else
                                                            <span class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 border border-sky-200/80">
                                                                Menunggu Sekdes / Kasi Kesra
                                                            </span>
                                                        @endif
                                                        @if(auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage'))
                                                            <x-button size="sm" variant="warning" wire:click="confirmCancelSubmission('{{ $row->uid }}')">
                                                                Batal Ajukan
                                                            </x-button>
                                                            <x-button size="sm" variant="danger" wire:click="confirmRemoveCandidate('{{ $row->uid }}')">
                                                                Hapus
                                                            </x-button>
                                                        @endif
                                                    @elseif($row->status === 'VERIFIED' && auth()->user()->hasPermission('bansos.approve') && $row->verified_by !== auth()->id() && $row->submitted_by !== auth()->id())
                                                        <x-button size="sm" variant="primary" wire:click="reviewDirectly('{{ $row->uid }}', 'APPROVE')" class="bg-indigo-600 hover:bg-indigo-700">
                                                            ACC / Setujui
                                                        </x-button>
                                                        <x-button size="sm" variant="danger" wire:click="reviewDirectly('{{ $row->uid }}', 'REJECT')">
                                                            Tolak
                                                        </x-button>
                                                    @elseif($row->status === 'VERIFIED')
                                                        <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-800 border border-indigo-200/80">
                                                            Menunggu ACC Kades
                                                        </span>
                                                    @elseif(in_array($row->status, ['APPROVED', 'PARTIALLY_DISTRIBUTED']) && auth()->user()->hasPermission('bansos.distribute'))
                                                        <x-button size="sm" variant="primary" wire:click="distributeDirectly('{{ $row->uid }}')" class="bg-teal-600 hover:bg-teal-700">
                                                            Catat Penyaluran
                                                        </x-button>
                                                    @endif

                                                    <x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">
                                                        Detail
                                                    </x-button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="border-t border-stone-100">
                                            <td colspan="5" class="px-5 py-16 text-center">
                                                <div class="mx-auto max-w-sm">
                                                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500">
                                                        <x-icon name="users" class="h-7 w-7" />
                                                    </span>
                                                    <p class="mt-4 font-bold text-stone-800">Belum ada calon penerima</p>
                                                    <p class="mt-1 text-sm text-stone-500">Gunakan tombol Jaring Calon Otomatis untuk menyaring keluarga yang memenuhi syarat program ini.</p>
                                                    <div class="mt-4 flex justify-center gap-2">
                                                        <x-button variant="secondary" wire:click="openCandidateScreening('{{ $selectedProgram->uid }}')">
                                                            <x-icon name="spark" class="h-4 w-4" /> Jaring Calon Otomatis
                                                        </x-button>
                                                        <x-button wire:click="openCreateApplicationForProgram">
                                                            Tambah Calon Manual
                                                        </x-button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Footer Paginasi --}}
                        <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4">
                            <p class="text-sm font-medium text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p>
                            <div class="flex gap-2">
                                <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button>
                                <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page']>=$table['lastPage']">Berikutnya</x-button>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- TAB 2: JARING CALON OTOMATIS (TERINTEGRASI DI PROGRAM) --}}
                <div x-show="activeProgramTab === 'screening'" x-cloak class="space-y-6">
                    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white p-6 shadow-lg shadow-emerald-950/5">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-100 pb-5">
                            <div>
                                <h3 class="text-xl font-bold text-stone-900">Penjaringan Otomatis Calon Penerima</h3>
                                <p class="text-xs text-stone-500">Sistem memfilter otomatis seluruh penduduk/keluarga di desa berdasarkan kriteria yang ditetapkan pada program ini.</p>
                            </div>
                            @if(count($selectedCandidateKeys) > 0)
                                <x-button wire:click="enrollSelectedCandidates" class="bg-emerald-600 hover:bg-emerald-700">
                                    Daftarkan {{ count($selectedCandidateKeys) }} Calon Terpilih ke Draf
                                </x-button>
                            @endif
                        </div>

                        {{-- Filter Kriteria Aktif --}}
                        <div class="mt-5 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase text-emerald-800">Kriteria Seleksi Program Ini:</p>
                                    @php($programCriteria = \App\Support\SocialAssistanceCatalog::formatProgramCriteria($selectedProgram))
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @if(empty($programCriteria))
                                            <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-stone-600 border border-stone-200">Terbuka untuk semua warga aktif</span>
                                        @else
                                            @foreach($programCriteria as $criterion)
                                                <span class="inline-flex items-center rounded-md bg-white px-2.5 py-1 text-xs font-bold text-emerald-800 border border-emerald-200 shadow-sm">{{ $criterion }}</span>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                                <div class="text-xs text-stone-500">
                                    Kandidat terjaring: <strong>{{ $screenedCandidates->count() }}</strong> calon
                                </div>
                            </div>
                        </div>

                        {{-- Filter Pencarian Kandidat --}}
                        <div class="mt-4 grid gap-3 sm:grid-cols-4 items-center">
                            <div class="sm:col-span-2">
                                <x-input wire:model.live.debounce.500ms="screeningFilters.search" placeholder="Cari nama, NIK, atau nomor KK calon..." class="text-sm" />
                            </div>
                            <div>
                                <x-select wire:model.live="screeningFilters.hamlet_id">
                                    <option value="">Semua Dusun</option>
                                    @foreach($hamlets as $h)
                                        <option value="{{ $h->id }}">{{ $h->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <div>
                                <x-select wire:model.live="screeningFilters.sort_by">
                                    <option value="income_asc">Penghasilan Terendah (Prioritas)</option>
                                    <option value="income_desc">Penghasilan Tertinggi</option>
                                    <option value="decile_asc">Desil Terendah (Desil 1)</option>
                                    <option value="age_desc">Usia Tertua (Prioritas Lansia)</option>
                                    <option value="name_asc">Nama (A - Z)</option>
                                </x-select>
                            </div>
                        </div>

                        {{-- Tabel Hasil Skrining --}}
                        <div class="mt-4 overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="min-w-full text-left text-xs">
                                <thead class="bg-stone-50 uppercase tracking-wider text-stone-500 font-bold border-b border-stone-200">
                                    <tr>
                                        <th class="w-10 px-4 py-3 text-center">
                                            <input type="checkbox" wire:click="toggleSelectAllCandidates" @checked(count($selectedCandidateKeys) > 0 && count($selectedCandidateKeys) === $screenedCandidates->count()) class="rounded border-stone-300 text-emerald-600 cursor-pointer">
                                        </th>
                                        <th class="px-4 py-3">Nama & NIK</th>
                                        <th class="px-4 py-3">No. KK & Dusun</th>
                                        <th class="px-4 py-3">Usia & Kelamin</th>
                                        <th class="px-4 py-3">Kesejahteraan & Penghasilan</th>
                                        <th class="px-4 py-3">Kriteria Terpenuhi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @forelse($screenedCandidates as $candidate)
                                        @php($isSelected = in_array($candidate['key'], $selectedCandidateKeys, true))
                                        <tr wire:key="cand-{{ $candidate['key'] }}" class="cursor-pointer transition-colors {{ $isSelected ? 'bg-emerald-50/70 font-medium' : 'hover:bg-stone-50' }}" wire:click="toggleCandidateSelection('{{ $candidate['key'] }}')">
                                            <td class="px-4 py-3 text-center" onclick="event.stopPropagation()">
                                                <input type="checkbox" wire:click="toggleCandidateSelection('{{ $candidate['key'] }}')" @checked($isSelected) class="rounded border-stone-300 text-emerald-600 cursor-pointer">
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-stone-900 text-sm">{{ $candidate['name'] }}</p>
                                                <p class="text-[11px] text-stone-500 font-mono">NIK: {{ $candidate['nik'] ?? '-' }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-stone-800">KK {{ $candidate['family_card_number'] }}</p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['hamlet'] }} · {{ $candidate['relationship_label'] }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-stone-800">{{ $candidate['age'] !== null ? $candidate['age'].' thn' : 'Umur -' }}</p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['gender'] }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-stone-800">
                                                    @if($candidate['income'] > 0)
                                                        Rp {{ number_format($candidate['income'], 0, ',', '.') }}/bln
                                                    @else
                                                        <span class="text-stone-400">Rp 0 (Belum berpenghasilan)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['decile'] ? 'Desil '.$candidate['decile'] : 'Desil -' }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach($candidate['badges'] as $b)
                                                        <span class="inline-flex items-center rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-700">{{ $b }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-5 py-12 text-center text-stone-500">
                                                Tidak ditemukan kandidat yang memenuhi kriteria seleksi pada filter saat ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4">
                            <p class="text-xs text-stone-500">
                                Kandidat terpilih akan didaftarkan sebagai usulan berstatus <strong>Draf</strong>. Setelah didaftarkan, buka tab <strong>Calon & Penerima</strong> lalu klik <strong>Ajukan Verifikasi</strong> untuk memulai verifikasi.
                            </p>
                            @if(count($selectedCandidateKeys) > 0)
                                <x-button wire:click="enrollSelectedCandidates" class="bg-emerald-600 hover:bg-emerald-700">
                                    Daftarkan {{ count($selectedCandidateKeys) }} Calon Terpilih ke Draf
                                </x-button>
                            @endif
                        </div>
                    </section>
                </div>

                {{-- TAB 3: SYARAT & KETENTUAN PROGRAM --}}
                <div x-show="activeProgramTab === 'info'" x-cloak class="space-y-6">
                    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white p-6 shadow-lg shadow-emerald-950/5">
                        <h3 class="text-xl font-bold text-stone-900 mb-4">Informasi Lengkap Program</h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl bg-stone-50 p-4 border border-stone-100">
                                <p class="text-xs font-bold uppercase text-stone-400">Nama & Kode</p>
                                <p class="text-base font-bold text-stone-900 mt-1">{{ $selectedProgram->name }}</p>
                                <p class="text-xs font-mono text-stone-500">{{ $selectedProgram->code }}</p>
                            </div>
                            <div class="rounded-2xl bg-stone-50 p-4 border border-stone-100">
                                <p class="text-xs font-bold uppercase text-stone-400">Kategori & Sumber</p>
                                <p class="text-base font-bold text-stone-900 mt-1">{{ $catalog['categories'][$selectedProgram->category] ?? $selectedProgram->category }}</p>
                                <p class="text-xs text-stone-500">{{ $selectedProgram->source_name ?: $selectedProgram->source_level }}</p>
                            </div>
                            <div class="rounded-2xl bg-stone-50 p-4 border border-stone-100">
                                <p class="text-xs font-bold uppercase text-stone-400">Jadwal Periode & Pendaftaran</p>
                                <p class="text-sm font-semibold text-stone-800 mt-1">
                                    Periode: {{ $selectedProgram->starts_at->format('d/m/Y') }} s/d {{ $selectedProgram->ends_at->format('d/m/Y') }}
                                </p>
                                <p class="text-xs text-stone-500">
                                    Pendaftaran: {{ $selectedProgram->application_opens_at->format('d/m/Y') }} s/d {{ $selectedProgram->application_closes_at->format('d/m/Y') }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-stone-50 p-4 border border-stone-100">
                                <p class="text-xs font-bold uppercase text-stone-400">Penetapan Musdes</p>
                                <p class="text-sm font-semibold text-stone-800 mt-1">
                                    {{ $selectedProgram->requires_musdes ? 'Wajib melalui Musyawarah Desa (Musdes)' : 'Penetapan melalui Keputusan Kepala Desa' }}
                                </p>
                            </div>
                            <div class="sm:col-span-2 rounded-2xl bg-stone-50 p-4 border border-stone-100">
                                <p class="text-xs font-bold uppercase text-stone-400">Catatan Kelayakan</p>
                                <p class="text-sm text-stone-700 mt-1 leading-relaxed">
                                    {{ $selectedProgram->eligibility_notes ?: 'Tidak ada catatan kelayakan tambahan.' }}
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

        {{-- ============================================================== --}}
        {{-- KONDISI 2: TAMPILAN UTAMA (DAFTAR SEMUA PROGRAM & PENERIMA)   --}}
        {{-- ============================================================== --}}
        @else
            {{-- Sub-Tab Navigasi Utama --}}
            <div class="flex flex-wrap gap-2 border-b border-stone-200/80 pb-2">
                <button type="button" wire:click="switchSection('bansos_programs')"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs transition {{ $section === 'bansos_programs' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200 font-semibold' }}">
                    <x-icon name="folder" class="h-4 w-4" />
                    Program Bantuan Sosial
                </button>
                <button type="button" wire:click="switchSection('bansos_recipients')"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs transition {{ $section === 'bansos_recipients' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200 font-semibold' }}">
                    <x-icon name="users" class="h-4 w-4" />
                    Semua Calon & Penerima
                </button>
                @if(auth()->user()->hasPermission('bansos.export'))
                    <button type="button" wire:click="switchSection('bansos_reports')"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs transition {{ $section === 'bansos_reports' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 font-bold' : 'bg-white text-stone-600 hover:bg-stone-50 hover:text-stone-900 border border-stone-200 font-semibold' }}">
                        <x-icon name="file" class="h-4 w-4" />
                        Laporan & Rekapitulasi
                    </button>
                @endif
            </div>

            @if($section === 'bansos_reports')
                <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white shadow-lg shadow-emerald-950/5 p-6">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Laporan Bantuan Sosial</p>
                    <h2 class="mt-2 text-2xl font-bold text-stone-900">Rekap program, penerima, dan realisasi</h2>
                    <p class="mt-1 text-sm text-stone-500">Laporan mengikuti cakupan desa serta menyertakan status dan nilai penyaluran aktif.</p>
                    <div class="mt-6 flex flex-wrap gap-3 border-t border-stone-100 pt-5">
                        <x-button href="{{ route('social-assistance.reports.print', ['village_id' => $villageId]) }}" target="_blank">
                            <x-icon name="printer" class="h-4 w-4" /> Cetak Laporan PDF
                        </x-button>
                        <x-button variant="secondary" href="{{ route('social-assistance.reports.csv', ['village_id' => $villageId]) }}">
                            <x-icon name="download" class="h-4 w-4" /> Unduh Data CSV
                        </x-button>
                    </div>
                </section>
            @else
                @php($isProgram = $section === 'bansos_programs')
                <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white shadow-lg shadow-emerald-950/5">
                    <div class="flex flex-wrap items-center justify-between gap-4 p-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Bantuan Sosial</p>
                            <h2 class="mt-1 text-xl font-bold text-stone-900">
                                {{ $isProgram ? 'Daftar Program Bantuan Sosial' : ($section === 'bansos_verification' ? 'Verifikasi Penerima' : ($section === 'bansos_distributions' ? 'Penyaluran Bantuan' : 'Semua Calon & Penerima')) }}
                            </h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if(auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage'))
                                <x-button variant="secondary" wire:click="openCandidateScreening">
                                    <x-icon name="spark" class="h-4 w-4" /> Jaring Kandidat Otomatis
                                </x-button>
                            @endif
                            @if(($isProgram && auth()->user()->hasPermission('bansos.manage')) || ($section === 'bansos_recipients' && auth()->user()->hasPermission('bansos.submit')))
                                <x-button wire:click="openCreate">
                                    <x-icon name="plus" class="h-4 w-4" /> {{ $isProgram ? 'Tambah Program Baru' : 'Tambah Calon Baru' }}
                                </x-button>
                            @endif
                        </div>
                    </div>

                    <x-filter.bar>
                        <x-filter.summary :total="$table['total']" :noun="$isProgram ? 'program' : 'pengajuan'" />
                    </x-filter.bar>

                    <x-filter.bar>
                        <x-filter.search wire:model.live.debounce.500ms="search" :placeholder="$isProgram ? 'Cari kode atau nama program...' : 'Cari nomor KK, nama penerima, atau program...'" loading-target="search" wrapper-class="min-w-[16rem] flex-1" />
                        <x-select wire:model.live="status" class="max-w-56">
                            <option value="">Semua status</option>
                            @foreach($isProgram ? $catalog['programStatuses'] : $catalog['applicationStatuses'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </x-filter.bar>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-stone-50/80 text-xs font-bold uppercase tracking-wider text-stone-500">
                                <tr>
                                    <th class="px-5 py-3.5">{{ $isProgram ? 'Program Bantuan' : 'Penerima' }}</th>
                                    <th class="px-5 py-3.5">{{ $isProgram ? 'Periode & Manfaat' : 'Program & Nilai' }}</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($table['rows'] as $row)
                                    <tr class="border-t border-stone-100 odd:bg-white even:bg-stone-50/35 hover:bg-emerald-50/40">
                                        @if($isProgram)
                                            <td class="px-5 py-3.5">
                                                <div class="flex items-start gap-2">
                                                    <div>
                                                        <a href="javascript:void(0)" wire:click="selectProgram('{{ $row->uid }}')" class="font-bold text-stone-900 hover:text-emerald-700 hover:underline">
                                                            {{ $row->name }}
                                                        </a>
                                                        <p class="text-xs text-stone-400 font-mono">{{ $row->code }} · {{ $catalog['categories'][$row->category] ?? $row->category }}</p>
                                                        @php($criteriaBadges = \App\Support\SocialAssistanceCatalog::formatProgramCriteria($row))
                                                        @if(!empty($criteriaBadges))
                                                            <div class="mt-1 flex flex-wrap gap-1">
                                                                @foreach($criteriaBadges as $badge)
                                                                    <span class="inline-flex items-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">{{ $badge }}</span>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-5 py-3.5 text-stone-600">
                                                <p class="font-semibold">{{ $row->period_label }} · {{ $catalog['benefitTypes'][$row->benefit_type] ?? $row->benefit_type }}</p>
                                                <p class="text-xs text-stone-400">
                                                    {{ $row->applications_count }} pengajuan {{ $row->recipient_quota ? ' / kuota '.$row->recipient_quota : '' }}
                                                </p>
                                            </td>
                                        @else
                                            <td class="px-5 py-3.5">
                                                <p class="font-bold text-stone-900">{{ $row->recipient_type === 'INDIVIDUAL' ? $row->resident?->full_name : ($row->familyCard->head?->full_name ?? 'Keluarga tanpa kepala') }}</p>
                                                <p class="text-xs text-stone-400">KK {{ $row->familyCard->number }} · {{ $row->recipient_type === 'INDIVIDUAL' ? 'Individu' : 'Keluarga' }}</p>
                                            </td>
                                            <td class="px-5 py-3.5 text-stone-600">
                                                <p class="font-semibold">{{ $row->program->name }}</p>
                                                <p class="text-xs text-stone-400">Diajukan: Rp {{ number_format($row->requested_value, 0, ',', '.') }}{{ $row->approved_value ? ' · Disetujui: Rp '.number_format($row->approved_value, 0, ',', '.') : '' }}</p>
                                            </td>
                                        @endif

                                        <td class="px-5 py-3.5">
                                            <x-badge :tone="in_array($row->status, ['OPEN','APPROVED','DISTRIBUTED']) ? 'emerald' : ($row->status === 'REJECTED' ? 'rose' : ($row->status === 'CLOSED' ? 'amber' : 'stone'))">
                                                {{ ($isProgram ? $catalog['programStatuses'] : $catalog['applicationStatuses'])[$row->status] ?? $row->status }}
                                            </x-badge>
                                        </td>

                                        <td class="px-5 py-3.5 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if($isProgram)
                                                    {{-- Tombol Masuk ke Program --}}
                                                    <x-button size="sm" variant="primary" wire:click="selectProgram('{{ $row->uid }}')" class="bg-emerald-600 hover:bg-emerald-700">
                                                        Buka Program →
                                                    </x-button>

                                                    @if(auth()->user()->hasPermission('bansos.manage'))
                                                        <x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>

                                                        @if($row->status === 'DRAFT')
                                                            <x-button size="sm" wire:click="transitionProgram('{{ $row->uid }}','OPEN')">Buka</x-button>
                                                        @elseif($row->status === 'OPEN')
                                                            <x-button size="sm" variant="warning" wire:click="confirmCloseProgram('{{ $row->uid }}')">Tutup</x-button>
                                                        @elseif($row->status === 'CLOSED')
                                                            <x-button size="sm" variant="secondary" wire:click="transitionProgram('{{ $row->uid }}','OPEN')">
                                                                <x-icon name="refresh" class="h-3.5 w-3.5 mr-1" /> Buka Kembali
                                                            </x-button>
                                                            <x-button size="sm" wire:click="transitionProgram('{{ $row->uid }}','COMPLETED')">Selesaikan</x-button>
                                                        @endif
                                                    @endif
                                                @else
                                                    {{-- Aksi Cepat Calon Penerima --}}
                                                    @if(in_array($row->status, ['DRAFT', 'REVISION_REQUIRED']) && auth()->user()->hasPermission('bansos.submit'))
                                                        <x-button size="sm" variant="primary" wire:click="confirmSubmitApplication('{{ $row->uid }}')">
                                                            Ajukan Verifikasi →
                                                        </x-button>
                                                        <x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>
                                                        <x-button size="sm" variant="danger" wire:click="confirmRemoveCandidate('{{ $row->uid }}')">Hapus</x-button>
                                                    @elseif($row->status === 'SUBMITTED')
                                                        @if(auth()->user()->hasPermission('bansos.verify') && $row->submitted_by !== auth()->id())
                                                            <x-button size="sm" variant="primary" wire:click="reviewDirectly('{{ $row->uid }}', 'VERIFY')">Verifikasi</x-button>
                                                        @else
                                                            <span class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 border border-sky-200/80">Menunggu Sekdes / Kasi Kesra</span>
                                                        @endif
                                                        @if(auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage'))
                                                            <x-button size="sm" variant="warning" wire:click="confirmCancelSubmission('{{ $row->uid }}')">Batal Ajukan</x-button>
                                                            <x-button size="sm" variant="danger" wire:click="confirmRemoveCandidate('{{ $row->uid }}')">Hapus</x-button>
                                                        @endif
                                                    @elseif($row->status === 'VERIFIED' && auth()->user()->hasPermission('bansos.approve') && $row->verified_by !== auth()->id() && $row->submitted_by !== auth()->id())
                                                        <x-button size="sm" variant="primary" wire:click="reviewDirectly('{{ $row->uid }}', 'APPROVE')" class="bg-indigo-600 hover:bg-indigo-700">ACC / Setujui</x-button>
                                                    @elseif($row->status === 'VERIFIED')
                                                        <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-800 border border-indigo-200/80">Menunggu ACC Kades</span>
                                                    @elseif(in_array($row->status, ['APPROVED', 'PARTIALLY_DISTRIBUTED']) && auth()->user()->hasPermission('bansos.distribute'))
                                                        <x-button size="sm" variant="primary" wire:click="distributeDirectly('{{ $row->uid }}')" class="bg-teal-600 hover:bg-teal-700">Catat Penyaluran</x-button>
                                                    @endif

                                                    <x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">Detail</x-button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="border-t border-stone-100">
                                        <td colspan="4" class="px-5 py-16 text-center">
                                            <div class="mx-auto max-w-sm">
                                                <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500">
                                                    <x-icon name="spark" class="h-7 w-7" />
                                                </span>
                                                <p class="mt-4 font-bold text-stone-800">Belum ada data</p>
                                                <p class="mt-1 text-sm text-stone-500">Mulai dengan mencatat {{ $isProgram ? 'program bantuan' : 'calon penerima' }} pertama.</p>
                                                @if(($isProgram && auth()->user()->hasPermission('bansos.manage')) || (!$isProgram && auth()->user()->hasPermission('bansos.submit')))
                                                    <x-button class="mt-4" wire:click="openCreate">Tambah Data</x-button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4">
                        <p class="text-sm font-medium text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p>
                        <div class="flex gap-2">
                            <x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button>
                            <x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page']>=$table['lastPage']">Berikutnya</x-button>
                        </div>
                    </div>
                </section>
            @endif
        @endif
    @endif

    {{-- ============================================================== --}}
    {{-- MODAL KONFIRMASI TUTUP PROGRAM (DENGAN KEMAMPUAN BUKA KEMBALI) --}}
    {{-- ============================================================== --}}
    @if($closeConfirmOpen)
        <x-modal max-width="max-w-md">
            <div class="p-6">
                <div class="flex items-center gap-3 text-amber-600 mb-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50">
                        <x-icon name="alert-triangle" class="h-6 w-6" />
                    </span>
                    <h3 class="text-lg font-bold text-stone-900">Tutup Pendaftaran Program?</h3>
                </div>
                <p class="text-sm text-stone-600 mb-2">
                    Setelah ditutup, program ini tidak lagi menerima pendaftaran calon penerima baru.
                </p>
                <div class="mb-5 rounded-xl border border-stone-200 bg-stone-50 p-3 text-xs text-stone-600 leading-relaxed">
                    <strong>Catatan:</strong> Calon yang sudah terdaftar tetap dapat diproses verifikasinya, dan Anda <strong>dapat membuka kembali</strong> program ini sewaktu-waktu jika terdapat kesalahan.
                </div>
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" wire:click="cancelCloseProgram">Batal</x-button>
                    <x-button variant="warning" wire:click="executeCloseProgram">Ya, Tutup Program</x-button>
                </div>
            </div>
        </x-modal>
    @endif

    {{-- MODAL FORM (PROGRAM / CALON MANUAL) --}}
    @if($formOpen)
        <x-modal max-width="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex items-start justify-between border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $editingUid ? 'Edit Data' : 'Data Baru' }}</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $formType === 'program' ? 'Program Bantuan Sosial' : 'Calon Penerima Bantuan' }}</h3>
                </div>
                <button wire:click="closeForm" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if($formType === 'program')
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Program</span><x-input wire:model="form.code" placeholder="Cth: BLT-DD-2026" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Program</span><x-input wire:model="form.name" placeholder="Cth: BLT Dana Desa Tahap 1" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span><x-select wire:model="form.category">@foreach($catalog['categories'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tingkat Sumber Anggaran</span><x-select wire:model="form.source_level">@foreach($catalog['sourceLevels'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Sumber Anggaran</span><x-input wire:model="form.source_name" placeholder="Cth: APBDes 2026 Bidang Penanggulangan Bencana" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Manfaat</span><x-select wire:model="form.benefit_type">@foreach($catalog['benefitTypes'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Satuan Penyaluran</span><x-input wire:model="form.distribution_unit" placeholder="Cth: rupiah / paket / orang" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nilai Manfaat Default (Rp)</span><x-input type="number" min="0" step="0.01" wire:model="form.default_benefit_value" placeholder="Cth: 300000" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Batas Kuota Penerima (KPM)</span><x-input type="number" min="1" wire:model="form.recipient_quota" placeholder="Kosongkan jika tanpa kuota..." /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Label Periode</span><x-input wire:model="form.period_label" placeholder="Cth: 2026 Triwulan 1" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Periode Mulai</span><x-input type="date" wire:model="form.starts_at" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Periode Selesai</span><x-input type="date" wire:model="form.ends_at" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pendaftaran Dibuka</span><x-input type="date" wire:model="form.application_opens_at" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pendaftaran Ditutup</span><x-input type="date" wire:model="form.application_closes_at" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori Khusus</span><x-select wire:model="form.required_special_category">@foreach($catalog['specialCategories'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label>
                            <label class="flex items-center gap-3 pt-8 text-sm font-bold text-stone-700 cursor-pointer">
                                <input type="checkbox" wire:model="form.requires_musdes" class="rounded border-stone-300 text-emerald-600">
                                Wajib Melalui Penetapan Musyawarah Desa (Musdes)
                            </label>

                            {{-- Syarat & Kriteria Otomatis --}}
                            <div class="sm:col-span-2 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-600 text-white">
                                        <x-icon name="spark" class="h-3.5 w-3.5" />
                                    </span>
                                    <h4 class="text-sm font-bold text-emerald-950">Syarat & Kriteria Seleksi Otomatis Calon Penerima</h4>
                                </div>
                                <p class="text-xs text-emerald-800 mb-4">Sistem akan menyaring otomatis keluarga/warga yang layak berdasarkan ketentuan ini.</p>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label>
                                        <span class="mb-1 block text-xs font-bold text-stone-700">Target Sasaran Penerima</span>
                                        <x-select wire:model="form.target_recipient_type">
                                            <option value="FAMILY">Keluarga (Satu Kartu Keluarga)</option>
                                            <option value="INDIVIDUAL">Individu (Per Jiwa/Penduduk)</option>
                                        </x-select>
                                    </label>
                                    <label>
                                        <span class="mb-1 block text-xs font-bold text-stone-700">Batas Maksimal Desil Kesejahteraan</span>
                                        <x-select wire:model="form.criteria_max_decile">
                                            <option value="">Semua Desil (Tanpa Batasan)</option>
                                            <option value="1">Desil 1 (Sangat Miskin)</option>
                                            <option value="2">Maksimal Desil 2</option>
                                            <option value="3">Maksimal Desil 3</option>
                                            <option value="4">Maksimal Desil 4 (Batas Miskin/Rentan)</option>
                                            <option value="5">Maksimal Desil 5</option>
                                            <option value="6">Maksimal Desil 6</option>
                                        </x-select>
                                    </label>
                                    <label>
                                        <span class="mb-1 block text-xs font-bold text-stone-700">Batas Penghasilan Maksimal Bulanan (Rp)</span>
                                        <x-input type="number" min="0" step="50000" placeholder="Kosongkan jika tanpa batasan..." wire:model="form.criteria_max_income" />
                                    </label>
                                    <label>
                                        <span class="mb-1 block text-xs font-bold text-stone-700">Batasan Jenis Kelamin</span>
                                        <x-select wire:model="form.criteria_gender">
                                            <option value="">Semua (Laki-laki & Perempuan)</option>
                                            <option value="MALE">Laki-laki</option>
                                            <option value="FEMALE">Perempuan</option>
                                        </x-select>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <label class="flex-1">
                                            <span class="mb-1 block text-xs font-bold text-stone-700">Usia Minimal (Thn)</span>
                                            <x-input type="number" min="0" max="150" placeholder="Cth: 60 (Lansia)" wire:model="form.criteria_min_age" />
                                        </label>
                                        <label class="flex-1">
                                            <span class="mb-1 block text-xs font-bold text-stone-700">Usia Maksimal (Thn)</span>
                                            <x-input type="number" min="0" max="150" placeholder="Cth: 5 (Balita)" wire:model="form.criteria_max_age" />
                                        </label>
                                    </div>
                                    <div class="flex flex-col justify-center gap-2 sm:pt-3">
                                        <label class="flex items-center gap-2 text-xs font-bold text-stone-700 cursor-pointer">
                                            <input type="checkbox" wire:model="form.criteria_family_head_only" class="rounded border-stone-300 text-emerald-600">
                                            Khusus Kepala Keluarga / Kepala Rumah Tangga
                                        </label>
                                        <label class="flex items-center gap-2 text-xs font-bold text-stone-700 cursor-pointer">
                                            <input type="checkbox" wire:model="form.criteria_disability_only" class="rounded border-stone-300 text-emerald-600">
                                            Khusus Penyandang Disabilitas
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <label class="sm:col-span-2">
                                <span class="mb-2 block text-sm font-bold text-stone-700">Kriteria Tambahan (Catatan Bebas)</span>
                                <x-textarea wire:model="form.eligibility_notes" placeholder="Catatan kriteria spesifik lainnya..." />
                            </label>
                        @else
                            <label class="sm:col-span-2">
                                <span class="mb-2 block text-sm font-bold text-stone-700">Program Bantuan</span>
                                <x-select wire:model="form.social_assistance_program_id">
                                    <option value="">Pilih program bantuan</option>
                                    @foreach($programs->where('status','OPEN') as $program)
                                        <option value="{{ $program->id }}">{{ $program->name }} · {{ $program->period_label }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            <div class="sm:col-span-2">
                                <x-searchable-select label="Kartu Keluarga" search-model="familySearch" select-action="selectFamily" :options="$families" :search-value="$familySearch" :selected-value="$form['family_card_id'] ?? null" placeholder="Cari nomor KK atau nama kepala keluarga..." option-icon="family" />
                            </div>
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Jenis Penerima</span>
                                <x-select wire:model.live="form.recipient_type">
                                    <option value="FAMILY">Keluarga</option>
                                    <option value="INDIVIDUAL">Individu</option>
                                </x-select>
                            </label>
                            @if(($form['recipient_type'] ?? 'FAMILY') === 'INDIVIDUAL')
                                <label>
                                    <span class="mb-2 block text-sm font-bold text-stone-700">Penduduk Penerima</span>
                                    <x-select wire:model="form.resident_id">
                                        <option value="">Pilih anggota keluarga</option>
                                        @foreach($members as $member)
                                            <option value="{{ $member->id }}">{{ $member->full_name }} · {{ $member->nik }}</option>
                                        @endforeach
                                    </x-select>
                                </label>
                            @endif
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Data Dasar Keluarga (DDK)</span>
                                <x-select wire:model="form.family_socioeconomic_profile_id">
                                    <option value="">Pilih DDK</option>
                                    @foreach($profiles as $profile)
                                        <option value="{{ $profile->id }}">DDK versi {{ $profile->version }} · {{ $profile->assessed_at->format('d/m/Y') }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Penetapan Data Khusus</span>
                                <x-select wire:model="form.special_population_record_id">
                                    <option value="">Tidak digunakan</option>
                                    @foreach($specialRecords as $special)
                                        <option value="{{ $special->id }}">{{ $special->category }} · {{ $special->reference_number ?? 'Tanpa nomor' }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Sumber Usulan</span>
                                <x-select wire:model="form.source">
                                    @foreach($catalog['sources'] as $v=>$l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </x-select>
                            </label>
                            <label>
                                <span class="mb-2 block text-sm font-bold text-stone-700">Nilai Bantuan Diajukan (Rp)</span>
                                <x-input type="number" min="0" step="0.01" wire:model="form.requested_value" />
                            </label>
                            <label class="sm:col-span-2">
                                <span class="mb-2 block text-sm font-bold text-stone-700">Dasar Kelayakan</span>
                                <x-textarea wire:model="form.eligibility_notes" placeholder="Penjelasan mengapa calon ini layak..." />
                            </label>
                            <label class="sm:col-span-2">
                                <span class="mb-2 block text-sm font-bold text-stone-700">Catatan Usulan</span>
                                <x-textarea wire:model="form.proposal_notes" placeholder="Catatan tambahan usulan..." />
                            </label>
                        @endif

                        <div class="sm:col-span-2">
                            @foreach($errors->all() as $message)
                                <p class="text-sm font-semibold text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 bg-white p-5">
                    <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- MODAL DETAIL PENERIMA & RIWAYAT PROSES --}}
    @if($detail)
        <x-modal max-width="max-w-3xl" class="overflow-hidden">
            <div class="flex items-start justify-between border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Detail Calon Penerima Bantuan</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->recipient_type === 'INDIVIDUAL' ? $detail->resident?->full_name : ($detail->familyCard->head?->full_name ?? 'Keluarga') }}</h3>
                    <p class="text-sm text-stone-500">{{ $detail->program->name }} · KK {{ $detail->familyCard->number }}</p>
                </div>
                <button wire:click="closeDetail" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <div class="max-h-[68vh] overflow-y-auto p-5">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-stone-50 p-3">
                        <p class="text-xs font-bold uppercase text-stone-400">Status Saat Ini</p>
                        <p class="mt-1 font-bold text-stone-800">{{ $catalog['applicationStatuses'][$detail->status] }}</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-3">
                        <p class="text-xs font-bold uppercase text-stone-400">Nilai Diajukan</p>
                        <p class="mt-1 font-bold text-stone-800">Rp {{ number_format($detail->requested_value, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 p-3">
                        <p class="text-xs font-bold uppercase text-stone-400">Nilai Disalurkan</p>
                        <p class="mt-1 font-bold text-stone-800">Rp {{ number_format($detail->distributedValue(), 0, ',', '.') }}</p>
                    </div>
                </div>

                @if(auth()->user()->hasPermission('bansos.audit'))
                    <div class="mt-5">
                        <h4 class="text-sm font-bold text-stone-800">Riwayat Proses & Audit Trail</h4>
                        <div class="mt-3 space-y-2">
                            @foreach($detail->events as $event)
                                <div class="rounded-2xl bg-stone-50 p-3 text-sm">
                                    <strong>{{ $event->action }}</strong>
                                    <span class="text-stone-500"> · {{ $event->occurred_at->format('d/m/Y H:i') }} · {{ $event->actor?->name ?? 'Sistem' }}</span>
                                    @if($event->notes)<p class="mt-1 text-stone-600">{{ $event->notes }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($detail->distributions->isNotEmpty())
                    <div class="mt-5">
                        <h4 class="text-sm font-bold text-stone-800">Riwayat Penyaluran Bantuan</h4>
                        <div class="mt-3 space-y-2">
                            @foreach($detail->distributions as $item)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-stone-50 p-3 text-sm">
                                    <span>{{ $item->distributed_at->format('d/m/Y') }} · Penerima: {{ $item->receiver->full_name }} · Bukti: {{ $item->receipt_number }}</span>
                                    <span>
                                        <strong>Rp {{ number_format($item->value, 0, ',', '.') }}</strong>
                                        @if(auth()->user()->hasPermission('bansos.download'))
                                            <a class="ml-2 font-bold text-emerald-700" target="_blank" href="{{ route('social-assistance.distributions.evidence', $item->uid) }}">Lihat Bukti</a>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Tombol Aksi di Modal Detail --}}
                <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-5">
                    @if(in_array($detail->status, ['DRAFT','REVISION_REQUIRED']) && auth()->user()->hasPermission('bansos.submit'))
                        <x-button wire:click="confirmSubmitApplication('{{ $detail->uid }}')" class="bg-emerald-600 hover:bg-emerald-700">
                            Ajukan Verifikasi →
                        </x-button>
                    @endif
                    @if($detail->status === 'SUBMITTED' && auth()->user()->hasPermission('bansos.verify') && $detail->submitted_by !== auth()->id())
                        <x-button wire:click="openReview('VERIFY')">Verifikasi Berkas</x-button>
                        <x-button variant="warning" wire:click="openReview('REVISION')">Minta Perbaikan</x-button>
                    @elseif($detail->status === 'SUBMITTED')
                        <div class="w-full rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-900">
                            @if($detail->submitted_by === auth()->id())
                                <strong>Aturan Pemisahan Tugas:</strong> Pengaju tidak boleh memverifikasi pengajuannya sendiri. Silakan login menggunakan akun <strong>Sekretaris Desa</strong> atau <strong>Kasi Kesejahteraan</strong> untuk melakukan verifikasi.
                            @else
                                <strong>Menunggu Verifikasi:</strong> Tahap pemeriksaan berkas ini menjadi wewenang <strong>Sekretaris Desa</strong> atau <strong>Kasi Kesejahteraan</strong>.
                            @endif
                        </div>
                    @endif
                    @if($detail->status === 'SUBMITTED' && (auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage')))
                        <x-button variant="warning" wire:click="confirmCancelSubmission('{{ $detail->uid }}')">
                            Batal Ajukan (Kembalikan ke Draf)
                        </x-button>
                    @endif
                    @if(in_array($detail->status, ['DRAFT', 'REVISION_REQUIRED', 'SUBMITTED']) && (auth()->user()->hasPermission('bansos.submit') || auth()->user()->hasPermission('bansos.manage')))
                        <x-button variant="danger" wire:click="confirmRemoveCandidate('{{ $detail->uid }}')">
                            Batalkan & Hapus dari Daftar
                        </x-button>
                    @endif
                    @if($detail->status === 'VERIFIED' && auth()->user()->hasPermission('bansos.approve') && $detail->verified_by !== auth()->id() && $detail->submitted_by !== auth()->id())
                        <x-button wire:click="openReview('APPROVE')" class="bg-indigo-600 hover:bg-indigo-700">ACC / Setujui Penerima</x-button>
                        <x-button variant="danger" wire:click="openReview('REJECT')">Tolak Pengajuan</x-button>
                    @elseif($detail->status === 'VERIFIED')
                        <div class="w-full rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-900">
                            <strong>Menunggu Penetapan (ACC):</strong> Tahap persetujuan akhir menjadi wewenang <strong>Kepala Desa</strong>.
                        </div>
                    @endif
                    @if(in_array($detail->status, ['APPROVED','PARTIALLY_DISTRIBUTED']) && auth()->user()->hasPermission('bansos.distribute'))
                        <x-button wire:click="openDistribution" class="bg-teal-600 hover:bg-teal-700">Catat Penyaluran</x-button>
                    @endif
                    @if($detail->decision_document_path && auth()->user()->hasPermission('bansos.download'))
                        <x-button variant="secondary" href="{{ route('social-assistance.applications.decision', $detail->uid) }}" target="_blank">
                            Dokumen Keputusan (SK/Musdes)
                        </x-button>
                    @endif
                </div>
            </div>
            <div class="flex justify-end border-t border-stone-100 p-5">
                <x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>
            </div>
        </x-modal>
    @endif

    {{-- MODAL KONFIRMASI AJUKAN / BATAL AJUKAN / HAPUS CALON --}}
    @if($actionConfirmOpen)
        <x-modal max-width="max-w-md">
            <div class="p-6">
                <div class="flex items-center gap-3 {{ $actionConfirmVariant === 'danger' ? 'text-rose-600' : ($actionConfirmVariant === 'warning' ? 'text-amber-600' : 'text-emerald-600') }} mb-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl {{ $actionConfirmVariant === 'danger' ? 'bg-rose-50 text-rose-600' : ($actionConfirmVariant === 'warning' ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600') }}">
                        <x-icon :name="in_array($actionConfirmVariant, ['danger', 'warning'], true) ? 'alert-triangle' : 'check'" class="h-6 w-6" />
                    </span>
                    <h3 class="text-lg font-bold text-stone-900">{{ $actionConfirmTitle }}</h3>
                </div>
                <p class="text-sm text-stone-600 mb-2 leading-relaxed">
                    {{ $actionConfirmMessage }}
                </p>
                @if($actionConfirmNote)
                    <div class="mb-5 rounded-xl border border-stone-200 bg-stone-50 p-3 text-xs text-stone-600 leading-relaxed">
                        {!! $actionConfirmNote !!}
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" wire:click="cancelActionConfirm">Batal</x-button>
                    <x-button :variant="$actionConfirmVariant" wire:click="executeActionConfirm">{{ $actionConfirmButtonLabel }}</x-button>
                </div>
            </div>
        </x-modal>
    @endif

    {{-- MODAL REVIEW (VERIFIKASI / PERBAIKAN / ACC / PENOLAKAN) --}}
    @if($reviewOpen)
        <x-modal max-width="max-w-xl" class="overflow-hidden">
            <div class="border-b border-stone-100 p-5">
                <h3 class="text-xl font-bold text-stone-900">
                    {{ ['VERIFY'=>'Verifikasi Kelayakan Penerima','REVISION'=>'Minta Perbaikan Berkas','APPROVE'=>'Persetujuan (ACC) Penerima','REJECT'=>'Penolakan Calon Penerima'][$reviewAction] }}
                </h3>
            </div>
            <form wire:submit="saveReview">
                <div class="grid gap-4 p-5">
                    @if($reviewAction === 'APPROVE')
                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Nilai Bantuan Disetujui (Rp)</span>
                            <x-input type="number" min="0" step="0.01" wire:model="review.approved_value" />
                        </label>
                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Metode Penetapan</span>
                            <x-select wire:model="review.decision_method">
                                <option value="MUSDES">Musyawarah Desa (Musdes)</option>
                                <option value="DECREE">Surat Keputusan Kepala Desa</option>
                                <option value="OTHER">Lainnya</option>
                            </x-select>
                        </label>
                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Nomor Berita Acara / SK Keputusan</span>
                            <x-input wire:model="review.decision_reference" placeholder="Cth: 140/SK-KADES/2026" />
                        </label>
                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Penetapan Keputusan</span>
                            <x-input type="date" wire:model="review.decision_date" />
                        </label>
                        <label>
                            <span class="mb-2 block text-sm font-bold text-stone-700">Unggah Dokumen SK/Berita Acara (PDF/JPG/PNG)</span>
                            <input type="file" wire:model="decisionDocument" class="block w-full rounded-2xl border border-stone-200 p-3 text-sm">
                        </label>
                    @endif
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Catatan {{ in_array($reviewAction,['REVISION','REJECT']) ? '(Wajib Diisi)' : '(Opsional)' }}</span>
                        <x-textarea wire:model="review.notes" placeholder="Masukkan catatan hasil pemeriksaan..." />
                    </label>
                    @foreach($errors->all() as $message)
                        <p class="text-sm font-semibold text-rose-600">{{ $message }}</p>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5">
                    <x-button variant="secondary" wire:click="$set('reviewOpen', false)">Batal</x-button>
                    <x-button type="submit">Simpan Keputusan</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- MODAL PENYALURAN BANTUAN --}}
    @if($distributionOpen)
        <x-modal max-width="max-w-2xl" class="overflow-hidden">
            <div class="border-b border-stone-100 p-5">
                <h3 class="text-xl font-bold text-stone-900">Catat Penyaluran Bantuan</h3>
            </div>
            <form wire:submit="saveDistribution">
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Penyaluran</span>
                        <x-input type="date" wire:model="distribution.distributed_at" />
                    </label>
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Nilai / Jumlah Disalurkan (Rp)</span>
                        <x-input type="number" min="0" step="0.01" wire:model="distribution.value" />
                    </label>
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Metode Penyaluran</span>
                        <x-select wire:model="distribution.method">
                            @foreach($catalog['distributionMethods'] as $v=>$l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Penerima Serah Terima</span>
                        <x-select wire:model="distribution.received_by_resident_id">
                            <option value="">Pilih anggota keluarga</option>
                            @foreach($members as $member)
                                <option value="{{ $member->id }}">{{ $member->full_name }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Nomor Tanda Terima / Bukti</span>
                        <x-input wire:model="distribution.receipt_number" placeholder="Cth: BKT-2026-001" />
                    </label>
                    <label>
                        <span class="mb-2 block text-sm font-bold text-stone-700">Lokasi Penyerahan</span>
                        <x-input wire:model="distribution.location" placeholder="Cth: Kantor Desa Topoyo" />
                    </label>
                    <label class="sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Foto / Bukti Serah Terima (Wajib, PDF/JPG/PNG)</span>
                        <input type="file" wire:model="distributionEvidence" class="block w-full rounded-2xl border border-stone-200 p-3 text-sm">
                    </label>
                    <label class="sm:col-span-2">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Catatan Penyaluran</span>
                        <x-textarea wire:model="distribution.notes" placeholder="Catatan kondisi penyerahan bantuan..." />
                    </label>
                    @foreach($errors->all() as $message)
                        <p class="text-sm font-semibold text-rose-600 sm:col-span-2">{{ $message }}</p>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5">
                    <x-button variant="secondary" wire:click="$set('distributionOpen', false)">Batal</x-button>
                    <x-button type="submit">Simpan Penyaluran</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- MODAL SKRINING / PENJARINGAN CALON JIKA DIAKSES DI LUAR TAMPILAN PROGRAM --}}
    @if($screeningOpen && !$selectedProgram)
        <x-modal max-width="max-w-6xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex items-start justify-between border-b border-stone-100 p-5 bg-stone-50/50">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <x-icon name="spark" class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Penjaringan Otomatis</p>
                        <h3 class="text-xl font-bold text-stone-900">Jaring & Sortir Kandidat Bantuan Sosial</h3>
                    </div>
                </div>
                <button wire:click="closeCandidateScreening" class="rounded-xl p-2 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div class="flex min-h-0 flex-1 flex-col overflow-hidden p-5 space-y-4">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-stone-700 mb-1">Pilih Program Sasaran</label>
                        <x-select wire:model.live="screeningProgramUid">
                            <option value="">Pilih Program Bantuan Terbuka</option>
                            @foreach($programs->where('status', 'OPEN') as $p)
                                <option value="{{ $p->uid }}">{{ $p->name }} ({{ $catalog['categories'][$p->category] ?? $p->category }})</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Urutkan Berdasarkan</label>
                        <x-select wire:model.live="screeningFilters.sort_by">
                            <option value="income_asc">Penghasilan Terendah (Prioritas)</option>
                            <option value="income_desc">Penghasilan Tertinggi</option>
                            <option value="decile_asc">Desil Terendah (Desil 1)</option>
                            <option value="age_desc">Usia Tertua (Lansia)</option>
                            <option value="name_asc">Nama (A - Z)</option>
                        </x-select>
                    </div>
                </div>

                @if($screeningProgram)
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-emerald-950">{{ $screeningProgram->name }}</h4>
                                <p class="text-xs text-emerald-700">
                                    {{ $catalog['categories'][$screeningProgram->category] ?? $screeningProgram->category }} · 
                                    Manfaat: {{ $catalog['benefitTypes'][$screeningProgram->benefit_type] ?? $screeningProgram->benefit_type }} · 
                                    Kuota: {{ $screeningProgram->recipient_quota ? $screeningProgram->recipient_quota . ' penerima' : 'Tidak dibatasi' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-emerald-800">Syarat:</span>
                                @php($programCriteria = \App\Support\SocialAssistanceCatalog::formatProgramCriteria($screeningProgram))
                                @if(empty($programCriteria))
                                    <span class="rounded-md bg-white px-2 py-0.5 text-xs font-medium text-stone-600 border border-stone-200">Terbuka untuk semua warga</span>
                                @else
                                    @foreach($programCriteria as $criterion)
                                        <span class="inline-flex items-center rounded-md bg-white px-2 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200 shadow-sm">{{ $criterion }}</span>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-4 items-center">
                        <div class="sm:col-span-2">
                            <x-input wire:model.live.debounce.500ms="screeningFilters.search" placeholder="Cari nama, NIK, atau no KK..." class="text-sm" />
                        </div>
                        <div>
                            <x-select wire:model.live="screeningFilters.hamlet_id">
                                <option value="">Semua Dusun</option>
                                @foreach($hamlets as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                        <div>
                            <x-select wire:model.live="screeningFilters.target_type">
                                <option value="FAMILY">Sasaran Keluarga</option>
                                <option value="INDIVIDUAL">Sasaran Individu</option>
                            </x-select>
                        </div>
                    </div>
                @endif

                <div class="min-h-0 flex-1 overflow-y-auto">
                    @if(!$screeningProgram)
                        <div class="py-12 text-center text-stone-400">
                            Silakan pilih program bantuan di atas untuk memulai penjaringan otomatis.
                        </div>
                    @else
                        <div class="overflow-x-auto rounded-2xl border border-stone-200">
                            <table class="min-w-full text-left text-xs">
                                <thead class="bg-stone-50 uppercase tracking-wider text-stone-500 font-bold border-b border-stone-200">
                                    <tr>
                                        <th class="w-10 px-4 py-3 text-center">
                                            <input type="checkbox" wire:click="toggleSelectAllCandidates" @checked(count($selectedCandidateKeys) > 0 && count($selectedCandidateKeys) === $screenedCandidates->count()) class="rounded border-stone-300 text-emerald-600 cursor-pointer">
                                        </th>
                                        <th class="px-4 py-3">Nama & NIK</th>
                                        <th class="px-4 py-3">No. KK & Dusun</th>
                                        <th class="px-4 py-3">Usia & Kelamin</th>
                                        <th class="px-4 py-3">Kesejahteraan & Penghasilan</th>
                                        <th class="px-4 py-3">Kriteria Terpenuhi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach($screenedCandidates as $candidate)
                                        @php($isSelected = in_array($candidate['key'], $selectedCandidateKeys, true))
                                        <tr wire:key="modal-cand-{{ $candidate['key'] }}" class="cursor-pointer transition-colors {{ $isSelected ? 'bg-emerald-50/70 font-medium' : 'hover:bg-stone-50' }}" wire:click="toggleCandidateSelection('{{ $candidate['key'] }}')">
                                            <td class="px-4 py-3 text-center" onclick="event.stopPropagation()">
                                                <input type="checkbox" wire:click="toggleCandidateSelection('{{ $candidate['key'] }}')" @checked($isSelected) class="rounded border-stone-300 text-emerald-600 cursor-pointer">
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-stone-900 text-sm">{{ $candidate['name'] }}</p>
                                                <p class="text-[11px] text-stone-500 font-mono">NIK: {{ $candidate['nik'] ?? '-' }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-stone-800">KK {{ $candidate['family_card_number'] }}</p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['hamlet'] }} · {{ $candidate['relationship_label'] }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-stone-800">{{ $candidate['age'] !== null ? $candidate['age'].' thn' : 'Umur -' }}</p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['gender'] }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-stone-800">
                                                    @if($candidate['income'] > 0)
                                                        Rp {{ number_format($candidate['income'], 0, ',', '.') }}/bln
                                                    @else
                                                        <span class="text-stone-400">Rp 0 (Belum berpenghasilan)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] text-stone-500">{{ $candidate['decile'] ? 'Desil '.$candidate['decile'] : 'Desil -' }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach($candidate['badges'] as $b)
                                                        <span class="inline-flex items-center rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-700">{{ $b }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-white pt-4">
                    <p class="text-xs text-stone-500">
                        Kandidat terpilih akan didaftarkan sebagai pengajuan berstatus <strong>DRAFT</strong>.
                    </p>
                    <div class="flex gap-2">
                        <x-button variant="secondary" wire:click="closeCandidateScreening">Tutup</x-button>
                        @if($screeningProgram && count($selectedCandidateKeys) > 0)
                            <x-button wire:click="enrollSelectedCandidates" wire:loading.attr="disabled">
                                Daftarkan {{ count($selectedCandidateKeys) }} Calon Terpilih
                            </x-button>
                        @endif
                    </div>
                </div>
            </div>
        </x-modal>
    @endif
</div>
