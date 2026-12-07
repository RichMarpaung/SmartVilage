@if ($activePage === 'dashboard')
    @if (! ($embedded ?? false) && $role !== 'citizen' && auth()->check())
        <livewire:executive-summary />
    @endif
    @if ($role === 'citizen')
        @include('livewire.partials.citizen-home')
    @elseif ($role === 'village')
        @include('livewire.partials.village-home')
    @else
        <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 p-5 text-white shadow-lg shadow-emerald-950/15 sm:p-6">
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold backdrop-blur-md">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-300 shadow-[0_0_8px_2px] shadow-amber-300/60"></span>
                        {{ $config['eyebrow'] }}
                    </p>
                    <h2 class="mt-2 text-2xl font-bold leading-tight tracking-tight sm:text-3xl">{{ $config['title'] }}</h2>
                    <p class="mt-1 text-xs text-emerald-100/80 sm:text-sm">{{ $config['subtitle'] }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (array_slice($config['stats'], 0, 3) as $chip)
                        <div class="inline-flex items-baseline gap-2 rounded-2xl border border-white/15 bg-white/10 px-3.5 py-2 backdrop-blur-md">
                            <span class="text-base font-bold tabular-nums">{{ $chip['value'] }}</span>
                            <span class="text-xs font-medium text-emerald-50/75">{{ $chip['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($config['stats'] as $stat)
                @php
                    $toneClasses = [
                        'green' => 'bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-emerald-600/30',
                        'blue' => 'bg-gradient-to-br from-sky-500 to-sky-600 text-white shadow-sky-600/30',
                        'amber' => 'bg-gradient-to-br from-amber-400 to-amber-500 text-white shadow-amber-500/30',
                        'rose' => 'bg-gradient-to-br from-rose-500 to-rose-600 text-white shadow-rose-600/30',
                    ][$stat['tone']];
                @endphp
                <article class="group relative overflow-hidden rounded-3xl border border-white/70 bg-white/80 p-5 shadow-lg shadow-emerald-950/[0.06] backdrop-blur-xl transition duration-300 hover:-translate-y-1 hover:border-white hover:shadow-2xl hover:shadow-emerald-950/10">
                    <div class="relative flex items-center justify-between">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl shadow-lg ring-1 ring-inset ring-white/30 transition duration-300 group-hover:scale-105 {{ $toneClasses }}">
                            <x-icon :name="$stat['icon']" class="h-6 w-6" />
                        </div>
                        <span class="grid h-8 w-8 place-items-center rounded-full text-stone-300 transition duration-300 group-hover:bg-emerald-50 group-hover:text-emerald-500">
                            <x-icon name="arrow-right" class="h-4 w-4 -rotate-45 transition duration-300 group-hover:translate-x-0.5" />
                        </span>
                    </div>
                    <p class="relative mt-5 text-xs font-semibold uppercase tracking-[0.1em] text-stone-500">{{ $stat['label'] }}</p>
                    <p class="relative mt-1 text-[2.1rem] font-bold leading-none tracking-tight text-stone-900 tabular-nums">{{ $stat['value'] }}</p>
                </article>
            @endforeach
        </section>
        <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-stone-400">
            <span class="h-1 w-1 rounded-full bg-stone-300"></span>
            {{ $role === 'super-admin' ? 'Ringkasan dihitung langsung dari data sistem saat ini.' : ($role === 'citizen' ? 'Ringkasan dihitung dari pengajuan dan Data Penduduk akun Anda.' : 'Ringkasan dihitung langsung dari data sistem sesuai cakupan wilayah akun.') }}
        </p>

        <section class="mt-6 grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-stone-900">Aktivitas Terbaru</h3>
                        <p class="mt-1 text-sm text-stone-500">Ringkasan aktivitas operasional terbaru.</p>
                    </div>
                    <x-badge tone="emerald">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </span>
                        Terbaru
                    </x-badge>
                </div>
                <div class="relative space-y-2 before:absolute before:bottom-4 before:left-[1.45rem] before:top-4 before:w-px before:bg-gradient-to-b before:from-emerald-200 before:via-emerald-100 before:to-transparent">
                    @foreach ($config['activities'] as $activity)
                        @php
                            $activityText = is_array($activity) ? $activity['text'] : $activity;
                            $activityTime = is_array($activity) ? $activity['time'] : ($role === 'citizen' ? 'Informasi portal layanan' : 'Ringkasan konfigurasi role aktif');
                            $activityActor = is_array($activity) ? ($activity['actor'] ?? null) : null;
                        @endphp
                        <div class="group relative flex items-start gap-4 rounded-2xl p-3 transition hover:bg-emerald-50/50">
                            <div class="relative z-10 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-md shadow-emerald-600/25 ring-4 ring-white transition duration-300 group-hover:scale-105">
                                <x-icon name="check" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0 pt-0.5">
                                <p class="font-semibold text-stone-800">{{ $activityText }}</p>
                                <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-stone-400">
                                    <x-icon name="clock" class="h-3.5 w-3.5" />
                                    {{ $activityTime }}{{ $activityActor ? ' · '.$activityActor : '' }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" @if($role === 'citizen') wire:click="showPage('citizen_status')" @elseif($role === 'super-admin') wire:click="showPage('user_activities')" @endif class="mt-4 flex w-full cursor-pointer items-center justify-center gap-2 rounded-2xl border border-stone-100 bg-stone-50/70 py-3 text-sm font-semibold text-stone-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800">
                    Lihat semua aktivitas
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </article>

            <article class="rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
                <h3 class="text-xl font-bold text-stone-900">Tautan Cepat</h3>
                <p class="mt-1 text-sm text-stone-500">Aksi utama berdasarkan role aktif.</p>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    @foreach ($config['quickLinks'] as $link)
                        @php
                            $linkLabel = is_array($link) ? $link['label'] : $link;
                            $configuredQuickPage = is_array($link) ? ($link['page'] ?? null) : null;
                            $citizenQuickPage = [
                                'Ajukan Surat Kelahiran' => 'citizen_births',
                                'Lihat Status' => 'citizen_status',
                                'Perbarui Profil' => 'citizen_profile',
                                'Hubungi Desa' => 'citizen_help',
                            ][$linkLabel] ?? null;
                            $quickPage = $configuredQuickPage ?: ($role === 'citizen' ? $citizenQuickPage : null);
                        @endphp
                        <button type="button" @if($quickPage) wire:click="showPage('{{ $quickPage }}')" @endif class="group flex cursor-pointer items-center justify-between gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-left text-sm font-semibold text-emerald-800 transition duration-300 hover:border-emerald-300 hover:bg-emerald-100">
                            {{ $linkLabel }}
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white/70 text-emerald-600 ring-1 ring-emerald-200 transition duration-300 group-hover:bg-emerald-600 group-hover:text-white group-hover:ring-emerald-600">
                                <x-icon name="arrow-right" class="h-4 w-4 transition duration-300 group-hover:translate-x-0.5" />
                            </span>
                        </button>
                    @endforeach
                </div>
            </article>
        </section>

        @php
            $masterMenu = collect($config['menus'])->firstWhere('key', 'master');
        @endphp
        @if ($masterMenu && ! empty($masterMenu['children']))
            <section class="mt-6 rounded-[1.7rem] border border-white/80 bg-white/90 p-5 shadow-lg shadow-emerald-950/5 backdrop-blur sm:p-6">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-stone-900">Kelola Master Data</h3>
                        <p class="mt-1 text-sm text-stone-500">Akses cepat ke seluruh modul data referensi.</p>
                    </div>
                    <x-badge tone="emerald" class="hidden shrink-0 sm:inline-flex">{{ count($masterMenu['children']) }} modul</x-badge>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    @foreach ($masterMenu['children'] as $child)
                        <button type="button" wire:click="showPage('{{ $child['key'] }}')" class="group flex cursor-pointer items-center gap-3 rounded-2xl border border-stone-100 bg-white/70 p-3 text-left transition duration-300 hover:-translate-y-0.5 hover:border-emerald-200 hover:bg-emerald-50/50 hover:shadow-lg hover:shadow-emerald-950/5">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-100 transition duration-300 group-hover:bg-gradient-to-br group-hover:from-emerald-500 group-hover:to-emerald-600 group-hover:text-white group-hover:ring-transparent">
                                <x-icon :name="$child['icon']" class="h-5 w-5" />
                            </span>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-stone-800 transition group-hover:text-emerald-800">{{ $child['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
@elseif ($isStandaloneModule ?? false)
    @include('livewire.partials.portal-module-switch')
@else
    @php
        $activeMaster = $masterData[$activePage] ?? $masterData['master_provinces'];
    @endphp

    <x-toast :notice="$masterNotice" :error="$masterError" :seq="$flash" error-title="Aksi tidak bisa diproses" />

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        {{-- Header modul --}}
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Master Data</span>
                <h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900 sm:text-[1.75rem]">{{ $activeMaster['label'] }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-stone-500">{{ $activeMaster['description'] }}</p>
            </div>
            @if ($canCreateMaster)
                <x-button variant="primary" wire:click="openCreateMaster" class="shrink-0">
                    <x-icon name="file-plus" class="h-4 w-4" />
                    Tambah Data
                </x-button>
            @endif
        </div>

        {{-- Toolbar: jumlah + pencarian --}}
        <x-filter.bar>
            <x-filter.summary :total="$masterTable['total']" :from="$masterTable['from']" :to="$masterTable['to']" />
            <x-filter.search wire:model.live.debounce.300ms="masterSearch" placeholder="Cari data..." label="Cari master data" loading-target="masterSearch" wrapper-class="w-full sm:w-72" />
        </x-filter.bar>

        {{-- Tabel --}}
        <div class="overflow-x-auto border-t border-stone-100 transition-opacity duration-200" wire:loading.class="pointer-events-none opacity-40" wire:target="masterSearch,nextMasterPage,previousMasterPage">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-stone-50/70 text-left">
                        <th class="w-14 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                        @foreach ($masterTable['columns'] as $column)
                            <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">{{ $column }}</th>
                        @endforeach
                        @if ($canUpdateMaster || $canDeleteMaster)
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($masterTable['rows'] as $row)
                        <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400">{{ $masterTable['from'] + $loop->index }}</td>
                            @foreach ($row['values'] as $value)
                                <td class="max-w-72 truncate px-5 py-3.5 text-sm font-medium text-stone-700">{{ $value }}</td>
                            @endforeach
                            @if ($canUpdateMaster || $canDeleteMaster)
                                <td class="px-5 py-3.5">
                                    <div class="flex justify-end gap-2">
                                        @if ($canUpdateMaster)
                                            <x-button variant="soft" size="sm" wire:click="openEditMaster('{{ $row['uid'] }}')">
                                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                                Edit
                                            </x-button>
                                        @endif
                                        @if ($canDeleteMaster)
                                            <x-confirm-dialog action="deleteMaster('{{ $row['uid'] }}')" title="Hapus data?" message="Data yang dihapus tidak dapat digunakan lagi. Pastikan data ini memang sudah tidak diperlukan." confirm-label="Ya, hapus" variant="danger">
                                                <x-slot:trigger><x-button variant="danger" size="sm"><x-icon name="trash" class="h-3.5 w-3.5" /> Hapus</x-button></x-slot:trigger>
                                            </x-confirm-dialog>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr class="border-t border-stone-100">
                            <td colspan="{{ count($masterTable['columns']) + 1 + (($canUpdateMaster || $canDeleteMaster) ? 1 : 0) }}" class="px-5 py-16">
                                <div class="mx-auto flex max-w-sm flex-col items-center text-center">
                                    <span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-inset ring-emerald-100">
                                        <x-icon name="{{ $masterSearch !== '' ? 'search' : 'folder' }}" class="h-7 w-7" />
                                    </span>
                                    <p class="mt-4 text-base font-bold text-stone-800">{{ $masterSearch !== '' ? 'Tidak ada hasil' : 'Belum ada data' }}</p>
                                    <p class="mt-1 text-sm text-stone-500">{{ $masterSearch !== '' ? 'Coba kata kunci lain atau hapus filter pencarian.' : 'Mulai dengan menambahkan data pertama pada modul ini.' }}</p>
                                    @if ($masterSearch === '' && $canCreateMaster)
                                        <x-button variant="primary" wire:click="openCreateMaster" class="mt-5">
                                            <x-icon name="file-plus" class="h-4 w-4" />
                                            Tambah Data
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer / paginasi --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums">{{ $masterTable['page'] }}</span> dari <span class="tabular-nums">{{ $masterTable['lastPage'] }}</span></p>
            <div class="flex gap-2">
                <x-button variant="secondary" wire:click="previousMasterPage" :disabled="$masterTable['page'] <= 1">
                    <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
                    Sebelumnya
                </x-button>
                <x-button variant="secondary" wire:click="nextMasterPage" :disabled="$masterTable['page'] >= $masterTable['lastPage']">
                    Berikutnya
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </x-button>
            </div>
        </div>
    </section>

    @if ($masterFormOpen)
        <x-modal>
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">{{ $masterEditingUid ? 'Edit Data' : 'Tambah Data' }}</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">{{ $masterDefinition['label'] }}</h3>
                </div>
                <button type="button" wire:click="closeMasterForm" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100 hover:text-stone-800">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <form wire:submit="saveMaster" class="space-y-4 p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($masterDefinition['fields'] as $field)
                        @php
                            $fieldName = 'masterForm.'.$field['name'];
                            $isWide = $field['type'] === 'textarea';
                        @endphp

                        <label class="{{ $isWide ? 'sm:col-span-2' : '' }} {{ $field['type'] === 'checkbox' ? 'flex items-center gap-3 rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3' : 'block' }}">
                            @if ($field['type'] === 'checkbox')
                                <input type="checkbox" wire:model="{{ $fieldName }}" class="h-5 w-5 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="text-sm font-bold text-stone-700">{{ $field['label'] }}</span>
                            @else
                                <span class="mb-2 block text-sm font-bold text-stone-700">{{ $field['label'] }}</span>

                                @if ($field['type'] === 'select')
                                    <x-select wire:model="{{ $fieldName }}">
                                        <option value="">Pilih {{ $field['label'] }}</option>
                                        @foreach (($masterFormOptions[$field['name']] ?? []) as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                        @endforeach
                                    </x-select>
                                @elseif ($field['type'] === 'textarea')
                                    <x-textarea wire:model="{{ $fieldName }}" />
                                @else
                                    <x-input wire:model="{{ $fieldName }}" />
                                @endif
                            @endif

                            @error($fieldName)
                                <span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>
                            @enderror
                        </label>
                    @endforeach
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 pt-5">
                    <x-button variant="secondary" wire:click="closeMasterForm">Batal</x-button>
                    <x-button type="submit">Simpan</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endif
@include('livewire.partials.dashboard-agendas-modal')
