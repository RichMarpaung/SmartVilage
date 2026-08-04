<div class="space-y-6">
    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-600">Administrasi Desa</p><h2 class="mt-1 text-2xl font-bold text-stone-900">Arsip Digital & Dokumen Desa</h2><p class="mt-1 text-sm text-stone-500">Versi dokumen, pencarian isi, OCR lokal, dan keputusan retensi.</p></div>@if($canUpload)<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Unggah Dokumen Desa</x-button>@endif</div>
        @if($notice)<div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
        <div class="mt-5 grid gap-3 md:grid-cols-[1fr_13rem_13rem]"><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, judul, klasifikasi, atau isi OCR..." label="Cari arsip digital" loading-target="search" /><x-filter.select wire:model.live="category" label="Filter kategori arsip"><option value="">Semua kategori</option>@foreach(['INCOMING_LETTER'=>'Surat Masuk','OUTGOING_LETTER'=>'Surat Keluar','DECREE'=>'SK','VILLAGE_REGULATION'=>'Peraturan Desa','REPORT'=>'Laporan','MINUTES'=>'Notulen','AGREEMENT'=>'Perjanjian','OTHER'=>'Lainnya'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select><x-filter.select wire:model.live="status" label="Filter status arsip"><option value="">Semua status</option>@foreach(['ACTIVE','ARCHIVED','DESTRUCTION_PROPOSED'] as $value)<option value="{{ $value }}">{{ str($value)->replace('_',' ')->headline() }}</option>@endforeach</x-filter.select></div>
        <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">@forelse($archives as $archive)<x-action-card wire:click="showDetail('{{ $archive->uid }}')"><div class="flex justify-between gap-3"><span class="text-xs font-bold text-emerald-700">{{ $archive->archive_number }}</span><x-workflow-status :status="$archive->status" context="archive" compact :focusable="false" /></div><h3 class="mt-3 font-bold text-stone-900">{{ $archive->title }}</h3><p class="mt-1 text-xs text-stone-400">{{ str($archive->category)->replace('_',' ')->headline() }} · {{ $archive->document_date?->translatedFormat('d M Y') ?: 'Tanpa tanggal' }}</p><div class="mt-3 flex flex-wrap gap-2 text-[0.65rem] font-bold"><span class="rounded-lg bg-sky-50 px-2 py-1 text-sky-700">{{ $archive->versions->count() }} versi</span><x-workflow-status :status="$archive->ocr_status" context="ocr" :label="'OCR '.\App\Support\WorkflowStatus::resolve($archive->ocr_status, 'ocr')['label']" compact :focusable="false" /></div></x-action-card>@empty<div class="col-span-full rounded-2xl bg-stone-50 p-10 text-center text-stone-400">Belum ada arsip digital.</div>@endforelse</div><div class="mt-4">{{ $archives->links() }}</div>
    </section>

    @if($detail)<section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6"><div class="flex flex-wrap justify-between gap-3"><div><p class="text-xs font-bold uppercase text-emerald-600">{{ $detail->archive_number }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3><p class="mt-1 text-sm text-stone-500">Retensi sampai {{ $detail->retention_until?->translatedFormat('d F Y') ?: 'belum ditentukan' }}</p></div><span class="h-fit rounded-full bg-stone-100 px-3 py-1.5 text-xs font-bold text-stone-600">{{ str($detail->access_level)->headline() }}</span></div>
        @error('ocr')<div class="mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $message }}</div>@enderror
        <div class="mt-5 space-y-3"><h4 class="font-bold text-stone-900">Versi Dokumen</h4>@foreach($detail->versions->sortByDesc('version_number') as $version) @php($hasActiveOcr = $version->ocrJobs->contains(fn($job) => in_array($job->status, ['PENDING','PROCESSING','REVIEW_REQUIRED','CONFIRMED'], true)))<article class="rounded-2xl border border-stone-100 p-4"><div class="flex flex-wrap items-center justify-between gap-2"><div><a href="{{ route('digital-archive-versions.show',$version->uid) }}" target="_blank" class="font-bold text-sky-700">Versi {{ $version->version_number }} · {{ $version->original_name }}</a><p class="mt-1 text-xs text-stone-400">{{ $version->variant_type }} · {{ number_format($version->size_bytes/1024,1,',','.') }} KB</p></div>@if(($canUpload || $canManage) && in_array($version->mime_type,['application/pdf','image/jpeg','image/png'],true) && ! $hasActiveOcr)<x-button size="sm" wire:click="runOcr('{{ $version->uid }}')">Jalankan OCR</x-button>@endif</div>
            @foreach($version->ocrJobs->sortByDesc('created_at') as $job)<div class="mt-3 rounded-xl bg-stone-50 p-3 text-xs"><div class="flex justify-between gap-3"><x-workflow-status :status="$job->status" context="ocr" :label="'OCR '.\App\Support\WorkflowStatus::resolve($job->status, 'ocr')['label']" compact /><span>{{ $job->languages }}</span></div>@if($job->error_message)<p class="mt-2 text-rose-600">{{ $job->error_message }}</p>@endif @if($job->status==='REVIEW_REQUIRED' && $canManage)<x-button variant="ghost" size="sm" wire:click="openOcrReview('{{ $job->uid }}')" class="mt-2">Periksa hasil</x-button>@elseif($job->status==='REVIEW_REQUIRED')<p class="mt-2 text-amber-700">Menunggu konfirmasi Kaur Tata Usaha atau Sekretaris Desa.</p>@endif @if($job->status==='CONFIRMED')<p class="mt-2 text-emerald-700">Dikonfirmasi oleh {{ $job->reviewer?->name ?? 'pejabat pengelola arsip' }} · {{ $job->reviewed_at?->diffForHumans() }}</p>@endif
                @if($job->status==='REVIEW_REQUIRED' && $reviewingOcrUid===$job->uid)<textarea wire:model="correctedText" rows="8" class="mt-3 w-full rounded-xl border-stone-200 text-sm"></textarea><x-button size="sm" wire:click="confirmOcr('{{ $job->uid }}')" class="mt-2">Konfirmasi Teks OCR</x-button>@endif</div>@endforeach
        </article>@endforeach</div>
        @if($canUpload)<div class="mt-5 rounded-2xl bg-sky-50 p-4"><div class="flex items-center gap-2"><input type="file" wire:model="versionFile" class="min-w-0 flex-1 text-sm"><x-button variant="soft" size="sm" wire:click="addVersion">Tambah Versi</x-button></div>@error('versionFile')<p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror</div>@endif
        @if($canRetentionReview)
            <form wire:submit="decideRetention" class="mt-6 overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-br from-amber-50/80 to-white shadow-sm">
                <div class="border-b border-amber-100 px-4 py-3 sm:px-5">
                    <h4 class="font-bold text-stone-900">Keputusan Retensi</h4>
                    <p class="mt-0.5 text-xs text-stone-500">Tentukan tindak lanjut masa simpan dokumen dan sertakan alasannya.</p>
                </div>

                <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2 lg:grid-cols-3">
                    <label class="block">
                        <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Keputusan</span>
                        <x-select wire:model.live="retentionForm.decision">
                            <option value="KEEP">Pertahankan</option>
                            <option value="EXTEND">Perpanjang retensi</option>
                            <option value="ARCHIVE">Arsip permanen</option>
                            <option value="PROPOSE_DESTRUCTION">Usulkan pemusnahan</option>
                        </x-select>
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Retensi baru</span>
                        <x-input
                            type="date"
                            wire:model="retentionForm.new_date"
                            :disabled="$retentionForm['decision'] !== 'EXTEND'"
                            class="disabled:cursor-not-allowed disabled:border-stone-100 disabled:bg-stone-100 disabled:text-stone-400"
                        />
                    </label>

                    <label class="block md:col-span-2 lg:col-span-1">
                        <span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Alasan keputusan</span>
                        <x-input wire:model="retentionForm.reason" placeholder="Jelaskan alasan keputusan" />
                    </label>
                </div>

                <div class="flex justify-end border-t border-amber-100 bg-amber-50/40 px-4 py-3 sm:px-5">
                    <x-button
                        type="submit"
                        variant="warning"
                        class="h-12 w-full whitespace-nowrap !rounded-2xl !border-amber-200 !bg-amber-500 px-6 !text-white shadow-md shadow-amber-500/20 hover:!bg-amber-600 sm:w-auto"
                        wire:loading.attr="disabled"
                        wire:target="decideRetention"
                    >
                        <span wire:loading.remove wire:target="decideRetention" class="inline-flex items-center gap-2">
                            <x-icon name="check" class="h-4 w-4" />
                            Simpan Keputusan
                        </span>
                        <span wire:loading wire:target="decideRetention">Menyimpan...</span>
                    </x-button>
                </div>

                @if($errors->has('retentionForm.reason') || $errors->has('retentionForm.new_date'))
                    <div class="mx-4 mb-4 rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700 sm:mx-5 sm:mb-5">
                        {{ $errors->first('retentionForm.reason') ?: $errors->first('retentionForm.new_date') }}
                    </div>
                @endif

                @if($notice === 'Keputusan retensi berhasil dicatat.')
                    <div class="mx-4 mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 sm:mx-5 sm:mb-5">
                        Keputusan berhasil disimpan dan tercatat dalam riwayat retensi.
                    </div>
                @endif
            </form>
        @endif
        @if($detail->retentionDecisions->isNotEmpty())<div class="mt-5"><h4 class="font-bold text-stone-900">Riwayat Keputusan Retensi</h4><div class="mt-3 space-y-2">@foreach($detail->retentionDecisions->sortByDesc('decided_at') as $decision)<article class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4"><div class="flex flex-wrap items-start justify-between gap-3"><div><p class="font-bold text-stone-800">{{ ['KEEP'=>'Dipertahankan','EXTEND'=>'Retensi diperpanjang','ARCHIVE'=>'Dijadikan arsip permanen','PROPOSE_DESTRUCTION'=>'Diusulkan untuk pemusnahan'][$decision->decision] ?? str($decision->decision)->replace('_',' ')->headline() }}</p><p class="mt-1 text-sm text-stone-600">{{ $decision->reason }}</p>@if($decision->decision === 'EXTEND')<p class="mt-1 text-xs text-stone-500">Retensi {{ $decision->previous_retention_until?->format('d/m/Y') ?: '-' }} → {{ $decision->new_retention_until?->format('d/m/Y') ?: '-' }}</p>@endif</div><p class="text-right text-xs text-stone-400">{{ $decision->decider?->name ?? 'Pejabat pengelola arsip' }}<br>{{ $decision->decided_at?->translatedFormat('d M Y H:i') }}</p></div></article>@endforeach</div></div>@endif
    </section>@endif

    @if($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Administrasi Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">Unggah Dokumen Desa</h3><p class="mt-1 text-sm text-stone-500">Simpan dokumen, klasifikasi, dan masa retensinya dalam arsip digital.</p></div><x-button variant="ghost" size="sm" wire:click="$set('formOpen',false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid max-h-[65vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @foreach([['title','Judul','text'],['document_number','Nomor dokumen','text'],['document_date','Tanggal dokumen','date'],['classification_code','Kode klasifikasi','text'],['retention_until','Retensi sampai','date']] as [$name,$label,$type])
                        <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $type }}" wire:model="form.{{ $name }}" />@error('form.'.$name)<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    @endforeach
                    <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span><x-select wire:model="form.category"><option value="DECREE">SK</option><option value="VILLAGE_REGULATION">Peraturan Desa</option><option value="REPORT">Laporan</option><option value="MINUTES">Notulen</option><option value="AGREEMENT">Perjanjian</option><option value="OTHER">Lainnya</option></x-select>@error('form.category')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi</span><x-textarea wire:model="form.description" rows="3" placeholder="Deskripsi isi dokumen" />@error('form.description')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">File dokumen</span><x-file-input wire:model="documentFile" accept=".pdf,.jpg,.jpeg,.png" />@error('documentFile')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 bg-stone-50/60 p-5 sm:flex-row sm:justify-end sm:px-6"><x-button variant="secondary" wire:click="$set('formOpen',false)">Batal</x-button><x-button type="submit"><x-icon name="check" class="h-4 w-4" /> Simpan Arsip</x-button></footer>
            </form>
        </x-modal>
    @endif
</div>
