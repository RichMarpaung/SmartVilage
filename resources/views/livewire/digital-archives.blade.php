<div>
    @php
        $categoryLabels = [
            'INCOMING_LETTER' => 'Surat Masuk', 'OUTGOING_LETTER' => 'Surat Keluar',
            'DECREE' => 'Surat Keputusan', 'VILLAGE_REGULATION' => 'Peraturan Desa', 'HEAD_REGULATION' => 'Peraturan Kepala Desa',
            'PUBLIC_SERVICE_LETTER' => 'Surat Pelayanan', 'RESIDENT_DOCUMENT' => 'Dokumen Penduduk',
            'PHOTO' => 'Foto', 'VIDEO' => 'Video', 'REPORT' => 'Laporan', 'MINUTES' => 'Notulen', 'AGREEMENT' => 'Perjanjian', 'OTHER' => 'Lainnya',
        ];
        $accessLabels = ['PUBLIC' => 'Publik', 'INTERNAL' => 'Internal Desa', 'RESTRICTED' => 'Terbatas', 'CONFIDENTIAL' => 'Rahasia'];
        $variantLabels = ['ORIGINAL' => 'Dokumen asli', 'FINAL_DOCUMENT' => 'Dokumen final', 'OCR_SEARCHABLE' => 'PDF dapat dicari', 'THUMBNAIL' => 'Pratinjau'];
    @endphp

    @if(!$detail)
        <section class="overflow-hidden rounded-[1.8rem] border border-white/80 bg-white/95 shadow-xl shadow-emerald-950/5 backdrop-blur">
            <div class="flex flex-col gap-4 bg-gradient-to-br from-emerald-50 via-white to-sky-50/60 p-5 sm:p-7 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Administrasi Desa</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-stone-900">Arsip Digital & Dokumen Desa</h2>
                    <p class="mt-1 text-sm leading-6 text-stone-500">Temukan dokumen, periksa hasil OCR, dan pantau masa retensi dalam satu tempat.</p>
                </div>
                @if($canUpload)
                    <x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Unggah Dokumen Desa</x-button>
                @endif
            </div>

            @if($notice)
                <div class="mx-5 mt-5 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 sm:mx-7">{{ $notice }}</div>
            @endif

            <x-filter.bar>
                <x-filter.summary :total="$archives->total()" :from="$archives->firstItem() ?? 0" :to="$archives->lastItem() ?? 0" noun="arsip" />
            </x-filter.bar>
            <x-filter.bar>
                <div class="grid w-full gap-3 md:grid-cols-[1fr_12rem_12rem_12rem]">
                    <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor, judul, klasifikasi, atau isi OCR..." label="Cari arsip digital" loading-target="search" />
                    <x-filter.select wire:model.live="category" label="Filter kategori arsip">
                        <option value="">Semua kategori</option>
                        @foreach($categoryLabels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </x-filter.select>
                    <x-filter.select wire:model.live="status" label="Filter status arsip">
                        <option value="">Semua status</option>
                        <option value="ACTIVE">Aktif</option>
                        <option value="ARCHIVED">Arsip Permanen</option>
                        <option value="DESTRUCTION_PROPOSED">Diusulkan Musnah</option>
                    </x-filter.select>
                    @if($requiresVillageSelection)
                        <x-searchable-select compact label="Filter desa arsip" search-model="archiveVillageSearch" select-action="selectArchiveVillage" :options="$archiveVillageOptions" :search-value="$archiveVillageSearch" :selected-value="$archiveVillageId" placeholder="Cari desa..." />
                    @else
                        <div></div>
                    @endif
                </div>
            </x-filter.bar>

            @if($archiveVillageId !== '')
                <div class="border-b border-stone-100 bg-stone-50/40 px-5 py-5 sm:px-7">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div><h3 class="text-sm font-bold text-stone-800">Folder Arsip</h3><p class="mt-1 text-xs text-stone-500">Pilih folder untuk melihat dokumen di dalamnya.</p></div>
                        @if($canManage)<x-button variant="soft" size="sm" wire:click="openFolderCreate"><x-icon name="folder" class="h-4 w-4" /> Folder Baru</x-button>@endif
                    </div>
                    @if($folderBreadcrumbs)
                        <div class="mb-4 flex flex-wrap items-center gap-1.5 text-sm">
                            <button type="button" wire:click="selectFolder" class="font-semibold text-emerald-700 hover:underline">Semua Folder</button>
                            @foreach($folderBreadcrumbs as $breadcrumb)
                                <x-icon name="chevron-right" class="h-4 w-4 text-stone-300" />
                                <button type="button" wire:click="selectFolder('{{ $breadcrumb['uid'] }}')" class="font-semibold {{ $loop->last ? 'text-stone-800' : 'text-emerald-700 hover:underline' }}">{{ $breadcrumb['name'] }}</button>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach($folderChildren as $folder)
                            <button type="button" wire:click="selectFolder('{{ $folder->uid }}')" class="group rounded-2xl border p-4 text-left transition hover:-translate-y-0.5 hover:shadow-md {{ $folderUid === $folder->uid ? 'border-emerald-300 bg-emerald-50/70' : 'border-stone-200 bg-white hover:border-emerald-200' }}">
                                <span class="grid h-10 w-10 place-items-center rounded-xl {{ $folderUid === $folder->uid ? 'bg-emerald-600 text-white' : 'bg-amber-50 text-amber-600 group-hover:bg-emerald-50 group-hover:text-emerald-600' }}"><x-icon name="folder" class="h-5 w-5" /></span>
                                <p class="mt-3 truncate font-bold text-stone-800">{{ $folder->name }}</p><p class="mt-1 text-xs text-stone-500">{{ $folder->archives_count }} arsip · {{ $folder->children_count }} subfolder</p>
                            </button>
                        @endforeach
                    </div>
                    @if($selectedFolder && $folderChildren->isEmpty())<p class="mt-4 text-sm text-stone-500">Folder ini belum memiliki subfolder.</p>@endif
                    @if($selectedFolder)<p class="mt-3 text-sm text-stone-500">Lokasi aktif: <span class="font-bold text-stone-800">{{ $selectedFolder->name }}</span></p>@endif
                </div>
            @endif

            @if($folderUid)
            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-full divide-y divide-stone-100 text-sm">
                    <thead class="bg-stone-50/80 text-left text-xs font-bold uppercase tracking-wide text-stone-500"><tr><th class="px-5 py-3">Nomor/Judul</th><th class="px-5 py-3">Folder</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Versi & OCR</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse($archives as $archive)
                        <tr class="odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5"><p class="font-mono text-xs font-bold text-emerald-700">{{ $archive->archive_number }}</p><p class="mt-1 font-bold text-stone-900">{{ $archive->title }}</p><p class="mt-1 text-xs text-stone-400">{{ $archive->document_date?->translatedFormat('d M Y') ?: 'Tanggal belum diisi' }}</p></td>
                            <td class="px-5 py-3.5 text-stone-600">{{ $archive->folder?->name ?? 'Belum ditempatkan' }}</td>
                            <td class="px-5 py-3.5"><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">{{ $categoryLabels[$archive->category] ?? 'Dokumen' }}</span></td>
                            <td class="px-5 py-3.5"><p class="font-semibold text-stone-700">{{ $archive->versions->count() }} versi</p><x-workflow-status :status="$archive->ocr_status" context="ocr" :label="'OCR '.\App\Support\WorkflowStatus::resolve($archive->ocr_status, 'ocr')['label']" compact :focusable="false" /></td>
                            <td class="px-5 py-3.5"><x-workflow-status :status="$archive->status" context="archive" compact :focusable="false" /></td>
                            <td class="px-5 py-3.5 text-right"><x-button variant="soft" size="sm" wire:click="showDetail('{{ $archive->uid }}')">Detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-600"><x-icon name="folder" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Arsip tidak ditemukan</p><p class="mt-1 text-sm text-stone-500">Pilih folder lain, ubah filter, atau unggah dokumen baru.</p>@if($canUpload)<x-button wire:click="openCreate" class="mt-5">Unggah Dokumen</x-button>@endif</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-7"><p class="text-sm text-stone-500">Halaman {{ $archives->currentPage() }} dari {{ $archives->lastPage() }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$archives->onFirstPage()">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="!$archives->hasMorePages()">Berikutnya</x-button></div></div>
            @else
                <div class="border-t border-stone-100 px-5 py-12 text-center sm:px-7"><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="folder" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Pilih folder untuk melihat dokumen</p><p class="mt-1 text-sm text-stone-500">Dokumen tersimpan di dalam folder dan akan tampil setelah folder dibuka.</p></div>
            @endif
        </section>
    @else
        @php
            $detailTabs = [
                'summary' => ['label' => 'Ringkasan', 'icon' => 'file'],
                'versions' => ['label' => 'Versi & OCR', 'icon' => 'folder'],
                'retention' => ['label' => 'Retensi', 'icon' => 'clock'],
                'history' => ['label' => 'Riwayat', 'icon' => 'chart'],
            ];
            $latestOcrJob = $detail->ocrJobs->sortByDesc('created_at')->first();
            $latestDecision = $detail->retentionDecisions->sortByDesc('decided_at')->first();
            $retentionDue = $detail->retention_until && $detail->retention_until->isPast();
        @endphp
        <x-modal maxWidth="max-w-4xl"><div class="flex max-h-[72vh] min-h-0 flex-col overflow-hidden">
            <header class="shrink-0 border-b border-stone-100 p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Detail Arsip</p><h2 class="mt-1 truncate text-xl font-bold text-stone-900">{{ $detail->title }}</h2><p class="mt-1 font-mono text-xs font-bold text-emerald-700">{{ $detail->archive_number }}</p></div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-stone-600 ring-1 ring-stone-200">{{ $accessLabels[$detail->access_level] ?? $detail->access_level }}</span>
                        <x-workflow-status :status="$detail->status" context="archive" />
                        <button type="button" wire:click="closeDetail" aria-label="Tutup" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 transition hover:bg-stone-100 hover:text-stone-800"><x-icon name="close" class="h-5 w-5" /></button>
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-stone-500"><span>{{ $categoryLabels[$detail->category] ?? 'Dokumen' }}</span><span>{{ $detail->document_date?->translatedFormat('d F Y') ?: 'Tanggal belum diisi' }}</span><span>{{ $detail->versions->count() }} versi dokumen</span></div>
            </header>

            <nav class="shrink-0 overflow-x-auto border-b border-stone-100 bg-white px-3 sm:px-6" aria-label="Bagian detail arsip">
                <div class="flex min-w-max gap-1 py-2">
                    @foreach($detailTabs as $tab => $item)
                        <button type="button" wire:click="selectDetailTab('{{ $tab }}')" class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ $detailTab === $tab ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'text-stone-500 hover:bg-emerald-50 hover:text-emerald-700' }}" aria-current="{{ $detailTab === $tab ? 'page' : 'false' }}">
                            <x-icon :name="$item['icon']" class="h-4 w-4" /> {{ $item['label'] }}
                            @if($tab === 'versions')<span class="rounded-full px-1.5 py-0.5 text-[0.65rem] {{ $detailTab === $tab ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $detail->versions->count() }}</span>@endif
                        </button>
                    @endforeach
                </div>
            </nav>

            <div class="min-h-0 flex-1 overflow-y-auto p-5 sm:p-7" style="overscroll-behavior: contain; scrollbar-gutter: stable;">
                @if($notice)<div class="mb-5 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ $notice }}</div>@endif
                @error('ocr')<div class="mb-5 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $message }}</div>@enderror

                @if($detailTab === 'summary')
                    <div class="flex flex-col gap-5">
                        <div class="space-y-5">
                            <div><h3 class="text-lg font-bold text-stone-900">Informasi Dokumen</h3><p class="mt-1 text-sm text-stone-500">Identitas utama yang digunakan untuk menemukan dan mengenali arsip.</p></div>
                            <div class="grid min-w-0 gap-3 sm:grid-cols-2">
                                @foreach([
                                    ['Nomor dokumen', $detail->source?->document_number ?? null, 'file'],
                                    ['Kode klasifikasi', $detail->classification_code, 'folder'],
                                    ['Tanggal dokumen', $detail->document_date?->translatedFormat('d F Y'), 'calendar'],
                                    ['Tingkat akses', $accessLabels[$detail->access_level] ?? $detail->access_level, 'lock'],
                                    ['Masa retensi', $detail->retention_until?->translatedFormat('d F Y'), 'clock'],
                                    ['Terakhir diperbarui', \App\Support\LocalTime::format($detail->updated_at, 'd M Y, H:i'), 'chart'],
                                ] as [$label, $value, $icon])
                                    <article class="min-w-0 rounded-2xl border border-stone-100 bg-stone-50/60 p-4"><span class="grid h-9 w-9 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-stone-100"><x-icon :name="$icon" class="h-4 w-4" /></span><p class="mt-3 text-xs font-bold uppercase tracking-[0.08em] text-stone-400">{{ $label }}</p><p class="mt-1 break-normal font-bold leading-6 text-stone-800">{{ $value ?: 'Belum diisi' }}</p></article>
                                @endforeach
                            </div>
                            <article class="rounded-2xl border border-stone-100 p-5"><h4 class="font-bold text-stone-900">Deskripsi Dokumen</h4><p class="mt-2 whitespace-pre-line text-sm leading-7 text-stone-600">{{ $detail->description ?: 'Belum ada deskripsi untuk dokumen ini.' }}</p></article>
                            @if($canManage)<div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4"><label><span class="mb-2 block text-sm font-bold text-stone-700">Pindahkan ke folder</span><x-select wire:model="moveArchiveFolderId"><option value="">Pilih folder tujuan</option>@foreach($folderOptions as $folderOption)<option value="{{ $folderOption['id'] }}">{{ $folderOption['label'] }}</option>@endforeach</x-select></label><x-button size="sm" wire:click="moveArchive" class="mt-3">Pindahkan Arsip</x-button></div>@endif
                        </div>
                        <aside class="space-y-4">
                            <button type="button" wire:click="selectDetailTab('versions')" class="w-full cursor-pointer rounded-2xl border border-sky-100 bg-sky-50/60 p-4 text-left transition hover:bg-sky-50"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.08em] text-sky-700">Status OCR</p><p class="mt-2 font-bold text-stone-900">{{ \App\Support\WorkflowStatus::resolve($detail->ocr_status, 'ocr')['label'] }}</p><p class="mt-1 text-xs leading-5 text-stone-500">{{ $latestOcrJob ? 'Proses terakhir '.$latestOcrJob->created_at->diffForHumans() : 'Belum pernah menjalankan OCR' }}</p></div><x-icon name="chevron-right" class="h-5 w-5 text-sky-600" /></div></button>
                            <button type="button" wire:click="selectDetailTab('retention')" class="w-full cursor-pointer rounded-2xl border {{ $retentionDue ? 'border-amber-200 bg-amber-50' : 'border-emerald-100 bg-emerald-50/60' }} p-4 text-left transition hover:brightness-95"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.08em] {{ $retentionDue ? 'text-amber-700' : 'text-emerald-700' }}">Masa Retensi</p><p class="mt-2 font-bold text-stone-900">{{ $detail->retention_until?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</p><p class="mt-1 text-xs leading-5 text-stone-500">{{ $retentionDue ? 'Sudah jatuh tempo dan perlu keputusan' : ($latestDecision ? 'Keputusan terakhir: '.$latestDecision->decided_at?->diffForHumans() : 'Belum ada keputusan retensi') }}</p></div><x-icon name="chevron-right" class="h-5 w-5 {{ $retentionDue ? 'text-amber-600' : 'text-emerald-600' }}" /></div></button>
                        </aside>
                    </div>
                @elseif($detailTab === 'versions')
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Versi Dokumen & OCR</h3><p class="mt-1 text-sm text-stone-500">Buka file, tambahkan versi terbaru, dan periksa hasil pembacaan teks.</p></div></div>
                    <div class="mt-5 space-y-4">
                        @foreach($detail->versions->sortByDesc('version_number') as $version)
                            @php
                                $jobs = $version->ocrJobs->sortByDesc('created_at')->values();
                                $currentJob = $jobs->first();
                                $olderJobs = $jobs->slice(1);
                                $hasActiveOcr = $jobs->contains(fn($job) => in_array($job->status, ['PENDING', 'PROCESSING', 'REVIEW_REQUIRED', 'CONFIRMED'], true));
                            @endphp
                            <article class="overflow-hidden rounded-3xl border border-stone-100 bg-white shadow-sm">
                                <div class="flex flex-wrap items-start justify-between gap-4 p-5">
                                    <div class="flex min-w-0 gap-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="file" class="h-5 w-5" /></span><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><p class="font-bold text-stone-900">Versi {{ $version->version_number }}</p>@if($version->is_current)<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[0.65rem] font-bold text-emerald-700">Terbaru</span>@endif</div><a href="{{ route('digital-archive-versions.show', $version->uid) }}" target="_blank" class="mt-1 block break-all text-sm font-bold text-sky-700 hover:underline">{{ $version->original_name }}</a><p class="mt-1 text-xs text-stone-400">{{ $variantLabels[$version->variant_type] ?? str($version->variant_type)->headline() }} · {{ number_format($version->size_bytes / 1024, 1, ',', '.') }} KB · ditambahkan {{ $version->created_at->diffForHumans() }}</p></div></div>
                                    @if(($canUpload || $canManage) && in_array($version->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true) && !$hasActiveOcr)<x-button size="sm" wire:click="runOcr('{{ $version->uid }}')">Jalankan OCR</x-button>@endif
                                </div>

                                @if($currentJob)
                                    <div class="border-t border-stone-100 bg-stone-50/60 p-4 sm:px-5">
                                        <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.08em] text-stone-400">Proses OCR Terbaru</p><div class="mt-2"><x-workflow-status :status="$currentJob->status" context="ocr" :label="'OCR '.\App\Support\WorkflowStatus::resolve($currentJob->status, 'ocr')['label']" compact /></div></div><div class="text-right text-xs text-stone-500"><p>Bahasa: Indonesia & Inggris</p><p class="mt-1">{{ \App\Support\LocalTime::format($currentJob->created_at, 'd M Y, H:i') }}</p></div></div>
                                        @if($currentJob->error_message)<p class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $currentJob->error_message }}</p>@endif
                                        @if($currentJob->status === 'REVIEW_REQUIRED' && $canManage)<x-button variant="soft" size="sm" wire:click="openOcrReview('{{ $currentJob->uid }}')" class="mt-3">Periksa dan Konfirmasi</x-button>@elseif($currentJob->status === 'REVIEW_REQUIRED')<p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800">Menunggu konfirmasi Kaur Tata Usaha atau Sekretaris Desa.</p>@endif
                                        @if($currentJob->status === 'CONFIRMED')<p class="mt-3 text-sm font-semibold text-emerald-700">Dikonfirmasi oleh {{ $currentJob->reviewer?->name ?? 'pejabat pengelola arsip' }} · {{ $currentJob->reviewed_at?->diffForHumans() }}</p>@endif
                                        @if($currentJob->status === 'REVIEW_REQUIRED' && $reviewingOcrUid === $currentJob->uid)<div class="mt-4 rounded-2xl border border-emerald-100 bg-white p-4"><label class="text-sm font-bold text-stone-700">Teks hasil OCR</label><textarea wire:model="correctedText" rows="10" class="mt-2 w-full rounded-2xl border border-stone-200 p-3 text-sm leading-6 outline-none focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100"></textarea><x-button size="sm" wire:click="confirmOcr('{{ $currentJob->uid }}')" class="mt-3">Konfirmasi Teks OCR</x-button></div>@endif
                                        @if($olderJobs->isNotEmpty())<details class="mt-3"><summary class="cursor-pointer text-xs font-bold text-stone-500 hover:text-emerald-700">Lihat {{ $olderJobs->count() }} proses OCR sebelumnya</summary><div class="mt-2 space-y-2">@foreach($olderJobs as $job)<div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-3 py-2 text-xs"><x-workflow-status :status="$job->status" context="ocr" compact /><span class="text-stone-400">{{ $job->created_at->translatedFormat('d M Y, H:i') }}</span></div>@endforeach</div></details>@endif
                                    </div>
                                @else
                                    <div class="border-t border-stone-100 bg-stone-50/60 px-5 py-3 text-sm text-stone-500">OCR belum pernah dijalankan untuk versi ini.</div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                    @if($canUpload)<div class="mt-5 rounded-2xl border border-sky-100 bg-sky-50/60 p-4"><p class="mb-3 text-sm font-bold text-sky-900">Tambahkan Versi Dokumen</p><div class="flex flex-col gap-3 sm:flex-row sm:items-center"><input type="file" wire:model="versionFile" class="min-w-0 flex-1 text-sm"><x-button variant="soft" size="sm" wire:click="addVersion">Tambah Versi</x-button></div>@error('versionFile')<p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror</div>@endif
                @elseif($detailTab === 'retention')
                    <div><h3 class="text-lg font-bold text-stone-900">Masa Simpan & Keputusan Retensi</h3><p class="mt-1 text-sm text-stone-500">Tentukan tindak lanjut dokumen berdasarkan kebutuhan dan masa simpannya.</p></div>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3"><article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4"><p class="text-xs font-bold uppercase text-stone-400">Retensi Saat Ini</p><p class="mt-2 font-bold text-stone-900">{{ $detail->retention_until?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</p></article><article class="rounded-2xl border {{ $retentionDue ? 'border-amber-200 bg-amber-50' : 'border-emerald-100 bg-emerald-50/60' }} p-4"><p class="text-xs font-bold uppercase {{ $retentionDue ? 'text-amber-700' : 'text-emerald-700' }}">Kondisi</p><p class="mt-2 font-bold text-stone-900">{{ $retentionDue ? 'Sudah jatuh tempo' : 'Masih dalam masa simpan' }}</p></article><article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4"><p class="text-xs font-bold uppercase text-stone-400">Jumlah Keputusan</p><p class="mt-2 font-bold text-stone-900">{{ $detail->retentionDecisions->count() }} keputusan</p></article></div>
                    @if($canRetentionReview)
                        <form wire:submit="decideRetention" class="mt-5 overflow-hidden rounded-3xl border border-amber-200/80 bg-gradient-to-br from-amber-50/80 to-white shadow-sm">
                            <div class="border-b border-amber-100 px-5 py-4"><h4 class="font-bold text-stone-900">Catat Keputusan Retensi</h4><p class="mt-1 text-xs text-stone-500">Alasan wajib diisi agar keputusan dapat dipertanggungjawabkan.</p></div>
                            <div class="grid gap-4 p-5 md:grid-cols-2"><label><span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Keputusan</span><x-select wire:model.live="retentionForm.decision"><option value="KEEP">Pertahankan</option><option value="EXTEND">Perpanjang retensi</option><option value="ARCHIVE">Arsip permanen</option><option value="PROPOSE_DESTRUCTION">Usulkan pemusnahan</option></x-select></label><label><span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Retensi baru</span><x-input type="date" wire:model="retentionForm.new_date" :disabled="$retentionForm['decision'] !== 'EXTEND'" class="disabled:cursor-not-allowed disabled:bg-stone-100 disabled:text-stone-400" /></label><label class="md:col-span-2"><span class="mb-2 block text-xs font-bold uppercase tracking-wide text-amber-800">Alasan keputusan</span><x-textarea rows="3" wire:model="retentionForm.reason" placeholder="Jelaskan pertimbangan keputusan retensi" /></label></div>
                            @if($errors->has('retentionForm.reason') || $errors->has('retentionForm.new_date'))<div class="mx-5 mb-4 rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700">{{ $errors->first('retentionForm.reason') ?: $errors->first('retentionForm.new_date') }}</div>@endif
                            <div class="flex justify-end border-t border-amber-100 bg-amber-50/40 px-5 py-4"><x-button type="submit" variant="warning" wire:loading.attr="disabled" wire:target="decideRetention"><span wire:loading.remove wire:target="decideRetention" class="inline-flex items-center gap-2"><x-icon name="check" class="h-4 w-4" /> Simpan Keputusan</span><span wire:loading wire:target="decideRetention">Menyimpan...</span></x-button></div>
                        </form>
                    @else
                        <div class="mt-5 rounded-2xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">Keputusan retensi dilakukan oleh Kaur Tata Usaha atau Sekretaris Desa.</div>
                    @endif
                    @if($latestDecision)<article class="mt-5 rounded-2xl border border-stone-100 p-5"><p class="text-xs font-bold uppercase tracking-[0.08em] text-stone-400">Keputusan Terakhir</p><p class="mt-2 font-bold text-stone-900">{{ ['KEEP'=>'Dipertahankan','EXTEND'=>'Retensi diperpanjang','ARCHIVE'=>'Dijadikan arsip permanen','PROPOSE_DESTRUCTION'=>'Diusulkan untuk pemusnahan'][$latestDecision->decision] ?? str($latestDecision->decision)->headline() }}</p><p class="mt-1 text-sm leading-6 text-stone-600">{{ $latestDecision->reason }}</p><p class="mt-2 text-xs text-stone-400">{{ $latestDecision->decider?->name ?? 'Pejabat pengelola arsip' }} · {{ \App\Support\LocalTime::format($latestDecision->decided_at, 'd M Y, H:i') }}</p></article>@endif
                @else
                    <div><h3 class="text-lg font-bold text-stone-900">Riwayat Arsip</h3><p class="mt-1 text-sm text-stone-500">Jejak versi dokumen, proses OCR, dan keputusan retensi.</p></div>
                    <div class="mt-5 space-y-3">
                        @foreach($detail->retentionDecisions->sortByDesc('decided_at') as $decision)<article class="rounded-2xl border border-amber-100 bg-amber-50/40 p-4"><div class="flex items-start gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-amber-700"><x-icon name="clock" class="h-4 w-4" /></span><div><p class="font-bold text-stone-900">Keputusan retensi: {{ ['KEEP'=>'Dipertahankan','EXTEND'=>'Diperpanjang','ARCHIVE'=>'Arsip permanen','PROPOSE_DESTRUCTION'=>'Diusulkan musnah'][$decision->decision] ?? str($decision->decision)->headline() }}</p><p class="mt-1 text-sm leading-6 text-stone-600">{{ $decision->reason }}</p><p class="mt-1 text-xs text-stone-400">{{ $decision->decider?->name ?? 'Pejabat pengelola arsip' }} · {{ \App\Support\LocalTime::format($decision->decided_at, 'd M Y, H:i') }}</p></div></div></article>@endforeach
                        @foreach($detail->ocrJobs->sortByDesc('created_at') as $job)<article class="rounded-2xl border border-sky-100 bg-sky-50/40 p-4"><div class="flex items-start gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-sky-700"><x-icon name="chart" class="h-4 w-4" /></span><div><p class="font-bold text-stone-900">Proses OCR · {{ \App\Support\WorkflowStatus::resolve($job->status, 'ocr')['label'] }}</p><p class="mt-1 text-xs text-stone-400">Versi {{ $job->version?->version_number ?? '-' }} · {{ \App\Support\LocalTime::format($job->created_at, 'd M Y, H:i') }}</p>@if($job->reviewer)<p class="mt-1 text-xs text-emerald-700">Dikonfirmasi oleh {{ $job->reviewer->name }}</p>@endif</div></div></article>@endforeach
                        @foreach($detail->versions->sortByDesc('created_at') as $version)<article class="rounded-2xl border border-stone-100 p-4"><div class="flex items-start gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-stone-50 text-stone-600"><x-icon name="file" class="h-4 w-4" /></span><div><p class="font-bold text-stone-900">Versi {{ $version->version_number }} ditambahkan</p><p class="mt-1 break-all text-sm text-stone-600">{{ $version->original_name }}</p><p class="mt-1 text-xs text-stone-400">{{ \App\Support\LocalTime::format($version->created_at, 'd M Y, H:i') }}</p></div></div></article>@endforeach
                        @if($detail->versions->isEmpty() && $detail->ocrJobs->isEmpty() && $detail->retentionDecisions->isEmpty())<div class="rounded-2xl border border-dashed border-stone-200 py-12 text-center text-stone-500">Belum ada riwayat arsip.</div>@endif
                    </div>
                @endif
            </div>
        </div></x-modal>
    @endif

    @if($formOpen)
        <x-modal maxWidth="max-w-3xl">
            <form wire:submit="save">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Administrasi Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">Unggah Dokumen Desa</h3><p class="mt-1 text-sm text-stone-500">Simpan dokumen, klasifikasi, dan masa retensinya dalam arsip digital.</p></div><x-button variant="ghost" size="sm" wire:click="$set('formOpen',false)" aria-label="Tutup" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button></header>
                <div class="grid max-h-[65vh] gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                    @if($requiresVillageSelection)<div class="sm:col-span-2"><x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@error('form.village_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>@endif
                    @foreach([['title','Judul','text'],['document_number','Nomor dokumen','text'],['document_date','Tanggal dokumen','date'],['classification_code','Kode klasifikasi','text'],['retention_until','Retensi sampai','date']] as [$name,$label,$type])<label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $type }}" wire:model="form.{{ $name }}" />@error('form.'.$name)<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endforeach
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span><x-select wire:model.live="form.category"><option value="DECREE">Surat Keputusan</option><option value="VILLAGE_REGULATION">Peraturan Desa</option><option value="HEAD_REGULATION">Peraturan Kepala Desa</option><option value="PUBLIC_SERVICE_LETTER">Surat Pelayanan</option><option value="RESIDENT_DOCUMENT">Dokumen Penduduk</option><option value="PHOTO">Foto</option><option value="VIDEO">Video</option><option value="REPORT">Laporan</option><option value="MINUTES">Notulen</option><option value="AGREEMENT">Perjanjian</option><option value="OTHER">Lainnya</option></x-select>@error('form.category')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Tingkat akses</span><x-select wire:model="form.access_level">@foreach($allowedAccessLevels as $level)<option value="{{ $level }}">{{ $accessLabels[$level] }}</option>@endforeach</x-select>@error('form.access_level')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Folder tujuan</span><x-select wire:model="form.archive_folder_id"><option value="">Pilih folder arsip</option>@foreach($folderOptions as $folderOption)<option value="{{ $folderOption['id'] }}">{{ $folderOption['label'] }}</option>@endforeach</x-select>@error('form.archive_folder_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Deskripsi</span><x-textarea wire:model="form.description" rows="3" placeholder="Ringkasan isi atau kegunaan dokumen" />@error('form.description')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">File dokumen</span><x-file-input wire:model="documentFile" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,.mp4,.webm,.mov" />@error('documentFile')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 p-5 sm:flex-row sm:justify-end sm:px-6"><x-button variant="secondary" wire:click="$set('formOpen',false)">Batal</x-button><x-button type="submit"><x-icon name="check" class="h-4 w-4" /> Simpan Arsip</x-button></footer>
            </form>
        </x-modal>
    @endif

    @if($folderFormOpen)
        <x-modal maxWidth="max-w-lg"><form wire:submit="createFolder"><header class="border-b border-stone-100 p-5"><h3 class="text-lg font-bold text-stone-900">Buat Folder Arsip</h3><p class="mt-1 text-sm text-stone-500">Folder baru dibuat di {{ $selectedFolder?->name ?? 'tingkat utama' }}.</p></header><div class="space-y-4 p-5"><label><span class="mb-2 block text-sm font-bold text-stone-700">Nama folder</span><x-input wire:model="folderName" autofocus />@error('folderName')<span class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror @error('folder')<span class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div><footer class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="$set('folderFormOpen',false)">Batal</x-button><x-button type="submit">Buat Folder</x-button></footer></form></x-modal>
    @endif
</div>
