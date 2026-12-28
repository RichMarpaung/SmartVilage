<div>
    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Administrasi Desa</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">{{ $mode === 'organization' ? 'Struktur Organisasi' : ($mode === 'bpd_structure' ? 'Struktur BPD' : ($scopeTab === 'bpd' ? 'Registrasi Anggota BPD' : ($scopeTab === 'history' ? 'Riwayat Jabatan Aparat' : 'Aparat Pemerintah Desa & Akun'))) }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">{{ $mode === 'organization' ? 'Bagan hirarki perangkat aktif mulai dari Kepala Desa hingga pelaksana teknis dan kewilayahan.' : ($mode === 'bpd_structure' ? 'Bagan hirarki pengurus dan anggota BPD aktif mulai dari Ketua, Wakil Ketua, Sekretaris, hingga bidang dan anggota BPD.' : ($scopeTab === 'bpd' ? 'Register pengurus & anggota BPD (Ketua, Wakil Ketua, Sekretaris, dan Anggota BPD).' : ($scopeTab === 'history' ? 'Riwayat jabatan aparat yang masa jabatannya telah berakhir.' : 'Kelola data Kepala Desa dan perangkat desa beserta SK pengangkatan dan pembuatan akun login.'))) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($mode === 'register' && $printVillageId)<x-button variant="secondary" :href="route('village-officials.print', ['village_id' => $printVillageId, 'search' => $search, 'status' => $status])" target="_blank"><x-icon name="file" class="h-4 w-4" /> Cetak Buku</x-button>@endif
                @if($canManage && $mode === 'register')
                    <x-button variant="soft" wire:click="openImportModal"><x-icon name="document-arrow-up" class="h-4 w-4" /> Impor Aparat</x-button>
                    <x-button wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Catatan SK</x-button>
                @endif
            </div>
        </div>

        @if($notice)<div class="border-t border-emerald-100 bg-emerald-50/70 px-5 py-3 text-sm font-semibold text-emerald-800 sm:px-6">{{ $notice }}</div>@endif

        @if(!empty($kadesPeriodInfo))
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-emerald-100 bg-emerald-50/50 px-5 py-2.5 text-xs sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-emerald-600 px-2.5 py-0.5 text-[0.68rem] font-bold text-white">Periode ke-{{ $kadesPeriodInfo['number'] }}</span>
                    <span class="font-semibold text-stone-700">Masa Bakti Pemerintahan Desa: <strong class="text-emerald-900">{{ $kadesPeriodInfo['name'] }}</strong> ({{ $kadesPeriodInfo['started'] }} – {{ $kadesPeriodInfo['ended'] }})</span>
                </div>
            </div>
        @endif

        @if($requiresVillageSelection)
            <x-filter.bar class="items-start sm:!items-end">
                <div class="w-full max-w-xl">
                    <x-searchable-select label="Desa" search-model="registerVillageSearch" select-action="selectRegisterVillage" :options="$registerVillageOptions" :search-value="$registerVillageSearch" :selected-value="$registerVillageId" placeholder="Ketik lalu pilih desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />
                </div>
                @if($mode === 'organization')<x-filter.summary :total="count($roleAccounts)" :from="count($roleAccounts) ? 1 : 0" :to="count($roleAccounts)" noun="akun perangkat" class="pb-3" />@elseif($mode === 'bpd_structure')<x-filter.summary :total="$bpdHierarchy['total'] ?? 0" :from="($bpdHierarchy['total'] ?? 0) ? 1 : 0" :to="$bpdHierarchy['total'] ?? 0" noun="anggota BPD" class="pb-3" />@else<x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="aparat" class="pb-3" />@endif
                @if($registerVillageId)<p class="w-full text-xs font-semibold text-emerald-700">Data aktif: {{ $selectedRegisterVillageLabel }}</p>@else<p class="w-full text-xs text-amber-700">Pilih satu desa untuk menampilkan data.</p>@endif
            </x-filter.bar>
        @else
            <x-filter.bar>@if($mode === 'organization')<x-filter.summary :total="count($roleAccounts)" :from="count($roleAccounts) ? 1 : 0" :to="count($roleAccounts)" noun="akun perangkat" />@elseif($mode === 'bpd_structure')<x-filter.summary :total="$bpdHierarchy['total'] ?? 0" :from="($bpdHierarchy['total'] ?? 0) ? 1 : 0" :to="$bpdHierarchy['total'] ?? 0" noun="anggota BPD" />@else<x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="aparat" />@endif</x-filter.bar>
        @endif

        @if($mode === 'register')<x-filter.bar class="!grid gap-3 sm:grid-cols-[minmax(16rem,1fr)_15rem]">
            <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, jabatan, NIAP, NIP, atau nomor SK..." label="Cari aparat Pemerintah Desa" loading-target="search" />
            @if($mode === 'register')<x-filter.select wire:model.live="status" label="Filter status"><option value="">Semua status</option>@foreach($statusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-filter.select>@endif
        </x-filter.bar>@endif

        @if($mode === 'organization' && $registerVillageId)
            @php
                $accounts = collect($roleAccounts);
                $kades = $accounts->where('code', 'kepala_desa')->values();
                $sekdes = $accounts->where('code', 'sekretaris_desa')->values();
                $kaurs = $accounts->filter(fn ($a) => str_starts_with($a['code'] ?? '', 'kaur_'))->values();
                $kasis = $accounts->filter(fn ($a) => str_starts_with($a['code'] ?? '', 'kasi_'))->values();
                $others = $accounts->reject(fn ($a) => in_array($a['code'] ?? '', ['kepala_desa', 'sekretaris_desa'], true) || str_starts_with($a['code'] ?? '', 'kaur_') || str_starts_with($a['code'] ?? '', 'kasi_'))->values();
            @endphp
            <div class="border-t border-stone-100 bg-stone-50/40 p-5 sm:p-8">
                @if($accounts->isEmpty())
                    <div class="rounded-2xl border border-dashed border-stone-200 bg-white px-4 py-5 text-center text-sm text-stone-500">Belum ada akun perangkat aktif untuk desa ini. Atur role dan desa melalui tab Register Aparat &amp; SK atau Manajemen Pengguna.</div>
                @else
                    {{-- Level 1: Kepala Desa --}}
                    <div class="flex flex-col items-center">
                        <p class="mb-2 text-[0.65rem] font-bold uppercase tracking-[0.14em] text-emerald-700">Pimpinan Pemerintah Desa</p>
                        <div class="flex flex-wrap justify-center gap-3">
                            @forelse($kades as $account)
                                @if(!empty($account['assignment_uid']))
                                    <button type="button" wire:click="showDetail('{{ $account['assignment_uid'] }}')" class="group flex min-w-[16rem] cursor-pointer items-center gap-3 rounded-2xl border-2 border-emerald-500 bg-white px-5 py-4 text-left shadow-md shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:border-emerald-600 hover:shadow-lg">
                                        @if(!empty($account['photo_url']))
                                            <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['official_name'] ?: $account['name'] }}" class="h-12 w-12 shrink-0 rounded-2xl object-cover ring-2 ring-emerald-500/30">
                                        @else
                                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-base font-black text-white">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-bold text-stone-900 group-hover:text-emerald-800">{{ $account['official_name'] ?: $account['name'] }}</span>
                                            @if(!empty($account['official_name']) && $account['official_name'] !== $account['name'])<span class="sr-only">{{ $account['name'] }}</span>@endif
                                            <span class="mt-0.5 block truncate text-xs font-bold text-emerald-700">{{ $account['position'] }}</span>
                                            <span class="mt-0.5 block text-[0.65rem] font-semibold text-stone-400 group-hover:text-emerald-600">Klik untuk lihat info →</span>
                                        </span>
                                    </button>
                                @else
                                    <article class="flex min-w-[16rem] items-center gap-3 rounded-2xl border-2 border-emerald-500 bg-white px-5 py-4 shadow-md shadow-emerald-950/5">
                                        @if(!empty($account['photo_url']))
                                            <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['name'] }}" class="h-12 w-12 shrink-0 rounded-2xl object-cover ring-2 ring-emerald-500/30">
                                        @else
                                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-base font-black text-white">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-bold text-stone-900">{{ $account['name'] }}</span>
                                            <span class="mt-0.5 block truncate text-xs font-bold text-emerald-700">{{ $account['position'] }}</span>
                                        </span>
                                    </article>
                                @endif
                            @empty
                                <article class="rounded-2xl border border-dashed border-stone-300 bg-white px-5 py-3 text-xs font-semibold text-stone-400">Kepala Desa belum ditetapkan</article>
                            @endforelse
                        </div>
                        <div style="width:2px;height:28px;background:#10b981;margin:0 auto;"></div>
                    </div>

                    {{-- Level 2: Sekretaris Desa --}}
                    <div class="flex flex-col items-center">
                        <div class="flex flex-wrap justify-center gap-3">
                            @forelse($sekdes as $account)
                                @if(!empty($account['assignment_uid']))
                                    <button type="button" wire:click="showDetail('{{ $account['assignment_uid'] }}')" class="group flex min-w-[15rem] cursor-pointer items-center gap-3 rounded-2xl border border-emerald-300 bg-white px-4 py-3.5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-500 hover:shadow-md">
                                        @if(!empty($account['photo_url']))
                                            <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['official_name'] ?: $account['name'] }}" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-emerald-300">
                                        @else
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-800">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-bold text-stone-900 group-hover:text-emerald-800">{{ $account['official_name'] ?: $account['name'] }}</span>
                                            @if(!empty($account['official_name']) && $account['official_name'] !== $account['name'])<span class="sr-only">{{ $account['name'] }}</span>@endif
                                            <span class="mt-0.5 block truncate text-xs font-semibold text-emerald-700">{{ $account['position'] }}</span>
                                            <span class="mt-0.5 block text-[0.65rem] font-semibold text-stone-400 group-hover:text-emerald-600">Klik untuk lihat info →</span>
                                        </span>
                                    </button>
                                @else
                                    <article class="flex min-w-[15rem] items-center gap-3 rounded-2xl border border-emerald-300 bg-white px-4 py-3.5 shadow-sm">
                                        @if(!empty($account['photo_url']))
                                            <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['name'] }}" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-emerald-300">
                                        @else
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-800">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-bold text-stone-900">{{ $account['name'] }}</span>
                                            <span class="mt-0.5 block truncate text-xs font-semibold text-emerald-700">{{ $account['position'] }}</span>
                                        </span>
                                    </article>
                                @endif
                            @empty
                                <article class="rounded-2xl border border-dashed border-stone-300 bg-white px-4 py-3 text-xs font-semibold text-stone-400">Sekretaris Desa belum ditetapkan</article>
                            @endforelse
                        </div>
                        @if($kaurs->isNotEmpty() || $kasis->isNotEmpty())
                            <div style="width:2px;height:24px;background:#10b981;margin:0 auto;"></div>
                            <div class="hidden w-full max-w-4xl lg:block" style="margin:0 auto;">
                                <div style="width:50%;margin:0 auto;height:22px;border-top:2px solid #10b981;border-left:2px solid #10b981;border-right:2px solid #10b981;border-radius:10px 10px 0 0;"></div>
                            </div>
                        @endif
                    </div>

                    {{-- Level 3: Kaur (Sekretariat) & Kasi (Pelaksana Teknis) --}}
                    @if($kaurs->isNotEmpty() || $kasis->isNotEmpty())
                        <div class="grid gap-6 lg:grid-cols-2">
                            <div class="rounded-2xl border border-stone-200/80 bg-white/80 p-4">
                                <p class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Sekretariat Desa (Kaur)</p>
                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    @forelse($kaurs as $account)
                                        @if(!empty($account['assignment_uid']))
                                            <button type="button" wire:click="showDetail('{{ $account['assignment_uid'] }}')" class="group flex cursor-pointer items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 text-left shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50/40">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['official_name'] ?: $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-emerald-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold text-stone-900 group-hover:text-emerald-800">{{ $account['official_name'] ?: $account['name'] }}</span>@if(!empty($account['official_name']) && $account['official_name'] !== $account['name'])<span class="sr-only">{{ $account['name'] }}</span>@endif<span class="block truncate text-[0.7rem] font-semibold text-emerald-700">{{ $account['position'] }}</span></span>
                                            </button>
                                        @else
                                            <article class="flex items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 shadow-sm">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-emerald-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0"><span class="block truncate text-xs font-bold text-stone-900">{{ $account['name'] }}</span><span class="block truncate text-[0.7rem] font-semibold text-emerald-700">{{ $account['position'] }}</span></span>
                                            </article>
                                        @endif
                                    @empty
                                        <p class="text-xs text-stone-400 sm:col-span-2">Belum ada akun Kaur aktif.</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="rounded-2xl border border-stone-200/80 bg-white/80 p-4">
                                <p class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pelaksana Teknis (Kasi)</p>
                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    @forelse($kasis as $account)
                                        @if(!empty($account['assignment_uid']))
                                            <button type="button" wire:click="showDetail('{{ $account['assignment_uid'] }}')" class="group flex cursor-pointer items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 text-left shadow-sm transition hover:border-sky-300 hover:bg-sky-50/40">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['official_name'] ?: $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-sky-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-xs font-black text-sky-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold text-stone-900 group-hover:text-sky-800">{{ $account['official_name'] ?: $account['name'] }}</span>@if(!empty($account['official_name']) && $account['official_name'] !== $account['name'])<span class="sr-only">{{ $account['name'] }}</span>@endif<span class="block truncate text-[0.7rem] font-semibold text-sky-700">{{ $account['position'] }}</span></span>
                                            </button>
                                        @else
                                            <article class="flex items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 shadow-sm">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-sky-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-xs font-black text-sky-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0"><span class="block truncate text-xs font-bold text-stone-900">{{ $account['name'] }}</span><span class="block truncate text-[0.7rem] font-semibold text-sky-700">{{ $account['position'] }}</span></span>
                                            </article>
                                        @endif
                                    @empty
                                        <p class="text-xs text-stone-400 sm:col-span-2">Belum ada akun Kasi aktif.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Level 4: Unsur Kewilayahan & Operasional --}}
                    @if($others->isNotEmpty())
                        <div class="flex flex-col items-center">
                            <div style="width:2px;height:28px;background:#10b981;margin:0 auto;"></div>
                            <div class="w-full rounded-2xl border border-stone-200/80 bg-white/80 p-4">
                                <p class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Unsur Kewilayahan &amp; Operasional</p>
                                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach($others as $account)
                                        @if(!empty($account['assignment_uid']))
                                            <button type="button" wire:click="showDetail('{{ $account['assignment_uid'] }}')" class="group flex cursor-pointer items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 text-left shadow-sm transition hover:border-amber-300 hover:bg-amber-50/40">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['official_name'] ?: $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-amber-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-xs font-black text-amber-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold text-stone-900 group-hover:text-amber-800">{{ $account['official_name'] ?: $account['name'] }}</span>@if(!empty($account['official_name']) && $account['official_name'] !== $account['name'])<span class="sr-only">{{ $account['name'] }}</span>@endif<span class="block truncate text-[0.7rem] font-semibold text-amber-700">{{ $account['position'] }}</span></span>
                                            </button>
                                        @else
                                            <article class="flex items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 shadow-sm">
                                                @if(!empty($account['photo_url']))
                                                    <img src="{{ $account['photo_url'] }}" alt="Foto {{ $account['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-amber-200">
                                                @else
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-xs font-black text-amber-700">{{ str($account['name'])->substr(0, 1)->upper() }}</span>
                                                @endif
                                                <span class="min-w-0"><span class="block truncate text-xs font-bold text-stone-900">{{ $account['name'] }}</span><span class="block truncate text-[0.7rem] font-semibold text-amber-700">{{ $account['position'] }}</span></span>
                                            </article>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        @endif

        @if($mode === 'bpd_structure' && $registerVillageId)
            <div class="border-t border-stone-100 bg-stone-50/40 p-5 sm:p-8">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <p class="text-[0.65rem] font-bold uppercase tracking-[0.14em] text-indigo-700">Bagan Hirarki BPD</p>
                        <h3 class="text-base font-bold text-stone-900">Struktur Organisasi Badan Permusyawaratan Desa</h3>
                    </div>
                </div>
                <div class="flex flex-col items-center">
                    {{-- Level 1: Ketua BPD --}}
                    <div class="flex flex-wrap justify-center gap-3">
                        @forelse($bpdHierarchy['ketua'] as $member)
                            <button type="button" wire:click="showDetail('{{ $member['uid'] }}')" class="group flex min-w-[16rem] cursor-pointer items-center gap-3 rounded-2xl border-2 border-indigo-500 bg-white px-5 py-4 text-left shadow-md shadow-indigo-950/5 transition hover:-translate-y-0.5 hover:border-indigo-600 hover:shadow-lg">
                                @if(!empty($member['photo_url']))
                                    <img src="{{ $member['photo_url'] }}" alt="Foto {{ $member['name'] }}" class="h-12 w-12 shrink-0 rounded-2xl object-cover ring-2 ring-indigo-500/30">
                                @else
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-indigo-600 text-base font-black text-white">{{ str($member['name'])->substr(0, 1)->upper() }}</span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-stone-900 group-hover:text-indigo-800">{{ $member['name'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs font-bold text-indigo-700">{{ $member['position'] }}</span>
                                    <span class="mt-0.5 block text-[0.65rem] font-semibold text-stone-400 group-hover:text-indigo-600">Klik untuk lihat info →</span>
                                </span>
                            </button>
                        @empty
                            <article class="rounded-2xl border border-dashed border-stone-300 bg-white px-5 py-3 text-xs font-semibold text-stone-400">Ketua BPD belum ditetapkan</article>
                        @endforelse
                    </div>

                    <div style="width:2px;height:24px;background:#6366f1;margin:0 auto;"></div>
                    @if(count($bpdHierarchy['pimpinan']) > 1)
                        <div class="hidden w-full max-w-xl sm:block" style="margin:0 auto;">
                            <div style="width:50%;margin:0 auto;height:20px;border-top:2px solid #6366f1;border-left:2px solid #6366f1;border-right:2px solid #6366f1;border-radius:10px 10px 0 0;"></div>
                        </div>
                    @endif
                    {{-- Level 2: Wakil Ketua & Sekretaris BPD --}}
                    <div class="flex flex-wrap justify-center gap-4">
                        @forelse($bpdHierarchy['pimpinan'] as $member)
                            <button type="button" wire:click="showDetail('{{ $member['uid'] }}')" class="group flex min-w-[14rem] cursor-pointer items-center gap-3 rounded-2xl border border-indigo-300 bg-white px-4 py-3.5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-500 hover:shadow-md">
                                @if(!empty($member['photo_url']))
                                    <img src="{{ $member['photo_url'] }}" alt="Foto {{ $member['name'] }}" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-indigo-300">
                                @else
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-100 text-sm font-black text-indigo-800">{{ str($member['name'])->substr(0, 1)->upper() }}</span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-stone-900 group-hover:text-indigo-800">{{ $member['name'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs font-semibold text-indigo-700">{{ $member['position'] }}</span>
                                </span>
                            </button>
                        @empty
                            <article class="rounded-2xl border border-dashed border-stone-300 bg-white px-4 py-3 text-xs font-semibold text-stone-400">Wakil Ketua &amp; Sekretaris BPD belum ditetapkan</article>
                        @endforelse
                    </div>

                    <div style="width:2px;height:24px;background:#6366f1;margin:0 auto;"></div>
                    <div class="hidden w-full max-w-4xl lg:block" style="margin:0 auto;">
                        <div style="width:50%;margin:0 auto;height:22px;border-top:2px solid #6366f1;border-left:2px solid #6366f1;border-right:2px solid #6366f1;border-radius:10px 10px 0 0;"></div>
                    </div>

                    {{-- Level 3: Bidang-Bidang BPD (Kepala Bidang & Anggota Bidang) --}}
                    <div class="grid w-full gap-6 lg:grid-cols-2">
                        @foreach($bpdHierarchy['divisions'] as $division)
                            <div class="flex flex-col items-center rounded-2xl border border-indigo-200/80 bg-white/85 p-4">
                                <p class="mb-3 text-center text-xs font-bold uppercase tracking-[0.12em] text-indigo-700">{{ $division['title'] }}</p>

                                {{-- Kepala Bidang --}}
                                <div class="flex w-full flex-col items-center">
                                    @forelse($division['head'] as $head)
                                        <button type="button" wire:click="showDetail('{{ $head['uid'] }}')" class="group flex w-full max-w-sm cursor-pointer items-center gap-3 rounded-xl border border-indigo-300 bg-indigo-50/40 p-3 text-left shadow-sm transition hover:border-indigo-500 hover:bg-indigo-50">
                                            @if(!empty($head['photo_url']))
                                                <img src="{{ $head['photo_url'] }}" alt="Foto {{ $head['name'] }}" class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-indigo-300">
                                            @else
                                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-600 text-xs font-black text-white">{{ str($head['name'])->substr(0, 1)->upper() }}</span>
                                            @endif
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-xs font-bold text-stone-900 group-hover:text-indigo-800">{{ $head['name'] }}</span>
                                                <span class="block truncate text-[0.7rem] font-semibold text-indigo-700">{{ $head['position'] }}</span>
                                            </span>
                                        </button>
                                    @empty
                                        <article class="rounded-xl border border-dashed border-stone-300 bg-stone-50/70 px-4 py-2.5 text-xs font-semibold text-stone-400">Ketua Bidang belum ditetapkan</article>
                                    @endforelse
                                    <div class="h-5 w-0.5 bg-indigo-200"></div>
                                </div>

                                {{-- Anggota Bidang --}}
                                <div class="grid w-full gap-2 sm:grid-cols-2">
                                    @forelse($division['members'] as $member)
                                        <button type="button" wire:click="showDetail('{{ $member['uid'] }}')" class="group flex cursor-pointer items-center gap-2.5 rounded-xl border border-stone-100 bg-white p-2.5 text-left shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50/40">
                                            @if(!empty($member['photo_url']))
                                                <img src="{{ $member['photo_url'] }}" alt="Foto {{ $member['name'] }}" class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-indigo-200">
                                            @else
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-indigo-50 text-xs font-black text-indigo-700">{{ str($member['name'])->substr(0, 1)->upper() }}</span>
                                            @endif
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-xs font-bold text-stone-900 group-hover:text-indigo-800">{{ $member['name'] }}</span>
                                                <span class="block truncate text-[0.68rem] font-semibold text-indigo-600">{{ $member['position'] }}</span>
                                            </span>
                                        </button>
                                    @empty
                                        <p class="py-1 text-center text-xs text-stone-400 sm:col-span-2">Belum ada Anggota Bidang.</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if(!empty($bpdHierarchy['anggota']))
                        <div class="h-6 w-0.5 bg-indigo-300"></div>
                        <div class="w-full rounded-2xl border border-stone-200/80 bg-white/80 p-4">
                            <p class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Anggota BPD</p>
                            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach($bpdHierarchy['anggota'] as $member)
                                    <button type="button" wire:click="showDetail('{{ $member['uid'] }}')" class="group flex cursor-pointer items-center gap-3 rounded-xl border border-stone-100 bg-white p-3 text-left shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50/40">
                                        @if(!empty($member['photo_url']))
                                            <img src="{{ $member['photo_url'] }}" alt="Foto {{ $member['name'] }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-indigo-200">
                                        @else
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-50 text-xs font-black text-indigo-700">{{ str($member['name'])->substr(0, 1)->upper() }}</span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-bold text-stone-900 group-hover:text-indigo-800">{{ $member['name'] }}</span>
                                            <span class="block truncate text-[0.7rem] font-semibold text-indigo-700">{{ $member['position'] }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if($mode === 'register')
        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="search,status,registerVillageSearch,selectRegisterVillage,nextPage,previousPage">
            <table class="min-w-[68rem] w-full text-left">
                <thead><tr class="bg-stone-50/70"><th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-400">#</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Nama Aparat</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Jabatan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Jenis Penugasan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">SK Pengangkatan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Masa Jabatan</th><th class="px-5 py-3 text-xs font-bold uppercase tracking-[.12em] text-stone-500">Status</th><th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[.12em] text-stone-500">Aksi</th></tr></thead>
                <tbody>
                    @forelse($table['rows'] as $official)
                        <tr wire:key="official-{{ $official->uid }}" class="border-t border-stone-100 align-top transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $table['from'] + $loop->index }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($official->hasPhoto())
                                        <img src="{{ $official->photoUrl() }}" alt="Foto {{ $official->official_name }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-stone-200">
                                    @else
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700">{{ str($official->official_name)->substr(0, 1)->upper() }}</span>
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-stone-800">{{ $official->official_name }}</p>
                                        <p class="mt-0.5 text-xs text-stone-400">{{ $official->resident_id ? 'Terhubung ke Data Penduduk' : 'Data manual · '.$official->external_reason }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5"><p class="text-sm font-semibold text-stone-700">{{ $official->position_name }}</p>@if($official->niap || $official->nip)<p class="mt-1 text-xs text-stone-400">{{ $official->niap ? 'NIAP '.$official->niap : '' }} {{ $official->nip ? '· NIP '.$official->nip : '' }}</p>@endif</td>
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100">{{ $official->appointmentTypeLabel() }}</span></td>
                            <td class="px-5 py-3.5"><p class="text-sm font-semibold text-stone-700">{{ $official->appointment_decision_number }}</p><p class="mt-1 text-xs text-stone-400">{{ $official->appointment_decision_date->translatedFormat('d F Y') }}</p>@if($official->appointmentDocumentUrl())<a href="{{ $official->appointmentDocumentUrl() }}" target="_blank" class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-0.5 text-[0.7rem] font-bold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100"><x-icon name="file" class="h-3 w-3" /> Lihat SK</a>@endif</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs leading-5 text-stone-600">{{ $official->started_at->translatedFormat('d M Y') }}<br>s.d. {{ $official->ended_at?->translatedFormat('d M Y') ?? 'sekarang' }}</td>
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $official->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-stone-100 text-stone-600 ring-stone-200' }}">{{ $official->statusLabel() }}</span></td>
                            <td class="px-5 py-3.5"><div class="flex flex-wrap justify-end gap-2"><x-button variant="soft" size="sm" wire:click="showDetail('{{ $official->uid }}')"><x-icon name="file" class="h-3.5 w-3.5" /> Detail</x-button><a href="{{ route('village-officials.cv', ['uid' => $official->uid]) }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100"><x-icon name="document" class="h-3.5 w-3.5" /> CV</a>@if($canManage)<x-button variant="soft" size="sm" wire:click="openEdit('{{ $official->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button>@endif @if($scopeTab === 'officials' && $canManageAccounts && !$official->resident?->user)<x-button size="sm" variant="secondary" wire:click="openAccountModal('{{ $official->uid }}')">Buat Akun</x-button>@elseif($official->resident?->user)<span class="inline-flex items-center rounded-lg bg-emerald-50 px-2 py-1 text-[0.7rem] font-semibold text-emerald-700">{{ '@' . $official->resident->user->username }}</span>@endif</div></td>
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100"><td colspan="8" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100"><x-icon name="users" class="h-7 w-7" /></span><p class="mt-4 text-base font-bold text-stone-800">Belum ada catatan SK aparat</p><p class="mt-1 text-sm text-stone-500">Catat SK pengangkatan bila diperlukan untuk buku register resmi.</p>@if($canManage)<x-button wire:click="openCreate" class="mt-5"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Catatan SK</x-button>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6"><p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $table['page'] }}</span> dari <span class="tabular-nums">{{ $table['lastPage'] }}</span></p><div class="flex gap-2"><x-button variant="secondary" size="sm" wire:click="previousPage" :disabled="$table['page'] <= 1"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Sebelumnya</x-button><x-button variant="secondary" size="sm" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya <x-icon name="arrow-right" class="h-4 w-4" /></x-button></div></div>
        @endif
    </section>

    @if($detail)
        <div x-data="{ open: true }" x-show="open" wire:key="official-detail-modal-{{ $detail->uid }}" @keydown.escape.window="open = false; $wire.closeDetail()">
        <x-modal maxWidth="max-w-5xl"><div>
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">{{ $detail->position?->organization_group === 'BPD' ? 'Badan Permusyawaratan Desa' : 'Pemerintah Desa' }}</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $detail->position?->organization_group === 'BPD' ? 'Profil Lengkap Pengurus / Anggota BPD' : 'Profil Lengkap Aparat Pemerintah Desa' }}</h3>
                    <p class="mt-0.5 text-xs text-stone-500">Informasi lengkap identitas diri, legalitas SK, masa bakti, dan riwayat jabatan.</p>
                </div>
                <button type="button" @click="open = false; $wire.closeDetail()" aria-label="Tutup detail" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100 hover:text-stone-900"><x-icon name="close" class="h-5 w-5" /></button>
            </header>
            <div class="grid max-h-[68vh] gap-3 overflow-y-auto p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                @php
                    $detailCv = $detail->cv_profile ?? [];
                    $priorCareers = $detailCv['career_history'] ?? [];
                    $eduHistory = $detailCv['education_history'] ?? [];
                    $maritalMap = ['SINGLE' => 'Belum Kawin', 'MARRIED' => 'Kawin', 'DIVORCED' => 'Cerai Hidup', 'WIDOWED' => 'Cerai Mati'];
                    $maritalLabel = $maritalMap[$detail->resident?->marital_status] ?? ($detail->resident?->marital_status ?: '—');
                @endphp

                {{-- Kartu Profil Lengkap Pejabat --}}
                <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50/80 via-white to-stone-50 p-4 sm:col-span-2 lg:col-span-3">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        @if($detail->hasPhoto())
                            <img src="{{ $detail->photoUrl() }}" alt="Foto {{ $detail->official_name }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover ring-2 ring-emerald-400/50 shadow-sm">
                        @else
                            <span class="grid h-20 w-20 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-2xl font-black text-white shadow-sm">{{ str($detail->official_name)->substr(0, 1)->upper() }}</span>
                        @endif
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full bg-emerald-600 px-2.5 py-0.5 text-[0.68rem] font-bold text-white">{{ $detail->position_name }}</span>
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[0.68rem] font-bold text-amber-800">Periode ke-{{ $detailPeriodNumber }}</span>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[0.68rem] font-bold {{ $detail->status === 'ACTIVE' ? 'bg-teal-100 text-teal-800' : 'bg-stone-200 text-stone-700' }}">{{ $detail->statusLabel() }}</span>
                                <span class="inline-flex rounded-full bg-stone-100 px-2.5 py-0.5 text-[0.68rem] font-semibold text-stone-600">{{ $detail->appointmentTypeLabel() }}</span>
                            </div>
                            <h4 class="text-lg font-extrabold text-stone-900">{{ $detail->official_name }}</h4>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-600">
                                <span><strong>NIK:</strong> {{ $detail->resident?->nik ?? '—' }}</span>
                                <span><strong>No. HP:</strong> {{ $detailCv['phone'] ?? ($detail->resident?->phone ?? '—') }}</span>
                                <span><strong>Email:</strong> {{ $detailCv['email'] ?? ($detail->resident?->user?->email ?? '—') }}</span>
                                <span><strong>Status Kawin:</strong> {{ $maritalLabel }}</span>
                            </div>
                            <p class="text-xs text-stone-500"><strong>Alamat:</strong> {{ $detailCv['domicile_address'] ?? ($detail->resident?->current_address ?? '—') }} ({{ $detail->resident_id ? 'Terhubung ke Data Penduduk' : 'Pejabat eksternal/manual' }})</p>
                        </div>
                    </div>
                </div>

                @foreach([['NIAP',$detail->niap ?: '—'],['NIP',$detail->nip ?: '—'],['Jenis Kelamin',$detail->gender === 'MALE' ? 'Laki-laki' : ($detail->gender === 'FEMALE' ? 'Perempuan' : '—')],['Tempat/Tanggal Lahir',trim(($detail->birth_place ?: '').($detail->birth_date ? ', '.$detail->birth_date->translatedFormat('d F Y') : '')) ?: '—'],['Agama',$detail->religionLabel()],['Pangkat/Golongan',$detail->rank_grade ?: '—'],['Pendidikan Terakhir',$detail->educationLabel()],['Mulai Menjabat',$detail->started_at->translatedFormat('d F Y')],['Berakhir',$detail->ended_at?->translatedFormat('d F Y') ?? 'Masih aktif']] as [$label,$value])<div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">{{ $label }}</p><p class="mt-2 text-sm font-semibold text-stone-800">{{ $value }}</p></div>@endforeach
                <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase text-stone-400">SK Pengangkatan</p><p class="mt-2 text-sm font-semibold text-stone-800">{{ $detail->appointment_decision_number }} · {{ $detail->appointment_decision_date->translatedFormat('d F Y') }}</p>@if($detail->appointmentDocumentUrl())<a href="{{ $detail->appointmentDocumentUrl() }}" target="_blank" class="mt-2.5 inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"><x-icon name="file" class="h-3.5 w-3.5" /> Lihat / Unduh SK Pengangkatan</a>@endif</div>
                <div class="rounded-2xl bg-stone-50 p-4"><p class="text-xs font-bold uppercase text-stone-400">SK Pemberhentian</p><p class="mt-2 text-sm font-semibold text-stone-800">{{ $detail->dismissal_decision_number ? $detail->dismissal_decision_number.' · '.$detail->dismissal_decision_date?->translatedFormat('d F Y') : '—' }}</p>@if($detail->dismissalDocumentUrl())<a href="{{ $detail->dismissalDocumentUrl() }}" target="_blank" class="mt-2.5 inline-flex items-center gap-1.5 rounded-xl bg-stone-800 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-stone-900"><x-icon name="file" class="h-3.5 w-3.5" /> Lihat / Unduh SK Pemberhentian</a>@endif</div>
                <div class="rounded-2xl bg-stone-50 p-4 sm:col-span-2 lg:col-span-3"><p class="text-xs font-bold uppercase text-stone-400">Keterangan</p><p class="mt-2 whitespace-pre-line text-sm text-stone-700">{{ $detail->notes ?: 'Tidak ada keterangan tambahan.' }}</p></div>

                {{-- Riwayat Jabatan & Data CV Aparatur --}}
                <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-4 sm:col-span-2 lg:col-span-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Riwayat Jabatan, Pendidikan &amp; Data CV Aparatur</p>
                            <p class="text-xs text-stone-500">Riwayat jabatan sebelumnya dan data pendidikan otomatis masuk ke dokumen CV Aparatur Desa.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('village-officials.cv', ['uid' => $detail->uid]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                                <x-icon name="document" class="h-3.5 w-3.5" /> Lihat / Cetak CV (PDF)
                            </a>
                            @if($canManage)
                                <x-button type="button" size="sm" variant="secondary" wire:click="{{ $cvFormOpen ? 'closeCvForm' : 'openCvForm' }}">
                                    {{ $cvFormOpen ? 'Tutup Form CV' : '+ Tambah / Ubah Riwayat & CV' }}
                                </x-button>
                            @endif
                        </div>
                    </div>

                    @if(! $cvFormOpen)
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200/70">
                                <p class="text-[0.7rem] font-bold uppercase text-stone-400">Riwayat Jabatan &amp; Pengabdian</p>
                                <ul class="mt-1.5 space-y-1 text-xs text-stone-700">
                                    @foreach($detailSystemHistory as $hist)
                                        <li><strong>{{ $hist->started_at?->format('Y') ?? '—' }} – {{ $hist->ended_at?->format('Y') ?? 'Sekarang' }}</strong>: {{ $hist->position_name }} (Pemerintah Desa {{ $hist->village?->name }})</li>
                                    @endforeach
                                    @foreach($priorCareers as $pc)
                                        @if(!empty($pc['period']) || !empty($pc['role_institution']))
                                            <li><strong>{{ $pc['period'] ?: '—' }}</strong>: {{ $pc['role_institution'] }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                            <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200/70">
                                <p class="text-[0.7rem] font-bold uppercase text-stone-400">Pendidikan, Pelatihan &amp; Keahlian</p>
                                <ul class="mt-1.5 space-y-1 text-xs text-stone-700">
                                    @forelse($eduHistory as $eh)
                                        <li><strong>{{ $eh['period'] ?: '—' }}</strong>: {{ $eh['institution'] }}</li>
                                    @empty
                                        <li>Pendidikan Terakhir: <strong>{{ $detail->educationLabel() }}</strong></li>
                                    @endforelse
                                    @if(!empty($detailCv['trainings']))<li><strong>Diklat:</strong> {{ $detailCv['trainings'] }}</li>@endif
                                    @if(!empty($detailCv['skills']))<li><strong>Keahlian:</strong> {{ $detailCv['skills'] }}</li>@endif
                                </ul>
                            </div>
                        </div>
                    @else
                        <form wire:submit="saveCvProfile" class="mt-4 space-y-4 rounded-2xl border border-stone-200 bg-white p-4">
                            <div class="grid gap-3 sm:grid-cols-4">
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">Periode Jabatan Ke-</span><x-input type="number" min="1" max="20" wire:model="cvForm.period_number" placeholder="Otomatis ({{ $detailPeriodNumber }})" /></label>
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">No. HP</span><x-input wire:model="cvForm.phone" placeholder="08xxxxxxxx" /></label>
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">Email</span><x-input type="email" wire:model="cvForm.email" placeholder="email@desa.id" /></label>
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">Alamat Domisili</span><x-input wire:model="cvForm.domicile_address" placeholder="Alamat domisili saat ini" /></label>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between"><span class="text-xs font-bold uppercase text-stone-600">Riwayat Jabatan / Pekerjaan Sebelumnya</span><x-button type="button" size="sm" variant="secondary" wire:click="addCvRow('career_history')">+ Baris Jabatan</x-button></div>
                                @foreach($cvForm['career_history'] ?? [] as $idx => $row)
                                    <div wire:key="cv-car-{{ $idx }}" class="flex items-center gap-2">
                                        <div class="w-36 shrink-0"><x-input wire:model="cvForm.career_history.{{ $idx }}.period" placeholder="2018 - 2023" /></div>
                                        <div class="min-w-0 flex-1"><x-input wire:model="cvForm.career_history.{{ $idx }}.role_institution" placeholder="Contoh: Kepala Dusun Salubiro - Pemerintah Desa Tobadak" /></div>
                                        <x-button type="button" size="sm" variant="danger" wire:click="removeCvRow('career_history', {{ $idx }})">&times;</x-button>
                                    </div>
                                @endforeach
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between"><span class="text-xs font-bold uppercase text-stone-600">Riwayat Pendidikan Formal</span><x-button type="button" size="sm" variant="secondary" wire:click="addCvRow('education_history')">+ Baris Pendidikan</x-button></div>
                                @foreach($cvForm['education_history'] ?? [] as $idx => $row)
                                    <div wire:key="cv-edu-{{ $idx }}" class="flex items-center gap-2">
                                        <div class="w-36 shrink-0"><x-input wire:model="cvForm.education_history.{{ $idx }}.period" placeholder="2010 - 2014" /></div>
                                        <div class="min-w-0 flex-1"><x-input wire:model="cvForm.education_history.{{ $idx }}.institution" placeholder="Contoh: S1 Ilmu Pemerintahan - Universitas..." /></div>
                                        <x-button type="button" size="sm" variant="danger" wire:click="removeCvRow('education_history', {{ $idx }})">&times;</x-button>
                                    </div>
                                @endforeach
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between"><span class="text-xs font-bold uppercase text-stone-600">Pengalaman Organisasi</span><x-button type="button" size="sm" variant="secondary" wire:click="addCvRow('organization_history')">+ Baris Organisasi</x-button></div>
                                @foreach($cvForm['organization_history'] ?? [] as $idx => $row)
                                    <div wire:key="cv-org-{{ $idx }}" class="flex items-center gap-2">
                                        <div class="w-36 shrink-0"><x-input wire:model="cvForm.organization_history.{{ $idx }}.period" placeholder="2019 - 2022" /></div>
                                        <div class="min-w-0 flex-1"><x-input wire:model="cvForm.organization_history.{{ $idx }}.role_organization" placeholder="Contoh: Ketua Karang Taruna Desa Tobadak" /></div>
                                        <x-button type="button" size="sm" variant="danger" wire:click="removeCvRow('organization_history', {{ $idx }})">&times;</x-button>
                                    </div>
                                @endforeach
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">Pelatihan / Diklat</span><x-input wire:model="cvForm.trainings" placeholder="Contoh: Diklat Siskeudes, Pelatihan Aparatur Desa" /></label>
                                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-600">Keahlian</span><x-input wire:model="cvForm.skills" placeholder="Contoh: Administrasi Pemerintahan, Pengelolaan Keuangan" /></label>
                            </div>

                            <div class="flex justify-end gap-2">
                                <x-button type="button" size="sm" variant="secondary" wire:click="closeCvForm">Batal</x-button>
                                <x-button type="submit" size="sm">Simpan Riwayat &amp; CV</x-button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 p-5 sm:px-6"><p class="text-xs text-stone-400">Terakhir diperbarui oleh {{ $detail->updater?->name ?? $detail->creator?->name ?? '—' }} pada {{ $detail->updated_at->translatedFormat('d F Y, H:i') }}.</p><div class="flex flex-wrap gap-2"><x-button type="button" variant="secondary" @click="open = false; $wire.closeDetail()">Tutup</x-button><a href="{{ route('village-officials.cv', ['uid' => $detail->uid]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100"><x-icon name="document" class="h-4 w-4" /> Cetak CV</a>@if($canManage && $detail->resident?->user && $detail->status === 'ACTIVE')@if($detail->accessGrants->whereNull('revoked_at')->isNotEmpty())<x-button variant="warning" wire:click="revokeAccess('{{ $detail->uid }}')">Cabut Akses Jabatan</x-button>@else<x-button variant="secondary" wire:click="activateAccess('{{ $detail->uid }}')">Aktifkan Akses Akun</x-button>@endif @endif @if($canManage)<x-button wire:click="openEdit('{{ $detail->uid }}')"><x-icon name="pencil" class="h-4 w-4" /> Edit</x-button>@endif</div></footer>
        </div></x-modal>
        </div>
    @endif

    @if($formOpen)
        @php
            $positionCodeMap = $positions->pluck('code', 'id')->all();
        @endphp
        <div wire:key="official-form-modal-{{ $editingUid ?? 'new' }}" @keydown.escape.window="open = false; $wire.closeForm()" x-data="{ open: true, sourceType: @js(data_get($form, 'source_type', 'RESIDENT')), positionId: @js((string) data_get($form, 'position_id', '')), positionCodes: @js($positionCodeMap) }" x-show="open">
        <x-modal maxWidth="max-w-5xl"><form wire:submit="save">
            <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Struktur Organisasi & Aparat Pemerintah Desa</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $editingUid ? 'Edit' : 'Tambah' }} Penempatan Pejabat</h3><p class="mt-1 text-sm text-stone-500">Pilih data yang sudah tersedia; identitas penduduk akan diisi otomatis.</p></div><button type="button" @click="open = false; $wire.closeForm()" aria-label="Tutup" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100 hover:text-stone-900"><x-icon name="close" class="h-5 w-5" /></button></header>
            <div class="max-h-[68vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                @if($requiresVillageSelection && !$editingUid)<x-searchable-select label="Desa" search-model="villageSearch" select-action="selectVillage" :options="$villageOptions" :search-value="$villageSearch" :selected-value="data_get($form, 'village_id')" placeholder="Ketik nama atau kode desa..." empty-text="Desa tidak ditemukan dalam cakupan akses Anda." />@elseif($requiresVillageSelection)<label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Desa</span><x-input :value="$selectedVillageLabel" disabled /></label>@endif

                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Pejabat dan Jabatan</h4><div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label><span class="mb-2 block text-sm font-semibold text-stone-700">Sumber Data</span><x-select wire:model="form.source_type" x-model="sourceType"><option value="RESIDENT">Pilih dari Data Penduduk</option><option value="EXTERNAL">Input Manual (Bukan Penduduk Desa)</option></x-select></label>
                    <label><span class="mb-2 block text-sm font-semibold text-stone-700">Jabatan</span><x-select wire:model="form.position_id" x-model="positionId"><option value="">Pilih jabatan</option>@foreach($positions as $position)<option value="{{ $position->id }}">{{ $position->name }}{{ $position->organization_group === 'BPD' ? ' · BPD' : '' }}</option>@endforeach</x-select>@error('form.position_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    <label x-cloak x-show="positionCodes[positionId] === 'kepala_dusun'"><span class="mb-2 block text-sm font-semibold text-stone-700">Dusun yang dipimpin</span><x-select wire:model="form.hamlet_id"><option value="">Pilih dusun</option>@foreach($hamletOptions as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</x-select>@error('form.hamlet_id')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                    <label x-cloak x-show="positionCodes[positionId] === 'ketua_rw'"><span class="mb-2 block text-sm font-semibold text-stone-700">RW yang dipimpin</span><x-select wire:model="form.community_unit_id"><option value="">Pilih RW</option>@foreach($communityUnitOptions as $item)<option value="{{ $item->id }}">RW {{ $item->number }} · {{ $item->hamlet?->name }}</option>@endforeach</x-select>@error('form.community_unit_id')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                    <label x-cloak x-show="positionCodes[positionId] === 'ketua_rt'"><span class="mb-2 block text-sm font-semibold text-stone-700">RT yang dipimpin</span><x-select wire:model="form.neighborhood_unit_id"><option value="">Pilih RT</option>@foreach($neighborhoodUnitOptions as $item)<option value="{{ $item->id }}">RT {{ $item->rt }} / RW {{ $item->communityUnit?->number ?? $item->rw }} · {{ $item->hamlet?->name }}</option>@endforeach</x-select>@error('form.neighborhood_unit_id')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                    <div x-show="sourceType === 'RESIDENT'" class="sm:col-span-2 space-y-4">
                        <div><x-searchable-select label="Penduduk" search-model="residentSearch" select-action="selectResident" :options="$residentOptions" :search-value="$residentSearch" :selected-value="data_get($form, 'resident_id')" placeholder="Cari nama atau NIK penduduk..." empty-text="Penduduk hidup tidak ditemukan di desa terpilih." />@error('form.resident_id')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div>
                        @if($selectedResident)<div class="grid gap-2 rounded-2xl bg-emerald-50/70 p-4 text-sm sm:grid-cols-3"><p><span class="block text-xs font-bold text-emerald-600">NIK</span>{{ $selectedResident->nik }}</p><p><span class="block text-xs font-bold text-emerald-600">Lahir</span>{{ $selectedResident->birth_place }}, {{ $selectedResident->birth_date?->format('d/m/Y') }}</p><p><span class="block text-xs font-bold text-emerald-600">Pendidikan</span>{{ $selectedResident->education ?: 'Belum dicatat' }}</p></div>@endif
                    </div>
                    <div x-cloak x-show="sourceType !== 'RESIDENT'" class="sm:col-span-2 grid gap-4 sm:grid-cols-2">
                        <label><span class="mb-2 block text-sm font-semibold text-stone-700">Nama Lengkap</span><x-input wire:model="form.official_name" placeholder="Nama lengkap pejabat" />@error('form.official_name')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                        <label><span class="mb-2 block text-sm font-semibold text-stone-700">Jenis Kelamin</span><x-select wire:model="form.gender"><option value="">Pilih</option><option value="MALE">Laki-laki</option><option value="FEMALE">Perempuan</option></x-select></label>
                        <label><span class="mb-2 block text-sm font-semibold text-stone-700">Tempat Lahir</span><x-input wire:model="form.birth_place" /></label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Lahir</span><x-input type="date" wire:model="form.birth_date" /></label>
                        <label><span class="mb-2 block text-sm font-semibold text-stone-700">Agama</span><x-select wire:model="form.religion"><option value="">Pilih</option>@foreach($religions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                        <label><span class="mb-2 block text-sm font-semibold text-stone-700">Pendidikan Terakhir</span><x-select wire:model="form.last_education"><option value="">Pilih</option>@foreach($educations as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select></label>
                        <label class="sm:col-span-2"><span class="mb-2 block text-sm font-semibold text-stone-700">Alasan Input Manual</span><x-textarea wire:model="form.external_reason" rows="2" placeholder="Contoh: Penjabat ditugaskan dari kecamatan dan tidak tercatat sebagai penduduk desa" />@error('form.external_reason')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label>
                    </div>
                </div></section>

                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Identitas Kepegawaian</h4><div class="mt-4 grid gap-4 sm:grid-cols-3"><label><span class="mb-2 block text-sm font-semibold text-stone-700">NIAP</span><x-input wire:model="form.niap" />@error('form.niap')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">NIP <span class="font-normal text-stone-400">(jika PNS)</span></span><x-input wire:model="form.nip" inputmode="numeric" />@error('form.nip')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Pangkat/Golongan</span><x-select wire:model="form.rank_grade"><option value="">Tidak ada</option>@foreach($rankGrades as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('form.rank_grade')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label></div></section>

                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Pengangkatan dan Masa Jabatan</h4><div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"><label><span class="mb-2 block text-sm font-semibold text-stone-700">Jenis Penugasan</span><x-select wire:model="form.appointment_type">@foreach($appointmentTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</x-select>@error('form.appointment_type')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Nomor SK Pengangkatan</span><x-input wire:model="form.appointment_decision_number" />@error('form.appointment_decision_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal SK Pengangkatan</span><x-input type="date" wire:model="form.appointment_decision_date" />@error('form.appointment_decision_date')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Mulai Menjabat</span><x-input type="date" wire:model="form.started_at" />@error('form.started_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><div class="sm:col-span-2"><span class="mb-2 block text-sm font-semibold text-stone-700">Dokumen SK Pengangkatan <span class="font-normal text-stone-400">(PDF / Gambar, maks 5 MB)</span></span><input type="file" wire:model="appointmentDocument" accept="application/pdf,image/jpeg,image/png,image/webp" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-2.5 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-emerald-50 file:px-3.5 file:py-1.5 file:font-bold file:text-emerald-700 hover:file:bg-emerald-100"><span wire:loading wire:target="appointmentDocument" class="mt-1 block text-xs font-semibold text-emerald-700">Mengunggah dokumen SK...</span>@if($editingUid && ($editSkTarget = $detail ?? $table['rows']->firstWhere('uid', $editingUid)) && $editSkTarget->appointmentDocumentUrl())<a href="{{ $editSkTarget->appointmentDocumentUrl() }}" target="_blank" class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline"><x-icon name="file" class="h-3.5 w-3.5" /> Lihat SK Pengangkatan saat ini</a>@endif @error('appointmentDocument')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div></div></section>

                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Pemberhentian <span class="font-normal text-stone-400">(kosongkan bila masih aktif)</span></h4><p class="mt-1 text-xs text-stone-400">Status berubah otomatis menjadi Berakhir jika data pemberhentian diisi.</p><div class="mt-4 grid gap-4 sm:grid-cols-3"><label><span class="mb-2 block text-sm font-semibold text-stone-700">Nomor SK Pemberhentian</span><x-input wire:model="form.dismissal_decision_number" />@error('form.dismissal_decision_number')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal SK Pemberhentian</span><x-input type="date" wire:model="form.dismissal_decision_date" />@error('form.dismissal_decision_date')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><label><span class="mb-2 block text-sm font-semibold text-stone-700">Tanggal Berakhir</span><x-input type="date" wire:model="form.ended_at" />@error('form.ended_at')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</label><div class="sm:col-span-3"><span class="mb-2 block text-sm font-semibold text-stone-700">Dokumen SK Pemberhentian <span class="font-normal text-stone-400">(opsional, PDF / Gambar, maks 5 MB)</span></span><input type="file" wire:model="dismissalDocument" accept="application/pdf,image/jpeg,image/png,image/webp" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-2.5 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-stone-100 file:px-3.5 file:py-1.5 file:font-bold file:text-stone-700 hover:file:bg-stone-200"><span wire:loading wire:target="dismissalDocument" class="mt-1 block text-xs font-semibold text-emerald-700">Mengunggah dokumen SK...</span>@if($editingUid && ($editDismissSkTarget = $detail ?? $table['rows']->firstWhere('uid', $editingUid)) && $editDismissSkTarget->dismissalDocumentUrl())<a href="{{ $editDismissSkTarget->dismissalDocumentUrl() }}" target="_blank" class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-stone-700 hover:underline"><x-icon name="file" class="h-3.5 w-3.5" /> Lihat SK Pemberhentian saat ini</a>@endif @error('dismissalDocument')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div></div></section>
                <section class="rounded-2xl border border-stone-100 p-4"><h4 class="font-bold text-stone-800">Foto Aparat / Pengurus <span class="font-normal text-stone-400">(opsional)</span></h4><div class="mt-3 flex flex-wrap items-center gap-4">@if($photo)<img src="{{ $photo->temporaryUrl() }}" alt="Preview foto aparat" class="h-16 w-16 rounded-2xl object-cover ring-2 ring-emerald-200">@elseif($editingUid && ($editTarget = $detail ?? $table['rows']->firstWhere('uid', $editingUid)) && $editTarget->hasPhoto())<img src="{{ $editTarget->photoUrl() }}" alt="Foto saat ini" class="h-16 w-16 rounded-2xl object-cover ring-1 ring-stone-200">@endif<div class="min-w-0 flex-1"><input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="block w-full cursor-pointer rounded-2xl border border-stone-200 bg-white p-2.5 text-sm font-medium text-stone-600 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-emerald-50 file:px-3.5 file:py-1.5 file:font-bold file:text-emerald-700 hover:file:bg-emerald-100"><p class="mt-1.5 text-xs text-stone-500">JPEG, PNG, atau WebP, maksimal 2 MB. Jika kosong dan terhubung ke Penduduk, foto penduduk akan digunakan.</p>@error('photo')<span class="mt-1.5 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror</div></div></section>
                <label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Keterangan</span><x-textarea wire:model="form.notes" rows="3" placeholder="Catatan lain yang dianggap perlu" /></label>
            </div>
            <footer class="flex flex-col gap-3 border-t border-stone-100 p-5 sm:flex-row sm:items-center sm:px-6"><div class="min-w-0 flex-1">@if($errors->any())<p class="text-sm font-semibold text-rose-600">Data belum tersimpan: {{ $errors->first() }}</p><p class="mt-1 text-xs text-stone-400">Periksa kolom bertanda merah, lalu coba kembali.</p>@else<p class="text-xs text-stone-400">Identitas penduduk disalin sebagai snapshot register dan perubahan dicatat dalam Audit Trail.</p>@endif</div><div class="flex shrink-0 justify-end gap-2"><x-button type="button" variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><x-icon name="check" class="h-4 w-4" /> Simpan</span><span wire:loading wire:target="save">Menyimpan...</span></x-button></div></footer>
        </form></x-modal>
        </div>
    @endif

    @if($importModalOpen)
        <x-modal maxWidth="max-w-2xl">
            <form wire:submit="executeImport">
                <div class="flex items-start justify-between border-b border-stone-100 p-5 sm:p-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700">Impor Massal Aparatur</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">Unggah Berkas Spreadsheet Aparatur Desa</h3>
                        <p class="mt-1 text-sm text-stone-500">Unggah berkas Excel data aparatur pemerintah desa atau anggota BPD untuk diproses secara massal.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="grid h-9 w-9 place-items-center rounded-xl text-stone-400 hover:bg-stone-100">
                        <x-icon name="close" />
                    </button>
                </div>
                <div class="space-y-4 p-5 sm:p-6">
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 text-sm text-emerald-900">
                        <p class="font-bold">Panduan Berkas Impor:</p>
                        <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs text-emerald-800">
                            <li>Format yang didukung: <strong>.xlsx</strong> atau <strong>.xls</strong>.</li>
                            <li>Kolom wajib: <strong>Jabatan</strong> dan <strong>Nama Lengkap Pejabat</strong> (atau NIK penduduk).</li>
                            <li>Jika <strong>NIK</strong> penduduk desa diisi, data jenis kelamin, tanggal lahir, dan pendidikan diambil otomatis dari database penduduk.</li>
                            <li>Kolom SK: Nomor SK, Tanggal SK, dan Tanggal Mulai Tugas.</li>
                        </ul>
                        <div class="mt-3">
                            <a href="{{ route('village-officials.import-template') }}" class="inline-flex items-center gap-1.5 font-bold text-emerald-700 underline hover:text-emerald-800 text-xs">
                                <x-icon name="file" class="h-3.5 w-3.5" /> Unduh Template Excel Aparatur
                            </a>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase text-stone-500">Pilih Berkas Excel</label>
                        <input type="file" wire:model="importFile" accept=".xlsx,.xls" class="block w-full text-sm text-stone-600 file:mr-4 file:rounded-xl file:border-0 file:bg-emerald-600 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-700 focus:outline-none" />
                        @error('importFile')
                            <p class="mt-1.5 text-xs font-bold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div wire:loading wire:target="importFile" class="text-xs font-semibold text-emerald-600">
                        Mengunggah berkas ke server...
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-stone-100 p-5 sm:p-6">
                    <x-button type="button" variant="secondary" wire:click="closeImportModal">Batal</x-button>
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="executeImport">
                        <span wire:loading.remove wire:target="executeImport">Mulai Impor</span>
                        <span wire:loading wire:target="executeImport">Memproses...</span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if($accountModalOpen)
        <x-modal maxWidth="max-w-xl">
            <form wire:submit="createOfficialAccount">
                <header class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Akun Login Aparat</p>
                        <h3 class="mt-1 text-xl font-bold text-stone-900">Buat Akun Aparat Desa</h3>
                    </div>
                    <x-button type="button" variant="ghost" size="sm" wire:click="$set('accountModalOpen', false)" class="!p-2"><x-icon name="close" class="h-5 w-5" /></x-button>
                </header>
                <div class="space-y-4 p-5 sm:p-6">
                    <label class="block"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Nama Pengguna</span><x-input wire:model="accountForm.name" /></label>
                    <label class="block"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Username</span><x-input wire:model="accountForm.username" /></label>
                    <label class="block"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Email</span><x-input type="email" wire:model="accountForm.email" /></label>
                    <label class="block"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Role / Hak Akses</span><x-select wire:model="accountForm.role_code">@foreach($roleOptions as $r)<option value="{{ $r->code }}">{{ $r->name }}</option>@endforeach</x-select></label>
                    <label class="block"><span class="mb-1.5 block text-sm font-semibold text-stone-700">Password Awal (min. 8 karakter)</span><x-input type="password" wire:model="accountForm.password" /></label>
                    @if($errors->any())<p class="text-sm font-semibold text-rose-600">{{ $errors->first() }}</p>@endif
                </div>
                <footer class="flex justify-end gap-2 border-t border-stone-100 p-5 sm:px-6">
                    <x-button type="button" variant="secondary" wire:click="$set('accountModalOpen', false)">Batal</x-button>
                    <x-button type="submit">Buat Akun</x-button>
                </footer>
            </form>
        </x-modal>
    @endif
</div>
