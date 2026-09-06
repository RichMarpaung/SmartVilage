<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Kartu Keluarga tidak dapat diproses" />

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
        @endphp
        <x-modal maxWidth="max-w-4xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Detail Kartu Keluarga</p><h3 class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ $detailCard->number }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detailCard->head?->full_name ?? 'Kepala keluarga belum ditentukan' }}</p></div><div class="flex flex-wrap items-center justify-end gap-2">@if($canUpdate && $detailCard->members->count() > 1)<x-button variant="warning" size="sm" wire:click="openSplit"><x-icon name="family" class="h-4 w-4" /> Pecah KK</x-button>@endif @if($canCreate || $canUpdate)<x-button variant="primary" size="sm" wire:click="openAddMember"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Anggota</x-button>@endif<button type="button" wire:click="closeDetail" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div></div>
            <div class="max-h-[68vh] overflow-y-auto p-5 sm:p-6">
                <div class="grid gap-3 rounded-2xl bg-stone-50 p-4 text-sm sm:grid-cols-2"><p><span class="font-bold text-stone-700">Alamat:</span> {{ $detailCard->address }}</p><p><span class="font-bold text-stone-700">Wilayah:</span> {{ collect([$detailCard->hamlet?->name, $detailCard->village?->name, $detailCard->village?->district?->name, $detailCard->village?->district?->regency?->name])->filter()->implode(', ') }}</p><p><span class="font-bold text-stone-700">RT/RW:</span> {{ $detailCard->neighborhoodUnit ? 'RT '.$detailCard->neighborhoodUnit->rt.' / RW '.$detailCard->neighborhoodUnit->rw : '-' }}</p><p><span class="font-bold text-stone-700">Kode Pos:</span> {{ $detailCard->postal_code ?: '-' }}</p><p><span class="font-bold text-stone-700">Diterbitkan:</span> {{ $detailCard->issued_date?->format('d/m/Y') ?? '-' }}</p></div>
                <h4 class="mb-3 mt-6 text-sm font-bold uppercase tracking-[0.12em] text-stone-600">Anggota Keluarga ({{ $detailCard->members->count() }})</h4>
                <div class="overflow-x-auto rounded-2xl border border-stone-100"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500"><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIK</th><th class="px-4 py-3">Hubungan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody>@forelse($detailCard->members as $member)<tr class="border-t border-stone-100"><td class="px-4 py-3 font-semibold text-stone-800">{{ $member->full_name }}</td><td class="px-4 py-3 tabular-nums text-stone-600">{{ $member->nik }}</td><td class="px-4 py-3 text-stone-600">{{ $relationshipOptions[$member->family_relationship] ?? str($member->family_relationship)->headline() }}</td><td class="px-4 py-3"><x-workflow-status :status="$member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty() ? 'VERIFIED' : 'PENDING'" context="family_card_verification" :label="$member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty() ? 'Terverifikasi' : 'Menunggu verifikasi'" /></td><td class="px-4 py-3 text-right">@if($canUpdate && $member->verification_status === 'VERIFIED' && $member->changeRequests->isEmpty())<x-button variant="soft" size="sm" wire:click="openManageMember('{{ $member->uid }}')">Kelola</x-button>@else<span class="text-xs text-stone-300">—</span>@endif</td></tr>@empty<tr><td colspan="5" class="px-4 py-8 text-center text-stone-400">Belum ada anggota.</td></tr>@endforelse</tbody></table></div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3"><div><h4 class="text-sm font-bold uppercase tracking-[0.12em] text-stone-600">Data Dasar Keluarga</h4><p class="mt-1 text-xs text-stone-400">Profil sosial ekonomi sebagai bukti pendukung, bukan penetapan status kemiskinan.</p></div>@if($canCreate || $canUpdate)<x-button variant="soft" size="sm" wire:click="openSocioeconomicProfile"><x-icon name="pencil" class="h-4 w-4" /> {{ $latestProfile ? 'Perbarui Data Dasar' : 'Isi Data Dasar' }}</x-button>@endif</div>
                @if($latestProfile)
                    <div class="mt-3 rounded-2xl border {{ $profileExpired ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-100 bg-emerald-50/60' }} p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="font-bold text-stone-800">Pendataan {{ $latestProfile->assessed_at->format('d/m/Y') }} · Versi {{ $latestProfile->version }}</p><p class="mt-1 text-xs text-stone-500">{{ $latestProfile->source }} · {{ $latestProfile->creator?->name ?? $latestProfile->enumerator_name ?? 'Petugas desa' }}</p></div><span class="rounded-full px-3 py-1 text-xs font-bold {{ $profileExpired ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $profileExpired ? 'Perlu diperbarui' : 'Data terbaru' }}</span></div>
                        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4"><p><span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Anggota</span><span class="font-semibold text-stone-700">{{ $latestProfile->family_size }} orang</span></p><p><span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Penghasilan/bulan</span><span class="font-semibold text-stone-700">{{ $latestProfile->monthly_income !== null ? 'Rp '.number_format($latestProfile->monthly_income, 0, ',', '.') : '-' }}</span></p><p><span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Pengeluaran/bulan</span><span class="font-semibold text-stone-700">{{ $latestProfile->monthly_expense !== null ? 'Rp '.number_format($latestProfile->monthly_expense, 0, ',', '.') : '-' }}</span></p><p><span class="block text-xs font-bold uppercase tracking-wide text-stone-400">Berlaku sampai</span><span class="font-semibold text-stone-700">{{ $latestProfile->valid_until?->format('d/m/Y') ?? 'Tidak dibatasi' }}</span></p></div>
                    </div>
                    @if($detailCard->socioeconomicProfiles->count() > 1)<details class="mt-2 rounded-2xl border border-stone-100 p-3"><summary class="cursor-pointer text-sm font-bold text-stone-600">Riwayat pendataan ({{ $detailCard->socioeconomicProfiles->count() }})</summary><div class="mt-3 space-y-2">@foreach($detailCard->socioeconomicProfiles->skip(1) as $profile)<div class="flex flex-wrap justify-between gap-2 rounded-xl bg-stone-50 px-3 py-2 text-xs text-stone-500"><span>Versi {{ $profile->version }} · {{ $profile->assessed_at->format('d/m/Y') }}</span><span>{{ $profile->source }} · {{ $profile->creator?->name ?? 'Petugas desa' }}</span></div>@endforeach</div></details>@endif
                @else
                    <div class="mt-3 rounded-2xl border border-dashed border-amber-200 bg-amber-50/60 p-4 text-sm text-amber-800"><p class="font-bold">Data dasar keluarga belum tersedia</p><p class="mt-1">Lengkapi kondisi sosial ekonomi sebelum keluarga diajukan sebagai penduduk miskin di Data Khusus.</p></div>
                @endif

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3"><div><h4 class="text-sm font-bold uppercase tracking-[0.12em] text-stone-600">Dokumen Dukcapil</h4><p class="mt-1 text-xs text-stone-400">PDF disimpan privat dan hanya tersedia setelah diverifikasi.</p></div>@if($canUpdate)<x-button variant="soft" size="sm" wire:click="openDocumentUpload"><x-icon name="file-plus" class="h-4 w-4" /> Unggah PDF Dukcapil</x-button>@endif</div>
                <div class="mt-3 space-y-2">@forelse($detailCard->documents as $document)<div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-3"><div><p class="text-sm font-bold text-stone-800">Terbit {{ $document->issued_date->format('d/m/Y') }} · {{ $document->issuer_name }}</p><p class="mt-1 text-xs text-stone-400">{{ $document->reference_number ?: 'Tanpa nomor referensi' }} · diunggah {{ $document->uploader?->name }}</p></div><div class="flex items-center gap-2"><x-workflow-status :status="$document->verification_status" context="family_card_verification" :label="$document->verification_status === 'VERIFIED' ? 'Terverifikasi' : 'Menunggu verifikasi'" />@if($document->verification_status === 'VERIFIED')<x-button variant="soft" size="sm" :href="route('family-cards.documents.show', $document->uid)" target="_blank">Lihat PDF</x-button>@elseif($canVerify)<x-button variant="primary" size="sm" wire:click="verifyDocument('{{ $document->uid }}')">Verifikasi</x-button>@endif</div></div>@empty<div class="rounded-2xl border border-dashed border-stone-200 p-4 text-center text-sm text-stone-400">Belum ada PDF resmi Dukcapil.</div>@endforelse</div>
            </div>
            <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button>@if($verifiedDocument)<x-button variant="primary" :href="route('family-cards.documents.show', $verifiedDocument->uid)" target="_blank"><x-icon name="check" class="h-4 w-4" /> Lihat Dokumen Resmi</x-button>@endif</div>
        </x-modal>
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
</div>
