<div class="space-y-6">
    @if($section === 'apply')
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Layanan Warga</span>
            <h2 class="mt-2.5 text-2xl font-bold text-stone-900">Pelayanan Publik</h2>
            <p class="mt-1.5 text-sm text-stone-500">Pilih layanan yang dibutuhkan. Data keluarga dibatasi otomatis berdasarkan KK yang terhubung dengan akun Anda.</p>
            @if(!$resident)
                <div class="mt-5 rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700"><p class="font-bold">Akun belum terhubung dengan Data Penduduk</p><p class="mt-1">Hubungi operator desa sebelum membuat pengajuan.</p></div>
            @else
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach([
                        ['page'=>'citizen_births','title'=>'Surat Kelahiran','description'=>'Laporkan kelahiran anak dalam keluarga.','icon'=>'spark','tone'=>'bg-emerald-50 text-emerald-600'],
                        ['page'=>'citizen_deaths','title'=>'Surat Kematian','description'=>'Laporkan kematian anggota keluarga dalam KK.','icon'=>'file','tone'=>'bg-rose-50 text-rose-600'],
                        ['page'=>'citizen_movements','title'=>'Surat Pindah Keluar','description'=>'Ajukan perpindahan diri atau anggota keluarga.','icon'=>'arrow-right','tone'=>'bg-sky-50 text-sky-600'],
                    ] as $service)
                        <a href="{{ route('dashboard', ['page'=>$service['page']]) }}" class="group rounded-3xl border border-stone-100 bg-white p-5 transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-950/5"><span class="grid h-12 w-12 place-items-center rounded-2xl {{ $service['tone'] }}"><x-icon :name="$service['icon']" class="h-6 w-6" /></span><h3 class="mt-4 text-lg font-bold text-stone-900 group-hover:text-emerald-700">{{ $service['title'] }}</h3><p class="mt-1 text-sm leading-6 text-stone-500">{{ $service['description'] }}</p><span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-700">Buka layanan <x-icon name="arrow-right" class="h-4 w-4" /></span></a>
                    @endforeach
                </div>
            @endif
        </section>
    @elseif($section === 'status')
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach([['Total',$counts['total'],'file','bg-sky-50 text-sky-600'],['Menunggu',$counts['pending'],'clock','bg-amber-50 text-amber-600'],['Selesai',$counts['approved'],'check','bg-emerald-50 text-emerald-600'],['Ditolak',$counts['rejected'],'close','bg-rose-50 text-rose-600']] as [$label,$value,$icon,$classes])<article class="rounded-3xl border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5"><div class="flex items-center justify-between"><div><p class="text-xs font-bold uppercase tracking-wide text-stone-400">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-stone-900">{{ $value }}</p></div><span class="grid h-11 w-11 place-items-center rounded-2xl {{ $classes }}"><x-icon :name="$icon" /></span></div></article>@endforeach</section>
        <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6"><div><h2 class="text-2xl font-bold text-stone-900">Status Pengajuan Saya</h2><p class="mt-1 text-sm text-stone-500">Seluruh pengajuan yang dibuat melalui akun ini.</p></div><x-filter.select wire:model.live="statusFilter" label="Status"><option value="">Semua status</option><option value="PENDING">Menunggu Verifikasi</option><option value="VERIFIED">Menunggu Tanda Tangan</option><option value="APPROVED">Selesai</option><option value="REJECTED">Perlu Perbaikan</option></x-filter.select></div>
            <div class="divide-y divide-stone-100 border-t border-stone-100">
                @forelse($submissions as $item)
                    @php
                        $style = ['PENDING'=>'bg-amber-50 text-amber-700','VERIFIED'=>'bg-sky-50 text-sky-700','APPROVED'=>'bg-emerald-50 text-emerald-700','REJECTED'=>'bg-rose-50 text-rose-700'][$item['status']] ?? 'bg-stone-50 text-stone-700';
                    @endphp
                    <article class="flex flex-wrap items-center gap-4 p-5"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-stone-50 text-stone-500"><x-icon name="file" /></span><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><p class="font-bold text-stone-900">{{ $item['type'] }} · {{ $item['subject'] }}</p><x-workflow-status :status="$item['status']" context="public_service" :label="['PENDING'=>'Menunggu Verifikasi','VERIFIED'=>'Menunggu Tanda Tangan','APPROVED'=>'Selesai','REJECTED'=>'Perlu Perbaikan'][$item['status']] ?? null" /></div><p class="mt-1 text-xs text-stone-400">{{ $item['number'] }} · {{ $item['date']->format('d/m/Y H:i') }}</p>@if($item['note'])<p class="mt-2 text-sm text-rose-600">Catatan: {{ $item['note'] }}</p>@endif</div><x-button variant="soft" size="sm" :href="route('dashboard',['page'=>$item['page']])">Lihat</x-button></article>
                @empty
                    <div class="p-12 text-center"><p class="font-bold text-stone-700">Belum ada pengajuan</p><p class="mt-1 text-sm text-stone-400">Pengajuan baru akan muncul di halaman ini.</p></div>
                @endforelse
            </div>
        </section>
    @elseif($section === 'profile')
        @if($resident)
            @php
                $genderLabels = ['MALE' => 'Laki-laki', 'FEMALE' => 'Perempuan'];
                $religionLabels = ['ISLAM'=>'Islam','PROTESTANT'=>'Kristen Protestan','CATHOLIC'=>'Katolik','HINDU'=>'Hindu','BUDDHIST'=>'Buddha','CONFUCIAN'=>'Konghucu','BELIEF'=>'Kepercayaan'];
                $maritalLabels = ['SINGLE'=>'Belum Kawin','MARRIED'=>'Kawin','DIVORCED'=>'Cerai Hidup','WIDOWED'=>'Cerai Mati'];
                $marriageRegistrationLabels = ['UNKNOWN'=>'Belum Diketahui','NOT_APPLICABLE'=>'Tidak Berlaku','REGISTERED'=>'Tercatat','UNREGISTERED'=>'Belum Tercatat'];
                $relationshipLabels = ['HEAD'=>'Kepala Keluarga','SPOUSE'=>'Suami/Istri','CHILD'=>'Anak','PARENT'=>'Orang Tua','PARENT_IN_LAW'=>'Mertua','CHILD_IN_LAW'=>'Menantu','GRANDCHILD'=>'Cucu','OTHER'=>'Lainnya'];
                $educationLabels = ['NONE'=>'Tidak/Belum Sekolah','NO_SCHOOL'=>'Tidak/Belum Sekolah','ELEMENTARY'=>'SD/Sederajat','JUNIOR_HIGH'=>'SMP/Sederajat','SENIOR_HIGH'=>'SMA/Sederajat','DIPLOMA'=>'Diploma','BACHELOR'=>'Sarjana','POSTGRADUATE'=>'Pascasarjana','MASTER'=>'Magister','DOCTORATE'=>'Doktor'];
                $citizenshipLabels = ['INDONESIAN_CITIZEN'=>'Warga Negara Indonesia','FOREIGN_CITIZEN'=>'Warga Negara Asing'];
                $residentStatusLabels = ['PERMANENT'=>'Penduduk Tetap','TEMPORARY'=>'Penduduk Sementara'];
                $age = $resident->birth_date?->age;
                $format = fn ($value, $fallback = 'Belum tersedia') => filled($value) ? $value : $fallback;
            @endphp

            <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 p-5 text-white shadow-2xl shadow-emerald-950/20 sm:p-7">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full bg-emerald-300/10 blur-3xl"></div>
                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-4 sm:gap-5">
                        @if($profilePhotoUrl)
                            <img src="{{ $profilePhotoUrl }}" alt="Foto {{ $resident->full_name }}" class="h-24 w-24 shrink-0 rounded-3xl object-cover ring-4 ring-white/20 sm:h-28 sm:w-28">
                        @else
                            <div class="grid h-24 w-24 shrink-0 place-items-center rounded-3xl bg-white/15 text-3xl font-bold ring-4 ring-white/10 backdrop-blur sm:h-28 sm:w-28">{{ str($resident->full_name)->explode(' ')->take(2)->map(fn($word) => str($word)->substr(0, 1))->implode('') }}</div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-emerald-300/15 px-3 py-1 text-xs font-bold text-emerald-100 ring-1 ring-emerald-200/20">Data Terverifikasi</span>@if($resident->family_relationship === 'HEAD')<span class="rounded-full bg-amber-300/15 px-3 py-1 text-xs font-bold text-amber-100 ring-1 ring-amber-200/20">Kepala Keluarga</span>@endif</div>
                            <h2 class="mt-3 truncate text-2xl font-bold sm:text-3xl">{{ $resident->full_name }}</h2>
                            <p class="mt-1 font-mono text-sm tracking-wide text-emerald-100/80">NIK {{ $resident->nik }}</p>
                            <p class="mt-1 text-sm text-emerald-50/70">{{ $genderLabels[$resident->gender] ?? '—' }}{{ $age !== null ? ' · '.$age.' tahun' : '' }} · {{ $resident->occupation ?: 'Pekerjaan belum diisi' }}</p>
                        </div>
                    </div>
                    <div class="w-full rounded-3xl border border-white/10 bg-white/10 p-4 backdrop-blur lg:w-72">
                        <div class="flex items-end justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-100/70">Kelengkapan Profil</p><p class="mt-1 text-3xl font-bold">{{ $profileCompletion }}%</p></div><span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/10"><x-icon name="chart" /></span></div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-emerald-950/40"><div class="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300" style="width: {{ $profileCompletion }}%"></div></div>
                        <p class="mt-2 text-xs leading-5 text-emerald-50/70">{{ $missingProfileFields ? count($missingProfileFields).' data utama masih perlu dilengkapi melalui operator.' : 'Seluruh data utama sudah lengkap.' }}</p>
                    </div>
                </div>
            </section>

            @if($missingProfileFields)
                <section class="rounded-3xl border border-amber-100 bg-amber-50/90 p-4 shadow-sm"><div class="flex items-start gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700"><x-icon name="alert" class="h-4 w-4" /></span><div><p class="font-bold text-amber-900">Data yang masih perlu dilengkapi</p><div class="mt-2 flex flex-wrap gap-2">@foreach($missingProfileFields as $field)<span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">{{ $field }}</span>@endforeach</div><p class="mt-2 text-xs text-amber-700/80">Hubungi operator desa untuk memperbarui data resmi.</p></div></div></section>
            @endif

            <div class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
                <div class="space-y-6">
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="user" /></span><div><h3 class="text-lg font-bold text-stone-900">Identitas Pribadi</h3><p class="text-xs text-stone-400">Informasi dasar sesuai administrasi kependudukan.</p></div></div>
                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach([
                                ['Nama Lengkap',$resident->full_name],['NIK',$resident->nik],['Nomor Kartu Keluarga',$resident->family_card_number],
                                ['Jenis Kelamin',$genderLabels[$resident->gender] ?? '—'],['Golongan Darah',$format($resident->blood_type)],
                                ['Tempat Lahir',$format($resident->birth_place)],['Tanggal Lahir',$resident->birth_date?->translatedFormat('d F Y') ?? 'Belum tersedia'],
                                ['Usia',$age !== null ? $age.' tahun' : 'Belum tersedia'],['Agama/Kepercayaan',$religionLabels[$resident->religion] ?? $format($resident->religion)],
                                ['Kewarganegaraan',$citizenshipLabels[$resident->citizenship] ?? $format($resident->citizenship)],
                                ['Status Penduduk',$residentStatusLabels[$resident->resident_status] ?? $format($resident->resident_status)],
                                ['Status Kehidupan',$resident->life_status === 'ALIVE' ? 'Hidup' : 'Meninggal'],
                            ] as [$label,$value])
                                <div><dt class="text-[0.65rem] font-bold uppercase tracking-[0.12em] text-stone-400">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-semibold text-stone-800 {{ in_array($label,['NIK','Nomor Kartu Keluarga']) ? 'font-mono tabular-nums' : '' }}">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    </section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-sky-50 text-sky-600"><x-icon name="map" /></span><div><h3 class="text-lg font-bold text-stone-900">Alamat & Wilayah</h3><p class="text-xs text-stone-400">Domisili aktif dan struktur wilayah lengkap.</p></div></div>
                        <div class="mt-5 rounded-3xl bg-gradient-to-br from-sky-50 to-emerald-50 p-5"><p class="text-xs font-bold uppercase tracking-wide text-sky-700">Alamat Sekarang</p><p class="mt-2 text-base font-bold leading-7 text-stone-800">{{ $format($resident->current_address) }}</p><p class="mt-1 text-sm leading-6 text-stone-500">{{ collect([$resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : null,$resident->hamlet?->name,$resident->village?->name,$resident->village?->district?->name,$resident->village?->district?->regency?->name,$resident->village?->district?->regency?->province?->name])->filter()->implode(', ') }}</p></div>
                        <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">@foreach([['Provinsi',$resident->village?->district?->regency?->province?->name],['Kabupaten/Kota',$resident->village?->district?->regency?->name],['Kecamatan',$resident->village?->district?->name],['Desa/Kelurahan',$resident->village?->name],['Dusun',$resident->hamlet?->name],['RT/RW',$resident->neighborhoodUnit ? 'RT '.$resident->neighborhoodUnit->rt.' / RW '.$resident->neighborhoodUnit->rw : null]] as [$label,$value])<div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($value) }}</dd></div>@endforeach</dl>
                        @if($resident->previous_address)<div class="mt-5 border-t border-stone-100 pt-5"><p class="text-xs font-bold uppercase tracking-wide text-stone-400">Alamat Sebelumnya</p><p class="mt-1 text-sm leading-6 text-stone-600">{{ $resident->previous_address }}</p></div>@endif
                    </section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                        <div class="flex items-center justify-between gap-3"><div class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-violet-50 text-violet-600"><x-icon name="family" /></span><div><h3 class="text-lg font-bold text-stone-900">Keluarga</h3><p class="text-xs text-stone-400">{{ $familyMembers->count() }} anggota terverifikasi dalam KK.</p></div></div><span class="hidden rounded-full bg-stone-50 px-3 py-1 font-mono text-xs font-bold text-stone-500 sm:inline">{{ $resident->family_card_number }}</span></div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">@foreach($familyMembers as $member)<article class="flex items-center gap-3 rounded-2xl border {{ $member->id === $resident->id ? 'border-emerald-200 bg-emerald-50/60' : 'border-stone-100 bg-white' }} p-4"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $member->gender === 'MALE' ? 'bg-sky-50 text-sky-600' : 'bg-violet-50 text-violet-600' }} font-bold">{{ str($member->full_name)->substr(0,1) }}</span><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-1.5"><p class="truncate font-bold text-stone-800">{{ $member->full_name }}</p>@if($member->id === $resident->id)<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[0.6rem] font-bold text-emerald-700">Anda</span>@endif</div><p class="mt-0.5 text-xs text-stone-400">{{ $relationshipLabels[$member->family_relationship] ?? str($member->family_relationship)->headline() }} · {{ $member->birth_date ? $member->birth_date->age.' tahun' : 'usia belum diisi' }}</p><p class="mt-0.5 truncate font-mono text-[0.68rem] text-stone-400">{{ $member->nik }}</p></div></article>@endforeach</div>
                    </section>
                </div>

                <aside class="space-y-6">
                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600"><x-icon name="family" class="h-5 w-5" /></span><h3 class="font-bold text-stone-900">Status Keluarga</h3></div>
                        <dl class="mt-5 space-y-4">@foreach([['Hubungan dalam KK',$relationshipLabels[$resident->family_relationship] ?? $format($resident->family_relationship)],['Status Perkawinan',$maritalLabels[$resident->marital_status] ?? $format($resident->marital_status)],['Pencatatan Perkawinan',$marriageRegistrationLabels[$resident->marriage_registration_status] ?? $format($resident->marriage_registration_status)],['Kepala Keluarga',$resident->familyCard?->head?->full_name ?? 'Belum ditentukan']] as [$label,$value])<div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">{{ $label }}</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $value }}</dd></div>@endforeach</dl>
                    </section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="chart" class="h-5 w-5" /></span><h3 class="font-bold text-stone-900">Pendidikan & Pekerjaan</h3></div>
                        <dl class="mt-5 space-y-4"><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Pendidikan Terakhir</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $educationLabels[$resident->education] ?? $format($resident->education) }}</dd></div><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Pekerjaan</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->occupation) }}</dd></div></dl>
                    </section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600"><x-icon name="users" class="h-5 w-5" /></span><h3 class="font-bold text-stone-900">Data Orang Tua</h3></div>
                        <dl class="mt-5 space-y-4"><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Ayah</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->father_name) }}</dd>@if($resident->father_nik)<dd class="mt-0.5 font-mono text-xs text-stone-400">NIK {{ $resident->father_nik }}</dd>@endif</div><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Ibu</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($resident->mother_name) }}</dd>@if($resident->mother_nik)<dd class="mt-0.5 font-mono text-xs text-stone-400">NIK {{ $resident->mother_nik }}</dd>@endif</div></dl>
                    </section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600"><x-icon name="file" class="h-5 w-5" /></span><h3 class="font-bold text-stone-900">Dokumen Sipil</h3></div>
                        <div class="mt-5 space-y-3">@foreach([['Akta Kelahiran',$resident->has_birth_certificate,$resident->birth_certificate_number],['Akta Perkawinan',$resident->has_marriage_certificate,$resident->marriage_certificate_number],['Akta Perceraian',$resident->has_divorce_certificate,$resident->divorce_certificate_number]] as [$label,$owned,$number])<div class="flex items-start gap-3 rounded-2xl {{ $owned ? 'bg-emerald-50' : 'bg-stone-50' }} p-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full {{ $owned ? 'bg-emerald-600 text-white' : 'bg-stone-200 text-stone-400' }}"><x-icon :name="$owned ? 'check' : 'close'" class="h-3.5 w-3.5" /></span><div><p class="text-sm font-bold {{ $owned ? 'text-emerald-800' : 'text-stone-500' }}">{{ $label }}</p><p class="mt-0.5 break-all font-mono text-[0.68rem] text-stone-400">{{ $owned ? ($number ?: 'Nomor belum dicatat') : 'Belum memiliki' }}</p></div></div>@endforeach</div>
                        @if($resident->passport_number || $resident->residence_permit_number)<div class="mt-4 border-t border-stone-100 pt-4 text-sm"><p><span class="font-bold text-stone-700">Paspor:</span> {{ $resident->passport_number ?: '—' }}</p><p class="mt-2"><span class="font-bold text-stone-700">Izin Tinggal:</span> {{ $resident->residence_permit_number ?: '—' }}</p></div>@endif
                    </section>

                    <section class="rounded-[1.7rem] border {{ $resident->specialPopulationRecords->isNotEmpty() ? 'border-violet-200 bg-violet-50/80' : 'border-white/80 bg-white/90' }} p-5 shadow-lg shadow-emerald-950/5"><div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl {{ $resident->specialPopulationRecords->isNotEmpty() ? 'bg-violet-600 text-white' : 'bg-stone-50 text-stone-500' }}"><x-icon name="shield" class="h-5 w-5" /></span><div><h3 class="font-bold text-stone-900">Kebutuhan Khusus</h3><p class="text-xs text-stone-400">{{ $resident->specialPopulationRecords->isNotEmpty() ? 'Tercatat memiliki penetapan disabilitas aktif' : 'Tidak ada penetapan disabilitas aktif' }}</p></div></div>@foreach($resident->specialPopulationRecords as $record)<p class="mt-3 rounded-2xl bg-white/70 p-3 text-sm leading-6 text-violet-800">{{ $record->classification }}{{ $record->severity ? ' · '.$record->severity : '' }}{{ $record->assistive_device ? ' · Alat bantu: '.$record->assistive_device : '' }}</p>@endforeach</section>

                    <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5">
                        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-2xl bg-stone-100 text-stone-600"><x-icon name="lock" class="h-5 w-5" /></span><h3 class="font-bold text-stone-900">Akun Portal</h3></div>
                        <dl class="mt-5 space-y-4"><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Email</dt><dd class="mt-1 break-all text-sm font-semibold text-stone-800">{{ $format($account->email) }}</dd></div><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Nomor Telepon</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($account->phone) }}</dd></div><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Username</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $format($account->username) }}</dd></div><div><dt class="text-[0.65rem] font-bold uppercase tracking-wide text-stone-400">Login Terakhir</dt><dd class="mt-1 text-sm font-semibold text-stone-800">{{ $account->last_login_at ? \App\Support\LocalTime::format($account->last_login_at, 'd F Y, H:i') : 'Belum tercatat' }}</dd></div></dl>
                    </section>
                </aside>
            </div>

            <section class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-emerald-100 bg-emerald-50/80 p-5"><div><p class="font-bold text-emerald-900">Menemukan data yang tidak sesuai?</p><p class="mt-1 text-sm text-emerald-700">Perubahan data resmi harus diverifikasi oleh operator desa.</p></div><a href="{{ route('dashboard',['page'=>'citizen_help']) }}" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700">Hubungi Desa <x-icon name="arrow-right" class="h-4 w-4" /></a></section>
        @else
            <section class="rounded-[1.7rem] border border-rose-100 bg-rose-50 p-6 text-rose-700 shadow-lg shadow-rose-950/5"><div class="flex items-start gap-4"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-rose-100"><x-icon name="alert" /></span><div><h2 class="text-xl font-bold">Profil belum tersedia</h2><p class="mt-1 text-sm leading-6">Akun belum terhubung dengan Data Penduduk. Hubungi operator desa untuk menghubungkan akun dengan NIK Anda.</p></div></div></section>
        @endif
    @else
        <section class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 sm:p-6"><h2 class="text-2xl font-bold text-stone-900">Bantuan Layanan</h2><p class="mt-1 text-sm text-stone-500">Panduan singkat penggunaan portal masyarakat.</p><div class="mt-6 space-y-3">@foreach([['Bagaimana membuat pengajuan?','Buka menu Pelayanan Publik, pilih jenis layanan, lengkapi data, lalu tekan Ajukan Surat.'],['Bagaimana mengetahui hasilnya?','Status Menunggu, Selesai, atau Ditolak dapat dipantau melalui menu Status Pengajuan.'],['Pengajuan saya ditolak, apa yang dilakukan?','Buka jenis layanan terkait, baca alasan penolakan, lalu tekan Perbaiki untuk mengajukan kembali.'],['Mengapa data keluarga tidak dapat dipilih?','Akun hanya dapat mengakses anggota keluarga pada nomor KK yang terhubung. Hubungi operator jika data tidak sesuai.']] as [$question,$answer])<details class="group rounded-2xl border border-stone-100 p-4"><summary class="cursor-pointer list-none font-bold text-stone-800">{{ $question }}</summary><p class="mt-2 text-sm leading-6 text-stone-500">{{ $answer }}</p></details>@endforeach</div></section>
    @endif
</div>
