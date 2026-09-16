<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" />
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div><p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Stunting</p><h2 class="mt-2 text-2xl font-bold text-stone-900">{{ $title }}</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-stone-500">Pelayanan keluarga sesuai kewenangan dan penugasan. Hasil perhitungan bukan diagnosis otomatis; hanya hasil tervalidasi masuk ringkasan status gizi.</p></div>
            <div class="flex flex-wrap gap-2">
                @if($createType)<x-button variant="primary" wire:click="openForm('{{ $createType }}')"><x-icon name="file-plus" class="h-4 w-4" />Tambah Data</x-button>@endif
                @if($section === 'pregnancies' && $user->activeRoleCode() === 'bidan' && $user->hasPermission('stunting.input'))<x-button wire:click="openForm('record')">Catat ANC</x-button>@endif
            </div>
        </div>
        <x-filter.bar>
            @if($table)<x-filter.summary :total="$table->total()" :from="$table->firstItem() ?? 0" :to="$table->lastItem() ?? 0" />@else<span class="text-sm text-stone-500">{{ count($report['rows']) }} desa dalam cakupan laporan</span>@endif
        </x-filter.bar>
        <x-filter.bar>
            @if($table)<x-filter.search wire:model.live.debounce.300ms="search" label="Pencarian" placeholder="Cari nama sasaran / judul / kode..." />@endif
            <x-searchable-select label="Filter desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa (kosong: semua cakupan)" />
            @if($villageId)<x-button wire:click="clearVillage">Semua Desa</x-button>@endif
            @if($report || in_array($section, ['children','pregnancies']))
                <x-searchable-select label="Filter Posyandu" search-model="posyanduSearch" select-action="selectReportReference" :options="$reportReferenceOptions['posyandu']" :search-value="$posyanduSearch" :selected-value="$posyanduId ? 'posyandu:'.$posyanduId : null" />
                <x-searchable-select label="Filter dusun" search-model="hamletSearch" select-action="selectReportReference" :options="$reportReferenceOptions['hamlet']" :search-value="$hamletSearch" :selected-value="$hamletId ? 'hamlet:'.$hamletId : null" />
                @if($posyanduId || $hamletId)<x-button wire:click="clearReportReferences">Hapus Filter Posyandu / Dusun</x-button>@endif
            @endif
            @if($table && !in_array($section, ['children','pregnancies','assignments','audit']))<x-filter.select wire:model.live="statusFilter" label="Status"><option value="">Semua status</option>@foreach(\App\Support\StuntingCatalog::STATUSES as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</x-filter.select>@endif
            @if($report || $section === 'children')<label class="text-xs font-semibold text-stone-500">Awal periode<x-input type="date" wire:model.live="start" /></label><label class="text-xs font-semibold text-stone-500">Akhir periode<x-input type="date" wire:model.live="end" /></label>@endif
            @if($section === 'children')<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="unmeasuredOnly">Belum diukur pada periode ini</label>@endif
        </x-filter.bar>
        @if($report)
            <div class="space-y-5 border-t border-stone-100 p-5">
                @if($errors->any())<div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
                @if($section === 'reports')
                    @if($user->hasPermission('stunting.individual'))<label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" wire:model.live="detailReport">Sertakan daftar individu dan intervensi (privat)</label>@endif
                    <label class="block text-sm font-semibold text-stone-600">Riwayat laporan final (25 terbaru)<x-select wire:model.live="snapshotUid"><option value="">Draf saat ini</option>@foreach($savedReports as $saved)<option value="{{ $saved->uid }}">{{ $saved->filters['start'] }} — {{ $saved->filters['end'] }} · {{ $saved->created_at->format('d/m/Y H:i') }}{{ $saved->supersedes_id ? ' · revisi' : '' }}</option>@endforeach</x-select></label>
                    <div class="flex flex-wrap items-center gap-3">
                        @foreach(['csv' => 'Unduh CSV', 'pdf' => 'Unduh PDF'] as $format => $label)<a class="rounded-xl border border-emerald-200 px-4 py-2 text-sm font-bold text-emerald-700" href="{{ route('stunting.report', ['format' => $format, 'start' => $start, 'end' => $end, 'village_id' => $villageId, 'posyandu_id' => $posyanduId, 'hamlet_id' => $hamletId, 'detail' => $detailReport ? 1 : 0, 'snapshot' => $snapshotUid]) }}">{{ $label }}</a>@endforeach
                        @if($user->hasPermission('stunting.finalize'))<x-button wire:click="finalizeReport">{{ $snapshotUid ? 'Buat Revisi Final' : 'Finalisasi Snapshot' }}</x-button>@endif
                        @if($snapshotUid)<p class="text-xs text-stone-500">Snapshot: {{ $snapshotUid }}</p><x-input wire:model="revisionReason" placeholder="Alasan revisi final" /><x-button wire:click="$set('snapshotUid', null)">Kembali ke Draf</x-button>@endif
                    </div>
                @endif
                @if($section === 'map')
                    @if($user->hasPermission('stunting.map_individual'))<label class="flex gap-2 text-sm font-semibold"><input type="checkbox" wire:model.live="individualMap">Tampilkan lokasi individu (privat, berdasarkan persetujuan lokasi KK)</label>@endif
                    <p class="text-sm text-stone-500">{{ $individualMap ? 'Kepesertaan aktif pada akhir periode, memakai koordinat KK saat ini. Merah: pendek/sangat pendek; kuning: risiko keluarga; hijau: hasil sah lain; abu-abu: belum dapat dinilai. Jangan bagikan di luar petugas berwenang.' : 'Batas wilayah resmi dan ringkasan per desa. Klik wilayah untuk ringkasan; tidak menampilkan titik rumah.' }}</p>
                    @if(count($mapData['features']))
                        <div wire:key="stunting-map-{{ md5(json_encode($mapData)) }}" x-data="stuntingMap({geojson: {{ Illuminate\Support\Js::from($mapData) }}, tileUrl: {{ Illuminate\Support\Js::from(config('administration.maps.tile_url')) }}, attribution: {{ Illuminate\Support\Js::from(config('administration.maps.attribution')) }}, defaultLatitude: {{ config('administration.maps.default_latitude') }}, defaultLongitude: {{ config('administration.maps.default_longitude') }}, defaultZoom: {{ config('administration.maps.default_zoom') }} })" class="overflow-hidden rounded-2xl border border-stone-200"><div x-ref="map" wire:ignore class="h-96 w-full bg-stone-100"></div></div>
                    @else<p class="rounded-xl bg-stone-50 p-4 text-sm text-stone-500">Belum ada geometri / koordinat yang memenuhi izin dalam cakupan ini.</p>@endif
                @endif
                <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs uppercase text-stone-500"><th class="p-3">Desa</th><th class="p-3">Balita</th><th class="p-3">Diukur / sah</th><th class="p-3">Pendek / sangat pendek</th><th class="p-3">Cakupan</th><th class="p-3">Persentase kasus</th><th class="p-3">Ibu hamil / ANC</th><th class="p-3">Intervensi selesai / rencana</th></tr></thead><tbody>
                @forelse($report['rows'] as $row)<tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="p-3 font-semibold">{{ $row['village'] }}</td><td class="p-3">{{ $row['children'] }}</td><td class="p-3">{{ $row['measured'] }} / {{ $row['validated'] }}</td><td class="p-3">{{ $row['stunted'] }}</td><td class="p-3">{{ $row['coverage_percent'] === null ? 'Belum ada data' : $row['coverage_percent'].'%' }}</td><td class="p-3">{{ $row['case_percent'] === null ? 'Belum ada data' : $row['case_percent'].'%' }}</td><td class="p-3">{{ $row['pregnancies'] }} / {{ $row['anc_recipients'] }}</td><td class="p-3">{{ $row['completed_interventions'] }} / {{ $row['planned_interventions'] }}</td></tr>
                @empty<tr><td colspan="8" class="p-10 text-center text-stone-500">Belum ada data dalam cakupan penugasan.</td></tr>@endforelse
                </tbody></table></div>
                <p class="text-xs leading-6 text-stone-500">{{ $report['definition'] }}<br>Referensi: {{ $report['reference'] }} · Dibuat {{ $report['generated_at'] }}</p>
                <h3 class="font-bold text-stone-800">Konvergensi pelayanan & tindak lanjut</h3>
                @if($report['individual_rows'] ?? [])
                    <h3 class="font-bold text-amber-800">Daftar individu privat</h3><p class="text-xs text-stone-500">Pratinjau 100 baris pertama; unduh CSV untuk daftar lengkap. Nama memakai referensi saat ini, identitas penilaian memakai snapshot. Hasil belum sah tidak diberi status normal.</p>
                    <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs uppercase text-stone-500"><th class="p-3">Sasaran</th><th class="p-3">Posyandu</th><th class="p-3">Tanggal ukur / ANC</th><th class="p-3">BB / PB-TB</th><th class="p-3">PB/TB menurut umur</th><th class="p-3">Intervensi / layanan</th></tr></thead><tbody>@foreach(array_slice($report['individual_rows'],0,100) as $r)<tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="p-3">{{ $r['name'] }}<span class="block text-xs text-stone-500">{{ $r['kind'] }}</span></td><td class="p-3">{{ $r['posyandu'] }}</td><td class="p-3">{{ $r['measurement_date'] ?? $r['anc_date'] ?? 'Belum ada hasil sah' }}</td><td class="p-3">{{ $r['weight_kg'] ?? '—' }} kg / {{ $r['height_cm'] ?? '—' }} cm</td><td class="p-3">{{ $r['kind'] === 'Balita' ? $r['classification'] : 'Tidak berlaku' }}</td><td class="p-3">{{ $r['planned_interventions'] }} / {{ $r['service_events'] }}</td></tr>@endforeach</tbody></table></div>
                @endif
                <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs uppercase text-stone-500"><th class="p-3">Desa</th><th class="p-3">Keluarga berisiko</th><th class="p-3">Belum diukur</th><th class="p-3">Pelayanan / penerima unik</th><th class="p-3">Kunjungan terlambat</th></tr></thead><tbody>@foreach($report['rows'] as $row)<tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="p-3">{{ $row['village'] }}</td><td class="p-3">{{ $row['risk_families'] }}</td><td class="p-3">{{ $row['unmeasured'] }}</td><td class="p-3">{{ $row['service_events'] }} / {{ $row['service_recipients'] }}</td><td class="p-3">{{ $row['overdue_visits'] }}</td></tr>@endforeach</tbody></table></div>
                @if($report['comparison'] ?? null)
                    <h3 class="font-bold text-stone-800">Perbandingan periode setara</h3><p class="text-xs text-stone-500">Pembanding {{ $report['comparison']['start'] }} — {{ $report['comparison']['end'] }}. Selisih dalam poin persentase, bukan penurunan relatif.</p>
                    <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs uppercase text-stone-500"><th class="p-3">Desa</th><th class="p-3">Sebelumnya</th><th class="p-3">Sekarang</th><th class="p-3">Selisih</th></tr></thead><tbody>@foreach($report['comparison']['rows'] as $row)<tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="p-3">{{ $row['village'] }}</td>@foreach(['previous_percent','current_percent','difference_pp'] as $key)<td class="p-3">{{ $row[$key] === null ? 'Belum ada data' : $row[$key].($key === 'difference_pp' ? ' pp' : '%') }}</td>@endforeach</tr>@endforeach</tbody></table></div>
                @endif
            </div>
        @else
            @if($errors->any() && !$formOpen && !$detail)<p role="alert" class="mx-5 my-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
            <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left text-xs font-bold uppercase tracking-wider text-stone-500"><th class="px-5 py-3">Data</th><th class="px-5 py-3">Tanggal / periode</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody>
            @forelse($table as $row)
                @php
                    $isTarget = $row instanceof \App\Models\StuntingEnrollment;
                    $isRecord = $row instanceof \App\Models\StuntingRecord;
                    $label = $isTarget ? $row->subject->name() : ($isRecord ? (\App\Support\StuntingCatalog::KINDS[$row->kind].' · '.$row->enrollment->subject->name()) : ($row->title ?? $row->user?->name ?? $row->posyandu?->name ?? \App\Support\StuntingCatalog::SERVICES[$row->service_code] ?? $row->action ?? $row->uid));
                    $date = $row->recorded_at ?? $row->service_date ?? $row->starts_at ?? $row->scheduled_at ?? $row->created_at;
                    $status = $isTarget ? ($row->ends_at ? 'Kepesertaan ditutup' : 'Terdaftar') : (\App\Support\StuntingCatalog::STATUSES[$row->status] ?? $row->status ?? 'Tercatat');
                @endphp
                <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="px-5 py-4"><p class="text-sm font-bold text-stone-800">{{ $label }}</p><p class="mt-1 text-xs text-stone-400">{{ $row->uid }}</p>@if($isTarget && !$row->subject->resident_id)<span class="text-xs text-amber-700">Sementara · referensi pengajuan kelahiran</span>@endif</td><td class="px-5 py-4 text-sm text-stone-600">{{ $date?->format('d/m/Y') }}</td><td class="px-5 py-4 text-sm text-stone-600">{{ $status }}@if($isRecord && $row->replacement)<span class="block text-xs text-amber-700">Sudah dikoreksi</span>@endif</td><td class="px-5 py-4 text-right">
                    <div class="flex flex-wrap justify-end gap-2">
                    @if($section !== 'interventions' || $user->hasPermission('stunting.individual'))<x-button wire:click="showDetail('{{ $row->uid }}')">Detail</x-button>@endif
                    @if($isRecord && !$row->replacement && $row->status === 'DRAFT' && $row->created_by === $user->id && $user->hasPermission('stunting.submit'))<x-button wire:click="transitionRecord('{{ $row->uid }}', 'SUBMIT')">Ajukan</x-button>@endif
                    @if($isRecord && !$row->replacement && $user->hasPermission('stunting.correct'))<x-button wire:click="openForm('record', '{{ $row->uid }}')">Koreksi</x-button>@endif
                    @if($section === 'interventions' && $user->hasPermission('stunting.approve'))
                        @if($row->status === 'PLANNED')<x-button wire:click="decideIntervention('{{ $row->uid }}', 'APPROVED')">Setujui</x-button>@endif
                        @if($row->status === 'APPROVED')<x-button wire:click="decideIntervention('{{ $row->uid }}', 'COMPLETED')">Selesaikan</x-button>@endif
                        @if(in_array($row->status, ['PLANNED','APPROVED']))<x-button wire:click="decideIntervention('{{ $row->uid }}', 'CANCELLED')" wire:confirm="Batalkan rencana intervensi ini?">Batalkan</x-button>@endif
                    @endif
                    @if($section === 'education' && $row->status === 'DRAFT' && $user->hasPermission('stunting.publish') && $row->created_by !== $user->id)<x-button wire:click="publish('{{ $row->uid }}')">Tinjau & Terbitkan</x-button>@endif
                    @if($section === 'assignments')<x-button wire:click="revoke('{{ $row->uid }}')" wire:confirm="Cabut penugasan petugas ini?">Cabut</x-button>@endif
                    @if($section === 'sessions' && $row->status === 'OPEN' && $user->hasPermission('stunting.input'))<x-button wire:click="closeSession('{{ $row->uid }}')" wire:confirm="Tutup sesi pelayanan ini?">Tutup Sesi</x-button>@endif
                    </div>
                </td></tr>
            @empty<tr><td colspan="4" class="px-6 py-14 text-center"><div class="mx-auto max-w-md"><span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="users" class="h-6 w-6" /></span><h3 class="mt-3 font-bold text-stone-700">Belum ada data</h3><p class="mt-2 text-sm text-stone-500">Tambahkan data pertama atau sesuaikan filter dan penugasan wilayah.</p>@if($createType)<x-button class="mt-4" variant="primary" wire:click="openForm('{{ $createType }}')">Tambah Data</x-button>@endif</div></td></tr>@endforelse
            </tbody></table></div>
            <footer class="flex items-center justify-between gap-4 border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $table->currentPage() }} dari {{ $table->lastPage() }}</p><div class="flex gap-2"><x-button wire:click="previousPage" :disabled="$table->onFirstPage()">Sebelumnya</x-button><x-button wire:click="nextPage" :disabled="!$table->hasMorePages()">Berikutnya</x-button></div></footer>
        @endif
    </section>

    @if($formOpen)
    <x-modal max-width="max-w-4xl" class="flex max-h-[90vh] flex-col overflow-hidden">
        <form wire:submit="save" class="flex min-h-0 flex-col">
            <header class="flex shrink-0 items-center justify-between border-b border-stone-100 p-5"><h3 class="text-lg font-bold">{{ $correctionUid ? 'Versi Koreksi' : 'Tambah Data Stunting' }}</h3><x-button type="button" wire:click="closeForm">Tutup</x-button></header>
            <div class="min-h-0 space-y-5 overflow-y-auto p-5">
                @if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-sm text-rose-700"><ul class="list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($fields as $field => [$label, $type])
                        @if($type === 'reference')
                            <x-searchable-select :label="$label" :search-model="'referenceSearch.'.$field" select-action="chooseReference" :options="$references[$field] ?? []" :search-value="$referenceSearch[$field] ?? ''" :selected-value="isset($form[$field]) ? $field.':'.$form[$field] : null" />
                        @else
                            <label class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}"><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>
                            @if(is_array($type))<x-select wire:model.live="form.{{ $field }}"><option value="">Pilih...</option>@foreach($type as $code => $option)<option value="{{ $code }}">{{ $option }}</option>@endforeach</x-select>
                            @elseif($type === 'textarea')<x-textarea wire:model="form.{{ $field }}" rows="3" />
                            @else<x-input :type="$type" wire:model="form.{{ $field }}" />@endif</label>
                        @endif
                    @endforeach
                </div>
                @if($formType === 'target')<p class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Pilih penduduk atau pengajuan kelahiran, bukan keduanya. Identitas, KK, dan tanggal lahir diambil dari referensi. Tidak dibuat NIK sementara.</p>@endif
                @if($formType === 'record')
                    <div class="grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2">
                    @foreach(\App\Support\StuntingCatalog::fields($form['kind'] ?? '') as $field => [$label, $type])
                        <label class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}"><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>
                        @if(is_array($type))<x-select wire:model="form.payload.{{ $field }}"><option value="">Pilih...</option>@foreach($type as $code => $option)<option value="{{ $code }}">{{ $option }}</option>@endforeach</x-select>
                        @elseif($type === 'textarea')<x-textarea wire:model="form.payload.{{ $field }}" rows="3" />
                        @else<x-input :type="$type" step="any" wire:model="form.payload.{{ $field }}" />@endif</label>
                    @endforeach
                    </div>
                @endif
            </div>
            <footer class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-stone-50 p-5"><x-button type="button" wire:click="closeForm">Batal</x-button><x-button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save">Simpan</x-button></footer>
        </form>
    </x-modal>
    @endif

    @if($detail)
    <x-modal max-width="max-w-4xl" class="flex max-h-[90vh] flex-col overflow-hidden">
        <header class="flex shrink-0 items-center justify-between border-b border-stone-100 p-5"><div><h3 class="text-lg font-bold">Detail {{ $title }}</h3><p class="text-xs text-stone-400">{{ $detail->uid }}</p></div><x-button wire:click="closeDetail">Tutup</x-button></header>
        <div class="min-h-0 space-y-5 overflow-y-auto p-5">
        @if($errors->any())<p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
        @if($detail instanceof \App\Models\StuntingEnrollment)
            <dl class="grid gap-4 sm:grid-cols-2">@foreach(['Nama' => $detail->subject->name(), 'Tanggal lahir' => $detail->subject->birthDate()?->format('d/m/Y'), 'Posyandu' => $detail->posyandu->name, 'Mulai' => $detail->starts_at->format('d/m/Y'), 'Akhir' => $detail->ends_at?->format('d/m/Y') ?? 'Belum ditutup', 'Catatan awal' => $detail->notes] as $label => $value)<div><dt class="text-xs text-stone-500">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line text-sm font-semibold">{{ $value ?: '—' }}</dd></div>@endforeach</dl>
            @if(count($growth))
                <h4 class="font-bold">Grafik pertumbuhan PB/TB menurut umur (Z-score)</h4><p class="text-xs text-stone-500">Hanya pengukuran tervalidasi. Garis merah: −2 SD; garis abu-abu: median WHO. Umur pada tanggal pengukuran.</p>
                <svg viewBox="0 0 640 230" role="img" aria-label="Grafik pertumbuhan z-score tinggi menurut umur" class="w-full rounded-xl border border-stone-200 bg-stone-50">
                    @foreach([-3,-2,0,2,3] as $z)<line x1="45" x2="610" y1="{{ 110 - $z * 20 }}" y2="{{ 110 - $z * 20 }}" stroke="{{ $z === -2 ? '#dc2626' : '#d6d3d1' }}"/><text x="12" y="{{ 114 - $z * 20 }}" font-size="11">{{ $z }}</text>@endforeach
                    <polyline fill="none" stroke="#059669" stroke-width="2.5" points="{{ collect($growth)->map(fn($p) => (45 + $p['days'] / 1826 * 565).','.max(10,min(210,110-$p['hfa']*20)))->implode(' ') }}" />
                    @foreach($growth as $p)<circle cx="{{ 45 + $p['days'] / 1826 * 565 }}" cy="{{ max(10,min(210,110-$p['hfa']*20)) }}" r="3" fill="#047857"><title>{{ $p['date'] }}: {{ number_format($p['hfa'], 2) }} SD</title></circle>@endforeach
                    <text x="45" y="226" font-size="11">0 bulan</text><text x="555" y="226" font-size="11">60 bulan</text>
                </svg>
            @endif
            <h4 class="font-bold">Riwayat pelayanan</h4><div class="space-y-2">@forelse($history as $r)<div class="rounded-xl border border-stone-100 p-3 text-sm">{{ $r->recorded_at->format('d/m/Y') }} · {{ \App\Support\StuntingCatalog::KINDS[$r->kind] }} · {{ \App\Support\StuntingCatalog::STATUSES[$r->status] }}@if($r->kind === 'MEASUREMENT')<p class="mt-1 text-stone-500">{{ $r->payload['weight_kg'] }} kg · {{ $r->payload['height_cm'] }} cm</p>@endif</div>@empty<p class="text-sm text-stone-500">Belum ada pelayanan.</p>@endforelse</div>
            @if($sharedHistory->isNotEmpty())<section class="space-y-3 border-t pt-4"><h4 class="font-bold">Riwayat dari kepesertaan sebelumnya (transfer disetujui)</h4><p class="text-xs text-stone-500">Baca saja; tidak dihitung sebagai pelayanan desa tujuan.</p>@foreach($sharedHistory as $r)<div class="rounded-xl border p-3"><p class="text-sm font-bold">{{ $r->recorded_at->format('d/m/Y') }} · {{ \App\Support\StuntingCatalog::KINDS[$r->kind] }}</p>@foreach(\App\Support\StuntingCatalog::fields($r->kind) as $key => [$label,$type])@if(isset($r->payload[$key]))<p class="mt-1 text-xs">{{ $label }}: {{ is_array($type) ? ($type[$r->payload[$key]] ?? '—') : $r->payload[$key] }}</p>@endif@endforeach</div>@endforeach</section>@endif
            @if($section === 'children' && $detail->subject->resident_id && $user->hasPermission('stunting.input') && $user->hasPermission('kesehatan_penduduk.view'))
                <section class="space-y-3 border-t pt-4"><h4 class="font-bold">Tautkan pengukuran umum lama</h4><p class="text-xs text-stone-500">Tidak memvalidasi otomatis. Konfirmasikan metode dan edema dari bukti pemeriksaan; jika tidak diketahui lakukan pengukuran baru.</p>
                <x-select wire:model="form.legacy_uid"><option value="">Pilih pengukuran umum</option>@foreach(\App\Models\ResidentHealthMeasurement::where('resident_id',$detail->subject->resident_id)->where('access_village_id',$detail->village_id)->whereDoesntHave('replacement')->orderByDesc('measured_at')->get() as $legacy)<option value="{{ $legacy->uid }}">{{ $legacy->measured_at->format('d/m/Y') }} · {{ $legacy->weight_kg }} kg / {{ $legacy->height_cm }} cm</option>@endforeach</x-select>
                <x-select wire:model="form.legacy_method"><option value="">Konfirmasi metode</option><option value="LENGTH">Telentang</option><option value="HEIGHT">Berdiri</option></x-select><x-select wire:model="form.legacy_oedema"><option value="">Konfirmasi edema bilateral</option><option value="0">Tidak</option><option value="1">Ya</option></x-select><x-button wire:click="importLegacy">Tautkan sebagai Draf</x-button></section>
            @endif
            @if(!$detail->ends_at && $user->hasPermission('stunting.register'))<div class="space-y-3 border-t pt-4"><h4 class="font-bold">Tutup kepesertaan</h4><x-input type="date" wire:model="form.ends_at" /><x-select wire:model="form.closure_reason"><option value="">Pilih alasan</option>@foreach(['AGE_LIMIT'=>'Selesai usia balita','MOVED'=>'Pindah','DECEASED'=>'Meninggal','DELIVERED'=>'Melahirkan','PREGNANCY_ENDED'=>'Kehamilan berakhir'] as $code=>$label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</x-select><x-button wire:click="closeEnrollment" wire:confirm="Tutup kepesertaan ini? Riwayat tetap tersimpan.">Tutup Kepesertaan</x-button></div>@endif
        @elseif($detail instanceof \App\Models\StuntingRecord)
            <p class="font-bold">{{ $detail->enrollment->subject->name() }} · {{ \App\Support\StuntingCatalog::KINDS[$detail->kind] }}</p>
            <dl class="grid gap-4 sm:grid-cols-2">@foreach(\App\Support\StuntingCatalog::fields($detail->kind) as $key => [$label,$type])<div><dt class="text-xs text-stone-500">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line text-sm">{{ is_array($type) ? ($type[$detail->payload[$key] ?? ''] ?? '—') : ($detail->payload[$key] ?? '—') }}</dd></div>@endforeach</dl>
            @if(isset($detail->payload['assessment']))<div class="rounded-xl bg-emerald-50 p-4"><h4 class="font-bold">{{ $detail->status === 'VALIDATED' ? 'Hasil tervalidasi' : 'Hasil sementara — belum sah' }}</h4><div class="mt-3 grid gap-3 sm:grid-cols-2">@foreach(['hfa'=>'PB/TB menurut umur','wfa'=>'BB menurut umur','wfh'=>'BB menurut PB/TB','bfa'=>'IMT menurut umur'] as $key=>$label)<p class="text-sm">{{ $label }}: {{ isset($detail->payload['assessment']['z_scores'][$key]) ? number_format($detail->payload['assessment']['z_scores'][$key], 2).' SD' : 'Tidak tersedia' }} · {{ \App\Support\StuntingCatalog::CLASSES[$detail->payload['assessment']['classifications'][$key]] }}</p>@endforeach</div><p class="mt-3 text-xs">{{ $detail->payload['assessment']['version'] }} · Usia {{ $detail->payload['assessment']['age_days'] }} hari · Koreksi metode {{ $detail->payload['assessment']['adjustment_cm'] }} cm</p></div>@endif
            @if($detail->review_note)<p class="rounded-xl bg-amber-50 p-3 text-sm">Catatan validator: {{ $detail->review_note }}</p>@endif
            <section class="space-y-3 border-t pt-4"><h4 class="font-bold">Dokumen pendukung privat</h4>
                @foreach(\App\Models\StuntingAttachment::where('record_id', $detail->id)->get() as $attachment)<a class="block text-sm text-emerald-700 underline" href="{{ route('stunting.evidence', $attachment->uid) }}">Bukti {{ $loop->iteration }} · {{ number_format($attachment->size / 1024, 1) }} KB</a>@endforeach
                @if($detail->status === 'DRAFT' && $detail->created_by === $user->id && $user->hasPermission('stunting.input'))<x-input type="file" wire:model="evidenceFile" accept="application/pdf,image/jpeg,image/png" /><p class="text-xs text-stone-500">PDF, JPG, PNG maksimal 5 MB. Disimpan terenkripsi; nama berkas asli tidak dipublikasikan.</p><x-button wire:click="uploadEvidence" wire:loading.attr="disabled">Simpan Bukti</x-button>@endif
            </section>
            @if($detail->status === 'SUBMITTED' && !$detail->replacement && $user->hasPermission('stunting.validate') && $detail->created_by !== $user->id)<div class="space-y-3 border-t pt-4"><x-textarea wire:model="reviewNote" placeholder="Catatan validasi / alasan pengembalian" /><div class="flex gap-3"><x-button wire:click="transitionRecord('{{ $detail->uid }}', 'RETURN')">Kembalikan</x-button><x-button variant="primary" wire:click="transitionRecord('{{ $detail->uid }}', 'VALIDATE')">Validasi</x-button></div></div>@endif
        @elseif($detail instanceof \App\Models\StuntingEducationMaterial)
            <h4 class="font-bold">{{ $detail->title }}</h4><p class="whitespace-pre-line text-sm leading-7">{{ $detail->content }}</p><a href="{{ $detail->source_url }}" target="_blank" rel="noopener noreferrer" class="text-sm text-emerald-700 underline">Sumber rujukan</a>
        @elseif($detail instanceof \App\Models\StuntingIntervention)
            <p class="font-bold">{{ \App\Support\StuntingCatalog::SERVICES[$detail->service_code] }}</p><p class="whitespace-pre-line text-sm">{{ $detail->plan }}</p><p class="text-sm">Target: {{ $detail->due_at->format('d/m/Y') }} · Penanggung jawab: {{ $detail->responsibleUser->name }}</p><p class="text-sm">Sumber: {{ $detail->source_reference ?: '—' }}</p>
        @elseif($detail instanceof \App\Models\StuntingVisit)
            <p class="font-bold">{{ $detail->enrollment->subject->name() }}</p><p class="text-sm">{{ $detail->scheduled_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · {{ $detail->responsibleUser->name }}</p><p class="whitespace-pre-line text-sm">{{ $detail->notes }}</p>
            @if($detail->status === 'SCHEDULED' && $user->hasPermission('stunting.schedule'))<label class="block text-sm">Hasil kunjungan tervalidasi<x-select wire:model="form.result_record_id"><option value="">Tanpa hasil — batalkan jadwal</option>@foreach($detail->enrollment->records()->where('kind','VISIT')->where('status','VALIDATED')->whereDoesntHave('replacement')->get() as $r)<option value="{{ $r->id }}">{{ $r->recorded_at->format('d/m/Y') }} · {{ $r->uid }}</option>@endforeach</x-select></label><x-button wire:click="finishVisit">Simpan Status Jadwal</x-button>@endif
        @elseif($detail instanceof \App\Models\StuntingHistoryTransfer)
            <p class="font-bold">{{ $detail->destination->subject->name() }}</p><p class="text-sm">Sumber: {{ $detail->source->village->name }} · Tujuan: {{ $detail->destination->village->name }}</p><p class="whitespace-pre-line text-sm">Persetujuan: {{ $detail->consent_reference }}</p><p class="text-sm">Status: {{ $detail->status }}</p><x-textarea wire:model="reviewNote" placeholder="Alasan keputusan transfer / pencabutan" /><div class="flex gap-3">@if($detail->status === 'REQUESTED' && $detail->created_by !== $user->id)<x-button wire:click="decideTransfer('APPROVED')">Setujui Transfer</x-button><x-button wire:click="decideTransfer('REJECTED')">Tolak</x-button>@elseif($detail->status === 'APPROVED')<x-button wire:click="decideTransfer('REVOKED')">Cabut Akses Riwayat</x-button>@endif</div>
        @elseif($detail instanceof \App\Models\UserActivityLog)
            <p class="font-bold">{{ $detail->action }}</p><p class="text-sm">{{ $detail->description }}</p><p class="text-xs text-stone-500">{{ $detail->occurred_at }} · {{ $detail->active_role_code }}</p>
        @elseif($detail instanceof \App\Models\StuntingStaffAssignment)
            <p class="font-bold">{{ $detail->user->name }}</p><p class="text-sm">{{ $detail->role_code }} · {{ $detail->posyandu?->name ?? 'Seluruh desa' }} · {{ $detail->reference }}</p><p class="text-sm">{{ $detail->starts_at->format('d/m/Y') }} — {{ $detail->ends_at?->format('d/m/Y') ?? 'Tanpa tanggal akhir' }}</p>
        @else<p class="text-sm">{{ $detail->posyandu?->name }} · {{ $detail->service_date?->format('d/m/Y') }}</p>@endif
        </div><footer class="shrink-0 border-t border-stone-100 p-4 text-right"><x-button wire:click="closeDetail">Tutup</x-button></footer>
    </x-modal>
    @endif
</div>
