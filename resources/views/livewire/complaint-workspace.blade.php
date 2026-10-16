<div>
    <x-toast :notice="$notice" :seq="$flash" />

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Pengaduan', 'value' => $stats['total'], 'icon' => 'file', 'tone' => 'emerald'],
            ['label' => 'Menunggu Proses', 'value' => $stats['waiting'], 'icon' => 'clock', 'tone' => 'amber'],
            ['label' => 'Dalam Tindak Lanjut', 'value' => $stats['progress'], 'icon' => 'arrow-right', 'tone' => 'blue'],
            ['label' => 'Selesai', 'value' => $stats['resolved'], 'icon' => 'check', 'tone' => 'rose'],
        ] as $stat)
            @php($tone = match($stat['tone']) {'amber'=>'bg-amber-50 text-amber-600 ring-amber-100','blue'=>'bg-sky-50 text-sky-600 ring-sky-100','rose'=>'bg-rose-50 text-rose-600 ring-rose-100',default=>'bg-emerald-50 text-emerald-600 ring-emerald-100'})
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between gap-4"><div><p class="text-sm font-semibold text-stone-500">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p></div><span class="grid h-12 w-12 place-items-center rounded-2xl ring-1 ring-inset {{ $tone }}"><x-icon :name="$stat['icon']" class="h-6 w-6" /></span></div>
            </article>
        @endforeach
    </section>

    @if($section === 'complaint_dashboard' && $charts)
        <section class="mt-6 grid gap-4 xl:grid-cols-2" aria-label="Grafik statistik pengaduan">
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
        </section>
    @endif

    <section class="mt-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[.62rem] font-bold uppercase tracking-[.14em] text-emerald-700 ring-1 ring-emerald-100">Pengaduan Masyarakat</span><h2 class="mt-2.5 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2><p class="mt-1.5 text-sm text-stone-500">{{ $sectionDescription }}</p></div>
            <div class="flex flex-wrap gap-2">@if($section==='complaint_reports' && auth()->user()->hasPermission('pengaduan.export'))<a href="{{ route('complaints.reports.print', ['village_id'=>$villageId,'status'=>$statusFilter,'urgency'=>$urgencyFilter]) }}" target="_blank"><x-button type="button" variant="secondary">Cetak</x-button></a><a href="{{ route('complaints.reports.csv', ['village_id'=>$villageId,'status'=>$statusFilter,'urgency'=>$urgencyFilter]) }}"><x-button type="button" variant="secondary">Unduh CSV</x-button></a>@endif @if(auth()->user()->hasPermission(auth()->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'))<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Buat Pengaduan</x-button>@endif</div>
        </div>

        <x-filter.bar>
            <x-filter.summary :total="$total" :from="$from" :to="$to" noun="pengaduan" />
            @if(!auth()->user()->isCitizen())<div class="w-full sm:w-56"><x-filter.select wire:model.live="assignmentFilter" label="Filter penugasan"><option value="">Semua penugasan</option><option value="mine">Tugas aktif saya</option></x-filter.select></div>@endif
        </x-filter.bar>
        <x-filter.bar layout="population">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nomor tiket atau judul..." label="Cari pengaduan" />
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
                            <td class="px-5 py-3.5"><div class="flex flex-wrap justify-end gap-2"><x-button size="sm" variant="soft" wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>@if(in_array($row->status,['DRAFT','REVISION_REQUIRED']))<x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button><x-button size="sm" wire:click="submit('{{ $row->uid }}')">Ajukan</x-button>@endif</div></td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100"><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="file" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada pengaduan</p><p class="mt-1 text-sm text-stone-500">Buat pengaduan pertama atau ubah filter pencarian.</p>@if(auth()->user()->hasPermission(auth()->user()->isCitizen() ? 'pengaduan.submit' : 'pengaduan.register'))<x-button wire:click="openCreate" class="mt-5">Buat Pengaduan</x-button>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between gap-3 border-t border-stone-100 px-5 py-4"><p class="text-sm font-medium text-stone-500">Halaman {{ $page }} dari {{ $lastPage }}</p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$page<=1">Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$page>=$lastPage">Berikutnya</x-button></div></div>
    </section>

    @if($formOpen)
        <x-modal maxWidth="max-w-4xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Form Pengaduan</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Ubah Draf' : 'Buat Pengaduan' }}</h3></div><button type="button" wire:click="$set('formOpen',false)" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col"><div class="grid min-h-0 flex-1 gap-4 overflow-y-auto p-5 sm:grid-cols-2">
                @if(!auth()->user()->isCitizen() && auth()->user()->scope_type !== 'village' && !$editingUid)
                    <div class="sm:col-span-2"><x-searchable-select label="Desa pengaduan" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa tujuan..." />@if(!$villageId)<p class="mt-2 text-sm font-semibold text-amber-700">Pilih desa sebelum mengisi pengaduan.</p>@endif</div>
                @endif
                @if(!auth()->user()->isCitizen())<div class="sm:col-span-2"><x-searchable-select label="Pelapor dari Data Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['reporter_resident_id'] ?? null" placeholder="Ketik minimal 2 huruf nama..." /></div><label><span class="mb-2 block text-sm font-bold text-stone-700">Kanal penerimaan</span><x-select wire:model="form.submission_channel"><option value="COUNTER">Loket</option><option value="PHONE">Telepon</option><option value="LETTER">Surat</option><option value="OTHER">Lainnya</option></x-select></label>@endif
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tipe pengaduan</span><x-select wire:model.live="form.urgency"><option value="NORMAL">Normal</option><option value="EMERGENCY">Darurat</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis laporan</span><x-select wire:model="form.type"><option value="COMPLAINT">Pengaduan</option><option value="ASPIRATION">Aspirasi</option><option value="SUGGESTION">Saran</option><option value="CRITICISM">Kritik</option><option value="INFORMATION_REQUEST">Permohonan Informasi</option></x-select></label>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kategori</span><x-select wire:model.live="form.complaint_category_id" :disabled="!$villageId && !$editingUid"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</x-select></label>
                <section class="sm:col-span-2 rounded-2xl border border-stone-100 bg-stone-50 p-4">
                    <h4 class="font-bold text-stone-800">Tujuan pengajuan sesuai kategori</h4>
                    @if($routing)
                        <ul class="mt-2 space-y-1 text-sm text-stone-700">@foreach($routing->recipients as $recipient)<li>{{ $recipient->institution?->name ?? 'Pimpinan / Perangkat' }} · {{ $recipient->user?->name }}</li>@endforeach</ul>
                        <p class="mt-3 text-sm text-stone-600">SLA sejak pengajuan: respons {{ $routing->response_sla_minutes }} menit · penyelesaian {{ $routing->resolution_sla_minutes }} menit.</p>
                    @elseif(($form['urgency'] ?? 'NORMAL') === 'EMERGENCY')
                        <p class="mt-2 text-sm font-semibold text-rose-700">Tujuan darurat kategori ini belum diatur. Administrator perlu mengatur penerima sebelum pengaduan dapat diajukan.</p>
                    @else
                        <p class="mt-2 text-sm text-stone-500">Pengaduan akan diverifikasi dan ditugaskan oleh petugas. Tujuan otomatis dapat diatur per kategori.</p>
                    @endif
                    <p class="mt-2 text-xs text-stone-500">{{ ($form['urgency'] ?? 'NORMAL') === 'EMERGENCY' ? 'Darurat langsung diteruskan ke seluruh penerima saat diajukan.' : 'Normal diteruskan ke penerima setelah verifikasi.' }}</p>
                </section>
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kerahasiaan</span><x-select wire:model="form.confidentiality"><option value="NORMAL">Normal</option><option value="CONFIDENTIAL">Rahasiakan identitas dari petugas yang tidak berkepentingan</option></x-select></label>
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Judul</span><x-input wire:model="form.title" /></label>
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Uraian lengkap</span><x-textarea rows="5" wire:model="form.description" /></label>
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Lokasi kejadian</span><x-textarea wire:model="form.location_text" /></label>
                <section class="sm:col-span-2 space-y-3" aria-label="Koordinat lokasi kejadian">
                    <div><h4 class="text-sm font-bold text-stone-800">Titik lokasi kejadian</h4><p class="mt-1 text-xs text-stone-500">Klik peta atau geser penanda untuk menentukan titik kejadian. Peta akan otomatis memperbesar lokasi yang dipilih.</p></div>
                    <div wire:key="complaint-location-editor-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ latitude: $wire.entangle('form.latitude').live, longitude: $wire.entangle('form.longitude').live, editable: true, selectionZoom: 16, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100 sm:h-80"></div></div>
                    <div class="grid gap-3 sm:grid-cols-2"><label><span class="mb-1 block text-sm font-bold text-stone-700">Latitude</span><x-input type="number" step="0.0000001" min="-90" max="90" wire:model.live.debounce.400ms="form.latitude" /></label><label><span class="mb-1 block text-sm font-bold text-stone-700">Longitude</span><x-input type="number" step="0.0000001" min="-180" max="180" wire:model.live.debounce.400ms="form.longitude" /></label></div>
                    <p class="text-xs text-stone-500">Kosongkan kedua koordinat jika titik belum diketahui. Peta dasar membutuhkan internet.</p>
                </section>
                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Lampiran PDF/foto (maks. 5 MB)</span><input type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full rounded-2xl border border-stone-200 p-3 text-sm"></label>
                @foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600 sm:col-span-2">{{ $message }}</p>@endforeach
            </div><div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('formOpen',false)">Batal</x-button><x-button type="submit">Simpan Draf</x-button></div></form>
        </x-modal>
    @endif

    @if($detail)
        <x-modal maxWidth="max-w-4xl" class="max-h-[calc(100vh-2rem)] overflow-y-auto">
            <div class="flex items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $detail->ticket_number ?: 'Draf Pengaduan' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->title }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detail->category->name }} · {{ App\Support\WorkflowStatus::resolve($detail->status, 'complaint')['label'] }}</p></div><button wire:click="closeDetail" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div>
            <div class="grid gap-5 p-5 sm:grid-cols-2"><div class="sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wider text-stone-400">Uraian</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-stone-700">{{ $detail->description }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Pelapor</p><p class="mt-1 text-sm font-semibold text-stone-700">{{ $detail->confidentiality==='CONFIDENTIAL' && !auth()->user()->hasPermission('pengaduan.view_identity') && !auth()->user()->isCitizen() ? 'Identitas dirahasiakan' : ($detail->reporterResident?->full_name ?? 'Tidak tercatat') }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Penanggung jawab</p><p class="mt-1 text-sm font-semibold text-stone-700">{{ $detail->currentAssignment?->assignee?->name ?? 'Belum ditugaskan' }}</p></div>
                <section class="sm:col-span-2 space-y-3 rounded-2xl border border-stone-100 p-4" aria-label="Lokasi kejadian pengaduan">
                    <h4 class="font-bold text-stone-800">Lokasi Kejadian</h4>
                    <p class="whitespace-pre-line text-sm text-stone-600">{{ $detail->location_text ?: 'Keterangan lokasi belum dicatat.' }}</p>
                    @if($detail->latitude !== null && $detail->longitude !== null)
                        <div wire:key="complaint-location-detail-{{ $detail->uid }}" x-data="leafletCoordinatePicker({ latitude: {{ Illuminate\Support\Js::from($detail->latitude) }}, longitude: {{ Illuminate\Support\Js::from($detail->longitude) }}, editable: false, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-64 w-full bg-stone-100"></div></div>
                        <p class="font-mono text-xs text-stone-500">{{ $detail->latitude }}, {{ $detail->longitude }}</p>
                    @else
                        <p class="text-xs text-stone-400">Titik koordinat belum dicatat.</p>
                    @endif
                </section>
                <section class="sm:col-span-2 rounded-2xl border border-stone-100 p-4">
                    <h4 class="font-bold text-stone-800">Penerima & Batas Tindak Lanjut</h4>
                    <p class="mt-2 text-sm text-stone-600">Tipe: {{ $detail->urgency === 'EMERGENCY' ? 'Darurat' : 'Normal' }}@if($detail->response_due_at) · Batas respons {{ $detail->response_due_at->format('d/m/Y H:i') }}@endif @if($detail->resolution_due_at) · Batas penyelesaian {{ $detail->resolution_due_at->format('d/m/Y H:i') }}@endif</p>
                    <div class="mt-3 space-y-3">@forelse($detail->assignments->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS', 'COMPLETED']) as $assignment)
                        <div class="rounded-xl bg-stone-50 p-3"><p class="text-sm font-bold text-stone-800">{{ $assignment->institution?->name ?? 'Pimpinan / Perangkat' }} · {{ $assignment->assignee?->name }}</p><p class="mt-1 text-xs text-stone-500">{{ ['PENDING'=>'Menunggu respons','READ'=>'Sudah dibaca','IN_PROGRESS'=>'Ditindaklanjuti','COMPLETED'=>'Selesai'][$assignment->status] ?? $assignment->status }} · Batas {{ $assignment->due_at?->format('d/m/Y H:i') }}</p>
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
                @if(auth()->user()->hasPermission('pengaduan.assign') && in_array($detail->status,['VERIFIED','ASSIGNED','IN_PROGRESS','REOPENED']))<x-button wire:click="openAction('{{ $detail->uid }}','assign')">{{ $detail->current_assignment_id ? 'Tugaskan Ulang' : 'Tugaskan' }}</x-button>@endif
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
        <x-modal maxWidth="max-w-xl" class="overflow-hidden"><div class="border-b border-stone-100 p-5"><h3 class="text-xl font-bold text-stone-900">{{ $actionType === 'assign' ? ($detail?->current_assignment_id ? 'Tugaskan Ulang Pengaduan' : 'Tugaskan Pengaduan') : 'Tindakan Pengaduan' }}</h3></div><form wire:submit="executeAction"><div class="grid gap-4 p-5">
            @if(in_array($actionType, ['follow_up', 'resolve']) && $detail)
                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tugas penerima</span><x-select wire:model="actionForm.complaint_assignment_id">@foreach($detail->assignments->whereIn('status', ['PENDING', 'READ', 'IN_PROGRESS']) as $assignment)@if(auth()->user()->hasPermission('pengaduan.assign') || (int)$assignment->to_user_id === (int)auth()->id())<option value="{{ $assignment->id }}">{{ $assignment->institution?->name ?? 'Pimpinan / Perangkat' }} · {{ $assignment->assignee?->name }}</option>@endif @endforeach</x-select></label>
            @endif
            @if($actionType==='assign')@if($detail?->current_assignment_id)<p class="rounded-2xl bg-amber-50 p-3 text-sm leading-6 text-amber-900">Gunakan penugasan ulang jika pengaduan belum direspons atau perlu ditangani petugas lain. Tugas penerima utama sebelumnya diteruskan ke penerima baru dan riwayat penugasan tetap tersimpan.</p>@endif<x-searchable-select label="Petugas penerima" search-model="assigneeSearch" select-action="selectAssignee" :options="$assigneeOptions" :search-value="$assigneeSearch" :selected-value="$actionForm['to_user_id'] ?? null" placeholder="Cari nama petugas..." /><label><span class="mb-2 block text-sm font-bold text-stone-700">Instruksi</span><x-textarea wire:model="actionForm.instruction" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Batas waktu</span><x-input type="datetime-local" wire:model="actionForm.due_at" /></label>
            @elseif($actionType==='follow_up')<p class="text-sm text-stone-500">Tindak lanjut pertama sekaligus mencatat penerimaan tugas dan waktu respons.</p><label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis tindakan</span><x-select wire:model="actionForm.action_type"><option value="FIELD_CHECK">Pemeriksaan Lapangan</option><option value="COORDINATION">Koordinasi</option><option value="SERVICE">Pelayanan</option><option value="REPAIR">Perbaikan</option><option value="CLARIFICATION">Klarifikasi</option><option value="OTHER">Lainnya</option></x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Ringkasan untuk pelapor</span><x-textarea wire:model="actionForm.public_summary" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan internal</span><x-textarea wire:model="actionForm.internal_notes" /></label>
            @elseif($actionType==='rate')<label><span class="mb-2 block text-sm font-bold text-stone-700">Nilai layanan</span><x-select wire:model="actionForm.rating">@foreach(range(5,1) as $rating)<option value="{{ $rating }}">{{ $rating }} dari 5</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Ulasan</span><x-textarea wire:model="actionForm.review" /></label><label><span class="mb-2 block text-sm font-bold text-stone-700">Saran perbaikan</span><x-textarea wire:model="actionForm.improvement_suggestion" /></label>
            @else<label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan {{ in_array($actionType,['revision','reject','resolve','reopen','cancel']) ? '(wajib)' : '' }}</span><x-textarea wire:model="actionForm.notes" /></label>@endif
            @if(in_array($actionType,['follow_up','resolve']))<label><span class="mb-2 block text-sm font-bold text-stone-700">Bukti foto/PDF {{ $actionType==='resolve' ? 'penyelesaian' : 'tindak lanjut' }}</span><input type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full rounded-2xl border border-stone-200 p-3 text-sm"></label>@endif
            @foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@endforeach
        </div><div class="flex justify-end gap-2 border-t border-stone-100 p-5"><x-button type="button" variant="secondary" wire:click="$set('actionOpen',false)">Batal</x-button><x-button type="submit">Simpan Tindakan</x-button></div></form></x-modal>
    @endif
</div>
