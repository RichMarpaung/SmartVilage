@php
    $genderLabels = ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'];
    $religionLabels = ['ISLAM'=>'Islam','PROTESTANT'=>'Kristen Protestan','CATHOLIC'=>'Katolik','HINDU'=>'Hindu','BUDDHIST'=>'Buddha','CONFUCIAN'=>'Konghucu','BELIEF'=>'Kepercayaan'];
    $maritalLabels = ['SINGLE'=>'Belum Kawin','MARRIED'=>'Kawin','DIVORCED'=>'Cerai Hidup','WIDOWED'=>'Cerai Mati'];
    $marriageRegistrationLabels = ['UNKNOWN'=>'Belum Diketahui','NOT_APPLICABLE'=>'Tidak Berlaku','REGISTERED'=>'Tercatat','UNREGISTERED'=>'Belum Tercatat'];
    $relationshipLabels = ['HEAD'=>'Kepala Keluarga','HUSBAND'=>'Suami','WIFE'=>'Istri','CHILD'=>'Anak','ADOPTED_CHILD'=>'Anak Angkat','DOMESTIC_HELPER'=>'Pembantu','CHILD_IN_LAW'=>'Menantu','GRANDCHILD'=>'Cucu','PARENT'=>'Orang Tua','PARENT_IN_LAW'=>'Mertua','RELATIVE'=>'Famili Lain','OTHER'=>'Lainnya'];
    $educationLabels = ['NONE'=>'Tidak/Belum Sekolah','NO_SCHOOL'=>'Tidak/Belum Sekolah','ELEMENTARY'=>'SD/Sederajat','JUNIOR_HIGH'=>'SMP/Sederajat','SENIOR_HIGH'=>'SMA/Sederajat','DIPLOMA'=>'Diploma','BACHELOR'=>'Sarjana','POSTGRADUATE'=>'Pascasarjana','MASTER'=>'Magister','DOCTORATE'=>'Doktor'];
    $employmentStatusLabels = [
        'EMPLOYED' => 'Bekerja / Berpenghasilan',
        'UNEMPLOYED' => 'Tidak / Belum Bekerja',
        'STUDENT' => 'Pelajar / Mahasiswa',
        'HOMEMAKER' => 'Mengurus Rumah Tangga',
        'RETIRED' => 'Pensiunan',
    ];
    $citizenshipLabels = ['INDONESIAN_CITIZEN'=>'Warga Negara Indonesia','FOREIGN_CITIZEN'=>'Warga Negara Asing'];
    $residentStatusLabels = ['PERMANENT'=>'Penduduk Tetap','TEMPORARY'=>'Penduduk Sementara'];
    $mode = $mode ?? 'citizen';
    $age = $resident?->birth_date?->age;
    $format = fn ($value, $fallback = 'Belum tersedia') => filled($value) ? $value : $fallback;
    $profilePhoto = $resident?->photo_path ? route('residents.photo', $resident->uid) : null;
    $detailTab = $detailTab ?? 'summary';
    $latestExternalVerification = $resident?->externalVerifications?->first();
    $labels = $labels ?? \App\Support\PopulationData::LABELS;
    $familyCardUrl = $resident?->family_card_number ? route('dashboard', ['page' => 'population_family_cards', 'family-search' => $resident->family_card_number]) : null;
    $decileRecords = $resident?->familyCard?->decileRecords ?? collect();
    $verifiedDecile = $decileRecords->firstWhere('status', 'VERIFIED');
    $pendingDecile = ! $verifiedDecile ? $decileRecords->firstWhere('status', 'PENDING') : null;
@endphp

