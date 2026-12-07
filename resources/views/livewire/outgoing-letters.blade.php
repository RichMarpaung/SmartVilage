<div>
    @php
        $populationTypes = array_unique(array_merge(['SKTM', 'DOMICILE', 'KTP_REQUEST', 'KK_REQUEST', 'BUSINESS', 'HEIR', 'MARRIAGE_INTRO'], \App\Support\PublicServiceCatalog::codes()));
        $isPopulationService = in_array($serviceType, $populationTypes, true);
        $currentLetterType = $form['letter_type'] ?? $serviceType;
        $isSktmForm = $currentLetterType === 'SKTM';
        $isPopulationForm = in_array($currentLetterType, $populationTypes, true);
        $serviceTitles = [
            'SKTM' => 'Surat Keterangan Tidak Mampu (SKTM)',
            'DOMICILE' => 'Surat Keterangan Domisili',
            'KTP_REQUEST' => 'Surat Pengantar KTP-el',
            'KK_REQUEST' => 'Surat Pengantar Kartu Keluarga',
            'BUSINESS' => 'Surat Keterangan Usaha (SKU)',
            'HEIR' => 'Surat Keterangan Ahli Waris',
            'MARRIAGE_INTRO' => 'Surat Pengantar Nikah (N1-N4)',
            'GENERAL' => 'Surat Keluar',
        ];
        foreach (\App\Support\PublicServiceCatalog::all() as $catalogCode => $catalogItem) {
            $serviceTitles[$catalogCode] ??= $catalogItem['name'];
        }
        $currentTitle = $serviceTitles[$serviceType] ?? 'Surat Keluar';
        $formTitle = $serviceTitles[$currentLetterType] ?? 'Surat Keluar';
    @endphp
    <x-toast :notice="$notice" />
    @if($errors->any())<div class="mb-4 rounded-2xl bg-rose-50 p-4 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>@endif
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">{{ $isPopulationService ? 'Pelayanan Publik' : 'Administrasi Desa' }}</p><h2 class="mt-1 text-2xl font-bold text-stone-900">{{ $currentTitle }}</h2><p class="mt-1 text-sm text-stone-500">{{ $isPopulationService ? 'Pengajuan → Verifikasi petugas → Tanda tangan & nomor otomatis → Siap dicetak.' : 'Draft → Verifikasi → Tanda tangan → Penomoran / Diterbitkan → Distribusi dan arsip.' }}</p></div>@if($canCreate)<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> {{ $isPopulationService ? 'Ajukan Permohonan' : 'Buat Draft' }}</x-button>@endif</div>

        <x-filter.bar class="mt-5"><x-filter.summary :total="$letters->total()" :from="$letters->firstItem() ?? 0" :to="$letters->lastItem() ?? 0" :noun="$isPopulationService ? 'pengajuan' : 'surat keluar'" /></x-filter.bar>
        <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" :placeholder="$isPopulationService ? 'Cari nomor, nama pemohon, atau keperluan...' : 'Cari nomor, tujuan, atau perihal...'" :label="$isPopulationService ? 'Cari pengajuan' : 'Cari surat keluar'" loading-target="search" /><x-filter.select wire:model.live="status" :label="$isPopulationService ? 'Filter status pengajuan' : 'Filter status surat keluar'"><option value="">Semua status</option>@foreach(['DRAFT','IN_PRECHECK','IN_REVIEW','PENDING_APPROVAL','REVISION_REQUIRED','APPROVED','SIGNED','NUMBERED','DISTRIBUTED','ARCHIVED'] as $value)<option value="{{ $value }}">{{ \App\Support\WorkflowStatus::resolve($value, 'outgoing_letter')['label'] }}</option>@endforeach</x-filter.select></x-filter.bar>
        <div class="mt-5 overflow-x-auto border-t border-stone-100"><table class="min-w-full divide-y divide-stone-100 text-sm"><thead class="bg-stone-50 text-left text-xs font-bold uppercase tracking-wide text-stone-500"><tr><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">{{ $isPopulationService ? 'Pemohon' : 'Tujuan' }}</th><th class="px-4 py-3">Perihal</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-stone-100">@forelse($letters as $letter)<tr class="odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="px-4 py-3 font-semibold text-stone-800">{{ $letter->letter_number ?: ($letter->status === 'DRAFT' ? 'Draft' : 'Belum bernomor') }}</td><td class="px-4 py-3"><div class="font-semibold">{{ $letter->recipient_name }}</div><div class="text-xs text-stone-400">{{ $letter->recipient_institution }}</div></td><td class="max-w-xs px-4 py-3 text-stone-600">{{ $letter->subject }}</td><td class="px-4 py-3"><x-workflow-status :status="$letter->status" context="outgoing_letter" :assignee="$letter->signer?->name" /><x-letter-workflow-progress :source="$letter" compact /></td><td class="px-4 py-3 text-right"><x-button variant="ghost" size="sm" wire:click="showDetail('{{ $letter->uid }}')">Detail</x-button></td></tr>@empty<tr><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="file-plus" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">{{ $serviceType === 'SKTM' ? 'Belum ada pengajuan SKTM' : ($isPopulationService ? 'Belum ada pengajuan '.$currentTitle : 'Belum ada surat keluar') }}</p><p class="mt-1 text-sm text-stone-500">{{ $isPopulationService ? 'Buat pengajuan pertama untuk memulai layanan surat ini.' : 'Buat draft pertama untuk memulai alur surat keluar.' }}</p>@if($canCreate)<x-button wire:click="openCreate" class="mt-5">{{ $isPopulationService ? 'Ajukan Permohonan' : 'Buat Draft' }}</x-button>@endif</div></td></tr>@endforelse</tbody></table></div><div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4"><p class="text-sm text-stone-500">Halaman {{ $letters->currentPage() }} dari {{ $letters->lastPage() }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$letters->onFirstPage()">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="!$letters->hasMorePages()">Berikutnya</x-button></div></div>
    </section>

    @if($detail && !$formOpen)
        <x-modal maxWidth="max-w-5xl"><div class="max-h-[85vh] overflow-y-auto p-5 sm:p-6">
            <x-letter-workflow-progress :source="$detail" />
            @if($errors->any())<p role="alert" class="my-3 text-sm text-rose-600">{{ $errors->first() }}</p>@endif
            <div class="flex flex-wrap justify-between gap-3"><div><div class="flex flex-wrap items-center gap-2"><p class="text-xs font-bold uppercase text-stone-400">{{ $detail->letter_number ?: ($isPopulationService ? 'Draft permohonan' : 'Draft surat keluar') }}</p><x-workflow-status :status="$detail->status" context="outgoing_letter" :assignee="$detail->signer?->name" /></div><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->subject }}</h3><p class="mt-1 text-sm text-stone-500">{{ $isPopulationService ? 'Pemohon' : 'Kepada' }} {{ $detail->recipient_name }} · Penandatangan {{ $detail->signer?->name }}</p></div><a href="{{ route('outgoing-letters.print', $detail->uid) }}" target="_blank" class="h-fit rounded-xl border border-stone-200 px-3 py-2 text-xs font-bold text-stone-700">{{ $detail->letter_type === 'SKTM' && in_array($detail->status, ['NUMBERED','DISTRIBUTED','ARCHIVED'], true) ? 'Unduh / Cetak SKTM' : (in_array($detail->letter_type, $populationTypes, true) && in_array($detail->status, ['NUMBERED','DISTRIBUTED','ARCHIVED'], true) ? 'Unduh / Cetak Surat' : 'Pratinjau/Cetak') }}</a></div>
            @if($detail->revision_note)<div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"><strong>Catatan perbaikan:</strong> {{ $detail->revision_note }}</div>@endif
            @if(in_array($detail->letter_type, $populationTypes, true))
                <dl class="mt-4 grid gap-3 rounded-2xl bg-stone-50 p-4 sm:grid-cols-2">@foreach($detail->sktm_details['identity_snapshot'] ?? [] as $key => $value)@if(in_array($key, ['full_name','nik','birth_place','birth_date','current_address']))<div><dt class="text-xs text-stone-500">{{ ['full_name'=>'Nama','nik'=>'NIK','birth_place'=>'Tempat lahir','birth_date'=>'Tanggal lahir','current_address'=>'Alamat'][$key] }}</dt><dd class="text-sm font-semibold">{{ $key === 'nik' ? \App\Support\SensitiveData::maskIdentifier($value) : $value }}</dd></div>@endif@endforeach</dl>
            @endif
            <div class="mt-5 whitespace-pre-line rounded-2xl bg-stone-50 p-5 text-sm leading-7 text-stone-700">{{ $detail->body }}</div>
            @if($detail->versions->isNotEmpty())<div class="mt-4 flex flex-wrap gap-2">@foreach($detail->versions as $version)<a href="{{ route('outgoing-letter-versions.show',$version->uid) }}" target="_blank" class="rounded-xl bg-sky-50 px-3 py-2 text-xs font-bold text-sky-700">Versi {{ $version->version_number }} · {{ $version->original_name }}</a>@endforeach</div>@endif

            @if(in_array($detail->letter_type, $populationTypes, true) && in_array($detail->status, ['PENDING_APPROVAL','APPROVED'], true))<p class="mt-4 text-sm text-stone-500">Nomor surat otomatis diterbitkan saat penandatangan menyetujui dan menandatangani surat.</p>@endif
            <div class="mt-6 flex flex-wrap gap-2">
                @if($canUpdate && in_array($detail->status,['DRAFT','REVISION_REQUIRED'],true))<x-button variant="secondary" size="sm" wire:click="openEdit('{{ $detail->uid }}')">Ubah Draft</x-button><x-button size="sm" wire:click="submit">Ajukan Pemeriksaan</x-button>@endif
                @if($canPrecheck && $detail->status==='IN_PRECHECK')<x-button size="sm" wire:click="precheck(true)">Verifikasi & Lanjutkan</x-button><x-button variant="danger" size="sm" wire:click="precheck(false)">Minta Perbaikan</x-button>@endif
                @if($canReview && $detail->status==='IN_REVIEW')<x-button size="sm" wire:click="review(true)">Verifikasi & Lanjutkan</x-button><x-button variant="danger" size="sm" wire:click="review(false)">Minta Perbaikan</x-button>@endif
                @if($canApprove && $detail->status==='PENDING_APPROVAL')<x-button size="sm" wire:click="approve" wire:confirm="Setujui dan tandatangani surat ini? Isi surat akan dikunci.">Setujui & Tanda Tangani</x-button><x-button variant="danger" size="sm" wire:click="returnBySigner">Kembalikan untuk Perbaikan</x-button>@endif
                @if($canSign && $detail->status==='APPROVED')<x-button size="sm" wire:click="sign">Setujui & Tanda Tangani</x-button>@endif
                @if($canNumber && $detail->status==='SIGNED')<x-button size="sm" wire:click="number">Terbitkan Nomor Surat</x-button>@endif
                @if($canArchive && $detail->status==='DISTRIBUTED')<div class="flex flex-wrap items-center gap-2"><x-select wire:model="archiveFolderId" class="min-w-52"><option value="">Pilih folder arsip</option>@foreach($archiveFolderOptions as $folderOption)<option value="{{ $folderOption['id'] }}">{{ $folderOption['label'] }}</option>@endforeach</x-select><x-button variant="secondary" size="sm" wire:click="archive">Arsipkan</x-button></div>@endif
            </div>
            @if(($canApprove && $detail->status==='PENDING_APPROVAL') || ($canPrecheck && $detail->status==='IN_PRECHECK') || ($canReview && $detail->status==='IN_REVIEW'))<x-textarea wire:model="reviewNote" rows="2" class="mt-3" placeholder="Catatan wajib jika meminta perbaikan" />@error('revision_note')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror@endif
            @if($canUpdate && in_array($detail->status,['DRAFT','REVISION_REQUIRED'],true))<div class="mt-5 flex items-center gap-2"><input type="file" wire:model="documentFile" class="min-w-0 flex-1 text-sm"><x-button variant="soft" size="sm" wire:click="uploadVersion">Unggah Versi</x-button></div>@endif
            @if($canDistribute && in_array($detail->status,['NUMBERED','DISTRIBUTED'],true))<form wire:submit="distribute" class="mt-6 grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 sm:grid-cols-4"><x-select wire:model="distributionForm.channel"><option value="HAND_DELIVERY">Serah langsung</option><option value="EMAIL">Email</option><option value="POST">Pos</option><option value="COURIER">Kurir</option><option value="OTHER">Lainnya</option></x-select><x-input wire:model="distributionForm.destination" placeholder="Tujuan distribusi" /><x-file-input wire:model="distributionProof" accept=".pdf,.jpg,.jpeg,.png" /><x-button type="submit" size="sm">Catat Distribusi</x-button></form>@endif
            @if($detail->distributions->isNotEmpty())<div class="mt-5 space-y-2"><h4 class="font-bold text-stone-900">Riwayat Distribusi</h4>@foreach($detail->distributions as $distribution)<div class="rounded-xl bg-stone-50 px-4 py-3 text-sm text-stone-600">{{ str($distribution->channel)->replace('_',' ')->headline() }} → {{ $distribution->destination }} · {{ $distribution->distributed_at->translatedFormat('d M Y H:i') }}</div>@endforeach</div>@endif
            <div class="mt-6 flex justify-end"><x-button variant="secondary" wire:click="$set('detailUid',null)">Tutup</x-button></div></div></x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">{{ $isPopulationService ? 'Pelayanan Publik' : 'Administrasi Desa' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Ubah Draft' : 'Buat Draft' }} {{ $formTitle }}</h3><p class="mt-1 text-sm text-stone-500">Susun permohonan, data pemohon, dan penandatangan sebelum proses review.</p></div><x-button variant="ghost" size="sm" wire:click="$set('formOpen',false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid max-h-[65vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @if($requiresVillageSelection && !$editingUid)<div class="sm:col-span-2"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>@endif
                    @if($isSktmForm)
                        <div class="sm:col-span-2"><x-searchable-select label="Penduduk pemohon" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['resident_id'] ?? null" placeholder="Cari nama atau NIK penduduk..." option-icon="user" /></div>
                        @if($selectedResident)
                            <div class="sm:col-span-2 grid gap-3 rounded-2xl bg-stone-50 p-4 sm:grid-cols-2">
                                @foreach(['Nama' => $selectedResident->full_name, 'NIK' => \App\Support\SensitiveData::maskIdentifier($selectedResident->nik), 'Tempat / tanggal lahir' => $selectedResident->birth_place.' / '.$selectedResident->birth_date?->format('d-m-Y'), 'Pekerjaan' => $selectedResident->occupation, 'Alamat' => $selectedResident->current_address] as $label => $value)
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input :value="$value" readonly /></label>
                                @endforeach
                            </div>
                        @endif
                        @foreach(['purpose' => 'Keperluan surat', 'economic_condition' => 'Keterangan kondisi ekonomi', 'supporting_reference' => 'Dasar keterangan / referensi pendukung'] as $name => $label)
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-textarea wire:model="form.{{ $name }}" rows="3" :maxlength="$name === 'purpose' ? 500 : 1000" /></label>
                        @endforeach
                        <p class="sm:col-span-2 text-sm text-stone-500">Isi dasar keterangan, misalnya nomor dan tanggal pengantar RT/RW atau hasil pemeriksaan desa. Pemeriksa memastikan identitas, keperluan, dan kondisi ekonomi sebelum surat ditandatangani.</p>
                        <p class="sm:col-span-2 text-sm text-stone-500">Kode klasifikasi dan format nomor mengikuti Pengaturan Nomor Surat desa.</p>
                    @elseif($isPopulationForm)
                        <div class="sm:col-span-2"><x-searchable-select label="Penduduk pemohon / pelapor" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['resident_id'] ?? null" placeholder="Cari nama atau NIK penduduk..." option-icon="user" /></div>
                        @if($selectedResident)
                            <div class="sm:col-span-2 grid gap-3 rounded-2xl bg-stone-50 p-4 sm:grid-cols-2">
                                @foreach(['Nama' => $selectedResident->full_name, 'NIK' => \App\Support\SensitiveData::maskIdentifier($selectedResident->nik), 'Tempat / tanggal lahir' => $selectedResident->birth_place.' / '.$selectedResident->birth_date?->format('d-m-Y'), 'Pekerjaan' => $selectedResident->occupation, 'Alamat' => $selectedResident->current_address] as $label => $value)
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input :value="$value" readonly /></label>
                                @endforeach
                            </div>
                        @endif
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Keperluan / Alasan permohonan surat</span><x-textarea wire:model="form.purpose" rows="3" maxlength="500" placeholder="Ketik keperluan atau permohonan surat..." /></label>
                        @if(($form['letter_type'] ?? $serviceType) === 'BUSINESS')
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nama Usaha</span><x-input wire:model="form.business_name" placeholder="Contoh: Toko Berkah / Warung Makan" /></label>
                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis / Bidang Usaha</span><x-input wire:model="form.business_type" placeholder="Contoh: Perdagangan Sembako / Kuliner" /></label>
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Tempat Usaha</span><x-input wire:model="form.business_address" placeholder="Contoh: Dusun Bambamanurung RT 02" /></label>
                        @elseif(($form['letter_type'] ?? $serviceType) === 'MARRIAGE_INTRO')
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Nama Calon Pasangan</span><x-input wire:model="form.prospective_spouse_name" placeholder="Ketik nama lengkap calon pasangan" /></label>
                        @elseif(($form['letter_type'] ?? $serviceType) === 'HEIR')
                            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan Tambahan Ahli Waris</span><x-textarea wire:model="form.heir_notes" rows="2" placeholder="Keterangan almarhum / pewaris atau hubungan keluarga" /></label>
                        @endif
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Perihal Surat</span><x-input wire:model="form.subject" placeholder="Perihal surat" /></label>
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan / Isi Surat Tambahan (Opsional)</span><x-textarea wire:model="form.body" rows="4" placeholder="Kosongkan untuk menggunakan format teks standar desa" /></label>
                        <p class="sm:col-span-2 text-sm text-stone-500">Data pemohon diambil dari Data Kependudukan Desa. Kode klasifikasi dan format nomor mengikuti Pengaturan Nomor Surat desa.</p>
                    @else
                    @foreach([['recipient_name','Nama penerima'],['recipient_institution','Instansi penerima'],['recipient_address','Alamat penerima'],['subject','Perihal'],['classification_code','Kode klasifikasi']] as [$name,$label])
                        <label class="block {{ in_array($name,['recipient_address','subject']) ? 'sm:col-span-2' : '' }}"><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input wire:model="form.{{ $name }}" />@error('form.'.$name)<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @endforeach
                    @endif
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Penandatangan</span><x-select wire:model="form.signer_id" disabled><option value="">Pilih penandatangan</option>@foreach($heads as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach</x-select>@error('form.signer_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Prioritas</span><x-select wire:model="form.priority"><option value="NORMAL">Normal</option><option value="HIGH">Tinggi</option><option value="URGENT">Mendesak</option></x-select></label>
                    @if(!$isPopulationForm)<label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Isi surat</span><x-textarea wire:model="form.body" rows="7" placeholder="Tulis isi surat" />@error('form.body')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @endif
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Dokumen pendukung (opsional)</span><x-file-input wire:model="documentFile" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" />@error('documentFile')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @if($errors->any())<p role="alert" class="sm:col-span-2 text-sm text-rose-600">{{ $errors->first() }}</p>@endif
                    <p class="text-sm text-stone-500 sm:col-span-2">Penandatangan mengikuti Pengaturan Alur Surat desa.</p>
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 p-5 sm:flex-row sm:justify-end sm:px-6"><x-button variant="secondary" wire:click="$set('formOpen',false)">Batal</x-button><x-button type="submit"><x-icon name="check" class="h-4 w-4" /> Simpan Draft</x-button></footer>
            </form>
        </x-modal>
    @endif
</div>
