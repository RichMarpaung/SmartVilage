<div>
    <x-toast :notice="$notice" :error="$error" :seq="$flash" error-title="Aksi tidak bisa diproses" />

    @if (! $detailResident)
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Terverifikasi Desa', 'value' => $stats['verified'], 'icon' => 'users', 'tone' => 'emerald'],
            ['label' => 'Menunggu Verifikasi', 'value' => $stats['pending'], 'icon' => 'clock', 'tone' => 'amber'],
            ['label' => 'Laki-laki', 'value' => $stats['male'], 'icon' => 'user', 'tone' => 'blue'],
            ['label' => 'Perempuan', 'value' => $stats['female'], 'icon' => 'user', 'tone' => 'rose'],
        ] as $stat)
            @php
                $toneClasses = match ($stat['tone']) {
                    'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
                    'blue' => 'bg-sky-50 text-sky-600 ring-sky-100',
                    'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
                    default => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                };
            @endphp
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-stone-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-12 w-12 place-items-center rounded-2xl ring-1 ring-inset {{ $toneClasses }}">
                        <x-icon :name="$stat['icon']" class="h-6 w-6" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <section class="mt-6 overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <div class="flex flex-wrap gap-2"><span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Kependudukan</span><span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.12em] text-sky-700 ring-1 ring-sky-100">Mode Lokal · Dukcapil Manual</span></div>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">Data Penduduk</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">Kelola biodata penduduk, verifikasi perubahan, dan riwayat data dalam cakupan wilayah Anda.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($printBookUrl)
                    <a href="{{ $printBookUrl }}" target="_blank" rel="noopener noreferrer"
                       class="group inline-flex cursor-pointer items-center justify-center gap-2 rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-50">
                        <x-icon name="printer" class="h-4 w-4 text-emerald-700" />
                        Cetak Buku Penduduk
                    </a>
                @endif
                @if ($canCreate)
                    <x-button variant="primary" wire:click="openCreate" class="shrink-0">
                        <x-icon name="file-plus" class="h-4 w-4" />
                        Tambah Penduduk
                    </x-button>
                @endif
            </div>
        </div>

        <x-filter.bar>
            <x-filter.tabs :options="['active' => 'Data Aktif', 'pending' => 'Menunggu', 'moved' => 'Pindah', 'deceased' => 'Meninggal', 'archived' => 'Arsip']" :value="$mode" property="mode" label="Status data penduduk" />
            <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" />
        </x-filter.bar>

        @if ($regionFilterControls)
            <x-filter.bar>
                <div class="grid w-full gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($regionFilterControls as $level => $control)
                        <div wire:key="population-region-filter-{{ $level }}">
                            <x-filter.search wire:model.live.debounce.400ms="regionSearch.{{ $level }}"
                                :placeholder="$control['placeholder']" :label="'Filter '.$control['label']"
                                loading-target="regionSearch.{{ $level }}" />
                        </div>
                    @endforeach
                </div>
                @if (array_filter($regionSearch))
                    <x-button variant="ghost" size="sm" wire:click="resetRegionFilters">Reset filter wilayah</x-button>
                @endif
            </x-filter.bar>
        @endif

        <x-filter.bar layout="population" :class="!$showHamletFilter ? 'xl:!grid-cols-[minmax(16rem,1fr)_12rem_12rem]' : ''">
            <x-filter.search wire:model.live.debounce.500ms="search" placeholder="Cari nama, NIK, atau nomor KK..." label="Cari penduduk" loading-target="search" />
            <x-filter.select wire:model.live="genderFilter" label="Filter jenis kelamin">
                <option value="">Semua gender</option>
                <option value="MALE">Laki-laki</option>
                <option value="FEMALE">Perempuan</option>
            </x-filter.select>
            @if ($showHamletFilter)
                <x-filter.search wire:model.live.debounce.400ms="hamletSearch" placeholder="Filter dusun..." label="Filter dusun" loading-target="hamletSearch" />
            @endif
            <x-filter.select wire:model.live="residentStatusFilter" label="Filter status penduduk">
                <option value="">Semua status</option>
                <option value="PERMANENT">Tetap</option>
                <option value="TEMPORARY">Sementara</option>
            </x-filter.select>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,mode,genderFilter,hamletSearch,residentStatusFilter,regionSearch,resetRegionFilters,nextPage,previousPage">
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-stone-50/70 text-left">
                        <th class="w-10 px-3 py-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-400">#</th>
                        <th class="px-3 py-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Penduduk</th>
                        <th class="px-3 py-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-500">NIK / Nomor KK</th>
                        <th class="px-3 py-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Wilayah</th>
                        <th class="px-3 py-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Status</th>
                        <th class="px-3 py-3 text-right text-xs font-bold uppercase tracking-[0.1em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $resident)
                        @php
                            $pendingRequest = $resident->changeRequests->first();
                            $statusLabel = $resident->trashed()
                                ? 'Diarsipkan'
                                : ($resident->life_status === 'DECEASED'
                                    ? 'Meninggal'
                                    : match ($resident->verification_status) {
                                        'PENDING' => 'Data Baru',
                                        'REJECTED' => 'Perlu Perbaikan',
                                        default => $pendingRequest ? match ($pendingRequest->type) {
                                            'UPDATE' => 'Perubahan',
                                            'ARCHIVE' => 'Pengarsipan',
                                            default => 'Menunggu',
                                        } : 'Terverifikasi Desa',
                                    });
                            $statusClasses = $resident->trashed() || $resident->verification_status === 'REJECTED'
                                ? 'bg-rose-50 text-rose-700 ring-rose-100'
                                : ($pendingRequest || $resident->verification_status === 'PENDING'
                                    ? 'bg-amber-50 text-amber-700 ring-amber-100'
                                    : 'bg-emerald-50 text-emerald-700 ring-emerald-100');
                        @endphp
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-3 py-3 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($resident->photo_path)
                                        <img src="{{ route('residents.photo', $resident->uid) }}" alt="Foto {{ $resident->full_name }}" loading="lazy" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-stone-200">
                                    @else
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm font-bold text-emerald-700 ring-1 ring-emerald-100">{{ strtoupper(substr($resident->full_name, 0, 1)) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold leading-snug text-stone-800">{{ $resident->full_name }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-stone-400">{{ $resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan' }} · {{ $resident->birth_date?->format('d/m/Y') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-xs font-medium text-stone-700 whitespace-nowrap">
                                <p class="tabular-nums font-semibold">{{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }}</p>
                                <p class="mt-0.5 font-bold tabular-nums text-emerald-700">KK {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs font-medium text-stone-700">
                                <p class="font-semibold text-stone-700">{{ $resident->village?->name ?? '-' }}{{ $resident->hamlet ? ' · '.$resident->hamlet->name : '' }}</p>
                                <p class="mt-0.5 text-stone-400">{{ $resident->village?->district?->name ?? 'Kecamatan belum diisi' }} · {{ $resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.'/RW '.$resident->neighborhoodUnit->rw : 'RT/RW belum diisi' }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($resident->trashed())
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700 ring-1 ring-rose-200">
                                            Diarsipkan{{ $resident->archive_reason ? ' · '.(\App\Support\PopulationData::ARCHIVE_REASONS[$resident->archive_reason] ?? $resident->archive_reason) : '' }}
                                        </span>
                                        @if ($resident->archive_note)
                                            <p class="max-w-[12rem] truncate text-[0.7rem] text-stone-500" title="{{ $resident->archive_note }}">{{ $resident->archive_note }}</p>
                                        @endif
                                    </div>
                                @elseif ($resident->life_status === 'DECEASED')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-bold text-stone-700 ring-1 ring-stone-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-stone-500"></span>
                                        Meninggal
                                    </span>
                                @elseif ($resident->resident_status === 'MOVED')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700 ring-1 ring-sky-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                        Pindah
                                    </span>
                                @else
                                    <div class="flex flex-wrap items-center gap-1">
                                        <x-workflow-status :status="$pendingRequest ? $pendingRequest->status : $resident->verification_status" :context="$pendingRequest ? 'population_change' : 'resident_verification'" :label="$statusLabel" />
                                        @if ($resident->resident_status === 'TEMPORARY')
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[0.7rem] font-bold text-amber-800 ring-1 ring-amber-200">Sementara</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-nowrap items-center justify-end gap-1">
                                    @if ($canVerify && $pendingRequest)
                                        <x-button variant="warning" size="sm" class="!px-2.5 !py-1.5 !text-xs" wire:click="openReview('{{ $pendingRequest->uid }}')">
                                            <x-icon name="check" class="h-3.5 w-3.5" /> Verifikasi
                                        </x-button>
                                    @endif
                                    <x-button variant="soft" size="sm" class="!px-2.5 !py-1.5 !text-xs" wire:click="openDetail('{{ $resident->uid }}')">
                                        <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                    </x-button>
                                    @if ($canUpdate && ! $resident->trashed() && ! $pendingRequest)
                                        <x-button variant="soft" size="sm" class="!px-2.5 !py-1.5 !text-xs" wire:click="openEdit('{{ $resident->uid }}')">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" /> Edit
                                        </x-button>
                                    @endif
                                    @if ($canDelete && ! $resident->trashed() && $resident->life_status === 'ALIVE' && $resident->verification_status === 'VERIFIED' && ! $pendingRequest)
                                        <x-button variant="danger" size="sm" class="!px-2.5 !py-1.5 !text-xs" title="Arsipkan" aria-label="Arsipkan" wire:click="openArchiveModal('{{ $resident->uid }}')">
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100">
                            <td colspan="6" class="px-5 py-16">
                                <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                    <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100"><x-icon :name="$search !== '' ? 'search' : 'users'" class="h-7 w-7" /></span>
                                    <p class="mt-4 text-base font-bold text-stone-800">{{ $search !== '' ? 'Tidak ada hasil' : 'Belum ada data' }}</p>
                                    <p class="mt-1 text-sm text-stone-500">{{ $search !== '' ? 'Coba kata kunci atau filter lain.' : 'Data pada kategori ini belum tersedia.' }}</p>
                                    @if ($canCreate && $mode === 'active' && $search === '')
                                        <x-button variant="primary" wire:click="openCreate" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Penduduk</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $table['page'] }}</span> dari <span class="tabular-nums">{{ $table['lastPage'] }}</span></p>
            <div class="flex gap-2">
                <x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button>
                <x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button>
            </div>
        </div>
    </section>
    @endif

    @if ($formOpen)
        @php
            $sectionClass = 'rounded-2xl border border-stone-100 bg-stone-50/50 p-4';
        @endphp
        <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
            <div class="isolate flex max-h-[calc(100vh-2rem)] w-full max-w-5xl flex-col overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
                <div class="relative z-20 flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 bg-white p-5">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">{{ $editingUid ? 'Edit Data' : 'Tambah Data' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">Penduduk</h3></div>
                    <button type="button" wire:click="closeForm" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100 hover:text-stone-800"><x-icon name="close" class="h-5 w-5" /></button>
                </div>
                <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                        @if ($errors->has('populationForm'))
                        <p class="mb-4 rounded-2xl bg-rose-50 p-3 text-sm font-semibold text-rose-700 ring-1 ring-rose-100">{{ $errors->first('populationForm') }}</p>
                        @endif
                        @if ($editingUid)
                            <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50 p-4 text-amber-900">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-amber-600 ring-1 ring-amber-100"><x-icon name="alert" class="h-4 w-4" /></span>
                                <div><p class="text-sm font-bold">Perubahan memerlukan persetujuan</p><p class="mt-1 text-xs leading-5 text-amber-800/80">Data terverifikasi saat ini tetap menjadi data resmi sampai usulan perubahan disetujui oleh Kasi Pemerintahan.</p></div>
                            </div>
                        @endif
                        <div class="space-y-4">
                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Identitas</h4>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ([['nik','NIK','text'],['family_card_number','Nomor KK','text'],['full_name','Nama Lengkap','text'],['nickname','Nama Panggilan (opsional)','text']] as [$field,$label,$type])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $type }}" wire:model="populationForm.{{ $field }}" />@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
                                @foreach ([['gender','Jenis Kelamin',false],['blood_type','Golongan Darah',false],['citizenship','Kewarganegaraan',true]] as [$field,$label,$isLive])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>@if($isLive)<x-select wire:model.live="populationForm.{{ $field }}"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@else<x-select wire:model="populationForm.{{ $field }}"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@endif @error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Biodata</h4>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input type="text" wire:model="populationForm.birth_place" />@error('populationForm.birth_place')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="populationForm.birth_date" />@error('populationForm.birth_date')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @foreach ([['religion','Agama/Kepercayaan',false],['marital_status','Status Perkawinan',true],['marriage_registration_status','Pencatatan Perkawinan',false],['family_relationship','Hubungan Keluarga',false],['education','Pendidikan',false],['literacy_code','Kemampuan Membaca Huruf',false],['resident_status','Status Penduduk',false],['stay_status','Status Tempat Tinggal',false],['life_status','Status Hidup',false]] as [$field,$label,$isLive])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span>@if($isLive)<x-select wire:model.live="populationForm.{{ $field }}" :disabled="$field === 'marriage_registration_status' && $populationForm['marital_status'] !== 'MARRIED'" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@else<x-select wire:model="populationForm.{{ $field }}" :disabled="$field === 'marriage_registration_status' && $populationForm['marital_status'] !== 'MARRIED'" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@endif @error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Pekerjaan</span><x-input type="text" wire:model="populationForm.occupation" />@error('populationForm.occupation')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Bekerja</span><x-select wire:model="populationForm.employment_status"><option value="">Pilih Status Bekerja</option>@foreach($formOptions['employment_status'] ?? [] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.employment_status')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Pendapatan Individu / Bulan (Rp)</span><x-input type="number" min="0" step="50000" wire:model="populationForm.monthly_income" placeholder="Contoh: 3500000" />@error('populationForm.monthly_income')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="lg:col-span-3"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Administrasi</span><x-textarea rows="3" wire:model="populationForm.notes" placeholder="Opsional, untuk keterangan lain pada Buku Induk Penduduk" />@error('populationForm.notes')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-violet-100 bg-violet-50/60 px-4 py-3 text-sm text-violet-800">Status dan klasifikasi disabilitas dikelola melalui <strong>Kependudukan → Data Khusus</strong> agar verifikasi, masa berlaku, dan riwayatnya tetap satu sumber.</div>
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Kesehatan & BPJS</h4>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Status Kepesertaan BPJS</span><x-select wire:model="populationForm.bpjs_status"><option value="">Pilih Status BPJS</option>@foreach($formOptions['bpjs_status'] ?? [] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.bpjs_status')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor Kartu BPJS / JKN</span><x-input type="text" wire:model="populationForm.bpjs_number" placeholder="Nomor 13 digit BPJS" />@error('populationForm.bpjs_number')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Fasilitas Kesehatan (Faskes 1)</span><x-input type="text" wire:model="populationForm.healthcare_facility" placeholder="Contoh: Puskesmas Topoyo" />@error('populationForm.healthcare_facility')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2 lg:col-span-3"><span class="mb-2 block text-sm font-bold text-stone-700">Riwayat Penyakit Menahun / Kronis</span><x-input type="text" wire:model="populationForm.chronic_disease" placeholder="Contoh: Hipertensi, Diabetes Melitus, Asma, TBC, Jantung (kosongkan jika tidak ada)" />@error('populationForm.chronic_disease')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Keluarga</h4>
                                    <p class="mt-1 text-xs leading-5 text-stone-500">Cari data ayah/ibu jika berdomisili di Mamuju Tengah (Mateng), atau centang input manual jika di luar daerah.</p>
                                </div>
                                <span class="hidden rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100 sm:inline-flex">Domisili Mateng</span>
                            </div>
                            <div class="grid gap-5 lg:grid-cols-2">
                                {{-- Data Ayah --}}
                                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/50 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-bold uppercase tracking-wider text-stone-600">Data Ayah</p>
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-600">
                                            <input type="checkbox" wire:model.live="fatherIsManual" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                            <span>Input manual (luar Mateng / belum terdaftar)</span>
                                        </label>
                                    </div>

                                    @if (! $fatherIsManual)
                                        @if ($fatherResidentId)
                                            <div class="flex items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/80 px-4 py-3">
                                                <div>
                                                    <p class="text-sm font-bold text-emerald-950">{{ $populationForm['father_name'] }}</p>
                                                    <p class="mt-0.5 font-mono text-xs text-emerald-800">NIK: {{ $populationForm['father_nik'] ?: '-' }}</p>
                                                </div>
                                                <button type="button" wire:click="clearFatherResident" class="cursor-pointer rounded-xl bg-white px-2.5 py-1 text-xs font-bold text-stone-700 ring-1 ring-stone-200 hover:bg-stone-50">Ganti</button>
                                            </div>
                                        @else
                                            <x-searchable-select
                                                label="Cari Ayah (Domisili Mateng)"
                                                search-model="fatherSearch"
                                                select-action="selectFatherResident"
                                                :options="$fatherOptions"
                                                :search-value="$fatherSearch"
                                                :selected-value="$fatherResidentId"
                                                option-icon="user"
                                                placeholder="Ketik nama atau NIK ayah..."
                                                empty-text="Data ayah tidak ditemukan di Mateng. Centang input manual jika di luar daerah."
                                            />
                                        @endif
                                    @else
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <label><span class="mb-1.5 block text-xs font-bold text-stone-700">Nama Ayah</span><x-input type="text" wire:model="populationForm.father_name" placeholder="Nama lengkap ayah" />@error('populationForm.father_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                            <label><span class="mb-1.5 block text-xs font-bold text-stone-700">NIK Ayah</span><x-input type="text" wire:model="populationForm.father_nik" placeholder="16 digit NIK ayah" />@error('populationForm.father_nik')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                        </div>
                                    @endif
                                </div>

                                {{-- Data Ibu --}}
                                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/50 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-bold uppercase tracking-wider text-stone-600">Data Ibu</p>
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-600">
                                            <input type="checkbox" wire:model.live="motherIsManual" class="h-4 w-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                            <span>Input manual (luar Mateng / belum terdaftar)</span>
                                        </label>
                                    </div>

                                    @if (! $motherIsManual)
                                        @if ($motherResidentId)
                                            <div class="flex items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/80 px-4 py-3">
                                                <div>
                                                    <p class="text-sm font-bold text-emerald-950">{{ $populationForm['mother_name'] }}</p>
                                                    <p class="mt-0.5 font-mono text-xs text-emerald-800">NIK: {{ $populationForm['mother_nik'] ?: '-' }}</p>
                                                </div>
                                                <button type="button" wire:click="clearMotherResident" class="cursor-pointer rounded-xl bg-white px-2.5 py-1 text-xs font-bold text-stone-700 ring-1 ring-stone-200 hover:bg-stone-50">Ganti</button>
                                            </div>
                                        @else
                                            <x-searchable-select
                                                label="Cari Ibu (Domisili Mateng)"
                                                search-model="motherSearch"
                                                select-action="selectMotherResident"
                                                :options="$motherOptions"
                                                :search-value="$motherSearch"
                                                :selected-value="$motherResidentId"
                                                option-icon="user"
                                                placeholder="Ketik nama atau NIK ibu..."
                                                empty-text="Data ibu tidak ditemukan di Mateng. Centang input manual jika di luar daerah."
                                            />
                                        @endif
                                    @else
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <label><span class="mb-1.5 block text-xs font-bold text-stone-700">Nama Ibu</span><x-input type="text" wire:model="populationForm.mother_name" placeholder="Nama lengkap ibu" />@error('populationForm.mother_name')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                            <label><span class="mb-1.5 block text-xs font-bold text-stone-700">NIK Ibu</span><x-input type="text" wire:model="populationForm.mother_nik" placeholder="16 digit NIK ibu" />@error('populationForm.mother_nik')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <div class="mb-4 flex items-start justify-between gap-4"><div><h4 class="text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Alamat</h4><p class="mt-1 text-xs leading-5 text-stone-500">Pilih wilayah berjenjang untuk membedakan desa dengan nama yang sama.</p></div><span class="hidden rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100 sm:inline-flex">Wilayah Kemendagri</span></div>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Provinsi</span><x-select wire:model.live="addressProvinceId"><option value="">Pilih Provinsi</option>@foreach($formOptions['provinces'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kabupaten/Kota</span><x-select wire:model.live="addressRegencyId" :disabled="!$addressProvinceId" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $addressProvinceId ? 'Pilih Kabupaten/Kota' : 'Pilih Provinsi dahulu' }}</option>@foreach($formOptions['regencies'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Kecamatan</span><x-select wire:model.live="addressDistrictId" :disabled="!$addressRegencyId" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $addressRegencyId ? 'Pilih Kecamatan' : 'Pilih Kabupaten dahulu' }}</option>@foreach($formOptions['districts'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Desa/Kelurahan</span><x-select wire:model.live="populationForm.village_id" :disabled="!$addressDistrictId" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $addressDistrictId ? 'Pilih Desa/Kelurahan' : 'Pilih Kecamatan dahulu' }}</option>@foreach($formOptions['villages'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.village_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Dusun</span><x-select wire:model.live="populationForm.hamlet_id" :disabled="!$populationForm['village_id']" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $populationForm['village_id'] ? 'Pilih Dusun' : 'Pilih Desa dahulu' }}</option>@foreach($formOptions['hamlets'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.hamlet_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">RT/RW</span><x-select wire:model="populationForm.neighborhood_unit_id" :disabled="!$populationForm['hamlet_id']" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $populationForm['hamlet_id'] ? 'Pilih RT/RW' : 'Pilih Dusun dahulu' }}</option>@foreach($formOptions['neighborhoods'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.neighborhood_unit_id')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2 lg:col-span-4"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Sekarang</span><x-textarea rows="3" wire:model="populationForm.current_address" />@error('populationForm.current_address')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2 lg:col-span-4"><span class="mb-2 block text-sm font-bold text-stone-700">Alamat Sebelumnya</span><x-textarea rows="2" wire:model="populationForm.previous_address" /></label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tinggal Sejak</span><x-input type="date" wire:model="populationForm.residing_since" />@error('populationForm.residing_since')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Telepon Penduduk</span><x-input wire:model="populationForm.contact_phone" placeholder="Berbeda dari kontak akun login" />@error('populationForm.contact_phone')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Email Penduduk</span><x-input type="email" wire:model="populationForm.contact_email" placeholder="Berbeda dari email akun login" />@error('populationForm.contact_email')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Dokumen Pencatatan Sipil</h4>
                            <div class="space-y-4">
                                @foreach ([['has_birth_certificate','birth_certificate_number','Akta Lahir'],['has_marriage_certificate','marriage_certificate_number','Akta Perkawinan'],['has_divorce_certificate','divorce_certificate_number','Akta Perceraian']] as [$ownedField,$numberField,$label])
                                    <div class="grid gap-4 sm:grid-cols-[15rem_1fr_14rem]">
                                        <label class="flex items-center gap-3 rounded-2xl border border-stone-200 bg-white px-4 py-3"><input type="checkbox" wire:model.live="populationForm.{{ $ownedField }}" class="h-5 w-5 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500"><span class="text-sm font-bold text-stone-700">Memiliki {{ $label }}</span></label>
                                        @if ($populationForm[$ownedField])
                                            <label><span class="mb-2 block text-sm font-bold text-stone-700">Nomor {{ $label }}</span><x-input type="text" wire:model="populationForm.{{ $numberField }}" />@error('populationForm.'.$numberField)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                            @if ($ownedField !== 'has_birth_certificate')
                                                @php
                                                    $dateField = $ownedField === 'has_marriage_certificate' ? 'marriage_date' : 'divorce_date';
                                                @endphp
                                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal</span><x-input type="date" wire:model="populationForm.{{ $dateField }}" />@error('populationForm.'.$dateField)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                            @else
                                                <span></span>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        @if ($populationForm['citizenship'] === 'FOREIGN_CITIZEN')
                            <section class="{{ $sectionClass }}">
                                <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Dokumen WNA</h4>
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ([['passport_number','Nomor Paspor','text'],['passport_expiry_date','Masa Berlaku Paspor','date']] as [$field,$label,$type])
                                        <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $type }}" wire:model="populationForm.{{ $field }}" />@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                    @endforeach
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">Jenis Izin Tinggal</span><x-select wire:model="populationForm.residence_permit_type"><option value="">Pilih izin</option>@foreach($formOptions['residence_permit_type'] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select></label>
                                    @foreach ([['residence_permit_number','Nomor Izin Tinggal','text'],['residence_permit_expiry_date','Masa Berlaku Izin Tinggal','date']] as [$field,$label,$type])
                                        <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $type }}" wire:model="populationForm.{{ $field }}" />@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Foto Penduduk</h4>
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-3 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:font-bold file:text-emerald-700 hover:file:bg-emerald-100">
                            <p class="mt-2 text-xs text-stone-500">Opsional. JPEG, PNG, atau WebP, maksimal 2 MB.</p>
                            @error('photo')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                        </section>
                        </div>
                    </div>
                    <div class="relative z-20 flex shrink-0 flex-wrap justify-end gap-3 border-t border-stone-100 bg-white px-5 py-4">
                        <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
                        <x-button type="submit" wire:loading.attr="disabled" wire:target="save,photo">{{ $editingUid ? 'Ajukan Perubahan' : 'Ajukan Verifikasi' }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($detailResident)
        @php
            $pendingDetailRequest = $detailResident->changeRequests->firstWhere('status', 'PENDING');
            $latestHealthMeasurement = $canViewHealth ? $detailResident->healthMeasurements->first(fn ($measurement) => $measurement->replacement === null) : null;
            $detailStatusLabel = $detailResident->trashed() ? 'Diarsipkan' : match ($detailResident->verification_status) {
                'PENDING' => 'Menunggu verifikasi',
                'REJECTED' => 'Perlu diperbaiki',
                default => $pendingDetailRequest ? 'Ada perubahan menunggu verifikasi' : 'Terverifikasi Desa',
            };
            $detailStatusTone = $detailResident->trashed() || $detailResident->verification_status === 'REJECTED'
                ? 'bg-rose-50 text-rose-700 ring-rose-100'
                : ($pendingDetailRequest || $detailResident->verification_status === 'PENDING'
                    ? 'bg-amber-50 text-amber-800 ring-amber-100'
                    : 'bg-emerald-50 text-emerald-700 ring-emerald-100');
        @endphp

        @include('livewire.partials.resident-profile-template', [
            'resident' => $detailResident,
            'mode' => 'operator',
            'detailStatusLabel' => $detailStatusLabel,
            'detailStatusTone' => $detailStatusTone,
            'canVerify' => $canVerify,
            'canUpdate' => $canUpdate && ! $pendingDetailRequest,
            'profileCompletion' => $profileCompletion ?? 0,
            'missingProfileFields' => $missingProfileFields ?? [],
            'familyMembers' => $familyMembers ?? collect(),
            'canViewHealth' => $canViewHealth,
            'canManageHealth' => $canManageHealth,
            'latestHealthMeasurement' => $latestHealthMeasurement,
            'detailTab' => $detailTab ?? 'summary',
            'labels' => $labels ?? \App\Support\PopulationData::LABELS,
        ])
    @endif

    @include('livewire.partials.population-external-verification-modal')

    @if($healthFormOpen && $detailResident && $canManageHealth)
        <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
            <form wire:submit="saveHealthMeasurement" class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20" style="border-radius: 1.6rem;">
                <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6"><div><p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Kesehatan Penduduk</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $healthCorrectionUid ? 'Koreksi Pengukuran' : 'Tambah Pengukuran' }}</h3><p class="mt-1 text-sm text-stone-500">{{ $detailResident->full_name }}</p></div><button type="button" wire:click="closeHealthForm" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-400 hover:bg-stone-100"><x-icon name="close" /></button></div>
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 sm:p-6"><label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Pengukuran</span><x-input type="date" wire:model="healthForm.measured_at" />@error('healthForm.measured_at')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Tinggi Badan (cm)</span><x-input type="number" min="20" max="250" step="0.1" wire:model="healthForm.height_cm" placeholder="Contoh: 165,5" />@error('healthForm.height_cm')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Berat Badan (kg)</span><x-input type="number" min="0.5" max="500" step="0.1" wire:model="healthForm.weight_kg" placeholder="Contoh: 58,5" />@error('healthForm.weight_kg')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@if($healthCorrectionUid)<label><span class="mb-2 block text-sm font-bold text-stone-700">Alasan Koreksi</span><x-textarea wire:model="healthForm.correction_reason" rows="2" />@error('healthForm.correction_reason')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>@endif</div><label><span class="mb-2 block text-sm font-bold text-stone-700">Catatan</span><x-textarea rows="3" wire:model="healthForm.notes" placeholder="Opsional, misalnya kondisi saat pengukuran" />@error('healthForm.notes')<span class="mt-1 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div>
                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 p-5"><x-button variant="secondary" wire:click="closeHealthForm">Batal</x-button><x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveHealthMeasurement">Simpan Pengukuran</x-button></div>
            </form>
        </div>
    @endif

    @if ($reviewRequest)
        @php
            $before = $reviewRequest->before_payload ?? [];
            $proposed = $reviewRequest->proposed_payload ?? [];
        @endphp
        <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
            <div class="flex max-h-[calc(100vh-2rem)] w-full max-w-5xl flex-col rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Verifikasi {{ match($reviewRequest->type) {'CREATE' => 'Data Baru', 'UPDATE' => 'Perubahan Data', default => 'Pengarsipan'} }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $reviewRequest->resident->full_name }}</h3><p class="mt-1 text-sm text-stone-500">Diajukan oleh {{ $reviewRequest->submitter?->name }}</p></div>
                    <button type="button" wire:click="closeReview" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    @if ($reviewRequest->type === 'ARCHIVE')
                        <div class="space-y-3">
                            <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm font-semibold leading-6 text-rose-700">Persetujuan akan mengarsipkan data penduduk dan menonaktifkan akun warga yang terhubung. Riwayat data tetap disimpan.</div>
                            @if (! empty($proposed['archive_reason']) || ! empty($proposed['archive_note']))
                                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4 text-sm">
                                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Alasan &amp; Keterangan Pengarsipan</p>
                                    <p class="mt-1 font-bold text-stone-900">{{ \App\Support\PopulationData::ARCHIVE_REASONS[$proposed['archive_reason'] ?? ''] ?? ($proposed['archive_reason'] ?? '-') }}</p>
                                    @if (! empty($proposed['archive_note']))
                                        <p class="mt-1 text-stone-600">{{ $proposed['archive_note'] }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="grid gap-3">
                            <div class="hidden grid-cols-[12rem_1fr_1fr] gap-3 px-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400 sm:grid"><span>Field</span><span>Data Saat Ini</span><span>Usulan</span></div>
                            @forelse ($reviewFields as $field)
                                <div class="grid gap-2 rounded-2xl border border-stone-100 bg-stone-50/60 p-3 sm:grid-cols-[12rem_1fr_1fr] sm:gap-3">
                                    <p class="text-sm font-bold text-stone-700">{{ $labels[$field] }}</p>
                                    @if($field === 'photo_path')
                                        <div><span class="text-[0.65rem] font-bold uppercase text-stone-400 sm:hidden">Data Saat Ini</span>@if($before[$field] ?? null)<img src="{{ route('residents.photo', $reviewRequest->resident->uid) }}" alt="Foto penduduk saat ini" class="mt-1 h-28 w-24 rounded-xl object-cover ring-1 ring-stone-200">@else<p class="mt-1 text-sm font-medium text-stone-400">Belum ada foto</p>@endif</div>
                                        <div><span class="text-[0.65rem] font-bold uppercase text-emerald-600 sm:hidden">Usulan</span>@if($proposed[$field] ?? null)<div class="mt-1 w-fit rounded-xl bg-emerald-50 p-2 ring-1 ring-emerald-100"><img src="{{ route('population-changes.photo', $reviewRequest->uid) }}" alt="Foto penduduk yang diusulkan" class="h-28 w-24 rounded-lg object-cover"></div>@else<p class="mt-1 text-sm font-medium text-stone-400">Tanpa foto</p>@endif</div>
                                    @else
                                        <div><span class="text-[0.65rem] font-bold uppercase text-stone-400 sm:hidden">Data Saat Ini</span><p class="mt-1 break-words text-sm font-medium text-stone-600">{{ $this->displayValue($field, $before[$field] ?? null) }}</p></div>
                                        <div><span class="text-[0.65rem] font-bold uppercase text-emerald-600 sm:hidden">Usulan</span><p class="mt-1 break-words rounded-xl bg-emerald-50 px-2.5 py-1.5 text-sm font-bold text-emerald-800">{{ $this->displayValue($field, $proposed[$field] ?? null) }}</p></div>
                                    @endif
                                </div>
                            @empty
                                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm font-semibold text-amber-800">Tidak ditemukan perbedaan data pada permohonan ini. Jangan setujui sebelum data usulan diperiksa.</div>
                            @endforelse
                        </div>
                    @endif
                    <label class="mt-5 block"><span class="mb-2 block text-sm font-bold text-stone-700">Alasan penolakan</span><x-textarea wire:model="reviewNote" rows="3" placeholder="Wajib diisi jika permohonan ditolak" />@error('reviewNote')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-stone-100 p-5">
                    <x-button variant="secondary" wire:click="closeReview">Batal</x-button>
                    <x-button variant="danger" wire:click="rejectReview">Tolak</x-button>
                    <x-confirm-dialog action="approveReview" title="Setujui permohonan?" message="Data usulan akan diterapkan menjadi data resmi. Pastikan seluruh nilai pembanding sudah diperiksa." confirm-label="Ya, setujui" variant="primary">
                        <x-slot:trigger><x-button variant="primary">Setujui</x-button></x-slot:trigger>
                    </x-confirm-dialog>
                </div>
            </div>
        </div>
    @endif

    @if ($archiveModalOpen)
        <x-modal>
            <form wire:submit="submitArchive" class="flex max-h-[90vh] flex-col overflow-hidden">
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-600">Pengarsipan Penduduk</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $archiveTargetName }}</h3>
                        <p class="mt-1 text-sm text-stone-500">Pilih status/alasan pengarsipan dan berikan keterangan yang jelas.</p>
                    </div>
                    <button type="button" wire:click="closeArchiveModal" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100">
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </header>
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Alasan / Status Pengarsipan</span>
                        <x-select wire:model="archiveReason">
                            <option value="">Pilih alasan pengarsipan</option>
                            @foreach (\App\Support\PopulationData::ARCHIVE_REASONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                        @error('archiveReason')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-stone-700">Keterangan Pengarsipan</span>
                        <x-textarea wire:model="archiveNote" rows="3" placeholder="Jelaskan alasan pengarsipan data penduduk ini..." />
                        @error('archiveNote')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                    </label>
                </div>
                <footer class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-stone-100 bg-stone-50/70 p-5">
                    <x-button variant="secondary" wire:click="closeArchiveModal">Batal</x-button>
                    <x-button type="submit" variant="danger">Ajukan Pengarsipan</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