@if($resident)
    <div class="space-y-6">
        @if($mode === 'operator')
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="closeDetail" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-bold text-stone-700 shadow-sm ring-1 ring-stone-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Data Penduduk
                    </button>
                    @if($familyCardUrl)
                        <a href="{{ $familyCardUrl }}" class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm ring-1 ring-emerald-200 transition hover:bg-emerald-50 hover:text-emerald-900 hover:ring-emerald-300">
                            <x-icon name="users" class="h-4 w-4" /> Buka Kartu Keluarga (KK)
                        </a>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset {{ $detailStatusTone ?? 'bg-emerald-50 text-emerald-700 ring-emerald-100' }}">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ $detailStatusLabel ?? 'Terverifikasi Desa' }}
                    </span>
                    @if(($canVerify ?? false) && ! $resident->trashed())
                        <x-button variant="secondary" size="sm" wire:click="openExternalVerification">
                            <x-icon name="shield" class="h-4 w-4" /> Catat Verifikasi Dukcapil
                        </x-button>
                    @endif
                    <x-button variant="secondary" size="sm" :href="route('residents.print-profile', $resident->uid)" target="_blank">
                        <x-icon name="file" class="h-4 w-4" /> Cetak Informasi (PDF)
                    </x-button>
                    @if(($canUpdate ?? false) && ! $resident->trashed())
                        <x-button variant="primary" size="sm" wire:click="openEdit('{{ $resident->uid }}')">
                            <x-icon name="pencil" class="h-4 w-4" /> Edit Data
                        </x-button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Hero Profile Banner --}}
        <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 p-5 text-white shadow-2xl shadow-emerald-950/20 sm:p-7">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full bg-emerald-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center">
                <div class="flex min-w-0 flex-1 items-center gap-4 sm:gap-5">
                    @if($profilePhoto)
                        <img src="{{ $profilePhoto }}" alt="Foto {{ $resident->full_name }}" class="h-24 w-24 shrink-0 rounded-3xl object-cover ring-4 ring-white/20 sm:h-28 sm:w-28">
                    @else
                        <div class="grid h-24 w-24 shrink-0 place-items-center rounded-3xl bg-white/15 text-3xl font-bold ring-4 ring-white/10 backdrop-blur sm:h-28 sm:w-28">
                            {{ str($resident->full_name)->explode(' ')->take(2)->map(fn($word) => str($word)->substr(0, 1))->implode('') }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($isHome ?? false)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-300/20 px-3 py-0.5 text-xs font-bold text-emerald-100 ring-1 ring-emerald-200/30">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                                    Portal Layanan Warga
                                </span>
                            @else
                                <span class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-200">Profil Penduduk</span>
                            @endif
                            <span class="rounded-full bg-emerald-300/15 px-3 py-0.5 text-xs font-bold text-emerald-100 ring-1 ring-emerald-200/20">
                                {{ $resident->verification_status === 'VERIFIED' ? 'Data Terverifikasi' : 'Menunggu Verifikasi' }}
                            </span>
                            @if($resident->family_relationship === 'HEAD')
                                <span class="rounded-full bg-amber-300/15 px-3 py-0.5 text-xs font-bold text-amber-100 ring-1 ring-amber-200/20">
                                    Kepala Keluarga
                                </span>
                            @else
                                <span class="rounded-full bg-teal-300/15 px-3 py-0.5 text-xs font-bold text-teal-100 ring-1 ring-teal-200/20">
                                    {{ $relationshipLabels[$resident->family_relationship] ?? str($resident->family_relationship)->headline() }}
                                </span>
                            @endif
                            <span class="hidden rounded-full bg-white/10 px-3 py-0.5 text-xs font-semibold text-white/80 sm:inline">
                                {{ $residentStatusLabels[$resident->resident_status] ?? 'Penduduk Tetap' }}
                            </span>
                            @if($resident->bpjs_number || ($resident->bpjs_status && $resident->bpjs_status !== 'TIDAK_ADA'))
                                <span class="rounded-full {{ $resident->bpjs_status === 'PBI' ? 'bg-amber-400/25 text-amber-200 ring-1 ring-amber-300/30' : 'bg-emerald-300/25 text-emerald-100 ring-1 ring-emerald-200/30' }} px-3 py-0.5 text-xs font-bold">
                                    BPJS {{ $resident->bpjs_status ?? 'AKTIF' }}
                                </span>
                            @endif
                            @if($resident->chronic_disease)
                                <span class="rounded-full bg-rose-400/25 px-3 py-0.5 text-xs font-bold text-rose-200 ring-1 ring-rose-300/30 inline-flex items-center gap-1">
                                    <x-icon name="heart" class="h-3 w-3" /> {{ $resident->chronic_disease }}
                                </span>
                            @endif
                        </div>
                        <h2 class="mt-2.5 truncate text-2xl font-bold sm:text-3xl">{{ ($isHome ?? false) ? 'Selamat datang, '.$resident->full_name : $resident->full_name }}</h2>
                        <div class="mt-1 flex flex-wrap items-center gap-3">
                            <p class="font-mono text-sm tracking-wide text-emerald-100/90">NIK {{ $resident->nik }}</p>
                            @if($resident->family_card_number)
                                <span class="text-xs text-emerald-200/50">&bull;</span>
                                @if($familyCardUrl)
                                    <a href="{{ $familyCardUrl }}" class="font-mono text-sm text-emerald-100/90 hover:text-white hover:underline" title="Buka Kartu Keluarga {{ $resident->family_card_number }}">
                                        KK {{ $resident->family_card_number }}
                                    </a>
                                @else
                                    <p class="font-mono text-sm text-emerald-100/75">KK {{ $resident->family_card_number }}</p>
                                @endif
                            @endif
                        </div>
                        <p class="mt-1.5 text-sm text-emerald-50/80">
                            {{ $genderLabels[$resident->gender] ?? '—' }}{{ $age !== null ? ' · '.$age.' tahun' : '' }} · {{ $resident->occupation ?: 'Pekerjaan belum diisi' }}
                            @if($verifiedDecile)
                                <span class="font-semibold text-amber-200"> · {{ $verifiedDecile->value_type === 'DECILE' ? 'Desil '.$verifiedDecile->decile : 'Desil: Di Luar Cakupan' }}</span>
                            @elseif($pendingDecile)
                                <span class="font-semibold text-amber-200/90"> · {{ $pendingDecile->value_type === 'DECILE' ? 'Desil '.$pendingDecile->decile : 'Di Luar Cakupan' }} (Menunggu Verifikasi)</span>
                            @else
                                <span class="text-emerald-100/70"> · Desil Belum Tercatat</span>
                            @endif
                        </p>
                        @if($isHome ?? false)
                            <p class="mt-2.5 max-w-2xl text-xs leading-relaxed text-emerald-100/90 sm:text-sm">
                                Selamat datang di Portal Layanan Warga Mata KUAAT. Anda dapat mengajukan permohonan surat layanan mandiri, memeriksa kelengkapan data kependudukan, serta memantau perkembangan status berkas Anda secara daring.
                            </p>
                        @endif
                    </div>
                </div>
                <div class="w-full rounded-3xl border border-white/10 bg-white/10 p-4 backdrop-blur lg:w-72">
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-100/70">Kelengkapan Profil</p>
                            <p class="mt-1 text-3xl font-bold">{{ $profileCompletion }}%</p>
                        </div>
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/10">
                            <x-icon name="chart" />
                        </span>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-emerald-950/40">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300" style="width: {{ $profileCompletion }}%"></div>
                    </div>
                    <p class="mt-2 text-xs leading-5 text-emerald-50/70">
                        {{ $missingProfileFields ? count($missingProfileFields).' data utama masih perlu dilengkapi.' : 'Seluruh data utama kependudukan lengkap.' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Amber Warning Banner if Missing Fields --}}
        @if(!empty($missingProfileFields))
            <section class="rounded-3xl border border-amber-100 bg-amber-50/90 p-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
                        <x-icon name="alert" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="font-bold text-amber-900">Data yang masih perlu dilengkapi</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($missingProfileFields as $field)
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                                    {{ $field }}
                                </span>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-amber-700/80">
                            @if($mode === 'operator')
                                Klik tombol "Edit Data" di atas untuk melengkapi biodata penduduk ini.
                            @else
                                Hubungi operator desa untuk memperbarui atau melengkapi data kependudukan resmi Anda.
                            @endif
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Operator Navigation Tabs --}}
        @if($mode === 'operator')
            @php
                $detailTabs = [
                    'summary' => ['label' => 'Ringkasan', 'icon' => 'user'],
                    'identity' => ['label' => 'Identitas & Biodata', 'icon' => 'file'],
                    'family' => ['label' => 'Keluarga', 'icon' => 'family'],
                    'address' => ['label' => 'Alamat', 'icon' => 'map'],
                    ...($canViewHealth ?? false ? ['health' => ['label' => 'Kesehatan', 'icon' => 'chart']] : []),
                    'documents' => ['label' => 'Dokumen', 'icon' => 'folder'],
                    'history' => ['label' => 'Riwayat', 'icon' => 'clock'],
                ];
            @endphp
            <nav class="shrink-0 overflow-x-auto rounded-2xl border border-stone-200/80 bg-white px-3 sm:px-6 shadow-sm" aria-label="Bagian detail penduduk">
                <div class="flex min-w-max gap-1.5 py-2.5">
                    @foreach($detailTabs as $tab => $item)
                        <button type="button" wire:click="selectDetailTab('{{ $tab }}')" class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-bold transition {{ $detailTab === $tab ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'text-stone-500 hover:bg-emerald-50 hover:text-emerald-700' }}" aria-current="{{ $detailTab === $tab ? 'page' : 'false' }}">
                            <x-icon :name="$item['icon']" class="h-4 w-4" /> {{ $item['label'] }}
                            @if($tab === 'history' && $resident->changeRequests && $resident->changeRequests->isNotEmpty())
                                <span class="rounded-full px-1.5 py-0.5 text-[0.65rem] {{ $detailTab === $tab ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">
                                    {{ $resident->changeRequests->count() }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </nav>
        @endif

        {{-- Mode Operator Specialized Tabs (Non-Summary) --}}
        @if($mode === 'operator' && $detailTab !== 'summary')
            <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-7">
                @if($detailTab === 'identity')
                    @php $identityFields = ['nik','family_card_number','full_name','gender','blood_type','birth_place','birth_date','religion','citizenship','marital_status','marriage_registration_status','occupation','education','resident_status','stay_status','residing_since','contact_phone','contact_email','bpjs_number','bpjs_status','healthcare_facility','chronic_disease','life_status']; @endphp
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Identitas & Biodata</h3>
                        <p class="mt-1 text-sm text-stone-500">Identitas resmi dan informasi pribadi penduduk.</p>
                    </div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($identityFields as $field)
                            <article class="rounded-2xl border border-stone-100 bg-stone-50/60 p-4">
                                <p class="text-xs font-bold uppercase tracking-[0.1em] text-stone-400">{{ $labels[$field] ?? str($field)->headline() }}</p>
                                <p class="mt-2 break-words font-semibold leading-6 text-stone-800">{{ $this->displayValue($field, $resident->{$field}) }}</p>
                                @if($field === 'birth_date' && $resident->birth_date)
                                    <p class="mt-1 text-xs text-stone-400">Usia saat ini {{ $resident->birth_date->age }} tahun</p>
                                @endif
                            </article>
                        @endforeach
                        <article class="rounded-2xl border border-violet-100 bg-violet-50/60 p-4 sm:col-span-2 lg:col-span-3">
                            <p class="text-xs font-bold uppercase tracking-[0.1em] text-violet-500">Data Disabilitas Aktif</p>
                            @forelse($resident->specialPopulationRecords as $record)
                                <p class="mt-2 font-semibold text-violet-900">{{ $record->classification }}{{ $record->severity ? ' · '.$record->severity : '' }}{{ $record->assistive_device ? ' · Alat bantu: '.$record->assistive_device : '' }}</p>
                            @empty
                                <p class="mt-2 font-semibold text-stone-600">Tidak ada penetapan disabilitas aktif.</p>
                            @endforelse
                        </article>
                    </div>
                @elseif($detailTab === 'family')
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Data Keluarga</h3>
                        <p class="mt-1 text-sm text-stone-500">Posisi dalam KK, identitas orang tua, dan seluruh anggota keluarga pada KK yang sama.</p>
                    </div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-2">
                        <article class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-emerald-700 shadow-sm"><x-icon name="family" /></span>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Kartu Keluarga</p>
                                    @if($familyCardUrl)
                                        <a href="{{ $familyCardUrl }}" class="mt-0.5 inline-flex items-center font-bold tabular-nums text-stone-900 transition hover:text-emerald-700 hover:underline" title="Buka Kartu Keluarga {{ $resident->family_card_number }}">{{ $resident->family_card_number }}</a>
                                    @else
                                        <span class="mt-0.5 font-bold tabular-nums text-stone-900">{{ $resident->family_card_number }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div><p class="text-xs font-bold uppercase text-stone-400">Hubungan</p><p class="mt-1 font-semibold text-stone-800">{{ $this->displayValue('family_relationship', $resident->family_relationship) }}</p></div>
                                <div><p class="text-xs font-bold uppercase text-stone-400">Status Perkawinan</p><p class="mt-1 font-semibold text-stone-800">{{ $this->displayValue('marital_status', $resident->marital_status) }}</p></div>
                            </div>
                        </article>
                        <article class="rounded-2xl border border-stone-100 p-5">
                            <h4 class="font-bold text-stone-900">Orang Tua</h4>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div><p class="text-xs font-bold uppercase text-stone-400">Nama Ayah</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->father_name ?: '-' }}</p><p class="mt-1 text-xs tabular-nums text-stone-500">NIK {{ $resident->father_nik ?: '-' }}</p></div>
                                <div><p class="text-xs font-bold uppercase text-stone-400">Nama Ibu</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->mother_name ?: '-' }}</p><p class="mt-1 text-xs tabular-nums text-stone-500">NIK {{ $resident->mother_nik ?: '-' }}</p></div>
                            </div>
                        </article>
                    </div>
                    <section class="mt-6 rounded-2xl border border-stone-100 bg-stone-50/40 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-violet-50 text-violet-600">
                                    <x-icon name="family" />
                                </span>
                                <div>
                                    <h4 class="font-bold text-stone-900">Anggota Keluarga dalam KK</h4>
                                    <p class="text-xs text-stone-500">{{ $familyMembers->count() }} anggota terverifikasi dalam Kartu Keluarga (Kepala Keluarga, Istri, Anak, dan anggota lainnya).</p>
                                </div>
                            </div>
                        </div>
                        @include('livewire.partials.resident-family-members-grid')
                    </section>
                @elseif($detailTab === 'address')
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Alamat & Wilayah</h3>
                        <p class="mt-1 text-sm text-stone-500">Alamat domisili beserta pembagian wilayah administrasi.</p>
                    </div>
                    <div class="mt-5 grid gap-4 lg:grid-cols-[1.2fr_1fr]">
                        <article class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5">
                            <p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Alamat Sekarang</p>
                            <p class="mt-2 text-lg font-bold leading-7 text-stone-900">{{ $resident->current_address ?: '-' }}</p>
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div><p class="text-xs font-bold uppercase text-stone-400">Desa/Kelurahan</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->village?->name ?? '-' }}</p></div>
                                <div><p class="text-xs font-bold uppercase text-stone-400">Dusun</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->hamlet?->name ?? '-' }}</p></div>
                                <div><p class="text-xs font-bold uppercase text-stone-400">RT/RW</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : '-' }}</p></div>
                                <div><p class="text-xs font-bold uppercase text-stone-400">Kecamatan</p><p class="mt-1 font-semibold text-stone-800">{{ $resident->village?->district?->name ?? '-' }}</p></div>
                                <div class="sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">Kabupaten/Kota · Provinsi</p><p class="mt-1 font-semibold text-stone-800">{{ collect([$resident->village?->district?->regency?->name, $resident->village?->district?->regency?->province?->name])->filter()->implode(' · ') ?: '-' }}</p></div>
                            </div>
                        </article>
                        <article class="rounded-2xl border border-stone-100 p-5">
                            <p class="text-xs font-bold uppercase tracking-[0.1em] text-stone-400">Alamat Sebelumnya</p>
                            <p class="mt-2 font-semibold leading-7 text-stone-800">{{ $resident->previous_address ?: 'Belum ada alamat sebelumnya' }}</p>
                        </article>
                    </div>
                @elseif($detailTab === 'health' && ($canViewHealth ?? false))
                    {{-- BPJS & Riwayat Penyakit Overview Card --}}
                    <div class="mb-6 rounded-2xl border border-stone-200/80 bg-stone-50/70 p-5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-rose-100 text-rose-700">
                                <x-icon name="heart" class="h-5 w-5" />
                            </span>
                            <div>
                                <h4 class="font-bold text-stone-900">Jaminan Kesehatan & Riwayat Penyakit</h4>
                                <p class="text-xs text-stone-500">Status jaminan BPJS/JKN dan catatan penyakit kronis/menahun.</p>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-stone-200/60 bg-white p-3.5">
                                <span class="block text-xs font-bold uppercase tracking-wider text-stone-400">Kepesertaan BPJS</span>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if($resident->bpjs_number || ($resident->bpjs_status && $resident->bpjs_status !== 'TIDAK_ADA'))
                                        <span class="inline-flex rounded-lg {{ $resident->bpjs_status === 'PBI' ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' }} px-2 py-0.5 text-xs font-bold">
                                            BPJS {{ $resident->bpjs_status ?? 'AKTIF' }}
                                        </span>
                                        @if($resident->bpjs_number)
                                            <span class="font-mono text-xs font-bold tabular-nums text-stone-800">{{ $resident->bpjs_number }}</span>
                                        @endif
                                    @else
                                        <span class="text-xs font-semibold text-stone-500">Belum Terdaftar BPJS</span>
                                    @endif
                                </div>
                            </div>
                            <div class="rounded-xl border border-stone-200/60 bg-white p-3.5">
                                <span class="block text-xs font-bold uppercase tracking-wider text-stone-400">Fasilitas Kesehatan 1</span>
                                <span class="mt-1.5 block text-sm font-semibold text-stone-800">{{ $resident->healthcare_facility ?: 'Belum dicatat' }}</span>
                            </div>
                            <div class="rounded-xl border {{ $resident->chronic_disease ? 'border-rose-200 bg-rose-50/50' : 'border-stone-200/60 bg-white' }} p-3.5">
                                <span class="block text-xs font-bold uppercase tracking-wider {{ $resident->chronic_disease ? 'text-rose-700' : 'text-stone-400' }}">Riwayat Penyakit Menahun / Kronis</span>
                                <span class="mt-1.5 block text-sm font-bold {{ $resident->chronic_disease ? 'text-rose-900' : 'text-stone-700' }}">
                                    @if($resident->chronic_disease)
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="heart" class="h-3.5 w-3.5 text-rose-600 shrink-0" />
                                            {{ $resident->chronic_disease }}
                                        </span>
                                    @else
                                        Tidak ada / Sehat
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-bold text-stone-900">Pengukuran Kesehatan</h3>
                            <p class="mt-1 text-sm text-stone-500">Riwayat tinggi dan berat badan penduduk berdasarkan tanggal pengukuran.</p>
                        </div>
                        @if(($canManageHealth ?? false) && !$resident->trashed() && $resident->life_status === 'ALIVE')
                            <x-button variant="primary" size="sm" wire:click="openHealthForm">
                                <x-icon name="file-plus" class="h-4 w-4" /> Tambah Pengukuran
                            </x-button>
                        @endif
                    </div>
                    @if($latestHealthMeasurement)
                        <div class="mt-5 grid gap-4 sm:grid-cols-3">
                            <article class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-emerald-700">Tinggi Badan</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->height_cm, 1, ',', '.') }} <span class="text-base font-semibold text-stone-500">cm</span></p></article>
                            <article class="rounded-2xl border border-sky-100 bg-sky-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-sky-700">Berat Badan</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->weight_kg, 1, ',', '.') }} <span class="text-base font-semibold text-stone-500">kg</span></p></article>
                            <article class="rounded-2xl border border-amber-100 bg-amber-50/60 p-5"><p class="text-xs font-bold uppercase tracking-[0.1em] text-amber-700">Indeks Massa Tubuh</p><p class="mt-2 text-3xl font-bold tabular-nums text-stone-900">{{ number_format((float) $latestHealthMeasurement->bmi(), 1, ',', '.') }}</p><p class="mt-1 text-xs font-semibold text-stone-500">Indikator umum</p></article>
                        </div>
                        <div class="mt-3 rounded-2xl border border-stone-100 bg-stone-50/60 px-4 py-3 text-xs leading-5 text-stone-500"><span class="font-bold text-stone-700">Catatan:</span> BMI hanya indikator umum berdasarkan tinggi dan berat badan, bukan diagnosis medis.</div>
                        <div class="mt-6">
                            <h4 class="font-bold text-stone-900">Riwayat Pengukuran</h4>
                            <div class="mt-3 overflow-x-auto rounded-2xl border border-stone-100">
                                <table class="min-w-full text-sm">
                                    <thead><tr class="bg-stone-50 text-left text-xs font-bold uppercase tracking-wide text-stone-400"><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Tinggi</th><th class="px-4 py-3">Berat</th><th class="px-4 py-3">BMI</th><th class="px-4 py-3">Petugas</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                                    <tbody>
                                        @foreach($resident->healthMeasurements as $measurement)
                                            <tr class="border-t border-stone-100 odd:bg-white even:bg-stone-50/40 hover:bg-emerald-50/40">
                                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-stone-800">{{ $measurement->measured_at->format('d/m/Y') }}</td>
                                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-stone-600">{{ number_format((float) $measurement->height_cm, 1, ',', '.') }} cm</td>
                                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-stone-600">{{ number_format((float) $measurement->weight_kg, 1, ',', '.') }} kg</td>
                                                <td class="whitespace-nowrap px-4 py-3 text-stone-600">{{ number_format((float) $measurement->bmi(), 1, ',', '.') }}</td>
                                                <td class="px-4 py-3 text-stone-600">{{ $measurement->creator?->name ?? '-' }}</td>
                                                <td class="min-w-48 px-4 py-3 text-stone-500">{{ $measurement->notes ?: '-' }}@if($measurement->correction_reason)<p class="mt-1 text-xs">Alasan koreksi: {{ $measurement->correction_reason }}</p>@endif</td>
                                                <td class="px-4 py-3 text-right">@if($measurement->replacement)<span class="text-xs text-stone-500">Sudah dikoreksi</span>@elseif(($canManageHealth ?? false) && !$resident->trashed() && $resident->life_status === 'ALIVE')<x-button size="sm" variant="secondary" wire:click="openHealthCorrection('{{ $measurement->uid }}')">Koreksi</x-button>@endif</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="mt-6 rounded-2xl border border-dashed border-stone-200 py-12 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="chart" class="h-6 w-6" /></span>
                            <p class="mt-4 font-bold text-stone-800">Belum ada pengukuran kesehatan</p>
                            <p class="mt-1 text-sm text-stone-500">Tambahkan tinggi dan berat badan hasil pengukuran terbaru.</p>
                        </div>
                    @endif
                @elseif($detailTab === 'documents')
                    @php
                        $docRecords = ($resident->documents ?? collect())->keyBy('type');
                        $canViewDocumentsPage = auth()->user()?->hasPermission('dokumen_penduduk.view') ?? false;
                        $canDownloadDocument = auth()->user()?->hasPermission('dokumen_penduduk.download') ?? false;
                        $documentCards = collect([
                            ['type' => 'BIRTH_CERTIFICATE', 'owned' => $resident->has_birth_certificate, 'title' => 'Akta Kelahiran', 'numberField' => 'birth_certificate_number', 'dateField' => null],
                            ['type' => 'MARRIAGE_CERTIFICATE', 'owned' => $resident->has_marriage_certificate, 'title' => 'Akta Perkawinan', 'numberField' => 'marriage_certificate_number', 'dateField' => 'marriage_date'],
                            ['type' => 'DIVORCE_CERTIFICATE', 'owned' => $resident->has_divorce_certificate, 'title' => 'Akta Perceraian', 'numberField' => 'divorce_certificate_number', 'dateField' => 'divorce_date'],
                        ])->map(function (array $item) use ($resident, $docRecords, $canDownloadDocument) {
                            $record = $docRecords->get($item['type']);
                            $number = $resident->{$item['numberField']} ?: ($record?->document_number ?? '');
                            $dateValue = $item['dateField'] ? $this->displayValue($item['dateField'], $resident->{$item['dateField']}) : ($record?->issued_on ? \App\Support\LocalTime::format($record->issued_on, 'd/m/Y') : '-');
                            $issuedPlace = $record?->issuedRegency?->name ?? $record?->issued_place_manual ?? '-';
                            $version = $record?->currentVersion;

                            return [
                                'type' => $item['type'],
                                'owned' => (bool) ($item['owned'] || $record),
                                'title' => $item['title'],
                                'number' => $number ?: '-',
                                'date' => $dateValue,
                                'issued_place' => $issuedPlace,
                                'status' => $record?->status ?? ($item['owned'] ? 'Dimiliki' : 'Belum ada'),
                                'source' => $record?->source_reference ?: ($record?->source_type ?: '-'),
                                'file_name' => $version?->original_name,
                                'download_url' => ($version && $canDownloadDocument) ? route('resident-document-versions.show', $version->uid) : null,
                            ];
                        })->values();
                        $extraDocumentLabels = [
                            'KTP_EL' => 'KTP Elektronik (KTP-el)',
                            'KIA' => 'Kartu Identitas Anak (KIA)',
                            'DEATH_CERTIFICATE' => 'Akta Kematian',
                            'PASSPORT' => 'Paspor',
                            'RESIDENCE_PERMIT' => 'Izin Tinggal',
                        ];
                        $extraDocuments = ($resident->documents ?? collect())
                            ->reject(fn ($doc) => in_array($doc->type, ['BIRTH_CERTIFICATE', 'MARRIAGE_CERTIFICATE', 'DIVORCE_CERTIFICATE'], true))
                            ->map(function ($doc) use ($extraDocumentLabels, $canDownloadDocument) {
                                $version = $doc->currentVersion;

                                return [
                                    'type' => $doc->type,
                                    'owned' => true,
                                    'title' => $extraDocumentLabels[$doc->type] ?? str($doc->type)->headline(),
                                    'number' => $doc->document_number ?: '-',
                                    'date' => $doc->issued_on ? \App\Support\LocalTime::format($doc->issued_on, 'd/m/Y') : '-',
                                    'issued_place' => $doc->issuedRegency?->name ?? $doc->issued_place_manual ?? '-',
                                    'status' => $doc->status ?: 'Dimiliki',
                                    'source' => $doc->source_reference ?: ($doc->source_type ?: '-'),
                                    'file_name' => $version?->original_name,
                                    'download_url' => ($version && $canDownloadDocument) ? route('resident-document-versions.show', $version->uid) : null,
                                ];
                            })->values();
                    @endphp
                    <div x-data="{ activeDocument: null }" @keydown.escape.window="activeDocument = null">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold text-stone-900">Dokumen Penduduk</h3>
                                <p class="mt-1 text-sm text-stone-500">Kepemilikan dokumen pencatatan sipil dan dokumen WNA.</p>
                            </div>
                            @if($canViewDocumentsPage)
                                <a href="{{ route('dashboard', ['page' => 'population_documents']) }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                    <x-icon name="folder" class="h-4 w-4" /> Buka Dokumen Penduduk
                                </a>
                            @endif
                        </div>
                        <div class="mt-5 grid gap-4 lg:grid-cols-3">
                            @foreach($documentCards as $docItem)
                                <article class="flex flex-col justify-between rounded-2xl border {{ $docItem['owned'] ? 'border-emerald-100 bg-emerald-50/50' : 'border-stone-100 bg-stone-50/60' }} p-5">
                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="grid h-10 w-10 place-items-center rounded-xl {{ $docItem['owned'] ? 'bg-white text-emerald-700' : 'bg-stone-100 text-stone-400' }}"><x-icon name="file" /></span>
                                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $docItem['owned'] ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">{{ $docItem['owned'] ? 'Dimiliki' : 'Belum ada' }}</span>
                                        </div>
                                        <h4 class="mt-4 font-bold text-stone-900">{{ $docItem['title'] }}</h4>
                                        <p class="mt-2 break-words text-sm tabular-nums text-stone-600">Nomor: {{ $docItem['number'] }}</p>
                                        @if($docItem['date'] !== '-' || $docItem['type'] !== 'BIRTH_CERTIFICATE')
                                            <p class="mt-1 text-sm text-stone-600">Tanggal: {{ $docItem['date'] }}</p>
                                        @endif
                                    </div>
                                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-200/60 pt-3">
                                        <button type="button" @click="activeDocument = {{ \Illuminate\Support\Js::from($docItem) }}" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-stone-700 ring-1 ring-stone-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">
                                            <x-icon name="eye" class="h-3.5 w-3.5" /> Lihat Detail
                                        </button>
                                        @if($docItem['download_url'])
                                            <a href="{{ $docItem['download_url'] }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                Unduh Berkas
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        @if($extraDocuments->isNotEmpty())
                            <div class="mt-5">
                                <h4 class="text-sm font-bold uppercase tracking-[0.08em] text-stone-500">Dokumen Terunggah Lainnya</h4>
                                <div class="mt-3 grid gap-4 lg:grid-cols-3">
                                    @foreach($extraDocuments as $docItem)
                                        <article class="flex flex-col justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-5">
                                            <div>
                                                <div class="flex items-center justify-between gap-3">
                                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-emerald-700"><x-icon name="file" /></span>
                                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">{{ $docItem['status'] }}</span>
                                                </div>
                                                <h4 class="mt-4 font-bold text-stone-900">{{ $docItem['title'] }}</h4>
                                                <p class="mt-2 break-words text-sm tabular-nums text-stone-600">Nomor: {{ $docItem['number'] }}</p>
                                            </div>
                                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-200/60 pt-3">
                                                <button type="button" @click="activeDocument = {{ \Illuminate\Support\Js::from($docItem) }}" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-stone-700 ring-1 ring-stone-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">
                                                    <x-icon name="eye" class="h-3.5 w-3.5" /> Lihat Detail
                                                </button>
                                                @if($docItem['download_url'])
                                                    <a href="{{ $docItem['download_url'] }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                        Unduh Berkas
                                                    </a>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if($resident->citizenship === 'FOREIGN_CITIZEN')
                            <article class="mt-5 rounded-2xl border border-sky-100 bg-sky-50/60 p-5">
                                <h4 class="font-bold text-sky-900">Dokumen Warga Negara Asing</h4>
                                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach(['passport_number','passport_expiry_date','residence_permit_type','residence_permit_number','residence_permit_expiry_date'] as $field)
                                        <div><p class="text-xs font-bold uppercase tracking-[0.1em] text-sky-700/60">{{ $labels[$field] ?? str($field)->headline() }}</p><p class="mt-1 break-words font-semibold text-stone-800">{{ $this->displayValue($field, $resident->{$field}) }}</p></div>
                                    @endforeach
                                </div>
                            </article>
                        @endif

                        {{-- Modal Detail Dokumen Penduduk --}}
                        <div x-cloak x-show="activeDocument !== null" class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm" role="presentation" @click.self="activeDocument = null">
                            <div role="dialog" aria-modal="true" class="w-full max-w-lg overflow-hidden rounded-[1.6rem] bg-white shadow-2xl shadow-emerald-950/20">
                                <header class="flex items-start justify-between gap-4 border-b border-stone-100 px-6 py-5">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-700">Detail Dokumen Penduduk</p>
                                        <h4 class="mt-1 text-xl font-bold text-stone-900" x-text="activeDocument?.title"></h4>
                                        <p class="mt-0.5 text-sm text-stone-500">{{ $resident->full_name }} · NIK {{ $resident->nik }}</p>
                                    </div>
                                    <button type="button" @click="activeDocument = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl bg-stone-100 text-stone-500 transition hover:bg-stone-200 hover:text-stone-700" aria-label="Tutup">
                                        <x-icon name="close" class="h-4 w-4" />
                                    </button>
                                </header>
                                <div class="space-y-4 px-6 py-5">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                            <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Status Kepemilikan</p>
                                            <p class="mt-1 font-bold text-stone-900" x-text="activeDocument?.owned ? 'Dimiliki' : 'Belum ada'"></p>
                                        </div>
                                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                            <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Nomor Dokumen</p>
                                            <p class="mt-1 break-words font-mono text-sm font-semibold text-stone-900" x-text="activeDocument?.number || '-'"></p>
                                        </div>
                                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                            <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Tanggal Terbit / Peristiwa</p>
                                            <p class="mt-1 font-semibold text-stone-800" x-text="activeDocument?.date || '-'"></p>
                                        </div>
                                        <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                            <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Tempat Terbit</p>
                                            <p class="mt-1 font-semibold text-stone-800" x-text="activeDocument?.issued_place || '-'"></p>
                                        </div>
                                    </div>
                                    <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                        <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Sumber / Referensi Pencatatan</p>
                                        <p class="mt-1 font-semibold text-stone-800" x-text="activeDocument?.source || '-'"></p>
                                    </div>
                                    <template x-if="activeDocument?.file_name">
                                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Berkas Terunggah</p>
                                                <p class="mt-0.5 truncate text-sm font-semibold text-stone-800" x-text="activeDocument.file_name"></p>
                                            </div>
                                            <template x-if="activeDocument?.download_url">
                                                <a :href="activeDocument.download_url" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                    Unduh Berkas
                                                </a>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                                    @if($canViewDocumentsPage)
                                        <a href="{{ route('dashboard', ['page' => 'population_documents']) }}" class="text-xs font-bold text-emerald-700 hover:underline">
                                            Kelola di Dokumen Penduduk
                                        </a>
                                    @else
                                        <span></span>
                                    @endif
                                    <button type="button" @click="activeDocument = null" class="cursor-pointer rounded-xl bg-stone-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-stone-800">
                                        Tutup
                                    </button>
                                </footer>
                            </div>
                        </div>
                    </div>
                @elseif($detailTab === 'history')
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Riwayat Perubahan</h3>
                        <p class="mt-1 text-sm text-stone-500">Jejak pengajuan, pemeriksaan, dan perubahan data penduduk.</p>
                    </div>
                    <div class="mt-5 space-y-3">
                        @forelse($resident->changeRequests->sortByDesc('created_at') as $request)
                            <article class="relative rounded-2xl border border-stone-100 p-4 sm:p-5">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div class="flex gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $request->status === 'APPROVED' ? 'bg-emerald-50 text-emerald-700' : ($request->status === 'REJECTED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}"><x-icon :name="$request->type === 'ARCHIVE' ? 'trash' : ($request->type === 'CREATE' ? 'file-plus' : 'pencil')" class="h-4 w-4" /></span>
                                        <div>
                                            <p class="font-bold text-stone-900">{{ match($request->type) {'CREATE'=>'Penambahan data penduduk','UPDATE'=>'Perubahan data penduduk',default=>'Pengarsipan data penduduk'} }}</p>
                                            <p class="mt-1 text-sm text-stone-500">Diajukan oleh {{ $request->submitter?->name ?? '-' }} · {{ \App\Support\LocalTime::format($request->created_at, 'd/m/Y H:i') }}</p>
                                            @if($request->reviewer)<p class="mt-1 text-xs text-stone-400">Diperiksa oleh {{ $request->reviewer->name }}</p>@endif
                                        </div>
                                    </div>
                                    <x-workflow-status :status="$request->status" context="population_change" :label="match($request->status) {'APPROVED'=>'Disetujui','REJECTED'=>'Ditolak',default=>'Menunggu'}" />
                                </div>
                                @if($request->review_note)<p class="mt-4 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-700"><span class="font-bold">Catatan:</span> {{ $request->review_note }}</p>@endif
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-stone-200 py-12 text-center">
                                <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-stone-100 text-stone-400"><x-icon name="clock" /></span>
                                <p class="mt-3 font-bold text-stone-700">Belum ada riwayat perubahan</p>
                                <p class="mt-1 text-sm text-stone-400">Aktivitas perubahan penduduk akan tampil di sini.</p>
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>
        @else
            {{-- Main Uniform Content Grid (Summary or Citizen Mode) --}}
            <div class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
                <div class="space-y-6">
                    {{-- Card 1: Identitas Pribadi / Identitas & Biodata --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                <x-icon name="user" />
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-stone-900">{{ $mode === 'operator' ? 'Identitas & Biodata' : 'Identitas Pribadi' }}</h3>
                                <p class="text-xs text-stone-400">Informasi dasar sesuai administrasi kependudukan.</p>
                            </div>
                        </div>
                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach([
                                ['Nama Lengkap', $resident->full_name],
                                ['NIK', $resident->nik],
                                ['Nomor Kartu Keluarga', $resident->family_card_number],
                                ['Jenis Kelamin', $genderLabels[$resident->gender] ?? '—'],
                                ['Golongan Darah', $format($resident->blood_type)],
                                ['Tempat Lahir', $format($resident->birth_place)],
                                ['Tanggal Lahir', $resident->birth_date ? $resident->birth_date->format('d/m/Y').' ('.$resident->birth_date->translatedFormat('d F Y').')' : 'Belum tersedia'],
                                ['Usia', $age !== null ? $age.' tahun' : 'Belum tersedia'],
                                ['Agama/Kepercayaan', $religionLabels[$resident->religion] ?? $format($resident->religion)],
                                ['Kewarganegaraan', $citizenshipLabels[$resident->citizenship] ?? $format($resident->citizenship)],
                                ['Status Penduduk', $residentStatusLabels[$resident->resident_status] ?? $format($resident->resident_status)],
                                ['Status Kehidupan', $resident->life_status === 'ALIVE' ? 'Hidup' : 'Meninggal'],
                            ] as [$label, $value])
                                <div>
                                    <dt class="text-[0.65rem] font-bold uppercase tracking-[0.12em] text-stone-400">{{ $label }}</dt>
                                    <dd class="mt-1 break-words text-sm font-semibold text-stone-800 {{ in_array($label, ['NIK', 'Nomor Kartu Keluarga']) ? 'font-mono tabular-nums' : '' }}">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    {{-- Card 2: Pendidikan, Pekerjaan & Pendapatan Individu --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-amber-50 text-amber-600">
                                <x-icon name="chart" />
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-stone-900">Pendidikan, Pekerjaan & Pendapatan</h3>
                                <p class="text-xs text-stone-400">Data mata pencaharian dan pendapatan individu penduduk.</p>
                            </div>
                        </div>

                        {{-- Highlighted Pendapatan Individu Card --}}
                        <div class="mt-5 rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/60 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Pendapatan Individu / Bulan</p>
                                    <p class="mt-1.5 text-2xl font-bold text-stone-900">
                                        {{ $resident->monthly_income !== null && $resident->monthly_income > 0 ? 'Rp '.number_format($resident->monthly_income, 0, ',', '.') : 'Belum dicatat / Tidak berpenghasilan' }}
                                    </p>
                                </div>
                                <span class="rounded-2xl bg-emerald-600/10 px-3.5 py-1.5 text-xs font-bold text-emerald-800">
                                    {{ $employmentStatusLabels[$resident->employment_status] ?? ($resident->employment_status ?: ($resident->monthly_income ? 'Bekerja' : 'Tidak Bekerja')) }}
                                </span>
                            </div>
                            <p class="mt-2 text-xs text-stone-500">
                                Data pendapatan dikelola pada data penduduk individu (bukan di kartu keluarga). Total pendapatan keluarga dihitung dari agregasi penghasilan anggota dalam KK.
                            </p>
                        </div>

                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <dt class="text-[0.65rem] font-bold uppercase tracking-wider text-stone-400">Pendidikan Terakhir</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $educationLabels[$resident->education] ?? $format($resident->education) }}</dd>
                            </div>
                            <div>
                                <dt class="text-[0.65rem] font-bold uppercase tracking-wider text-stone-400">Pekerjaan</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->occupation) }}</dd>
                            </div>
                            <div>
                                <dt class="text-[0.65rem] font-bold uppercase tracking-wider text-stone-400">Status Pekerjaan</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $employmentStatusLabels[$resident->employment_status] ?? $format($resident->employment_status) }}</dd>
                            </div>
                        </dl>
                    </section>

                    {{-- Card 3: Alamat & Wilayah --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-sky-50 text-sky-600">
                                <x-icon name="map" />
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-stone-900">Alamat & Wilayah</h3>
                                <p class="text-xs text-stone-400">Domisili aktif dan struktur wilayah lengkap.</p>
                            </div>
                        </div>
                        <div class="mt-5 rounded-3xl bg-gradient-to-br from-sky-50 to-emerald-50 p-5">
                            <p class="text-xs font-bold uppercase tracking-wide text-sky-700">Alamat Sekarang</p>
                            <p class="mt-2 text-base font-bold leading-7 text-stone-800">{{ $format($resident->current_address) }}</p>
                            <p class="mt-1 text-sm leading-6 text-stone-500">
                                {{ collect([
                                    $resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : null,
                                    $resident->hamlet?->name,
                                    $resident->village?->name,
                                    $resident->village?->district?->name,
                                    $resident->village?->district?->regency?->name,
                                    $resident->village?->district?->regency?->province?->name
                                ])->filter()->implode(', ') }}
                            </p>
                        </div>
                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach([
                                ['Provinsi', $resident->village?->district?->regency?->province?->name],
                                ['Kabupaten/Kota', $resident->village?->district?->regency?->name],
                                ['Kecamatan', $resident->village?->district?->name],
                                ['Desa/Kelurahan', $resident->village?->name],
                                ['Dusun', $resident->hamlet?->name],
                                ['RT/RW', $resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : null]
                            ] as [$label, $value])
                                <div>
                                    <dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</dt>
                                    <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($value) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if($resident->previous_address)
                            <div class="mt-5 border-t border-stone-100 pt-5">
                                <p class="text-xs font-bold uppercase tracking-wide text-stone-400">Alamat Sebelumnya</p>
                                <p class="mt-1 text-sm leading-6 text-stone-600">{{ $resident->previous_address }}</p>
                            </div>
                        @endif
                    </section>

                    {{-- Card: Kesehatan & Jaminan Sosial (BPJS) --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-rose-50 text-rose-600">
                                <x-icon name="heart" />
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-stone-900">Kesehatan & Jaminan Sosial (BPJS)</h3>
                                <p class="text-xs text-stone-400">Status jaminan kesehatan nasional, fasilitas rujukan, dan riwayat penyakit kronis/menahun.</p>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Jaminan Kesehatan (BPJS/JKN)</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    @if ($resident->bpjs_number || ($resident->bpjs_status && $resident->bpjs_status !== 'TIDAK_ADA'))
                                        <span class="inline-flex rounded-xl {{ $resident->bpjs_status === 'PBI' ? 'bg-amber-100 text-amber-800 ring-1 ring-amber-200' : 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200' }} px-3 py-1 text-xs font-bold">
                                            BPJS {{ $resident->bpjs_status ?? 'AKTIF' }}
                                        </span>
                                        @if ($resident->bpjs_number)
                                            <span class="font-mono text-sm font-bold tracking-wider text-stone-800">{{ $resident->bpjs_number }}</span>
                                        @endif
                                    @else
                                        <span class="rounded-xl bg-stone-200/70 px-3 py-1 text-xs font-semibold text-stone-600">Belum Terdaftar BPJS</span>
                                    @endif
                                </div>
                            </div>

                            <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Fasilitas Kesehatan Tingkat 1</p>
                                <p class="mt-2 text-sm font-semibold text-stone-800">{{ $resident->healthcare_facility ?: 'Belum dicatat' }}</p>
                            </div>

                            <div class="sm:col-span-2 rounded-2xl border {{ $resident->chronic_disease ? 'border-rose-200 bg-rose-50/60' : 'border-stone-100 bg-stone-50/70' }} p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold uppercase tracking-wider {{ $resident->chronic_disease ? 'text-rose-700' : 'text-stone-400' }}">Riwayat Penyakit Menahun / Kronis</p>
                                    @if($resident->chronic_disease)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800">
                                            Perlu Perhatian
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm font-bold {{ $resident->chronic_disease ? 'text-rose-950' : 'text-stone-700' }}">
                                    @if($resident->chronic_disease)
                                        <span class="inline-flex items-center gap-2">
                                            <x-icon name="heart" class="h-4 w-4 text-rose-600 shrink-0" />
                                            {{ $resident->chronic_disease }}
                                        </span>
                                    @else
                                        <span class="font-normal text-stone-500">Tidak ada riwayat penyakit menahun atau kronis yang dilaporkan.</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- Card 4: Keluarga dalam Kartu Keluarga --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                                    <x-icon name="family" />
                                </span>
                                <div>
                                    <h3 class="text-lg font-bold text-stone-900">Anggota Keluarga dalam KK</h3>
                                    <p class="text-xs text-stone-400">{{ $familyMembers->count() }} anggota terverifikasi dalam Kartu Keluarga.</p>
                                </div>
                            </div>
                            @if($familyCardUrl)
                                <a href="{{ $familyCardUrl }}" class="rounded-full bg-stone-100 px-3 py-1 font-mono text-xs font-bold text-stone-700 hover:bg-emerald-50 hover:text-emerald-800 hover:underline">
                                    KK {{ $resident->family_card_number }}
                                </a>
                            @else
                                <span class="rounded-full bg-stone-100 px-3 py-1 font-mono text-xs font-bold text-stone-600">
                                    KK {{ $resident->family_card_number }}
                                </span>
                            @endif
                        </div>
                        @include('livewire.partials.resident-family-members-grid')
                    </section>
                </div>

                {{-- Aside Column --}}
                <aside class="space-y-6">
                    {{-- Status Keluarga --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600">
                                <x-icon name="family" class="h-5 w-5" />
                            </span>
                            <h3 class="font-bold text-stone-900">Status Keluarga</h3>
                        </div>
                        <dl class="mt-5 space-y-4">
                            @foreach([
                                ['Hubungan dalam KK', $relationshipLabels[$resident->family_relationship] ?? $format($resident->family_relationship)],
                                ['Status Perkawinan', $maritalLabels[$resident->marital_status] ?? $format($resident->marital_status)],
                                ['Pencatatan Perkawinan', $marriageRegistrationLabels[$resident->marriage_registration_status] ?? $format($resident->marriage_registration_status)],
                                ['Kepala Keluarga', $resident->familyCard?->head?->full_name ?? 'Belum ditentukan']
                            ] as [$label, $value])
                                <div>
                                    <dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</dt>
                                    <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    {{-- Data Orang Tua --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600">
                                <x-icon name="users" class="h-5 w-5" />
                            </span>
                            <h3 class="font-bold text-stone-900">Data Orang Tua</h3>
                        </div>
                        <dl class="mt-5 space-y-4">
                            <div>
                                <dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Ayah</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->father_name) }}</dd>
                                @if($resident->father_nik)
                                    <dd class="mt-0.5 font-mono text-xs text-stone-400">NIK {{ $resident->father_nik }}</dd>
                                @endif
                            </div>
                            <div>
                                <dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Ibu</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->mother_name) }}</dd>
                                @if($resident->mother_nik)
                                    <dd class="mt-0.5 font-mono text-xs text-stone-400">NIK {{ $resident->mother_nik }}</dd>
                                @endif
                            </div>
                        </dl>
                    </section>

                    {{-- Dokumen Sipil & Dokumen Penduduk --}}
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600">
                                <x-icon name="file" class="h-5 w-5" />
                            </span>
                            <h3 class="font-bold text-stone-900">Dokumen Sipil</h3>
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach([
                                ['Akta Kelahiran', $resident->has_birth_certificate, $resident->birth_certificate_number],
                                ['Akta Perkawinan', $resident->has_marriage_certificate, $resident->marriage_certificate_number],
                                ['Akta Perceraian', $resident->has_divorce_certificate, $resident->divorce_certificate_number]
                            ] as [$label, $owned, $number])
                                <div class="flex items-start gap-3 rounded-2xl {{ $owned ? 'bg-emerald-50' : 'bg-stone-50' }} p-3">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full {{ $owned ? 'bg-emerald-600 text-white' : 'bg-stone-200 text-stone-400' }}">
                                        <x-icon :name="$owned ? 'check' : 'close'" class="h-3.5 w-3.5" />
                                    </span>
                                    <div>
                                        <p class="text-sm font-bold {{ $owned ? 'text-emerald-800' : 'text-stone-500' }}">{{ $label }}</p>
                                        <p class="mt-0.5 break-all font-mono text-[0.68rem] text-stone-400">{{ $owned ? ($number ?: 'Nomor belum dicatat') : 'Belum memiliki' }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if($resident->passport_number || $resident->residence_permit_number)
                            <div class="mt-4 border-t border-stone-100 pt-4 text-sm">
                                <p><span class="font-bold text-stone-700">Paspor:</span> {{ $resident->passport_number ?: '—' }}</p>
                                <p class="mt-2"><span class="font-bold text-stone-700">Izin Tinggal:</span> {{ $resident->residence_permit_number ?: '—' }}</p>
                            </div>
                        @endif
                    </section>

                    {{-- Kebutuhan Khusus / Disabilitas --}}
                    @if($resident->specialPopulationRecords && $resident->specialPopulationRecords->isNotEmpty())
                        <section class="rounded-[1.7rem] border border-violet-200 bg-violet-50/80 p-5 shadow-lg shadow-emerald-950/5">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-violet-600 text-white">
                                    <x-icon name="shield" class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="font-bold text-stone-900">Kebutuhan Khusus</h3>
                                    <p class="text-xs text-stone-500">Tercatat memiliki penetapan disabilitas aktif</p>
                                </div>
                            </div>
                            @foreach($resident->specialPopulationRecords as $record)
                                <p class="mt-3 rounded-2xl bg-white/80 p-3 text-sm leading-6 text-violet-800">
                                    {{ $record->classification }}{{ $record->severity ? ' · '.$record->severity : '' }}{{ $record->assistive_device ? ' · Alat bantu: '.$record->assistive_device : '' }}
                                </p>
                            @endforeach
                        </section>
                    @endif

                    {{-- For Operator: Status Data & Verifikasi --}}
                    @if($mode === 'operator')
                        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <x-icon name="shield" class="h-5 w-5" />
                                </span>
                                <h3 class="font-bold text-stone-900">Status Data</h3>
                            </div>
                            <div class="mt-4 space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-stone-500">Verifikasi desa</span>
                                    <span class="font-bold text-stone-800">{{ $resident->verification_status === 'VERIFIED' ? 'Terverifikasi Desa' : ($resident->verification_status === 'REJECTED' ? 'Ditolak' : 'Menunggu') }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-stone-500">Verifikasi Dukcapil</span>
                                    <span class="font-bold text-stone-800">{{ $latestExternalVerification ? match($latestExternalVerification->status) {'MATCHED'=>'Sesuai','NOT_MATCHED'=>'Tidak Sesuai',default=>'Menunggu'} : 'Belum diperiksa' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-stone-500">Sumber</span>
                                    <span class="font-bold text-stone-800">{{ match($resident->source_type) {'DUKCAPIL_DOCUMENT'=>'Dokumen Dukcapil','IMPORT'=>'Impor',default=>'Manual'} }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-stone-500">Status penduduk</span>
                                    <span class="font-bold text-stone-800">{{ $residentStatusLabels[$resident->resident_status] ?? $resident->resident_status }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-stone-500">Status hidup</span>
                                    <span class="font-bold text-stone-800">{{ $resident->life_status === 'ALIVE' ? 'Hidup' : 'Meninggal' }}</span>
                                </div>
                                <div class="border-t border-stone-100 pt-3">
                                    <p class="text-stone-500 text-xs">Terakhir diperbarui</p>
                                    <p class="mt-1 font-bold text-stone-800">{{ \App\Support\LocalTime::format($resident->updated_at) }}</p>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- For Operator: Kesehatan Penduduk --}}
                    @if($mode === 'operator' && ($canViewHealth ?? false))
                        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                        <x-icon name="chart" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-stone-900">Kesehatan Penduduk</h3>
                                        <p class="text-xs text-stone-400">Pengukuran fisik terkini</p>
                                    </div>
                                </div>
                                @if(($canManageHealth ?? false) && ! $resident->trashed() && $resident->life_status === 'ALIVE')
                                    <x-button variant="soft" size="xs" wire:click="openHealthForm">
                                        + Rekam
                                    </x-button>
                                @endif
                            </div>
                            @if($latestHealthMeasurement)
                                <div class="mt-4 rounded-2xl bg-emerald-50/60 p-3 text-sm">
                                    <p class="font-bold text-emerald-900">Pengukuran {{ $latestHealthMeasurement->measured_at->format('d/m/Y') }}</p>
                                    <p class="mt-1 text-stone-700">Tinggi: <strong>{{ number_format((float) $latestHealthMeasurement->height_cm, 1, ',', '.') }} cm</strong> · Berat: <strong>{{ number_format((float) $latestHealthMeasurement->weight_kg, 1, ',', '.') }} kg</strong></p>
                                </div>
                            @else
                                <p class="mt-3 text-xs text-stone-400">Belum ada data pengukuran fisik yang tercatat.</p>
                            @endif
                        </section>
                    @endif

                    {{-- Akun Portal & Pengaturan Keamanan (Citizen Mode) --}}
                    @if($mode === 'citizen')
                        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                        <x-icon name="lock" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-stone-900">Akun Portal & Keamanan</h3>
                                        <p class="text-xs text-stone-400">Pengaturan akun portal, username, dan password Anda</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Alert Notifications --}}
                            @if($accountNotice)
                                <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-semibold text-emerald-800">
                                    {{ $accountNotice }}
                                </div>
                            @endif
                            @if($accountError)
                                <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-semibold text-rose-800">
                                    {{ $accountError }}
                                </div>
                            @endif

                            <form wire:submit="saveAccountSettings" class="mt-5 space-y-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">Username</label>
                                    <x-input type="text" wire:model="accountUsername" class="mt-1.5 w-full text-sm font-semibold" placeholder="Username Anda" />
                                    @error('accountUsername')
                                        <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="border-t border-stone-100 pt-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Ubah Password</span>
                                        <button type="button" wire:click="togglePasswordForm" class="text-xs font-bold text-emerald-700 hover:underline">
                                            {{ $showPasswordForm ? 'Batal Ubah Password' : 'Ganti Password' }}
                                        </button>
                                    </div>

                                    @if($showPasswordForm)
                                        <div class="mt-3 space-y-3 rounded-2xl bg-stone-50/80 p-3.5">
                                            <div>
                                                <label class="block text-xs font-bold text-stone-600">Password Saat Ini</label>
                                                <x-input type="password" wire:model="currentPassword" class="mt-1 w-full text-sm" placeholder="Masukkan password saat ini" />
                                                @error('currentPassword')
                                                    <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-stone-600">Password Baru</label>
                                                <x-input type="password" wire:model="newPassword" class="mt-1 w-full text-sm" placeholder="Minimal 8 karakter" />
                                                @error('newPassword')
                                                    <span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-stone-600">Konfirmasi Password Baru</label>
                                                <x-input type="password" wire:model="newPasswordConfirmation" class="mt-1 w-full text-sm" placeholder="Ulangi password baru" />
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-2">
                                    <x-button type="submit" variant="primary" class="w-full justify-center">
                                        <x-icon name="check" class="h-4 w-4" /> Simpan Pengaturan Akun
                                    </x-button>
                                </div>
                            </form>

                            <dl class="mt-5 space-y-2.5 border-t border-stone-100 pt-4 text-xs">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-stone-400">Email Akun</dt>
                                    <dd class="font-semibold text-stone-700">{{ $format($account?->email ?? auth()->user()?->email) }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-stone-400">Nomor Telepon</dt>
                                    <dd class="font-semibold text-stone-700">{{ $format($account?->phone ?? auth()->user()?->phone) }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-stone-400">Login Terakhir</dt>
                                    <dd class="font-semibold text-stone-700">
                                        {{ (auth()->user()?->last_login_at) ? \App\Support\LocalTime::format(auth()->user()->last_login_at, 'd/m/Y H:i') : 'Belum tercatat' }}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    @else
                        {{-- For Operator: Akun Pengguna Terhubung --}}
                        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-stone-100 text-stone-600">
                                    <x-icon name="lock" class="h-5 w-5" />
                                </span>
                                <h3 class="font-bold text-stone-900">Akun Pengguna Terhubung</h3>
                            </div>
                            <dl class="mt-4 space-y-2.5 text-xs">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-stone-400">Status Akun</dt>
                                    <dd class="font-bold {{ $resident->user ? 'text-emerald-700' : 'text-stone-500' }}">
                                        {{ $resident->user ? 'Terhubung ('.$resident->user->username.')' : 'Belum Terhubung' }}
                                    </dd>
                                </div>
                                @if($resident->user)
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-stone-400">Email</dt>
                                        <dd class="font-semibold text-stone-700">{{ $format($resident->user->email) }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-stone-400">No. Telepon</dt>
                                        <dd class="font-semibold text-stone-700">{{ $format($resident->user->phone) }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </section>
                    @endif
                </aside>
            </div>
        @endif
    </div>
@else
    <section class="rounded-[1.7rem] border border-rose-100 bg-rose-50 p-6 text-rose-700 shadow-lg shadow-rose-950/5">
        <div class="flex items-start gap-4">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-rose-100">
                <x-icon name="alert" />
            </span>
            <div>
                <h2 class="text-xl font-bold">Profil belum tersedia</h2>
                <p class="mt-1 text-sm leading-6">
                    Akun belum terhubung dengan Data Penduduk. Hubungi operator desa untuk menghubungkan akun dengan data NIK Anda.
                </p>
            </div>
        </div>
    </section>
@endif
