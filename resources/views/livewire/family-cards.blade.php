<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Kartu Keluarga tidak dapat diproses" />

    @if (!$detailCard)
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Kartu Keluarga', 'value' => $stats['total'], 'icon' => 'file', 'classes' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'KK Aktif', 'value' => $stats['active'], 'icon' => 'check', 'classes' => 'bg-sky-50 text-sky-600'],
            ['label' => 'Anggota Terverifikasi', 'value' => $stats['members'], 'icon' => 'users', 'classes' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Belum Ada Kepala KK', 'value' => $stats['withoutHead'], 'icon' => 'alert', 'classes' => 'bg-rose-50 text-rose-600'],
        ] as $stat)
            <article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.12em] text-stone-400">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p></div>
                    <span class="grid h-11 w-11 place-items-center rounded-2xl {{ $stat['classes'] }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">Kartu Keluarga</h2>
                <p class="mt-1.5 text-sm leading-6 text-stone-500">Kelola identitas keluarga, kepala keluarga, wilayah, dan anggota yang terhubung ke Data Penduduk.</p>
            </div>
            @if ($canCreate)
                <x-button variant="primary" wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah KK</x-button>
            @endif
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="kartu keluarga" />
            <div class="flex w-full flex-wrap gap-3 sm:w-auto">
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari no. KK, kepala keluarga..." label="Cari kartu keluarga" loading-target="search" wrapper-class="w-full sm:w-72" />
                <x-filter.select wire:model.live="statusFilter" label="Filter status"><option value="">Semua status</option><option value="ACTIVE">Aktif</option><option value="INACTIVE">Tidak aktif</option></x-filter.select>
            </div>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100">
            <table class="min-w-full">
                <thead><tr class="bg-stone-50/70 text-left">
                    <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Nomor KK</th>
                    <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Kepala Keluarga</th>
                    <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Wilayah</th>
                    <th class="px-5 py-3 text-center text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anggota</th>
                    <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse ($table['rows'] as $card)
                        @php
                            $identifiersRevealed = $revealedIdentifierUid === $card->uid;
                        @endphp
                        <tr class="border-t border-stone-100 transition hover:bg-emerald-50/40">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold tabular-nums text-stone-800">{{ $identifiersRevealed ? $card->number : \App\Support\SensitiveData::maskIdentifier($card->number) }}</span>
                                    <button
                                        type="button"
                                        wire:click="toggleIdentifiers('{{ $card->uid }}')"
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-stone-400 transition hover:bg-emerald-50 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                        aria-label="{{ $identifiersRevealed ? 'Sembunyikan nomor KK dan NIK' : 'Tampilkan nomor KK dan NIK' }}"
                                        title="{{ $identifiersRevealed ? 'Sembunyikan nomor' : 'Tampilkan nomor' }}"
                                    >
                                        <x-icon :name="$identifiersRevealed ? 'eye-off' : 'eye'" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                            <td class="px-5 py-4"><p class="text-sm font-semibold text-stone-800">{{ $card->head?->full_name ?? 'Belum ditentukan' }}</p><p class="mt-0.5 text-xs tabular-nums text-stone-400">{{ $identifiersRevealed ? ($card->head?->nik ?? '-') : \App\Support\SensitiveData::maskIdentifier($card->head?->nik) }}</p></td>
                            <td class="px-5 py-4"><p class="text-sm font-medium text-stone-700">{{ $card->village?->name ?? '-' }}{{ $card->hamlet ? ' · '.$card->hamlet->name : '' }}</p><p class="mt-0.5 max-w-xs truncate text-xs text-stone-400">{{ $card->address }}</p></td>
                            <td class="px-5 py-4 text-center text-sm font-bold tabular-nums text-stone-700">{{ $card->members_count }}</td>
                            <td class="px-5 py-4"><x-workflow-status :status="$card->status" context="family_card_verification" :label="$card->status === 'ACTIVE' ? 'Aktif' : 'Tidak aktif'" /></td>
                            <td class="px-5 py-4"><div class="flex justify-end gap-2">
                                <x-button variant="soft" size="sm" wire:click="openDetail('{{ $card->uid }}')">Detail</x-button>
                                @if ($canUpdate)<x-button variant="soft" size="sm" wire:click="openEdit('{{ $card->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button>@endif
                                @if ($canDelete)<x-confirm-dialog action="delete('{{ $card->uid }}')" title="Hapus Kartu Keluarga?" message="KK hanya dapat dihapus jika sudah tidak memiliki anggota." confirm-label="Ya, hapus" variant="danger"><x-slot:trigger><x-button variant="danger" size="sm"><x-icon name="trash" class="h-3.5 w-3.5" /></x-button></x-slot:trigger></x-confirm-dialog>@endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-16 text-center"><p class="font-bold text-stone-700">Belum ada Kartu Keluarga</p><p class="mt-1 text-sm text-stone-400">Tambahkan KK baru atau ubah kata pencarian.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($table['lastPage'] > 1)
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="soft" size="sm" wire:click="previousPage" :disabled="$table['page'] === 1">Sebelumnya</x-button><x-button variant="soft" size="sm" wire:click="nextPage" :disabled="$table['page'] === $table['lastPage']">Berikutnya</x-button></div></div>
        @endif
    </section>
    @endif

    @if ($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <div class="flex items-center justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $editingUid ? 'Edit Data' : 'Tambah Data' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">Kartu Keluarga</h3></div><button type="button" wire:click="closeForm" class="text-stone-400"><x-icon name="close" /></button></div>
                <div class="max-h-[65vh] overflow-y-auto p-5 sm:p-6"><div class="grid gap-4 sm:grid-cols-2">
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor KK</span><x-input wire:model.live.debounce.300ms="familyCardForm.number" inputmode="numeric" maxlength="16" />@error('familyCardForm.number')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Diterbitkan</span><x-input type="date" wire:model="familyCardForm.issued_date" />@error('familyCardForm.issued_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Kepala Keluarga</span><x-select wire:model="familyCardForm.head_resident_id" :disabled="empty($options['heads'])">@if(empty($familyCardForm['head_resident_id']))<option value="">Belum ditentukan</option>@endif @foreach($options['heads'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@if(empty($options['heads']))<div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-50 px-3 py-2.5"><p class="text-xs font-medium text-amber-800">Belum ada anggota terverifikasi pada KK ini.</p>@if($editingUid && ($canCreate || $canUpdate))<x-button variant="warning" size="sm" wire:click="openAddMemberFromEdit">Tambah Anggota</x-button>@endif</div>@else<p class="mt-1 text-xs text-stone-400">Semua anggota terverifikasi pada nomor KK ini dapat dipilih. Perubahan status kepala keluarga tetap melalui verifikasi.</p>@endif @error('familyCardForm.head_resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <div><x-searchable-select label="Desa/Kelurahan" search-model="familyCardVillageSearch" select-action="selectFamilyCardVillage" :options="$options['villages']" :search-value="$familyCardVillageSearch" :selected-value="$familyCardForm['village_id']" placeholder="Cari nama desa/kelurahan..." empty-text="Desa/kelurahan tidak ditemukan dalam cakupan Anda." />@error('familyCardForm.village_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Dusun</span><x-select wire:model.live="familyCardForm.hamlet_id"><option value="">Pilih dusun</option>@foreach($options['hamlets'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('familyCardForm.hamlet_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">RT/RW</span><x-select wire:model="familyCardForm.neighborhood_unit_id"><option value="">Pilih RT/RW</option>@foreach($options['neighborhoods'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('familyCardForm.neighborhood_unit_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Status</span><x-select wire:model="familyCardForm.status"><option value="ACTIVE">Aktif</option><option value="INACTIVE">Tidak aktif</option></x-select></label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Pos</span><x-input wire:model="familyCardForm.postal_code" inputmode="numeric" maxlength="10" />@error('familyCardForm.postal_code')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat</span><x-textarea rows="3" wire:model="familyCardForm.address" />@error('familyCardForm.address')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div></div>
                <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit" variant="primary">{{ $editingUid ? 'Simpan Perubahan' : 'Tambah KK' }}</x-button></div>
            </form>
        </x-modal>
    @endif

    @if ($detailCard)
        @php
            $verifiedDocument = $detailCard->documents->firstWhere('verification_status', 'VERIFIED');
            $latestProfile = $detailCard->socioeconomicProfiles->first();
            $profileExpired = $latestProfile?->valid_until?->lt(today()) ?? false;
            $currentLocation = $detailCard->locations->firstWhere('is_current', true);
            $identifiersRevealed = $revealedIdentifierUid === $detailCard->uid;
            $detailTabs = [
                'summary' => ['label' => 'Ringkasan', 'icon' => 'family'],
                'identity' => ['label' => 'Identitas & Lokasi', 'icon' => 'map'],
                'members' => ['label' => 'Anggota Keluarga', 'icon' => 'users'],
                'socioeconomic' => ['label' => 'Data Dasar Keluarga', 'icon' => 'chart'],
                'documents' => ['label' => 'Dokumen', 'icon' => 'folder'],
                'history' => ['label' => 'Riwayat', 'icon' => 'clock'],
            ];
        @endphp
        <section class="flex min-h-[32rem] flex-col overflow-hidden rounded-[2rem] border border-white/80 bg-white/95 shadow-xl shadow-emerald-950/5 backdrop-blur" style="height: calc(100dvh - 8rem);">
            <header class="shrink-0 border-b border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-sky-50/60 p-5 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button type="button" wire:click="closeDetail" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-bold text-stone-600 transition hover:bg-white hover:text-emerald-700 hover:shadow-sm"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Kartu Keluarga</button>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-workflow-status :status="$detailCard->status" context="family_card_verification" :label="$detailCard->status === 'ACTIVE' ? 'Aktif' : 'Tidak aktif'" />
                        @if($canUpdate)<x-button variant="secondary" size="sm" wire:click="openEdit('{{ $detailCard->uid }}')"><x-icon name="pencil" class="h-4 w-4" /> Edit KK</x-button>@endif
                        @if($canUpdate && $detailCard->members->count() > 1)<x-button variant="warning" size="sm" wire:click="openSplit"><x-icon name="family" class="h-4 w-4" /> Pecah KK</x-button>@endif
                        @if($canCreate || $canUpdate)<x-button variant="primary" size="sm" wire:click="openAddMember"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Anggota</x-button>@endif
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Detail Kartu Keluarga</p><div class="mt-1 flex items-center gap-2"><h2 class="text-2xl font-bold tabular-nums text-stone-900">{{ $identifiersRevealed ? $detailCard->number : \App\Support\SensitiveData::maskIdentifier($detailCard->number) }}</h2><button type="button" wire:click="toggleIdentifiers('{{ $detailCard->uid }}')" class="grid h-8 w-8 place-items-center rounded-xl text-stone-400 hover:bg-white hover:text-emerald-700" aria-label="{{ $identifiersRevealed ? 'Sembunyikan nomor KK dan NIK' : 'Tampilkan nomor KK dan NIK' }}"><x-icon :name="$identifiersRevealed ? 'eye-off' : 'eye'" class="h-4 w-4" /></button></div><p class="mt-1 text-sm text-stone-500">{{ $detailCard->head?->full_name ?? 'Kepala keluarga belum ditentukan' }} · {{ $detailCard->members->count() }} anggota</p></div>
                    <div class="text-sm text-stone-500"><p>{{ $detailCard->village?->name ?? '-' }}{{ $detailCard->hamlet ? ' · '.$detailCard->hamlet->name : '' }}</p><p class="mt-1">{{ $detailCard->neighborhoodUnit ? 'RT '.$detailCard->neighborhoodUnit->rt.' / RW '.$detailCard->neighborhoodUnit->rw : 'RT/RW belum ditentukan' }}</p></div>
                </div>
            </header>

            <nav class="shrink-0 overflow-x-auto border-b border-stone-100 bg-white px-4 sm:px-6" aria-label="Bagian detail Kartu Keluarga"><div class="flex min-w-max gap-1">@foreach($detailTabs as $tab => $tabData)<button type="button" wire:click="selectDetailTab('{{ $tab }}')" class="inline-flex items-center gap-2 border-b-2 px-3 py-4 text-sm font-bold transition {{ $detailTab === $tab ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-stone-500 hover:border-stone-200 hover:text-stone-800' }}"><x-icon :name="$tabData['icon']" class="h-4 w-4" /> {{ $tabData['label'] }}</button>@endforeach</div></nav>

            <div class="min-h-0 flex-1 overflow-y-auto p-5 sm:p-7">
                @if($detailTab === 'summary')
                    <div class="grid gap-4 lg:grid-cols-3">
                        <article class="rounded-3xl border border-emerald-100 bg-emerald-50/50 p-5 lg:col-span-2"><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Alamat Keluarga</p><p class="mt-2 text-lg font-bold leading-7 text-stone-900">{{ $detailCard->address }}</p><p class="mt-2 text-sm text-stone-500">{{ collect([$detailCard->hamlet?->name, $detailCard->village?->name, $detailCard->village?->district?->name, $detailCard->village?->district?->regency?->name])->filter()->implode(', ') }}</p></article>
                        <button type="button" wire:click="selectDetailTab('identity')" class="rounded-3xl border border-sky-100 bg-sky-50/60 p-5 text-left"><p class="text-xs font-bold uppercase tracking-wide text-sky-700">Lokasi Rumah</p><p class="mt-2 text-lg font-bold text-stone-900">{{ $currentLocation ? 'Titik telah tercatat' : 'Belum dipetakan' }}</p><p class="mt-2 text-sm text-stone-500">{{ $currentLocation ? $currentLocation->latitude.', '.$currentLocation->longitude : 'Buka Identitas & Lokasi untuk memilih titik.' }}</p></button>
                    </div>
                    <div class="mt-6 flex items-center justify-between gap-3"><div><h3 class="font-bold text-stone-900">Anggota Keluarga</h3><p class="mt-1 text-sm text-stone-500">{{ $detailCard->members->count() }} orang terhubung dengan KK ini.</p></div><x-button variant="soft" size="sm" wire:click="selectDetailTab('members')">Lihat Semua</x-button></div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@forelse($detailCard->members->take(6) as $member)<article class="rounded-2xl border border-stone-100 p-4"><p class="font-bold text-stone-800">{{ $member->full_name }}</p><p class="mt-1 text-xs tabular-nums text-stone-400">{{ $identifiersRevealed ? $member->nik : \App\Support\SensitiveData::maskIdentifier($member->nik) }}</p><p class="mt-2 text-sm text-stone-500">{{ $relationshipOptions[$member->family_relationship] ?? str($member->family_relationship)->headline() }}</p></article>@empty<div class="rounded-2xl border border-dashed border-stone-200 p-6 text-sm text-stone-400">Belum ada anggota.</div>@endforelse</div>
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3"><div><h3 class="font-bold text-stone-900">Data Dasar Keluarga</h3><p class="mt-1 text-sm text-stone-500">Profil sosial ekonomi hasil pendataan terbaru.</p></div>@if($canCreate || $canUpdate)<x-button variant="soft" size="sm" wire:click="openSocioeconomicProfile">{{ $latestProfile ? 'Perbarui Data Dasar' : 'Isi Data Dasar' }}</x-button>@endif</div>
                    @if($latestProfile)<div class="mt-3 rounded-2xl border {{ $profileExpired ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-100 bg-emerald-50/60' }} p-4"><p class="font-bold text-stone-800">Pendataan {{ $latestProfile->assessed_at->format('d/m/Y') }} · Versi {{ $latestProfile->version }}</p><div class="mt-4 grid gap-3 text-sm sm:grid-cols-3"><p><span class="block text-xs font-bold uppercase text-stone-400">Penghasilan/bulan</span>{{ $latestProfile->monthly_income !== null ? 'Rp '.number_format($latestProfile->monthly_income, 0, ',', '.') : '-' }}</p><p><span class="block text-xs font-bold uppercase text-stone-400">Pengeluaran/bulan</span>{{ $latestProfile->monthly_expense !== null ? 'Rp '.number_format($latestProfile->monthly_expense, 0, ',', '.') : '-' }}</p><p><span class="block text-xs font-bold uppercase text-stone-400">Berlaku sampai</span>{{ $latestProfile->valid_until?->format('d/m/Y') ?? 'Tidak dibatasi' }}</p></div></div>@else<div class="mt-3 rounded-2xl border border-dashed border-amber-200 bg-amber-50/60 p-4 text-sm text-amber-800"><p class="font-bold">Data dasar keluarga belum tersedia</p><p class="mt-1">Lengkapi kondisi sosial ekonomi sebagai bukti pendukung pendataan keluarga.</p></div>@endif
                    @if($detailCard->documents->isNotEmpty())<div class="mt-6 flex items-center justify-between gap-3"><div><h3 class="font-bold text-stone-900">Dokumen Resmi</h3><p class="mt-1 text-sm text-stone-500">Dokumen KK terbaru dari Dukcapil.</p></div><x-button variant="soft" size="sm" wire:click="selectDetailTab('documents')">Lihat Dokumen</x-button></div><div class="mt-3 space-y-2">@foreach($detailCard->documents->take(2) as $document)<article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4"><div><p class="font-bold text-stone-800">{{ $document->reference_number ?: 'Dokumen KK Dukcapil' }}</p><p class="mt-1 text-xs text-stone-400">Terbit {{ $document->issued_date->format('d/m/Y') }} · {{ $document->issuer_name }}</p></div><div class="flex items-center gap-2"><x-workflow-status :status="$document->verification_status" context="family_card_verification" :label="$document->verification_status === 'VERIFIED' ? 'Terverifikasi' : 'Menunggu verifikasi'" />@if($document->verification_status === 'PENDING' && $canVerify)<x-button size="sm" wire:click="verifyDocument('{{ $document->uid }}')">Verifikasi</x-button>@endif</div></article>@endforeach</div>@endif
                @elseif($detailTab === 'identity')
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Identitas & Lokasi Rumah</h3><p class="mt-1 text-sm text-stone-500">Alamat administratif dan titik koordinat privat keluarga.</p></div>@if($canManageLocation)<x-button wire:click="openLocationForm"><x-icon name="map" class="h-4 w-4" /> {{ $currentLocation ? 'Perbarui Titik' : 'Pilih Titik Rumah' }}</x-button>@endif</div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-[1fr_1.4fr]"><article class="rounded-3xl border border-stone-100 p-5"><dl class="space-y-4 text-sm"><div><dt class="text-xs font-bold uppercase text-stone-400">Alamat</dt><dd class="mt-1 font-semibold leading-6 text-stone-800">{{ $detailCard->address }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Dusun · RT/RW</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detailCard->hamlet?->name ?? '-' }} · {{ $detailCard->neighborhoodUnit ? 'RT '.$detailCard->neighborhoodUnit->rt.' / RW '.$detailCard->neighborhoodUnit->rw : '-' }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Desa · Kecamatan</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detailCard->village?->name ?? '-' }} · {{ $detailCard->village?->district?->name ?? '-' }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Kabupaten · Provinsi</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detailCard->village?->district?->regency?->name ?? '-' }} · {{ $detailCard->village?->district?->regency?->province?->name ?? '-' }}</dd></div><div><dt class="text-xs font-bold uppercase text-stone-400">Kode Pos · Tanggal terbit</dt><dd class="mt-1 font-semibold text-stone-800">{{ $detailCard->postal_code ?: '-' }} · {{ $detailCard->issued_date?->format('d/m/Y') ?? '-' }}</dd></div></dl></article>
                        <div>@if($currentLocation)<div wire:key="family-card-map-{{ $currentLocation->uid }}" x-data="leafletCoordinatePicker({ latitude: {{ Illuminate\Support\Js::from($currentLocation->latitude) }}, longitude: {{ Illuminate\Support\Js::from($currentLocation->longitude) }}, editable: false, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-3xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[26rem] w-full bg-stone-100"></div></div><div class="mt-3 grid gap-3 sm:grid-cols-2"><div class="rounded-2xl bg-stone-50 p-3"><p class="text-xs text-stone-400">Latitude</p><p class="mt-1 font-mono text-sm font-bold">{{ $currentLocation->latitude }}</p></div><div class="rounded-2xl bg-stone-50 p-3"><p class="text-xs text-stone-400">Longitude</p><p class="mt-1 font-mono text-sm font-bold">{{ $currentLocation->longitude }}</p></div></div>@else<div class="grid h-[26rem] place-items-center rounded-3xl border border-dashed border-stone-200 bg-stone-50/60 p-8 text-center"><div><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="map" class="h-6 w-6" /></span><p class="mt-4 font-bold text-stone-800">Titik rumah belum tercatat</p><p class="mt-1 text-sm text-stone-500">Pilih titik rumah untuk mencatat koordinat privat keluarga.</p>@if($canManageLocation)<x-button wire:click="openLocationForm" class="mt-4">Pilih Titik Rumah</x-button>@endif</div></div>@endif</div></div>
                    <div class="mt-6"><h4 class="font-bold text-stone-900">Riwayat Koordinat</h4><div class="mt-3 space-y-2">@forelse($detailCard->locations as $location)<article class="rounded-2xl border border-stone-100 p-4 text-sm"><div class="flex flex-wrap justify-between gap-2"><span class="font-bold text-stone-800">{{ $location->is_current ? 'Titik aktif' : 'Versi sebelumnya' }} · {{ $location->latitude }}, {{ $location->longitude }}</span><span class="text-xs text-stone-400">{{ \App\Support\LocalTime::format($location->recorded_at, 'd M Y, H:i') }}</span></div><p class="mt-1 text-xs text-stone-500">Dicatat oleh {{ $location->recorder?->name ?? 'Sistem' }}</p></article>@empty<p class="rounded-2xl bg-stone-50 p-5 text-sm text-stone-400">Belum ada riwayat koordinat.</p>@endforelse</div></div>
                @elseif($detailTab === 'members')
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Anggota Keluarga ({{ $detailCard->members->count() }})</h3><p class="mt-1 text-sm text-stone-500">Penduduk yang terhubung dengan nomor KK ini.</p></div>@if($canCreate || $canUpdate)<x-button wire:click="openAddMember"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Anggota</x-button>@endif</div>
                    <div class="mt-5 overflow-x-auto rounded-2xl border border-stone-100"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs font-bold uppercase tracking-wide text-stone-500"><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIK</th><th class="px-4 py-3">Hubungan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody>@forelse($detailCard->members as $member)<tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/40"><td class="px-4 py-3 font-semibold text-stone-800">{{ $member->full_name }}</td><td class="px-4 py-3 tabular-nums text-stone-600">{{ $identifiersRevealed ? $member->nik : \App\Support\SensitiveData::maskIdentifier($member->nik) }}</td><td class="px-4 py-3 text-stone-600">{{ $relationshipOptions[$member->family_relationship] ?? str($member->family_relationship)->headline() }}</td><td class="px-4 py-3"><x-workflow-status :status="$member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty() ? 'VERIFIED' : 'PENDING'" context="family_card_verification" :label="$member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty() ? 'Terverifikasi' : 'Menunggu verifikasi'" /></td><td class="px-4 py-3 text-right">@if($canUpdate && $member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty())<x-button variant="soft" size="sm" wire:click="openManageMember('{{ $member->uid }}')">Kelola</x-button>@else<span class="text-xs text-stone-300">—</span>@endif</td></tr>@empty<tr><td colspan="5" class="px-4 py-12 text-center text-stone-400">Belum ada anggota.</td></tr>@endforelse</tbody></table></div>
                @elseif($detailTab === 'socioeconomic')
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Data Dasar Keluarga</h3><p class="mt-1 text-sm text-stone-500">Kondisi sosial ekonomi sebagai bukti pendukung, bukan penetapan status kemiskinan.</p></div>@if($canCreate || $canUpdate)<x-button wire:click="openSocioeconomicProfile"><x-icon name="pencil" class="h-4 w-4" /> {{ $latestProfile ? 'Perbarui Data Dasar' : 'Isi Data Dasar' }}</x-button>@endif</div>
                    @if($latestProfile)<article class="mt-5 rounded-3xl border {{ $profileExpired ? 'border-amber-200 bg-amber-50/60' : 'border-emerald-100 bg-emerald-50/50' }} p-5"><div class="flex flex-wrap justify-between gap-3"><div><p class="font-bold text-stone-900">Pendataan {{ $latestProfile->assessed_at->format('d/m/Y') }} · Versi {{ $latestProfile->version }}</p><p class="mt-1 text-sm text-stone-500">{{ $latestProfile->source }} · {{ $latestProfile->creator?->name ?? $latestProfile->enumerator_name ?? 'Petugas desa' }}</p></div><span class="h-fit rounded-full px-3 py-1 text-xs font-bold {{ $profileExpired ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $profileExpired ? 'Perlu diperbarui' : 'Data terbaru' }}</span></div><dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">@foreach([['Anggota',$latestProfile->family_size.' orang'],['Penghasilan/bulan',$latestProfile->monthly_income !== null ? 'Rp '.number_format($latestProfile->monthly_income,0,',','.') : '-'],['Pengeluaran/bulan',$latestProfile->monthly_expense !== null ? 'Rp '.number_format($latestProfile->monthly_expense,0,',','.') : '-'],['Status hunian',str($latestProfile->dwelling_status)->headline()],['Sumber air',str($latestProfile->drinking_water_source)->headline()],['Sanitasi',str($latestProfile->sanitation)->headline()],['Listrik',str($latestProfile->electricity_source)->headline()],['Bahan bakar',$latestProfile->cooking_fuel ?: '-']] as [$label,$value])<div><dt class="text-xs font-bold uppercase text-stone-400">{{ $label }}</dt><dd class="mt-1 font-semibold text-stone-800">{{ $value }}</dd></div>@endforeach</dl>@if($latestProfile->asset_notes || $latestProfile->social_assistance_notes || $latestProfile->health_notes)<div class="mt-5 grid gap-3 lg:grid-cols-3">@foreach([['Aset',$latestProfile->asset_notes],['Bantuan Sosial',$latestProfile->social_assistance_notes],['Kesehatan',$latestProfile->health_notes]] as [$label,$value])<div class="rounded-2xl bg-white/70 p-4"><p class="text-xs font-bold uppercase text-stone-400">{{ $label }}</p><p class="mt-2 text-sm leading-6 text-stone-700">{{ $value ?: '-' }}</p></div>@endforeach</div>@endif</article>@if($detailCard->socioeconomicProfiles->count() > 1)<div class="mt-5"><h4 class="font-bold text-stone-900">Riwayat pendataan ({{ $detailCard->socioeconomicProfiles->count() }})</h4><div class="mt-3 space-y-2">@foreach($detailCard->socioeconomicProfiles as $profile)<div class="flex flex-wrap justify-between gap-2 rounded-2xl border border-stone-100 p-4 text-sm"><span class="font-bold text-stone-700">Versi {{ $profile->version }} · {{ $profile->assessed_at->format('d/m/Y') }}</span><span class="text-stone-500">{{ $profile->source }} · {{ $profile->creator?->name ?? 'Petugas desa' }}</span></div>@endforeach</div></div>@endif @else<div class="mt-6 rounded-3xl border border-dashed border-amber-200 bg-amber-50/60 p-10 text-center text-amber-800"><p class="font-bold">Data dasar keluarga belum tersedia</p><p class="mt-1 text-sm">Isi profil sosial ekonomi untuk melengkapi pendataan keluarga.</p></div>@endif
                    @php
                        $currentDecile = $detailCard->decileRecords->firstWhere('status', 'VERIFIED');
                        $pendingDeciles = $detailCard->decileRecords->where('status', 'PENDING')->count();
                    @endphp
                    <section class="mt-8 overflow-hidden rounded-3xl border border-stone-200 bg-white">
                        <header class="flex flex-col gap-4 border-b border-stone-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon name="chart" class="h-5 w-5" /></span>
                                <div><h3 class="text-lg font-bold text-stone-900">Desil Keluarga</h3><p class="mt-1 max-w-xl text-sm leading-6 text-stone-500">Nilai dari sumber resmi. Catatan digunakan sebagai acuan setelah diverifikasi petugas desa.</p></div>
                            </div>
                            @if($canUpdate)<x-button wire:click="openDecileModal" class="shrink-0"><x-icon name="file-plus" class="h-4 w-4" /> Catat Desil</x-button>@endif
                        </header>
                        <div class="space-y-6 p-4 sm:p-5">
                            <div class="overflow-hidden rounded-2xl border {{ $currentDecile ? 'border-emerald-100 bg-emerald-50/40' : 'border-stone-200 bg-stone-50/70' }}">
                                <div class="flex items-start gap-4 p-4 sm:p-5">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $currentDecile ? 'bg-emerald-100 text-emerald-700' : 'bg-white text-stone-400 ring-1 ring-stone-200' }}"><x-icon :name="$currentDecile ? 'shield' : ($pendingDeciles ? 'clock' : 'file')" class="h-6 w-6" /></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Desil terverifikasi terbaru</p>
                                        <p class="mt-2 text-xl font-bold text-stone-900">{{ $currentDecile ? ($currentDecile->value_type === 'DECILE' ? 'Desil '.$currentDecile->decile : 'Di luar cakupan 1–10') : ($pendingDeciles ? 'Belum ada desil terverifikasi' : 'Belum ada catatan desil terverifikasi') }}</p>
                                        @if($currentDecile)
                                            <p class="mt-2 break-words text-sm text-stone-600">{{ $currentDecile->source_name }} · {{ $currentDecile->source_period }}</p>
                                            <p class="mt-1 text-xs leading-5 text-stone-500">Tanggal rujukan {{ $currentDecile->source_date->format('d/m/Y') }} · Diverifikasi oleh {{ $currentDecile->reviewer?->name ?? 'petugas berwenang' }}</p>
                                        @elseif($pendingDeciles)
                                            <p class="mt-2 text-sm leading-6 text-stone-500">Catatan sudah diajukan. Nilai desil akan tampil di sini setelah pemeriksaan selesai.</p>
                                        @else
                                            <p class="mt-2 text-sm leading-6 text-stone-500">Catat desil sesuai sumber resmi dan unggah PDF bukti untuk diajukan ke petugas verifikasi desa.</p>
                                        @endif
                                    </div>
                                </div>
                                @if($pendingDeciles)
                                    <div class="flex items-start gap-2 border-t border-amber-100 bg-amber-50/70 px-4 py-3 text-sm leading-6 text-amber-900 sm:px-5">
                                        <x-icon name="clock" class="mt-1 h-4 w-4 shrink-0" />
                                        <p><span class="font-semibold">{{ $pendingDeciles }} catatan menunggu verifikasi.</span> Catatan yang belum diverifikasi belum menjadi acuan desil keluarga.</p>
                                    </div>
                                @endif
                            </div>
                            @if($detailCard->decileRecords->isNotEmpty())
                                <div>
                                    <div class="mb-3 flex items-center justify-between gap-3"><h4 class="text-sm font-bold text-stone-800">Riwayat catatan desil</h4><span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-500">{{ $detailCard->decileRecords->count() }} catatan</span></div>
                                    <div class="space-y-3">
                                        @foreach($detailCard->decileRecords as $record)
                                            <article class="overflow-hidden rounded-2xl border border-stone-200">
                                                <div class="p-4">
                                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                        <div class="flex flex-wrap items-center gap-2"><p class="font-bold text-stone-900">{{ $record->value_type === 'DECILE' ? 'Desil '.$record->decile : 'Di luar cakupan 1–10' }}</p><x-workflow-status :status="$record->status" context="family_decile_verification" /></div>
                                                        <div class="flex shrink-0 gap-2">
                                                            <x-button variant="soft" size="sm" wire:click="openDecileDetail('{{ $record->uid }}')"><x-icon name="eye" class="h-4 w-4" /> Detail</x-button>
                                                            @if($canVerify && in_array($record->status, ['PENDING','VERIFIED']) && (int) $record->recorded_by !== (int) auth()->id())
                                                                <x-button variant="{{ $record->status === 'PENDING' ? 'primary' : 'soft' }}" size="sm" wire:click="openDecileReview('{{ $record->uid }}')">{{ $record->status === 'VERIFIED' ? 'Batalkan' : 'Periksa' }}</x-button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                                        <div class="min-w-0"><dt class="text-xs font-medium text-stone-500">Sumber rujukan</dt><dd class="mt-1 break-words font-semibold text-stone-700">{{ $record->source_name }} · {{ $record->source_period }}</dd></div>
                                                        <div><dt class="text-xs font-medium text-stone-500">Tanggal rujukan</dt><dd class="mt-1 font-semibold text-stone-700">{{ $record->source_date->format('d/m/Y') }}</dd></div>
                                                        <div class="min-w-0"><dt class="text-xs font-medium text-stone-500">Dicatat oleh</dt><dd class="mt-1 break-words font-semibold text-stone-700">{{ $record->recorder?->name ?? 'petugas desa' }}</dd></div>
                                                        <div class="min-w-0"><dt class="text-xs font-medium text-stone-500">{{ $record->status === 'PENDING' ? 'Menunggu pemeriksaan' : 'Diperiksa oleh' }}</dt><dd class="mt-1 break-words font-semibold text-stone-700">{{ $record->status === 'PENDING' ? 'Kasi Pemerintahan / petugas verifikasi desa' : ($record->reviewer?->name ?? '—') }}</dd></div>
                                                    </dl>
                                                </div>
                                                @if($record->status === 'PENDING')
                                                    <div class="flex items-start gap-2 border-t border-stone-100 bg-stone-50 px-4 py-3 text-xs leading-5 text-stone-600">
                                                        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                                                        <div>
                                                            <p>Menunggu verifikasi oleh Kasi Pemerintahan atau petugas verifikasi desa yang berwenang.</p>
                                                            <p class="mt-1 font-semibold">
                                                                @if((int) $record->recorded_by === (int) auth()->id())
                                                                    Anda mencatat data ini. Verifikasi harus dilakukan oleh petugas lain.
                                                                @else
                                                                    Pemeriksa harus berbeda dari pencatat dan memiliki akses ke desa keluarga ini.
                                                                @endif
                                                            </p>
                                                        </div>
                                                    </div>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            <p class="flex items-start gap-2 text-xs leading-5 text-stone-500"><x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" /><span>Desil dicatat dari rujukan pemerintah dan tidak dihitung dari penghasilan yang diisi di aplikasi. Penetapan penduduk miskin dikelola melalui Data Khusus.</span></p>
                        </div>
                    </section>
                @elseif($detailTab === 'documents')
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Dokumen Resmi Dukcapil</h3><p class="mt-1 text-sm text-stone-500">PDF disimpan privat dan dapat dibuka setelah diverifikasi.</p></div>@if($canUpdate)<x-button wire:click="openDocumentUpload"><x-icon name="file-plus" class="h-4 w-4" /> Unggah PDF Dukcapil</x-button>@endif</div><div class="mt-5 space-y-3">@forelse($detailCard->documents as $document)<article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4"><div><p class="font-bold text-stone-800">Terbit {{ $document->issued_date->format('d/m/Y') }} · {{ $document->issuer_name }}</p><p class="mt-1 text-xs text-stone-400">{{ $document->reference_number ?: 'Tanpa nomor referensi' }} · diunggah {{ $document->uploader?->name }}</p></div><div class="flex items-center gap-2"><x-workflow-status :status="$document->verification_status" context="family_card_verification" :label="$document->verification_status === 'VERIFIED' ? 'Terverifikasi' : 'Menunggu verifikasi'" />@if($document->verification_status === 'VERIFIED')<x-button variant="soft" size="sm" :href="route('family-cards.documents.show', $document->uid)" target="_blank">Lihat PDF</x-button>@elseif($canVerify)<x-button size="sm" wire:click="verifyDocument('{{ $document->uid }}')">Verifikasi</x-button>@endif</div></article>@empty<div class="rounded-3xl border border-dashed border-stone-200 p-10 text-center text-stone-400">Belum ada PDF resmi Dukcapil.</div>@endforelse</div>
                @else
                    <div><h3 class="text-lg font-bold text-stone-900">Riwayat Keluarga</h3><p class="mt-1 text-sm text-stone-500">Jejak pendataan sosial ekonomi, koordinat, dan dokumen resmi.</p></div><div class="mt-5 space-y-3">@foreach($detailCard->socioeconomicProfiles as $profile)<article class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4"><p class="font-bold text-stone-800">Data Dasar Keluarga · Versi {{ $profile->version }}</p><p class="mt-1 text-sm text-stone-500">Pendataan {{ $profile->assessed_at->format('d/m/Y') }} oleh {{ $profile->creator?->name ?? $profile->enumerator_name ?? 'Petugas desa' }}</p></article>@endforeach @foreach($detailCard->locations as $location)<article class="rounded-2xl border border-sky-100 bg-sky-50/40 p-4"><p class="font-bold text-stone-800">Koordinat rumah {{ $location->is_current ? 'aktif' : 'diperbarui' }}</p><p class="mt-1 text-sm text-stone-500">{{ $location->latitude }}, {{ $location->longitude }} · {{ \App\Support\LocalTime::format($location->recorded_at, 'd/m/Y H:i') }}</p></article>@endforeach @foreach($detailCard->documents as $document)<article class="rounded-2xl border border-stone-100 p-4"><p class="font-bold text-stone-800">Dokumen Dukcapil · {{ $document->verification_status === 'VERIFIED' ? 'Terverifikasi' : 'Menunggu verifikasi' }}</p><p class="mt-1 text-sm text-stone-500">{{ $document->reference_number ?: 'Tanpa nomor referensi' }} · {{ $document->issued_date->format('d/m/Y') }}</p></article>@endforeach @if($detailCard->socioeconomicProfiles->isEmpty() && $detailCard->locations->isEmpty() && $detailCard->documents->isEmpty())<div class="rounded-3xl border border-dashed border-stone-200 p-10 text-center text-stone-400">Belum ada riwayat tambahan untuk keluarga ini.</div>@endif</div>
                @endif
            </div>
        </section>
    @endif

    @if ($socioeconomicModalOpen && $detailCard)
        <x-modal maxWidth="max-w-4xl">
            <form wire:submit="saveSocioeconomicProfile">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Profil Sosial Ekonomi</p><h3 class="mt-1 text-xl font-bold text-stone-900">Data Dasar Keluarga</h3><p class="mt-1 text-sm text-stone-500">KK {{ $detailCard->number }} · Setiap penyimpanan membuat versi pendataan baru.</p></div><button type="button" wire:click="closeSocioeconomicProfile" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div>
                <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    @if($errors->any())<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Data dasar belum dapat disimpan</p><ul class="mt-2 list-disc space-y-1 pl-5">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><h4 class="mb-4 font-bold text-stone-800">Informasi Pendataan</h4><div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Pendataan</span><x-input type="date" wire:model="socioeconomicForm.assessed_at" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Berlaku Sampai</span><x-input type="date" wire:model="socioeconomicForm.valid_until" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Sumber Data</span><x-input wire:model="socioeconomicForm.source" placeholder="Pendataan Desa" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Petugas Lapangan</span><x-input wire:model="socioeconomicForm.enumerator_name" /></label></div></section>
                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><h4 class="mb-4 font-bold text-stone-800">Ekonomi Keluarga</h4><div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Penghasilan per Bulan</span><x-input type="number" min="0" wire:model="socioeconomicForm.monthly_income" placeholder="Rupiah" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Pengeluaran per Bulan</span><x-input type="number" min="0" wire:model="socioeconomicForm.monthly_expense" placeholder="Rupiah" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Aset Produktif/Kendaraan</span><x-textarea rows="2" wire:model="socioeconomicForm.asset_notes" placeholder="Tanah, ternak, kendaraan, alat usaha, atau tidak ada" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Bantuan Sosial yang Diterima</span><x-textarea rows="2" wire:model="socioeconomicForm.social_assistance_notes" placeholder="PKH, BPNT, BLT, atau tidak ada" /></label></div></section>
                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><h4 class="mb-4 font-bold text-stone-800">Kondisi Hunian dan Utilitas</h4><div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Status Hunian</span><x-select wire:model="socioeconomicForm.dwelling_status">@foreach($socioeconomicOptions['dwelling'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Sumber Air Minum</span><x-select wire:model="socioeconomicForm.drinking_water_source">@foreach($socioeconomicOptions['water'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Sanitasi</span><x-select wire:model="socioeconomicForm.sanitation">@foreach($socioeconomicOptions['sanitation'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Sumber Listrik</span><x-select wire:model="socioeconomicForm.electricity_source">@foreach($socioeconomicOptions['electricity'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Material Lantai</span><x-input wire:model="socioeconomicForm.floor_material" placeholder="Tanah, semen, keramik..." /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Material Dinding</span><x-input wire:model="socioeconomicForm.wall_material" placeholder="Bambu, kayu, tembok..." /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Material Atap</span><x-input wire:model="socioeconomicForm.roof_material" placeholder="Rumbia, seng, genteng..." /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Bahan Bakar Memasak</span><x-input wire:model="socioeconomicForm.cooking_fuel" placeholder="Kayu bakar, LPG, listrik..." /></label></div></section>
                    <section class="rounded-3xl border border-stone-100 p-4 sm:p-5"><h4 class="mb-4 font-bold text-stone-800">Kesehatan dan Catatan</h4><div class="grid gap-4"><label><span class="mb-2 block text-sm font-bold text-stone-700">Kondisi/Kebutuhan Kesehatan Keluarga</span><x-textarea rows="2" wire:model="socioeconomicForm.health_notes" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Tambahan</span><x-textarea rows="2" wire:model="socioeconomicForm.notes" /></label></div></section>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5"><p class="text-xs text-stone-400">Data ini menjadi bukti pendukung. Status kemiskinan tetap ditetapkan melalui Data Khusus.</p><div class="flex gap-3"><x-button variant="secondary" wire:click="closeSocioeconomicProfile">Batal</x-button><x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveSocioeconomicProfile">Simpan Data Dasar</x-button></div></div>
            </form>
        </x-modal>
    @endif

    @if ($decileModalOpen && $detailCard)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="saveDecile" class="flex max-h-[calc(100dvh-2rem)] min-h-0 flex-col overflow-hidden"
                x-data="{ uploading: false, uploadFailed: false, progress: 0 }"
                x-on:livewire-upload-start="uploading = true; uploadFailed = false; progress = 0"
                x-on:livewire-upload-progress="progress = $event.detail.progress"
                x-on:livewire-upload-finish="uploading = false"
                x-on:livewire-upload-error="uploading = false; uploadFailed = true"
                x-on:livewire-upload-cancel="uploading = false; uploadFailed = true">
                <div class="flex items-center justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Kependudukan</p><h3 class="mt-1 text-xl font-bold text-stone-900">Catat Desil Keluarga</h3></div><button type="button" wire:click="closeDecileModal" class="text-stone-400"><x-icon name="close" /></button></div>
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5">
                    <p class="rounded-2xl bg-amber-50 p-3 text-sm text-amber-900">Masukkan nilai sesuai rujukan resmi. Desil tidak dihitung dari penghasilan keluarga.</p>
                    <section class="rounded-2xl border border-stone-100 p-4"><h4 class="mb-4 text-sm font-bold text-stone-800">Nilai desil</h4><div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis catatan</span><x-select wire:model.live="decileForm.value_type"><option value="DECILE">Desil 1–10</option><option value="OUT_OF_SCOPE">Di luar cakupan 1–10</option></x-select></label>
                        @if(($decileForm['value_type'] ?? 'DECILE') === 'DECILE')<label><span class="mb-2 block text-sm font-bold text-stone-700">Desil</span><x-select wire:model="decileForm.decile"><option value="">Pilih desil</option>@foreach(range(1, 10) as $number)<option value="{{ $number }}">Desil {{ $number }}</option>@endforeach</x-select>@error('decileForm.decile')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endif
                    </div></section>
                    <section class="rounded-2xl border border-stone-100 p-4"><h4 class="mb-4 text-sm font-bold text-stone-800">Sumber rujukan</h4><div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis sumber</span><x-select wire:model="decileForm.source_type"><option value="DTSEN">DTSEN</option><option value="OFFICIAL_DOCUMENT">Dokumen resmi lain</option></x-select></label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Instansi atau nama sumber</span><x-input wire:model="decileForm.source_name" />@error('decileForm.source_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Versi atau periode sumber</span><x-input wire:model="decileForm.source_period" placeholder="Contoh: 2026 versi 3" />@error('decileForm.source_period')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor referensi</span><x-input wire:model="decileForm.reference_number" />@error('decileForm.reference_number')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal rujukan</span><x-input type="date" wire:model="decileForm.source_date" />@error('decileForm.source_date')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    </div></section>
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea rows="2" wire:model="decileForm.notes" /></label>
                    <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                        <label for="decile-evidence" class="mb-2 block text-sm font-bold text-stone-700">Bukti sumber</label>
                        <x-file-input id="decile-evidence" accept="application/pdf,.pdf" wire:model="decileEvidence" aria-describedby="decile-evidence-help decile-evidence-status" />
                        <p id="decile-evidence-help" class="mt-2 text-xs leading-5 text-stone-500">PDF maksimal 5 MB. Tunggu unggahan selesai sebelum menyimpan. Bukti disimpan secara privat.</p>
                        <div id="decile-evidence-status" class="mt-2 text-sm" role="status" aria-live="polite">
                            <p x-show="uploading" x-cloak class="font-semibold text-emerald-700">Mengunggah bukti… <span x-text="progress + '%'"></span></p>
                            <p x-show="uploadFailed" x-cloak class="font-semibold text-rose-600">Unggahan gagal. Pilih kembali PDF dan tunggu sampai selesai.</p>
                            @if($decileEvidence && ! $errors->has('decileEvidence'))
                                <p x-show="!uploading && !uploadFailed" class="flex min-w-0 items-center gap-2 font-semibold text-emerald-700"><x-icon name="check" class="h-4 w-4 shrink-0" /><span class="min-w-0 break-all">Siap disimpan: {{ $decileEvidence->getClientOriginalName() }}</span></p>
                            @endif
                        </div>
                        @error('decileEvidence')<p role="alert" class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    @if($errors->any())<p class="text-sm font-semibold text-rose-700">Periksa kembali data sumber dan nilai desil.</p>@endif
                </div>
                <div class="flex shrink-0 flex-col-reverse gap-3 border-t border-stone-100 p-5 sm:flex-row sm:justify-end"><x-button variant="secondary" wire:click="closeDecileModal">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="saveDecile,decileEvidence" x-bind:disabled="uploading || uploadFailed || !$wire.decileEvidence">Simpan Catatan</x-button></div>
            </form>
        </x-modal>
    @endif

    @if ($decileDetail)
        <x-modal maxWidth="max-w-xl">
            <div class="flex items-center justify-between border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-900">Detail Catatan Desil</h3><button type="button" wire:click="closeDecileDetail" class="text-stone-400"><x-icon name="close" /></button></div>
            <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2"><div><dt class="font-bold text-stone-500">Nilai</dt><dd>{{ $decileDetail->value_type === 'DECILE' ? 'Desil '.$decileDetail->decile : 'Di luar cakupan 1–10' }}</dd></div><div><dt class="font-bold text-stone-500">Status</dt><dd class="mt-1"><x-workflow-status :status="$decileDetail->status" context="family_decile_verification" /></dd></div><div><dt class="font-bold text-stone-500">Sumber</dt><dd>{{ $decileDetail->source_name }}</dd></div><div><dt class="font-bold text-stone-500">Periode</dt><dd>{{ $decileDetail->source_period }}</dd></div><div><dt class="font-bold text-stone-500">Referensi</dt><dd>{{ $decileDetail->reference_number }}</dd></div><div><dt class="font-bold text-stone-500">Tanggal rujukan</dt><dd>{{ $decileDetail->source_date->format('d/m/Y') }}</dd></div><div><dt class="font-bold text-stone-500">Pencatat</dt><dd>{{ $decileDetail->recorder?->name ?? '-' }}</dd></div><div><dt class="font-bold text-stone-500">Pemeriksa</dt><dd>{{ $decileDetail->reviewer?->name ?? '-' }}</dd></div>@if($decileDetail->voided_by)<div><dt class="font-bold text-stone-500">Pembatal</dt><dd>{{ $decileDetail->voider?->name ?? '-' }}</dd></div>@endif @if($decileDetail->notes)<div class="sm:col-span-2"><dt class="font-bold text-stone-500">Catatan</dt><dd>{{ $decileDetail->notes }}</dd></div>@endif @if($decileDetail->review_note)<div class="sm:col-span-2"><dt class="font-bold text-stone-500">Catatan pemeriksaan</dt><dd>{{ $decileDetail->review_note }}</dd></div>@endif @if($decileDetail->void_reason)<div class="sm:col-span-2"><dt class="font-bold text-stone-500">Alasan pembatalan</dt><dd>{{ $decileDetail->void_reason }}</dd></div>@endif</dl>
            @if($decileDetail->status === 'PENDING')
                <div class="mx-5 mb-4 rounded-2xl bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                    <p class="font-semibold">Menunggu verifikasi oleh Kasi Pemerintahan atau petugas verifikasi desa yang berwenang.</p>
                    <p class="mt-1">Pemeriksa harus berbeda dari pencatat. Catatan ini belum menjadi acuan desil keluarga.</p>
                </div>
            @endif
            <div class="px-5 pb-5"><x-button variant="soft" size="sm" :href="route('family-deciles.evidence', $decileDetail->uid)" target="_blank">Lihat PDF Bukti</x-button></div>
            <div class="flex justify-end border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDecileDetail">Tutup</x-button></div>
        </x-modal>
    @endif

    @if ($decileReview)
        <x-modal maxWidth="max-w-xl">
            <div class="flex items-center justify-between border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-900">Periksa Catatan Desil</h3><button type="button" wire:click="closeDecileReview" class="text-stone-400"><x-icon name="close" /></button></div>
            <div class="space-y-4 p-5"><p class="text-sm text-stone-700">{{ $decileReview->value_type === 'DECILE' ? 'Desil '.$decileReview->decile : 'Di luar cakupan 1–10' }} · {{ $decileReview->source_name }} · {{ $decileReview->source_period }} · {{ $decileReview->reference_number }}</p><x-button variant="soft" size="sm" :href="route('family-deciles.evidence', $decileReview->uid)" target="_blank">Lihat PDF Bukti</x-button><label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Alasan pemeriksaan</span><x-textarea rows="3" wire:model="decileReviewNote" placeholder="Wajib untuk penolakan atau pembatalan" />@error('decileReviewNote')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div>
            <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDecileReview">Batal</x-button>@if($decileReview->status === 'PENDING')<x-button variant="danger" wire:click="reviewDecile('REJECT')">Tolak</x-button><x-button wire:click="reviewDecile('VERIFY')">Verifikasi</x-button>@else<x-button variant="danger" wire:click="reviewDecile('VOID')">Batalkan Catatan</x-button>@endif</div>
        </x-modal>
    @endif

    @if ($splitModalOpen && $detailCard)
        @php
            $selectedSplitMembers = collect($splitForm['member_ids'] ?? [])->map(fn ($id) => (string) $id);
            $eligibleSplitMembers = $detailCard->members->filter(fn ($member) => $member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty() && $member->id !== $detailCard->head_resident_id);
        @endphp
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="saveSplit">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-amber-700">Pendataan Keluarga</p><h3 class="mt-1 text-xl font-bold text-stone-900">Pecah Kartu Keluarga</h3><p class="mt-1 text-sm text-stone-500">KK asal {{ $detailCard->number }}</p></div><button type="button" wire:click="closeSplitModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div>
                <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm leading-6 text-amber-900"><p class="font-bold">Pecah KK memindahkan data anggota secara langsung</p><p class="mt-1">Kepala KK asal tetap berada di KK lama. Pilih anggota yang akan dipindahkan dan tentukan salah satunya sebagai kepala KK baru.</p></div>
                    @error('splitForm')<p class="rounded-2xl bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor KK Baru</span><x-input wire:model="splitForm.number" inputmode="numeric" maxlength="16" placeholder="16 digit nomor KK" />@error('splitForm.number')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Diterbitkan</span><x-input type="date" wire:model="splitForm.issued_date" />@error('splitForm.issued_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Kode Pos</span><x-input wire:model="splitForm.postal_code" inputmode="numeric" maxlength="10" />@error('splitForm.postal_code')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat KK Baru</span><x-textarea rows="2" wire:model="splitForm.address" />@error('splitForm.address')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    </div>
                    <div><p class="text-sm font-bold text-stone-700">Anggota yang Dipindahkan</p><p class="mt-1 text-xs text-stone-400">Kepala KK asal dan anggota yang masih menunggu verifikasi tidak dapat dipilih.</p><div class="mt-3 grid gap-2 sm:grid-cols-2">@forelse($eligibleSplitMembers as $member)<label class="flex cursor-pointer items-center gap-3 rounded-2xl border p-3 transition {{ $selectedSplitMembers->contains((string) $member->id) ? 'border-emerald-300 bg-emerald-50' : 'border-stone-200 hover:bg-stone-50' }}"><input type="checkbox" wire:model.live="splitForm.member_ids" value="{{ $member->id }}" class="rounded border-stone-300 text-emerald-600"><span><span class="block text-sm font-bold text-stone-800">{{ $member->full_name }}</span><span class="text-xs tabular-nums text-stone-400">{{ $member->nik }} · {{ $relationshipOptions[$member->family_relationship] ?? str($member->family_relationship)->headline() }}</span></span></label>@empty<div class="sm:col-span-2 rounded-2xl border border-dashed border-stone-200 p-5 text-center text-sm text-stone-400">Tidak ada anggota yang dapat dipindahkan.</div>@endforelse</div>@error('splitForm.member_ids')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror @error('splitForm.member_ids.*')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Kepala KK Baru</span><x-select wire:model="splitForm.head_resident_id"><option value="">Pilih dari anggota yang dipindahkan</option>@foreach($eligibleSplitMembers->filter(fn ($member) => $selectedSplitMembers->contains((string) $member->id)) as $member)<option value="{{ $member->id }}">{{ $member->full_name }} · {{ $member->nik }}</option>@endforeach</x-select>@error('splitForm.head_resident_id')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeSplitModal">Batal</x-button><x-button type="submit" variant="primary"><x-icon name="family" class="h-4 w-4" /> Proses Pecah KK</x-button></div>
            </form>
        </x-modal>
    @endif

    @if ($memberModalOpen && $detailCard)
        <x-modal maxWidth="max-w-2xl">
            <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Kartu Keluarga {{ $detailCard->number }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $memberMode === 'manage' ? 'Kelola Anggota' : 'Tambah Anggota' }}</h3></div>
                <button type="button" wire:click="closeMemberModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button>
            </div>

            @if ($memberMode === 'choice')
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    @if($canCreate)<button type="button" wire:click="chooseMemberMode('new')" class="group rounded-3xl border border-stone-200 p-5 text-left transition hover:border-emerald-300 hover:bg-emerald-50"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-100 text-emerald-700"><x-icon name="file-plus" /></span><span class="mt-4 block font-bold text-stone-900">Penduduk Baru</span><span class="mt-1 block text-sm leading-6 text-stone-500">Masukkan identitas anggota baru. Nomor KK dan alamat terisi otomatis.</span></button>@endif
                    @if($canUpdate)<button type="button" wire:click="chooseMemberMode('existing')" class="group rounded-3xl border border-stone-200 p-5 text-left transition hover:border-sky-300 hover:bg-sky-50"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-sky-100 text-sky-700"><x-icon name="search" /></span><span class="mt-4 block font-bold text-stone-900">Penduduk Terdaftar</span><span class="mt-1 block text-sm leading-6 text-stone-500">Cari berdasarkan nama atau NIK, lalu pindahkan ke KK ini.</span></button>@endif
                </div>
            @elseif ($memberMode === 'new')
                <form wire:submit="saveMember">
                    <div class="max-h-[65vh] overflow-y-auto p-5 sm:p-6">
                        <div class="mb-5 rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800"><p class="font-bold">Data keluarga sudah terisi otomatis</p><p class="mt-1">No. KK {{ $detailCard->number }} · {{ $detailCard->address }}</p></div>
                        @error('memberForm')<p class="mb-4 rounded-2xl bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">NIK</span><x-input wire:model="memberForm.nik" inputmode="numeric" maxlength="16" />@error('memberForm.nik')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Lengkap</span><x-input wire:model="memberForm.full_name" />@error('memberForm.full_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Kelamin</span><x-select wire:model="memberForm.gender"><option value="">Pilih</option><option value="MALE">Laki-laki</option><option value="FEMALE">Perempuan</option></x-select>@error('memberForm.gender')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Keluarga</span><x-select wire:model="memberForm.family_relationship">@foreach($relationshipOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input wire:model="memberForm.birth_place" />@error('memberForm.birth_place')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="memberForm.birth_date" />@error('memberForm.birth_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Agama</span><x-select wire:model="memberForm.religion">@foreach($religionOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Perkawinan</span><x-select wire:model="memberForm.marital_status">@foreach($maritalStatusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pencatatan Perkawinan</span><x-select wire:model="memberForm.marriage_registration_status"><option value="NOT_APPLICABLE">Tidak Berlaku</option><option value="REGISTERED">Kawin Tercatat</option><option value="UNREGISTERED">Kawin Belum Tercatat</option></x-select></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pendidikan</span><x-select wire:model="memberForm.education"><option value="">Pilih</option>@foreach($educationOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('memberForm.education')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Pekerjaan</span><x-input wire:model="memberForm.occupation" />@error('memberForm.occupation')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        </div>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-stone-100 p-5">@if($canUpdate)<x-button variant="ghost" wire:click="chooseMemberMode('existing')">Pilih Penduduk Terdaftar</x-button>@else<span></span>@endif<div class="flex gap-3"><x-button variant="secondary" wire:click="closeMemberModal">Batal</x-button><x-button type="submit" variant="primary">Ajukan Anggota</x-button></div></div>
                </form>
            @elseif ($memberMode === 'existing')
                <form wire:submit="saveMember">
                    <div class="max-h-[65vh] overflow-y-auto p-5 sm:p-6">
                        @error('memberForm')<p class="mb-4 rounded-2xl bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
                        <label><span class="mb-2 block text-sm font-bold text-stone-700">Cari Nama atau NIK</span><x-input wire:model.live.debounce.300ms="memberSearch" placeholder="Ketik minimal 2 karakter..." /></label>
                        <div class="mt-4 space-y-2">
                            @forelse($memberCandidates as $candidate)
                                <label class="flex cursor-pointer items-center gap-3 rounded-2xl border p-3 transition {{ (string)$selectedResidentId === (string)$candidate['id'] ? 'border-emerald-300 bg-emerald-50' : 'border-stone-200 hover:bg-stone-50' }}"><input type="radio" wire:model="selectedResidentId" value="{{ $candidate['id'] }}" class="text-emerald-600"><span class="min-w-0 flex-1"><span class="block font-bold text-stone-800">{{ $candidate['name'] }}</span><span class="mt-0.5 block text-xs tabular-nums text-stone-500">NIK {{ $candidate['nik'] }} · KK asal {{ $candidate['family_card_number'] }}</span></span></label>
                            @empty
                                <div class="rounded-2xl bg-stone-50 px-4 py-8 text-center text-sm text-stone-400">{{ mb_strlen(trim($memberSearch)) < 2 ? 'Ketik nama atau NIK untuk mencari penduduk.' : 'Penduduk yang dapat dipindahkan tidak ditemukan.' }}</div>
                            @endforelse
                        </div>
                        @error('selectedResidentId')<span class="mt-2 block text-sm font-semibold text-rose-600">Pilih penduduk terlebih dahulu.</span>@enderror
                        <label class="mt-4 block"><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan di KK Tujuan</span><x-select wire:model="memberForm.family_relationship">@foreach($relationshipOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                        <p class="mt-4 rounded-2xl bg-amber-50 p-3 text-sm leading-6 text-amber-800">Penduduk tetap berada di KK asal sampai pemindahan disetujui oleh verifikator.</p>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-stone-100 p-5">@if($canCreate)<x-button variant="ghost" wire:click="chooseMemberMode('new')">Tambah Penduduk Baru</x-button>@else<span></span>@endif<div class="flex gap-3"><x-button variant="secondary" wire:click="closeMemberModal">Batal</x-button><x-button type="submit" variant="primary">Ajukan Pemindahan</x-button></div></div>
                </form>
            @elseif ($memberMode === 'manage')
                <form wire:submit="saveMember">
                    <div class="p-5 sm:p-6">
                        @error('memberForm')<p class="mb-4 rounded-2xl bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ $message }}</p>@enderror
                        <div class="grid gap-4">
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Hubungan Keluarga</span><x-select wire:model="memberForm.family_relationship">@foreach($relationshipOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select><p class="mt-1 text-xs text-stone-400">Pilih Kepala Keluarga untuk menjadikan anggota ini sebagai kepala KK setelah disetujui.</p></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Kartu Keluarga Tujuan</span><x-select wire:model="memberForm.target_card_uid">@foreach($targetCardOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select><p class="mt-1 text-xs text-stone-400">Biarkan KK saat ini jika hanya mengubah hubungan keluarga.</p></label>
                        </div>
                        <p class="mt-4 rounded-2xl bg-amber-50 p-3 text-sm leading-6 text-amber-800">Perubahan baru berlaku setelah proses verifikasi selesai.</p>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeMemberModal">Batal</x-button><x-button type="submit" variant="primary">Ajukan Perubahan</x-button></div>
                </form>
            @endif
        </x-modal>
    @endif

    @if ($documentModalOpen && $detailCard)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="saveDocument">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Dokumen Privat</p><h3 class="mt-1 text-xl font-bold text-stone-900">Unggah PDF Dukcapil</h3><p class="mt-1 text-sm text-stone-500">KK {{ $detailCard->number }}</p></div><button type="button" wire:click="closeDocumentModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div>
                <div class="max-h-[65vh] overflow-y-auto p-5 sm:p-6"><div class="mb-5 rounded-2xl bg-amber-50 p-4 text-sm leading-6 text-amber-800"><p class="font-bold">Dokumen harus berasal dari Dukcapil/SIAK</p><p>File akan disimpan di penyimpanan privat dan belum dapat diakses sebagai dokumen resmi sebelum diverifikasi.</p></div><div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Diterbitkan</span><x-input type="date" wire:model="documentForm.issued_date" />@error('documentForm.issued_date')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Referensi SIAK</span><x-input wire:model="documentForm.reference_number" />@error('documentForm.reference_number')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Pejabat Penerbit</span><x-input wire:model="documentForm.issuer_name" />@error('documentForm.issuer_name')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">NIP Pejabat</span><x-input wire:model="documentForm.issuer_nip" />@error('documentForm.issuer_nip')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">PDF Resmi</span><input type="file" wire:model="documentFile" accept="application/pdf" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-3 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:font-bold file:text-emerald-700"><p class="mt-2 text-xs text-stone-400">PDF maksimal 5 MB.</p>@error('documentFile')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></div>
                <div class="flex justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDocumentModal">Batal</x-button><x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveDocument,documentFile">Simpan untuk Verifikasi</x-button></div>
            </form>
        </x-modal>
    @endif

    @if ($locationFormOpen && $detailCard)
        <x-modal maxWidth="max-w-5xl">
            <form wire:submit="saveLocation">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">GIS Keluarga</p><h3 class="mt-1 text-xl font-bold text-stone-900">Catat Koordinat Rumah</h3><p class="mt-1 text-sm text-stone-500">Klik lokasi pada peta atau geser penanda. Data lokasi disimpan privat.</p></div><button type="button" wire:click="closeLocationForm" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></header>
                <div class="max-h-[72vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                    <div wire:key="family-card-map-editor-{{ $detailCard->uid }}" x-data="leafletCoordinatePicker({ latitude: $wire.entangle('locationForm.latitude').live, longitude: $wire.entangle('locationForm.longitude').live, editable: true, useBrowserLocation: true, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-3xl border border-stone-200"><div x-ref="map" wire:ignore class="h-[27rem] w-full bg-stone-100"></div></div>
                    <p class="text-xs text-stone-500">Peta dasar berasal dari OpenStreetMap dan membutuhkan internet. Koordinat lama tetap tersimpan dalam riwayat.</p>
                    <div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-1 block text-sm font-bold text-stone-700">Latitude</span><x-input wire:model.live.debounce.400ms="locationForm.latitude" inputmode="decimal" />@error('locationForm.latitude')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold text-stone-700">Longitude</span><x-input wire:model.live.debounce.400ms="locationForm.longitude" inputmode="decimal" />@error('locationForm.longitude')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label class="sm:col-span-2"><span class="mb-1 block text-sm font-bold text-stone-700">Catatan</span><x-textarea wire:model="locationForm.notes" rows="2" />@error('locationForm.notes')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div>
                </div>
                <footer class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center"><p class="flex-1 text-xs text-stone-400">Koordinat sebelumnya tetap tersimpan dalam riwayat.</p><div class="flex justify-end gap-2"><x-button type="button" variant="secondary" wire:click="closeLocationForm">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="saveLocation">Simpan Koordinat</x-button></div></footer>
            </form>
        </x-modal>
    @endif
</div>
