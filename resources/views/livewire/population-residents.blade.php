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
            @if ($canCreate)
                <x-button variant="primary" wire:click="openCreate" class="shrink-0">
                    <x-icon name="file-plus" class="h-4 w-4" />
                    Tambah Penduduk
                </x-button>
            @endif
        </div>

        <x-filter.bar>
            <x-filter.tabs :options="['active' => 'Data Aktif', 'pending' => 'Menunggu', 'archived' => 'Arsip']" :value="$mode" property="mode" label="Status data penduduk" />
            <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" />
        </x-filter.bar>

        @if ($regionFilterControls)
            <x-filter.bar>
                <div class="grid w-full gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($regionFilterControls as $level => $control)
                        <div wire:key="population-region-filter-{{ $level }}">
                            <x-searchable-select :label="'Filter '.$control['label']" :search-model="'regionSearch.'.$level"
                                select-action="selectRegionFilter" :options="$control['options']" :search-value="$regionSearch[$level]"
                                :selected-value="$regionFilters[$level] !== '' ? $level.':'.$regionFilters[$level] : null"
                                :placeholder="'Cari '.$control['label'].'...'" empty-text="Wilayah tidak ditemukan dalam cakupan akun Anda." />
                        </div>
                    @endforeach
                </div>
                @if (array_filter($regionFilters) || array_filter($regionSearch))
                    <x-button variant="ghost" size="sm" wire:click="resetRegionFilters">Reset filter wilayah</x-button>
                @endif
            </x-filter.bar>
        @endif

        <x-filter.bar layout="population" :class="!$showHamletFilter ? 'xl:!grid-cols-[minmax(16rem,1fr)_12rem_12rem]' : ''">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIK, atau nomor KK..." label="Cari penduduk" loading-target="search" />
            <x-filter.select wire:model.live="genderFilter" label="Filter jenis kelamin">
                <option value="">Semua gender</option>
                <option value="MALE">Laki-laki</option>
                <option value="FEMALE">Perempuan</option>
            </x-filter.select>
            @if ($showHamletFilter)
            <x-filter.select wire:model.live="hamletFilter" label="Filter dusun">
                <option value="">Semua dusun</option>
                @foreach ($hamletOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filter.select>
            @endif
            <x-filter.select wire:model.live="residentStatusFilter" label="Filter status penduduk">
                <option value="">Semua status</option>
                <option value="PERMANENT">Tetap</option>
                <option value="TEMPORARY">Sementara</option>
            </x-filter.select>
        </x-filter.bar>

        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,mode,genderFilter,hamletFilter,residentStatusFilter,regionSearch,selectRegionFilter,resetRegionFilters,nextPage,previousPage">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-stone-50/70 text-left">
                        <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Penduduk</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">NIK / Nomor KK</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Wilayah</th>
                        <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $resident)
                        @php
                            $pendingRequest = $resident->changeRequests->first();
                            $statusLabel = $resident->trashed() ? 'Diarsipkan' : match ($resident->verification_status) {
                                'PENDING' => 'Data Baru',
                                'REJECTED' => 'Perlu Perbaikan',
                                default => $pendingRequest ? match ($pendingRequest->type) {
                                    'UPDATE' => 'Perubahan',
                                    'ARCHIVE' => 'Pengarsipan',
                                    default => 'Menunggu',
                                } : 'Terverifikasi Desa',
                            };
                            $statusClasses = $resident->trashed() || $resident->verification_status === 'REJECTED'
                                ? 'bg-rose-50 text-rose-700 ring-rose-100'
                                : ($pendingRequest || $resident->verification_status === 'PENDING'
                                    ? 'bg-amber-50 text-amber-700 ring-amber-100'
                                    : 'bg-emerald-50 text-emerald-700 ring-emerald-100');
                        @endphp
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($resident->photo_path)
                                        <img src="{{ route('residents.photo', $resident->uid) }}" alt="Foto {{ $resident->full_name }}" class="h-10 w-10 rounded-xl object-cover ring-1 ring-stone-200">
                                    @else
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 font-bold text-emerald-700 ring-1 ring-emerald-100">{{ strtoupper(substr($resident->full_name, 0, 1)) }}</span>
                                    @endif
                                    <div>
                                        <p class="whitespace-nowrap text-sm font-bold text-stone-800">{{ $resident->full_name }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-stone-400">{{ $resident->gender === 'MALE' ? 'Laki-laki' : 'Perempuan' }} · {{ $resident->birth_date?->format('d/m/Y') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-medium text-stone-700">
                                <p class="tabular-nums">{{ \App\Support\SensitiveData::maskIdentifier($resident->nik) }}</p>
                                <p class="mt-0.5 text-xs font-bold tabular-nums text-emerald-700">KK {{ \App\Support\SensitiveData::maskIdentifier($resident->family_card_number) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-medium text-stone-700">
                                <p>{{ $resident->village?->name ?? '-' }}{{ $resident->hamlet ? ' · '.$resident->hamlet->name : '' }}</p>
                                <p class="mt-0.5 text-xs text-stone-400">{{ $resident->village?->district?->name ?? 'Kecamatan belum diisi' }} · {{ $resident->village?->district?->regency?->name ?? 'Kabupaten belum diisi' }}</p>
                                <p class="mt-0.5 text-xs text-stone-400">{{ $resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : 'RT/RW belum diisi' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-workflow-status :status="$pendingRequest ? $pendingRequest->status : $resident->verification_status" :context="$pendingRequest ? 'population_change' : 'resident_verification'" :label="$statusLabel" />
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    @if ($canVerify && $pendingRequest)
                                        <x-button variant="warning" size="sm" wire:click="openReview('{{ $pendingRequest->uid }}')">
                                            <x-icon name="check" class="h-3.5 w-3.5" /> Verifikasi
                                        </x-button>
                                    @endif
                                    <x-button variant="soft" size="sm" wire:click="openDetail('{{ $resident->uid }}')">
                                        <x-icon name="user" class="h-3.5 w-3.5" /> Detail
                                    </x-button>
                                    @if ($canUpdate && ! $resident->trashed() && ! $pendingRequest)
                                        <x-button variant="soft" size="sm" wire:click="openEdit('{{ $resident->uid }}')">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" /> Edit
                                        </x-button>
                                    @endif
                                    @if ($canDelete && ! $resident->trashed() && $resident->verification_status === 'VERIFIED' && ! $pendingRequest)
                                        <x-confirm-dialog action="requestArchive('{{ $resident->uid }}')" title="Ajukan pengarsipan?" message="Data penduduk akan masuk ke proses verifikasi pengarsipan dan belum langsung dihapus dari data resmi." confirm-label="Ajukan arsip" variant="danger">
                                            <x-slot:trigger><x-button variant="danger" size="sm"><x-icon name="trash" class="h-3.5 w-3.5" /> Arsipkan</x-button></x-slot:trigger>
                                        </x-confirm-dialog>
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
                                @foreach ([['gender','Jenis Kelamin'],['blood_type','Golongan Darah'],['citizenship','Kewarganegaraan']] as [$field,$label])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-select wire:model.live="populationForm.{{ $field }}"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Biodata</h4>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tempat Lahir</span><x-input type="text" wire:model="populationForm.birth_place" />@error('populationForm.birth_place')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label><span class="mb-2 block text-sm font-bold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="populationForm.birth_date" />@error('populationForm.birth_date')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @foreach ([['religion','Agama/Kepercayaan'],['marital_status','Status Perkawinan'],['marriage_registration_status','Pencatatan Perkawinan'],['family_relationship','Hubungan Keluarga'],['education','Pendidikan'],['literacy_code','Kemampuan Membaca Huruf'],['resident_status','Status Penduduk'],['stay_status','Status Tempat Tinggal'],['life_status','Status Hidup']] as [$field,$label])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-select wire:model.live="populationForm.{{ $field }}" :disabled="$field === 'marriage_registration_status' && $populationForm['marital_status'] !== 'MARRIED'" class="disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">Pilih {{ $label }}</option>@foreach($formOptions[$field] as $value => $option)<option value="{{ $value }}">{{ $option }}</option>@endforeach</x-select>@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
                                <label class="lg:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Pekerjaan</span><x-input type="text" wire:model="populationForm.occupation" />@error('populationForm.occupation')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="lg:col-span-2"><span class="mb-2 block text-sm font-bold text-stone-700">Catatan Administrasi</span><x-textarea rows="3" wire:model="populationForm.notes" placeholder="Opsional, untuk keterangan lain pada Buku Induk Penduduk" />@error('populationForm.notes')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-violet-100 bg-violet-50/60 px-4 py-3 text-sm text-violet-800">Status dan klasifikasi disabilitas dikelola melalui <strong>Kependudukan → Data Khusus</strong> agar verifikasi, masa berlaku, dan riwayatnya tetap satu sumber.</div>
                            </div>
                        </section>

                        <section class="{{ $sectionClass }}">
                            <h4 class="mb-4 text-sm font-bold uppercase tracking-[0.12em] text-emerald-700">Keluarga</h4>
                            <div class="grid gap-4 sm:grid-cols-2">
                                @foreach ([['father_name','Nama Ayah'],['father_nik','NIK Ayah'],['mother_name','Nama Ibu'],['mother_nik','NIK Ibu']] as [$field,$label])
                                    <label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="text" wire:model="populationForm.{{ $field }}" />@error('populationForm.'.$field)<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                                @endforeach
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
            $detailTabs = [
                'summary' => ['label' => 'Ringkasan', 'icon' => 'user'],
                'identity' => ['label' => 'Identitas & Biodata', 'icon' => 'file'],
                'family' => ['label' => 'Keluarga', 'icon' => 'family'],
                'address' => ['label' => 'Alamat', 'icon' => 'map'],
                ...($canViewHealth ? ['health' => ['label' => 'Kesehatan', 'icon' => 'chart']] : []),
                'documents' => ['label' => 'Dokumen', 'icon' => 'folder'],
                'history' => ['label' => 'Riwayat', 'icon' => 'clock'],
            ];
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

        <section class="rounded-[1.8rem] border border-white/80 bg-white/95 shadow-xl shadow-emerald-950/5 backdrop-blur" style="display: flex; height: calc(100vh - 8rem); height: calc(100dvh - 8rem); min-height: 32rem; flex-direction: column; overflow: hidden; border-radius: 2rem;">
            <div class="shrink-0 border-b border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-sky-50/60 p-5 sm:p-7" style="flex-shrink: 0; border-radius: 2rem 2rem 0 0;">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button type="button" wire:click="closeDetail" class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 text-sm font-bold text-stone-600 transition hover:bg-white hover:text-emerald-700 hover:shadow-sm">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Data Penduduk
                    </button>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset {{ $detailStatusTone }}"><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $detailStatusLabel }}</span>
                        @if ($canVerify && ! $detailResident->trashed())
                            <x-button variant="secondary" size="sm" wire:click="openExternalVerification"><x-icon name="shield" class="h-4 w-4" /> Catat Verifikasi Dukcapil</x-button>
                        @endif
                        @if ($canUpdate && ! $detailResident->trashed() && ! $pendingDetailRequest)
                            <x-button variant="primary" size="sm" wire:click="openEdit('{{ $detailResident->uid }}')"><x-icon name="pencil" class="h-4 w-4" /> Edit Data</x-button>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-center">
                    @if ($detailResident->photo_path)
                        <img src="{{ route('residents.photo', $detailResident->uid) }}" alt="Foto {{ $detailResident->full_name }}" class="h-28 w-28 shrink-0 rounded-[1.65rem] object-cover shadow-lg ring-4 ring-white sm:h-32 sm:w-32" style="width: 8rem; height: 8rem; min-width: 8rem; max-width: 8rem; border-radius: 1.5rem; object-fit: cover; object-position: center;">
                    @else
                        <span class="grid h-28 w-28 shrink-0 place-items-center rounded-[1.65rem] bg-emerald-600 text-4xl font-bold text-white shadow-lg shadow-emerald-600/20 ring-4 ring-white sm:h-32 sm:w-32" style="width: 8rem; height: 8rem; min-width: 8rem; border-radius: 1.5rem;">{{ strtoupper(substr($detailResident->full_name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Profil Penduduk</p>
                        <h2 class="mt-1 break-words text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">{{ $detailResident->full_name }}</h2>
                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-stone-600" style="column-gap: 2.25rem; row-gap: 0.75rem; padding: 0.35rem 0 0.5rem;">
                            <span class="inline-flex items-center gap-2" style="gap: 0.65rem;"><x-icon name="file" class="h-4 w-4 text-emerald-600" /><span class="tabular-nums">NIK {{ $detailResident->nik }}</span></span>
                            <a href="{{ route('dashboard', ['page' => 'population_family_cards', 'family-search' => $detailResident->family_card_number]) }}" class="inline-flex items-center gap-2 font-bold text-emerald-700 transition hover:text-emerald-900 hover:underline" style="gap: 0.65rem;" title="Buka Kartu Keluarga {{ $detailResident->family_card_number }}"><x-icon name="family" class="h-4 w-4 text-emerald-600" /><span class="tabular-nums">KK {{ $detailResident->family_card_number }}</span></a>
                            <span class="inline-flex items-center gap-2" style="gap: 0.65rem;"><x-icon name="map" class="h-4 w-4 text-emerald-600" />{{ $detailResident->village?->name ?? 'Wilayah belum diisi' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <nav class="shrink-0 overflow-x-auto border-b border-stone-100 bg-white px-3 sm:px-6" style="flex-shrink: 0;" aria-label="Bagian detail penduduk">
                <div class="flex min-w-max gap-1 py-2">
                    @foreach($detailTabs as $tab => $item)
                        <button type="button" wire:click="selectDetailTab('{{ $tab }}')" class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ $detailTab === $tab ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'text-stone-500 hover:bg-emerald-50 hover:text-emerald-700' }}" aria-current="{{ $detailTab === $tab ? 'page' : 'false' }}">
                            <x-icon :name="$item['icon']" class="h-4 w-4" /> {{ $item['label'] }}
                            @if($tab === 'history' && $detailResident->changeRequests->isNotEmpty())<span class="rounded-full px-1.5 py-0.5 text-[0.65rem] {{ $detailTab === $tab ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $detailResident->changeRequests->count() }}</span>@endif
                        </button>
                    @endforeach
                </div>
            </nav>

            <div class="p-5 sm:p-7" style="min-height: 0; flex: 1 1 auto; overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable;">
                @if($detailTab === 'summary')
                    <div class="grid gap-5 xl:grid-cols-[1fr_20rem]">
                        <div class="space-y-5">
                            <div><h3 class="text-lg font-bold text-stone-900">Informasi Utama</h3><p class="mt-1 text-sm text-stone-500">Data yang paling sering dibutuhkan dalam pelayanan desa.</p></div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach([
                                    ['gender','Jenis Kelamin','user'], ['birth_date','Tanggal Lahir','calendar'], ['religion','Agama/Kepercayaan','landmark'],
                                    ['marital_status','Status Perkawinan','family'], ['occupation','Pekerjaan','building'], ['education','Pendidikan','file'],
                                ] as [$field,$label,$icon])
                                    <article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 transition hover:border-emerald-100 hover:bg-emerald-50/40"><span class="grid h-9 w-9 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-stone-100"><x-icon :name="$icon" class="h-4 w-4" /></span><p class="mt-3 text-xs font-bold uppercase tracking-[0.1em] text-stone-400">{{ $label }}</p><p class="mt-1 break-words font-bold text-stone-800">{{ $this->displayValue($field, $detailResident->{$field}) }}</p>@if($field === 'birth_date' && $detailResident->birth_date)<p class="mt-1 text-xs text-stone-400">{{ $detailResident->birth_date->age }} tahun</p>@endif</article>
                                @endforeach
                            </div>
                            <article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4 sm:p-5"><div class="flex gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><x-icon name="map" class="h-5 w-5" /></span><div><p class="text-xs font-bold uppercase tracking-[0.1em] text-stone-400">Alamat Sekarang</p><p class="mt-1 font-bold leading-6 text-stone-800">{{ $detailResident->current_address ?: '-' }}</p><p class="mt-1 text-sm leading-6 text-stone-500">{{ collect([$detailResident->neighborhoodUnit ? 'RT '.$detailResident->neighborhoodUnit->rt.' / RW '.$detailResident->neighborhoodUnit->rw : null, $detailResident->hamlet?->name, $detailResident->village?->name, $detailResident->village?->district?->name, $detailResident->village?->district?->regency?->name])->filter()->implode(' · ') }}</p></div></div></article>
                        </div>
                        <aside class="space-y-4">
                            @php $latestExternalVerification = $detailResident->externalVerifications->first(); @endphp
                            <article class="rounded-2xl border border-stone-100 p-4"><h3 class="font-bold text-stone-900">Status Data</h3><div class="mt-4 space-y-3 text-sm"><div class="flex items-center justify-between gap-3"><span class="text-stone-500">Verifikasi desa</span><span class="font-bold text-stone-800">{{ $detailResident->verification_status === 'VERIFIED' ? 'Terverifikasi Desa' : ($detailResident->verification_status === 'REJECTED' ? 'Ditolak' : 'Menunggu') }}</span></div><div class="flex items-center justify-between gap-3"><span class="text-stone-500">Verifikasi Dukcapil</span><span class="font-bold text-stone-800">{{ $latestExternalVerification ? match($latestExternalVerification->status) {'MATCHED'=>'Sesuai','NOT_MATCHED'=>'Tidak Sesuai',default=>'Menunggu'} : 'Belum diperiksa' }}</span></div><div class="flex items-center justify-between gap-3"><span class="text-stone-500">Sumber</span><span class="font-bold text-stone-800">{{ match($detailResident->source_type) {'DUKCAPIL_DOCUMENT'=>'Dokumen Dukcapil','IMPORT'=>'Impor',default=>'Manual'} }}</span></div><div class="flex items-center justify-between gap-3"><span class="text-stone-500">Status penduduk</span><span class="font-bold text-stone-800">{{ $this->displayValue('resident_status', $detailResident->resident_status) }}</span></div><div class="flex items-center justify-between gap-3"><span class="text-stone-500">Status hidup</span><span class="font-bold text-stone-800">{{ $this->displayValue('life_status', $detailResident->life_status) }}</span></div><div class="border-t border-stone-100 pt-3"><p class="text-stone-500">Terakhir diperbarui</p><p class="mt-1 font-bold text-stone-800">{{ \App\Support\LocalTime::format($detailResident->updated_at) }}</p></div></div></article>
                            @if($canViewHealth)
                            <button type="button" wire:click="selectDetailTab('health')" class="w-full cursor-pointer rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 text-left transition hover:bg-emerald-50"><div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Pengukuran Terakhir</p>@if($latestHealthMeasurement)<p class="mt-2 text-lg font-bold text-stone-900">{{ number_format((float) $latestHealthMeasurement->height_cm, 1, ',', '.') }} cm · {{ number_format((float) $latestHealthMeasurement->weight_kg, 1, ',', '.') }} kg</p><p class="mt-1 text-xs text-stone-500">{{ $latestHealthMeasurement->measured_at->format('d/m/Y') }}</p>@else<p class="mt-2 font-bold text-stone-800">Belum ada pengukuran</p>@endif</div><x-icon name="chevron-right" class="h-5 w-5 text-emerald-600" /></div></button>
                            @endif
                        </aside>
                    </div>
                @elseif($detailTab === 'identity')
                    @php $identityFields = ['nik','family_card_number','full_name','gender','blood_type','birth_place','birth_date','religion','citizenship','marital_status','marriage_registration_status','occupation','education','resident_status','stay_status','residing_since','contact_phone','contact_email','life_status']; @endphp
                    <div><h3 class="text-lg font-bold text-stone-900">Identitas & Biodata</h3><p class="mt-1 text-sm text-stone-500">Identitas resmi dan informasi pribadi penduduk.</p></div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach($identityFields as $field)<article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4"><p class="text-xs font-bold uppercase tracking-[0.1em] text-stone-400">{{ $labels[$field] }}</p><p class="mt-2 break-words font-semibold leading-6 text-stone-800">{{ $this->displayValue($field, $detailResident->{$field}) }}</p>@if($field === 'birth_date' && $detailResident->birth_date)<p class="mt-1 text-xs text-stone-400">Usia saat ini {{ $detailResident->birth_date->age }} tahun</p>@endif</article>@endforeach<article class="rounded-2xl border border-violet-100 bg-violet-50/60 p-4 sm:col-span-2 lg:col-span-3"><p class="text-xs font-bold uppercase tracking-[0.1em] text-violet-500">Data Disabilitas Aktif</p>@forelse($detailResident->specialPopulationRecords as $record)<p class="mt-2 font-semibold text-violet-900">{{ $record->classification }}{{ $record->severity ? ' · '.$record->severity : '' }}{{ $record->assistive_device ? ' · Alat bantu: '.$record->assistive_device : '' }}</p>@empty<p class="mt-2 font-semibold text-stone-600">Tidak ada penetapan disabilitas aktif.</p>@endforelse</article></div>
                @elseif($detailTab === 'family')
                    <div><h3 class="text-lg font-bold text-stone-900">Data Keluarga</h3><p class="mt-1 text-sm text-stone-500">Posisi dalam KK dan identitas orang tua.</p></div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-2"><article class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5"><div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-emerald-700 shadow-sm"><x-icon name="family" /></span><div><p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Kartu Keluarga</p><a href="{{ route('dashboard', ['page' => 'population_family_cards', 'family-search' => $detailResident->family_card_number]) }}" class="mt-0.5 inline-flex items-center font-bold tabular-nums text-stone-900 transition hover:text-emerald-700 hover:underline" title="Buka Kartu Keluarga {{ $detailResident->family_card_number }}">{{ $detailResident->family_card_number }}</a></div></div><div class="mt-5 grid gap-3 sm:grid-cols-2"><div><p class="text-xs font-bold uppercase text-stone-400">Hubungan</p><p class="mt-1 font-semibold text-stone-800">{{ $this->displayValue('family_relationship', $detailResident->family_relationship) }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Status Perkawinan</p><p class="mt-1 font-semibold text-stone-800">{{ $this->displayValue('marital_status', $detailResident->marital_status) }}</p></div></div></article><article class="rounded-2xl border border-stone-100 p-5"><h4 class="font-bold text-stone-900">Orang Tua</h4><div class="mt-4 grid gap-4 sm:grid-cols-2"><div><p class="text-xs font-bold uppercase text-stone-400">Nama Ayah</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->father_name ?: '-' }}</p><p class="mt-1 text-xs tabular-nums text-stone-500">NIK {{ $detailResident->father_nik ?: '-' }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Nama Ibu</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->mother_name ?: '-' }}</p><p class="mt-1 text-xs tabular-nums text-stone-500">NIK {{ $detailResident->mother_nik ?: '-' }}</p></div></div></article></div>
                @elseif($detailTab === 'address')
                    <div><h3 class="text-lg font-bold text-stone-900">Alamat & Wilayah</h3><p class="mt-1 text-sm text-stone-500">Alamat domisili beserta pembagian wilayah administrasi.</p></div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-[1.2fr_1fr]"><article class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Alamat Sekarang</p><p class="mt-2 text-lg font-bold leading-7 text-stone-900">{{ $detailResident->current_address ?: '-' }}</p><div class="mt-5 grid gap-3 sm:grid-cols-2"><div><p class="text-xs font-bold uppercase text-stone-400">Desa/Kelurahan</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->village?->name ?? '-' }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Dusun</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->hamlet?->name ?? '-' }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">RT/RW</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->neighborhoodUnit ? 'RT '.$detailResident->neighborhoodUnit->rt.' / RW '.$detailResident->neighborhoodUnit->rw : '-' }}</p></div><div><p class="text-xs font-bold uppercase text-stone-400">Kecamatan</p><p class="mt-1 font-semibold text-stone-800">{{ $detailResident->village?->district?->name ?? '-' }}</p></div><div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Kabupaten/Kota · Provinsi</p><p class="mt-1 font-semibold text-stone-800">{{ collect([$detailResident->village?->district?->regency?->name, $detailResident->village?->district?->regency?->province?->name])->filter()->implode(' · ') ?: '-' }}</p></div></div></article><article class="rounded-2xl border border-stone-100 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-stone-400">Alamat Sebelumnya</p><p class="mt-2 font-semibold leading-7 text-stone-800">{{ $detailResident->previous_address ?: 'Belum ada alamat sebelumnya' }}</p></article></div>
                @elseif($detailTab === 'health' && $canViewHealth)
                    <div class="flex flex-wrap items-start justify-between gap-4"><div><h3 class="text-lg font-bold text-stone-900">Pengukuran Kesehatan</h3><p class="mt-1 text-sm text-stone-500">Riwayat tinggi dan berat badan penduduk berdasarkan tanggal pengukuran.</p></div>@if($canManageHealth && !$detailResident->trashed() && $detailResident->life_status === 'ALIVE')<x-button variant="primary" size="sm" wire:click="openHealthForm"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Pengukuran</x-button>@endif</div>
                    @if($latestHealthMeasurement)
                        <div class="mt-5 grid gap-4 sm:grid-cols-3"><article class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Tinggi Badan</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->height_cm, 1, ',', '.') }} <span class="text-base font-semibold text-stone-500">cm</span></p></article><article class="rounded-2xl border border-sky-100 bg-sky-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-sky-700">Berat Badan</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->weight_kg, 1, ',', '.') }} <span class="text-base font-semibold text-stone-500">kg</span></p></article><article class="rounded-2xl border border-amber-100 bg-amber-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-amber-700">Indeks Massa Tubuh</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->bmi(), 1, ',', '.') }}</p><p class="mt-1 text-xs font-semibold text-stone-500">Indikator umum</p></article></div>
                        <div class="mt-3 rounded-2xl border border-stone-100 bg-stone-50/60 px-4 py-3 text-xs leading-5 text-stone-500"><span class="font-bold text-stone-700">Catatan:</span> BMI hanya indikator umum berdasarkan tinggi dan berat badan, bukan diagnosis medis.</div>
                        <div class="mt-6"><h4 class="font-bold text-stone-900">Riwayat Pengukuran</h4><div class="mt-3 overflow-x-auto rounded-2xl border border-stone-100"><table class="min-w-full text-sm"><thead><tr class="bg-stone-50 text-left text-xs font-bold uppercase tracking-wide text-stone-400"><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Tinggi</th><th class="px-4 py-3">Berat</th><th class="px-4 py-3">BMI</th><th class="px-4 py-3">Petugas</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody>@foreach($detailResident->healthMeasurements as $measurement)<tr class="border-t border-stone-100 odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40"><td class="whitespace-nowrap px-4 py-3 font-semibold text-stone-800">{{ $measurement->measured_at->format('d/m/Y') }}</td><td class="whitespace-nowrap px-4 py-3 tabular-nums text-stone-600">{{ number_format((float) $measurement->height_cm, 1, ',', '.') }} cm</td><td class="whitespace-nowrap px-4 py-3 tabular-nums text-stone-600">{{ number_format((float) $measurement->weight_kg, 1, ',', '.') }} kg</td><td class="whitespace-nowrap px-4 py-3 text-stone-600">{{ number_format((float) $measurement->bmi(), 1, ',', '.') }}</td><td class="px-4 py-3 text-stone-600">{{ $measurement->creator?->name ?? '-' }}</td><td class="min-w-48 px-4 py-3 text-stone-500">{{ $measurement->notes ?: '-' }}@if($measurement->correction_reason)<p class="mt-1 text-xs">Alasan koreksi: {{ $measurement->correction_reason }}</p>@endif</td><td class="px-4 py-3 text-right">@if($measurement->replacement)<span class="text-xs text-stone-500">Sudah dikoreksi</span>@elseif($canManageHealth && !$detailResident->trashed() && $detailResident->life_status === 'ALIVE')<x-button size="sm" variant="secondary" wire:click="openHealthCorrection('{{ $measurement->uid }}')">Koreksi</x-button>@endif</td></tr>@endforeach</tbody></table></div></div>
                    @else
                        <div class="mt-6 rounded-2xl border border-dashed border-stone-200 py-12 text-center"><span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="chart" class="h-6 w-6" /></span><p class="mt-4 font-bold text-stone-800">Belum ada pengukuran kesehatan</p><p class="mt-1 text-sm text-stone-500">Tambahkan tinggi dan berat badan hasil pengukuran terbaru.</p></div>
                    @endif
                @elseif($detailTab === 'documents')
                    <div><h3 class="text-lg font-bold text-stone-900">Dokumen Penduduk</h3><p class="mt-1 text-sm text-stone-500">Kepemilikan dokumen pencatatan sipil dan dokumen WNA.</p></div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-3">
                        @foreach([['has_birth_certificate','Akta Kelahiran','birth_certificate_number',null],['has_marriage_certificate','Akta Perkawinan','marriage_certificate_number','marriage_date'],['has_divorce_certificate','Akta Perceraian','divorce_certificate_number','divorce_date']] as [$owned,$title,$number,$date])<article class="rounded-2xl border {{ $detailResident->{$owned} ? 'border-emerald-100 bg-emerald-50/50' : 'border-stone-100 bg-stone-50/60' }} p-5"><div class="flex items-center justify-between gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl {{ $detailResident->{$owned} ? 'bg-white text-emerald-700' : 'bg-stone-100 text-stone-400' }}"><x-icon name="file" /></span><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $detailResident->{$owned} ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">{{ $detailResident->{$owned} ? 'Dimiliki' : 'Belum ada' }}</span></div><h4 class="mt-4 font-bold text-stone-900">{{ $title }}</h4><p class="mt-2 break-words text-sm tabular-nums text-stone-600">Nomor: {{ $detailResident->{$number} ?: '-' }}</p>@if($date)<p class="mt-1 text-sm text-stone-600">Tanggal: {{ $this->displayValue($date, $detailResident->{$date}) }}</p>@endif</article>@endforeach
                    </div>
                    @if($detailResident->citizenship === 'FOREIGN_CITIZEN')<article class="mt-5 rounded-2xl border border-sky-100 bg-sky-50/60 p-5"><h4 class="font-bold text-sky-900">Dokumen Warga Negara Asing</h4><div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach(['passport_number','passport_expiry_date','residence_permit_type','residence_permit_number','residence_permit_expiry_date'] as $field)<div><p class="text-xs font-bold uppercase tracking-[0.1em] text-sky-700/60">{{ $labels[$field] }}</p><p class="mt-1 break-words font-semibold text-stone-800">{{ $this->displayValue($field, $detailResident->{$field}) }}</p></div>@endforeach</div></article>@endif
                @else
                    <div><h3 class="text-lg font-bold text-stone-900">Riwayat Perubahan</h3><p class="mt-1 text-sm text-stone-500">Jejak pengajuan, pemeriksaan, dan perubahan data penduduk.</p></div>
                    <div class="mt-5 space-y-3">@forelse($detailResident->changeRequests->sortByDesc('created_at') as $request)<article class="relative rounded-2xl border border-stone-100 p-4 sm:p-5"><div class="flex flex-wrap items-start justify-between gap-4"><div class="flex gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $request->status === 'APPROVED' ? 'bg-emerald-50 text-emerald-700' : ($request->status === 'REJECTED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}"><x-icon :name="$request->type === 'ARCHIVE' ? 'trash' : ($request->type === 'CREATE' ? 'file-plus' : 'pencil')" class="h-4 w-4" /></span><div><p class="font-bold text-stone-900">{{ match($request->type) {'CREATE'=>'Penambahan data penduduk','UPDATE'=>'Perubahan data penduduk',default=>'Pengarsipan data penduduk'} }}</p><p class="mt-1 text-sm text-stone-500">Diajukan oleh {{ $request->submitter?->name ?? '-' }} · {{ \App\Support\LocalTime::format($request->created_at, 'd/m/Y H:i') }}</p>@if($request->reviewer)<p class="mt-1 text-xs text-stone-400">Diperiksa oleh {{ $request->reviewer->name }}</p>@endif</div></div><x-workflow-status :status="$request->status" context="population_change" :label="match($request->status) {'APPROVED'=>'Disetujui','REJECTED'=>'Ditolak',default=>'Menunggu'}" /></div>@if($request->review_note)<p class="mt-4 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-700"><span class="font-bold">Catatan:</span> {{ $request->review_note }}</p>@endif</article>@empty<div class="rounded-2xl border border-dashed border-stone-200 py-12 text-center"><span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-stone-100 text-stone-400"><x-icon name="clock" /></span><p class="mt-3 font-bold text-stone-700">Belum ada riwayat perubahan</p><p class="mt-1 text-sm text-stone-400">Aktivitas perubahan penduduk akan tampil di sini.</p></div>@endforelse</div>
                @endif
            </div>
        </section>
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
                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm font-semibold leading-6 text-rose-700">Persetujuan akan mengarsipkan data penduduk dan menonaktifkan akun warga yang terhubung. Riwayat data tetap disimpan.</div>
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
</div>
