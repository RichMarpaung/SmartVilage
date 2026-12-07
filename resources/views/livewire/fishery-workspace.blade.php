<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak dapat diproses" />

    @if(auth()->user()?->scope_type !== 'village')
        <section class="mb-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
            <x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage"
                :options="$villageOptions"
                :search-value="$villageSearch" :selected-value="$villageId" placeholder="Cari desa dalam cakupan akun..." />
        </section>
    @endif

    @if(!$villageId)
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 px-5 py-16 text-center shadow-lg shadow-emerald-950/5">
            <x-icon name="map" class="mx-auto h-10 w-10 text-emerald-500" />
            <h2 class="mt-4 text-lg font-bold text-stone-800">Pilih desa terlebih dahulu</h2>
            <p class="mt-1 text-sm text-stone-500">Data perikanan selalu dibatasi sesuai cakupan wilayah akun.</p>
        </section>
    @elseif($section === 'fishery_dashboard')
        {{-- Banner Sektor Kelautan & Perikanan Desa --}}
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-sky-950 via-teal-900 to-emerald-950 p-5 text-white shadow-lg shadow-sky-950/20 sm:p-6">
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-sky-100 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-sky-400 shadow-[0_0_8px_2px] shadow-sky-400/60"></span>
                        Kemaritiman & Perikanan Desa
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Pusat Data Perikanan Tangkap & Budidaya</h2>
                    <p class="mt-1 text-xs text-sky-100/80 sm:text-sm">Pantau armada kapal nelayan, fasilitas tambak/kolam budidaya, volume produksi tangkap, dan penyaluran bantuan sarana perikanan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-sky-200">Produksi Tangkap</p>
                        <p class="text-xl font-bold">{{ number_format($stats['capture'], 3, ',', '.') }} Kg</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-2.5 backdrop-blur">
                        <p class="text-xs font-medium text-emerald-200">Produksi Budidaya</p>
                        <p class="text-xl font-bold">{{ number_format($stats['culture'], 3, ',', '.') }} Kg</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Dua Pilar: Perikanan Tangkap vs Perikanan Budidaya --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            {{-- Pilar 1: Perikanan Tangkap --}}
            <div class="rounded-[1.75rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-sky-950/5">
                <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="folder" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-bold text-stone-900">Perikanan Tangkap (Laut & Perairan)</h3>
                            <p class="text-xs text-stone-500">Aktivitas penangkapan ikan dan armada nelayan</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100">Tangkap</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-stone-50/70 p-4">
                        <p class="text-xs font-semibold uppercase text-stone-400">Nelayan Aktif</p>
                        <p class="mt-1 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['fishers'], 0, ',', '.') }}</p>
                        <p class="mt-0.5 text-[0.65rem] text-stone-400">Jiwa terdata</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50/70 p-4">
                        <p class="text-xs font-semibold uppercase text-stone-400">Armada Kapal</p>
                        <p class="mt-1 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['vessels'], 0, ',', '.') }}</p>
                        <p class="mt-0.5 text-[0.65rem] text-stone-400">Perahu & kapal aktif</p>
                    </div>
                    <div class="rounded-2xl bg-sky-50/60 p-4">
                        <p class="text-xs font-semibold uppercase text-sky-700">Hasil Tangkap</p>
                        <p class="mt-1 text-2xl font-extrabold text-sky-800 tabular-nums">{{ number_format($stats['capture'], 3, ',', '.') }}</p>
                        <p class="mt-0.5 text-[0.65rem] text-sky-600">Kilogram terverifikasi</p>
                    </div>
                </div>
            </div>

            {{-- Pilar 2: Perikanan Budidaya --}}
            <div class="rounded-[1.75rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="map" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-bold text-stone-900">Perikanan Budidaya (Akuakultur)</h3>
                            <p class="text-xs text-stone-500">Fasilitas tambak, kolam terpal/tanah, dan KJA</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">Budidaya</span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl bg-stone-50/70 p-3.5">
                        <p class="text-xs font-semibold uppercase text-stone-400">Pembudidaya</p>
                        <p class="mt-1 text-xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['farmers'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50/70 p-3.5">
                        <p class="text-xs font-semibold uppercase text-stone-400">Luas Tambak</p>
                        <p class="mt-1 text-xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['pond'], 2, ',', '.') }} <span class="text-xs font-normal text-stone-400">m²</span></p>
                    </div>
                    <div class="rounded-2xl bg-stone-50/70 p-3.5">
                        <p class="text-xs font-semibold uppercase text-stone-400">Luas Kolam</p>
                        <p class="mt-1 text-xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['tank'], 2, ',', '.') }} <span class="text-xs font-normal text-stone-400">m²</span></p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50/60 p-3.5">
                        <p class="text-xs font-semibold uppercase text-emerald-700">Hasil Panen</p>
                        <p class="mt-1 text-xl font-extrabold text-emerald-800 tabular-nums">{{ number_format($stats['culture'], 3, ',', '.') }} <span class="text-xs font-normal text-emerald-600">Kg</span></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kelembagaan & Fasilitas Pendukung --}}
        <section class="mt-6 grid gap-4 sm:grid-cols-3">
            <article class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Kelompok Nelayan (KUB)</p>
                        <p class="mt-2 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['groups'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"><x-icon name="building" class="h-6 w-6" /></span>
                </div>
                <p class="mt-2 text-xs text-stone-500">Kelompok Usaha Bersama terdaftar</p>
            </article>

            <article class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Keramba Jaring Apung</p>
                        <p class="mt-2 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($stats['cage'], 0, ',', '.') }} Unit</p>
                    </div>
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"><x-icon name="map" class="h-6 w-6" /></span>
                </div>
                <p class="mt-2 text-xs text-stone-500">Fasilitas budidaya air tawar/laut aktif</p>
            </article>

            <article class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Penyaluran Bantuan</p>
                        <p class="mt-2 text-2xl font-extrabold text-amber-600 tabular-nums">{{ number_format($stats['assistance'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"><x-icon name="spark" class="h-6 w-6" /></span>
                </div>
                <p class="mt-2 text-xs text-stone-500">Program sarana prasarana perikanan</p>
            </article>
        </section>
    @elseif($section === 'fishery_reports')
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 p-6 shadow-lg shadow-emerald-950/5">
            <h2 class="text-xl font-bold text-stone-900">Laporan Perikanan</h2><p class="mt-2 text-sm text-stone-500">Rekap resmi hanya memakai produksi yang telah diverifikasi.</p>
            <div class="mt-5 grid gap-3 sm:grid-cols-2"><div class="rounded-2xl bg-stone-50 p-4"><p class="text-sm font-bold">Produksi Tangkap</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($stats['capture'],3,',','.') }} kg</p></div><div class="rounded-2xl bg-stone-50 p-4"><p class="text-sm font-bold">Produksi Budidaya</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($stats['culture'],3,',','.') }} kg</p></div></div>
            @if(auth()->user()?->hasPermission('perikanan.export'))
                <form method="GET" action="{{ route('fishery.report.print') }}" target="_blank" class="mt-5 flex flex-wrap items-end gap-3">
                    <input type="hidden" name="village_id" value="{{ $villageId }}">
                    <label class="w-36">
                        <span class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-stone-500">Tahun Laporan</span>
                        <x-select name="year" wire:model="reportYear">
                            @foreach(range((int) now()->year, max(2023, (int) now()->year - 4)) as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </x-select>
                    </label>
                    <x-button type="submit">Cetak PDF</x-button>
                    <x-button type="submit" variant="secondary" formaction="{{ route('fishery.report.download') }}">Unduh CSV</x-button>
                </form>
            @endif
        </section>
    @else
@php
    $canCreateSection = ($section === 'fishery_assistance' && $canSubmit)
        || ($section === 'fishery_groups' && $canManage)
        || (in_array($section, ['fishery_capture', 'fishery_culture'], true) && $canSubmit)
        || (in_array($section, ['fishery_actors', 'fishery_vessels', 'fishery_facilities'], true) && $canManage);
@endphp
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">Perikanan</p><h2 class="mt-2 text-2xl font-bold text-stone-900">{{ $sectionTitle }}</h2><p class="mt-1 text-sm text-stone-500">Kelola data dalam cakupan desa dan telusuri sumber setiap angka.</p></div><div class="flex gap-2">@if($section==='fishery_assistance' && $canManage)<x-button variant="secondary" wire:click="openCreate('program')">Program Bantuan</x-button>@endif @if($canCreateSection)<x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Data</x-button>@endif</div></div>
            <x-filter.bar><x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" /></x-filter.bar>
            <x-filter.bar><x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari kode, status, atau data..." label="Cari data" loading-target="search" wrapper-class="w-full" /></x-filter.bar>
            <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left"><th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-400">#</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Data Utama</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Keterangan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">Status</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-stone-500">Aksi</th></tr></thead><tbody>
                @forelse($table['rows'] as $row)
                    @php
                        $primary = $section==='fishery_actors' ? $row->resident->full_name : ($section==='fishery_groups' ? $row->name : ($row->name ?? $row->program?->name ?? $row->species?->name ?? 'Data Perikanan'));
                        $secondary = $section==='fishery_capture' ? ($row->arrived_at?->format('d/m/Y H:i').' · '.number_format($row->records->sum('quantity_kg'),3,',','.').' kg') : ($section==='fishery_culture' ? ($row->facility->name.' · '.$row->species->name) : ($row->code ?? $row->resident?->hamlet?->name ?? '—'));
                        $status = $row->status ?? ($row->is_active ? 'ACTIVE' : 'INACTIVE');
                    @endphp
                    <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50"><td class="px-5 py-3.5 text-sm font-semibold text-stone-400">{{ $table['from']+$loop->index }}</td><td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $primary }}</p><p class="mt-0.5 text-xs text-stone-400">{{ $secondary }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ $section==='fishery_actors' ? $row->activities->where('is_active',true)->map(fn($a)=>$a->type==='CAPTURE_FISHER'?'Nelayan':'Pembudidaya')->join(', ') : ($section==='fishery_facilities' ? ($row->hamlet?->name ?? 'Tanpa dusun') : ($section==='fishery_assistance' ? number_format($row->requested_quantity,3,',','.') .' '.$row->program->distribution_unit : 'Tercatat')) }}</td><td class="px-5 py-3.5"><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">{{ str($status)->replace('_',' ')->headline() }}</span></td><td class="px-5 py-3.5"><div class="flex justify-end gap-2"><x-button size="sm" variant="soft" wire:click="openDetail('{{ $row->uid }}')">Detail</x-button>@if(($canManage || ($canManageGroup && $section==='fishery_groups')) && in_array($section,['fishery_actors','fishery_groups','fishery_vessels','fishery_facilities'],true))<x-button size="sm" variant="soft" wire:click="openEdit('{{ $row->uid }}')">Edit</x-button>@endif @if($section==='fishery_culture' && $canSubmit)<x-button size="sm" wire:click="openHarvest('{{ $row->uid }}')">Catat Panen</x-button>@endif</div></td></tr>
                @empty
                    <tr class="border-t border-stone-100"><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500"><x-icon name="spark" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">Belum ada data</p><p class="mt-1 text-sm text-stone-500">Tambahkan data pertama untuk memulai pendataan perikanan.</p>@if($canCreateSection)<x-button wire:click="openCreate" class="mt-5">Tambah Data</x-button>@endif</div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="flex items-center justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm font-medium text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button size="sm" variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button><x-button size="sm" variant="secondary" wire:click="nextPage" :disabled="$table['page']>=$table['lastPage']">Berikutnya</x-button></div></div>
        </section>
    @endif

    @if($formOpen)
        <x-modal max-width="max-w-5xl" class="flex max-h-[calc(100vh-2rem)] flex-col overflow-hidden">
            <div class="flex shrink-0 items-start justify-between border-b border-stone-100 p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Form Perikanan</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ str($formType)->headline() }}</h3></div><button wire:click="closeForm" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div>
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden"><div class="min-h-0 flex-1 overflow-y-auto p-5"><div class="grid gap-4 sm:grid-cols-2">
                @if($formType==='actor')
                    <div class="sm:col-span-2"><x-searchable-select label="Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="$form['resident_id']??null" placeholder="Cari nama atau NIK..." option-icon="user" /></div>
                    <fieldset class="sm:col-span-2"><legend class="mb-2 text-sm font-bold text-stone-700">Kegiatan</legend><div class="flex gap-4 rounded-2xl bg-stone-50 p-4">@foreach(['CAPTURE_FISHER'=>'Nelayan','AQUACULTURE_OPERATOR'=>'Pembudidaya'] as $v=>$l)<label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" value="{{ $v }}" wire:model="form.activity_types">{{ $l }}</label>@endforeach</div></fieldset>
                    <label><span class="mb-2 block text-sm font-bold">Pengalaman (tahun)</span><x-input type="number" wire:model="form.experience_years" /></label>
                @elseif($formType==='group')
                    <label><span class="mb-2 block text-sm font-bold">Kode</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model="form.group_type"><option value="FISHER_GROUP">Kelompok Nelayan</option><option value="AQUACULTURE_GROUP">Pokdakan</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Nama Kelompok</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Ketua</span><x-select wire:model="form.chair_actor_id"><option value="">Pilih pelaku</option>@foreach($actors as $a)<option value="{{ $a->id }}">{{ $a->resident->full_name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Nomor Legalitas</span><x-input wire:model="form.legal_basis_number" /></label><label><span class="mb-2 block text-sm font-bold">Tanggal Berdiri</span><x-input type="date" wire:model="form.established_at" /></label>
                    <fieldset class="sm:col-span-2"><legend class="mb-2 text-sm font-bold">Anggota</legend><div class="grid max-h-48 gap-2 overflow-y-auto rounded-2xl border p-3 sm:grid-cols-2">@foreach($actors as $a)<label class="flex gap-2 text-sm"><input type="checkbox" value="{{ $a->id }}" wire:model="form.member_ids">{{ $a->resident->full_name }}</label>@endforeach</div></fieldset>
                @elseif($formType==='vessel')
                    <label><span class="mb-2 block text-sm font-bold">Kode Armada</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Nama Armada</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Nomor Registrasi</span><x-input wire:model="form.registration_number" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model="form.type"><option value="BOAT">Perahu</option><option value="MOTOR_BOAT">Perahu Motor</option><option value="SHIP">Kapal</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Gross Tonnage</span><x-input type="number" step="0.01" wire:model="form.gross_tonnage" /></label><label><span class="mb-2 block text-sm font-bold">Bahan</span><x-input wire:model="form.material" /></label>
                    @include('livewire.partials.fishery-assignment-fields',['prefix'=>'form','allowAsset'=>true])
                    <fieldset class="sm:col-span-2"><legend class="mb-2 text-sm font-bold">Alat Tangkap</legend><div class="flex flex-wrap gap-3 rounded-2xl bg-stone-50 p-4">@foreach($gearTypes as $g)<label class="flex gap-2 text-sm"><input type="checkbox" value="{{ $g->id }}" wire:model="form.gear_ids">{{ $g->name }}</label>@endforeach</div></fieldset>
                @elseif($formType==='facility')
                    <label><span class="mb-2 block text-sm font-bold">Kode Unit</span><x-input wire:model="form.code" /></label><label><span class="mb-2 block text-sm font-bold">Nama Unit</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model="form.type"><option value="POND">Tambak</option><option value="TANK">Kolam</option><option value="CAGE">Keramba</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Dusun</span><x-select wire:model="form.hamlet_id"><option value="">Pilih dusun</option>@foreach($hamlets as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Bidang Buku Tanah</span><x-select wire:model="form.village_land_parcel_id"><option value="">Tidak terhubung</option>@foreach($landParcels as $p)<option value="{{ $p->id }}">Bidang #{{ $p->id }} · {{ number_format($p->total_area_sqm,2,',','.') }} m²</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Luas (m²)</span><x-input type="number" step="0.01" wire:model="form.area_sqm" /></label><label><span class="mb-2 block text-sm font-bold">Kapasitas</span><x-input type="number" step="0.001" wire:model="form.capacity" /></label>
                    <div class="sm:col-span-2 space-y-3 rounded-2xl border border-cyan-100 bg-cyan-50/40 p-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-cyan-900">Titik Koordinat Unit Budidaya (WebGIS Desa)</p>
                            <p class="mt-0.5 text-xs text-stone-500">Klik peta untuk menentukan titik lokasi tambak/kolam/keramba agar tampil pada layer Perikanan di WebGIS Desa.</p>
                        </div>
                        @if($mapPickerOptions)
                            <div wire:key="fishery-coord-picker-{{ $editingUid ?? 'new' }}" x-data="leafletCoordinatePicker({ ...{{ Illuminate\Support\Js::from($mapPickerOptions) }}, latitude: $wire.entangle('form.latitude'), longitude: $wire.entangle('form.longitude') })" class="overflow-hidden rounded-2xl border border-stone-200">
                                <div x-ref="map" wire:ignore class="h-56 w-full bg-stone-100"></div>
                            </div>
                        @endif
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label><span class="mb-1 block text-xs font-bold text-stone-700">Latitude</span><x-input type="number" step="0.0000001" wire:model="form.latitude" placeholder="-2.1476500" /></label>
                            <label><span class="mb-1 block text-xs font-bold text-stone-700">Longitude</span><x-input type="number" step="0.0000001" wire:model="form.longitude" placeholder="119.3398500" /></label>
                        </div>
                    </div>
                    @include('livewire.partials.fishery-assignment-fields',['prefix'=>'form','allowAsset'=>true])
                @elseif($formType==='trip')
                    @include('livewire.partials.fishery-recipient-fields')
                    <label><span class="mb-2 block text-sm font-bold">Armada</span><x-select wire:model="form.fishery_vessel_id"><option value="">Tanpa armada</option>@foreach($vessels as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Dusun Pendaratan</span><x-select wire:model="form.landing_hamlet_id"><option value="">Pilih dusun</option>@foreach($hamlets as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Berangkat</span><x-input type="datetime-local" wire:model="form.departed_at" /></label><label><span class="mb-2 block text-sm font-bold">Tiba</span><x-input type="datetime-local" wire:model="form.arrived_at" /></label>
                    <div class="sm:col-span-2"><div class="mb-3 flex justify-between"><h4 class="font-bold">Hasil Tangkapan</h4><x-button type="button" size="sm" wire:click="addProductionLine">Tambah Jenis</x-button></div>@foreach($productionLines as $i=>$line)<div class="mb-2 grid gap-2 rounded-2xl bg-stone-50 p-3 sm:grid-cols-5"><x-select wire:model="productionLines.{{ $i }}.fish_species_id"><option value="">Jenis ikan</option>@foreach($species as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</x-select><x-input type="number" step="0.001" wire:model="productionLines.{{ $i }}.quantity" placeholder="Jumlah"/><x-select wire:model="productionLines.{{ $i }}.fishery_unit_id">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</x-select><x-input type="number" wire:model="productionLines.{{ $i }}.farmgate_price" placeholder="Harga/kg"/><x-button type="button" variant="danger" wire:click="removeProductionLine({{ $i }})">Hapus</x-button></div>@endforeach</div>
                @elseif($formType==='cycle')
                    @include('livewire.partials.fishery-recipient-fields')
                    <label><span class="mb-2 block text-sm font-bold">Unit Budidaya</span><x-select wire:model="form.fishery_facility_id"><option value="">Pilih unit</option>@foreach($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Jenis Ikan</span><x-select wire:model="form.fish_species_id"><option value="">Pilih ikan</option>@foreach($species as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Mulai Siklus</span><x-input type="date" wire:model="form.started_at" /></label><label><span class="mb-2 block text-sm font-bold">Jumlah Tebar</span><x-input type="number" step="0.001" wire:model="form.stocked_quantity" /></label>
                @elseif($formType==='harvest')
                    <label><span class="mb-2 block text-sm font-bold">Tanggal Panen</span><x-input type="date" wire:model="form.harvested_at" /></label><label><span class="mb-2 block text-sm font-bold">Jumlah</span><x-input type="number" step="0.001" wire:model="form.quantity" /></label><label><span class="mb-2 block text-sm font-bold">Satuan</span><x-select wire:model="form.fishery_unit_id">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Harga Produsen/kg</span><x-input type="number" wire:model="form.farmgate_price" /></label>
                @elseif($formType==='program')
                    <label><span class="mb-2 block text-sm font-bold">Nama Program</span><x-input wire:model="form.name" /></label><label><span class="mb-2 block text-sm font-bold">Jenis</span><x-select wire:model="form.type">@foreach(['GEAR'=>'Alat Tangkap','VESSEL'=>'Armada','SEED'=>'Benih','FEED'=>'Pakan','CAPITAL'=>'Modal','OTHER'=>'Lainnya'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</x-select></label><label><span class="mb-2 block text-sm font-bold">Satuan</span><x-input wire:model="form.distribution_unit" /></label><label><span class="mb-2 block text-sm font-bold">Periode</span><x-input wire:model="form.period" /></label><label><span class="mb-2 block text-sm font-bold">Kuota</span><x-input type="number" wire:model="form.quota" /></label><label><span class="mb-2 block text-sm font-bold">Status</span><x-select wire:model="form.status"><option value="DRAFT">Draf</option><option value="OPEN">Dibuka</option><option value="CLOSED">Ditutup</option></x-select></label><label><span class="mb-2 block text-sm font-bold">Dibuka</span><x-input type="date" wire:model="form.opens_at" /></label><label><span class="mb-2 block text-sm font-bold">Ditutup</span><x-input type="date" wire:model="form.closes_at" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Kriteria</span><x-textarea wire:model="form.eligibility_notes" /></label>
                @elseif($formType==='application')
                    <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Program</span><x-select wire:model="form.fishery_assistance_program_id"><option value="">Pilih program</option>@foreach($programs->where('status','OPEN') as $p)<option value="{{ $p->id }}">{{ $p->name }} · {{ $p->period }}</option>@endforeach</x-select></label>@include('livewire.partials.fishery-recipient-fields')<label><span class="mb-2 block text-sm font-bold">Jumlah Diajukan</span><x-input type="number" step="0.001" wire:model="form.requested_quantity" /></label><label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Keterangan</span><x-textarea wire:model="form.proposal_notes" /></label>
                @endif
                @if(!in_array($formType,['program','application'],true))<label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Catatan</span><x-textarea wire:model="form.notes" /></label>@endif
                <div class="sm:col-span-2">@foreach($errors->all() as $message)<p class="text-sm font-semibold text-rose-600">{{ $message }}</p>@endforeach</div>
            </div></div><div class="flex shrink-0 justify-end gap-2 border-t border-stone-100 bg-white p-5"><x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit">Simpan</x-button></div></form>
        </x-modal>
    @endif

    @if($detail)
        <x-modal max-width="max-w-3xl" class="overflow-hidden"><div class="flex items-start justify-between border-b p-5"><div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Detail {{ $sectionTitle }}</p><h3 class="mt-1 text-xl font-bold">{{ $detail->name ?? $detail->resident?->full_name ?? $detail->program?->name ?? 'Data Perikanan' }}</h3></div><button wire:click="closeDetail" class="rounded-xl p-2 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div><div class="max-h-[65vh] overflow-y-auto p-5">
            <dl class="grid gap-3 sm:grid-cols-2">@foreach(collect($detail->getAttributes())->except(['id','uid','village_id','created_by','submitted_by','verified_by','decided_by','recorded_by','created_at','updated_at']) as $key=>$value)<div class="rounded-2xl bg-stone-50 p-3"><dt class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ str($key)->replace('_',' ')->headline() }}</dt><dd class="mt-1 break-words text-sm font-semibold text-stone-700">{{ is_bool($value)?($value?'Ya':'Tidak'):($value?:'—') }}</dd></div>@endforeach</dl>
            @if(!empty($detail->latitude) && !empty($detail->longitude))<div class="mt-4"><a href="https://www.google.com/maps/search/?api=1&query={{ $detail->latitude }},{{ $detail->longitude }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl border border-cyan-200 bg-cyan-50 px-3.5 py-2 text-xs font-bold text-cyan-900 hover:bg-cyan-100"><x-icon name="map" class="h-4 w-4" /> Buka Lokasi di Google Maps</a></div>@endif
            @if($section==='fishery_capture')<div class="mt-5"><h4 class="font-bold">Hasil tangkapan</h4>@foreach($detail->records as $r)<div class="mt-2 flex justify-between rounded-2xl bg-stone-50 p-3 text-sm"><span>{{ $r->species->name }}</span><strong>{{ number_format($r->quantity_kg,3,',','.') }} kg</strong></div>@endforeach</div>@endif
            @if($section==='fishery_culture')<div class="mt-5"><h4 class="font-bold">Panen parsial</h4>@forelse($detail->harvests as $h)<div class="mt-2 flex items-center justify-between rounded-2xl bg-stone-50 p-3 text-sm"><span>{{ $h->harvested_at->format('d/m/Y') }} · {{ str($h->status)->headline() }}</span><strong>{{ number_format($h->quantity_kg,3,',','.') }} kg</strong></div>@empty<p class="mt-2 text-sm text-stone-500">Belum ada panen.</p>@endforelse</div>@endif
            @if(in_array($section,['fishery_capture','fishery_culture'],true))@php($production=$section==='fishery_capture'?$detail:$detail->harvests->last())@if($production)<div class="mt-5 border-t pt-5">@if(in_array($production->status,['DRAFT','REVISION_REQUIRED'])&&$canSubmit)<x-button wire:click="transitionProduction('{{ $production->uid }}','SUBMITTED')">Ajukan Verifikasi</x-button>@elseif($production->status==='SUBMITTED'&&$canVerify)<label><span class="mb-2 block text-sm font-bold">Catatan</span><x-textarea wire:model="decisionNotes" /></label><div class="mt-3 flex gap-2"><x-button wire:click="transitionProduction('{{ $production->uid }}','VERIFIED')">Verifikasi</x-button><x-button variant="warning" wire:click="transitionProduction('{{ $production->uid }}','REVISION_REQUIRED')">Minta Perbaikan</x-button></div>@endif</div>@endif @endif
            @if($section==='fishery_assistance')<div class="mt-5 border-t pt-5">@if($detail->status==='SUBMITTED'&&$canVerify)<x-button wire:click="transitionAssistance('{{ $detail->uid }}','VERIFIED')">Verifikasi</x-button>@elseif($detail->status==='VERIFIED'&&$canApprove)<label><span class="mb-2 block text-sm font-bold">Jumlah Disetujui</span><x-input type="number" step="0.001" wire:model="approvedQuantity" /></label><label><span class="mb-2 mt-3 block text-sm font-bold">Catatan/Alasan</span><x-textarea wire:model="decisionNotes" /></label><div class="mt-3 flex gap-2"><x-button wire:click="transitionAssistance('{{ $detail->uid }}','APPROVED')">Setujui</x-button><x-button variant="danger" wire:click="transitionAssistance('{{ $detail->uid }}','REJECTED')">Tolak</x-button></div>@elseif(in_array($detail->status,['APPROVED','PARTIALLY_DISTRIBUTED'])&&$canDistribute)<div class="grid gap-3 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold">Tanggal</span><x-input type="date" wire:model="distributionDate" /></label><label><span class="mb-2 block text-sm font-bold">Jumlah</span><x-input type="number" step="0.001" wire:model="distributionQuantity" /></label></div><x-button class="mt-3" wire:click="transitionAssistance('{{ $detail->uid }}','DISTRIBUTED')">Catat Penyaluran</x-button>@endif</div>@endif
        </div><div class="flex justify-end border-t p-5"><x-button variant="secondary" wire:click="closeDetail">Tutup</x-button></div></x-modal>
    @endif
</div>
