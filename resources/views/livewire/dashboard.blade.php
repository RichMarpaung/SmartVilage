@php
    // Satu sistem desain sidebar dipakai konsisten oleh seluruh role.
    $hasVillageSidebar = true;
@endphp

<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#dff5e5,_transparent_36%),linear-gradient(135deg,_#f7fbf5,_#eef7f1)]">
    {{-- Drawer navigasi untuk mobile/tablet (<lg) --}}
    <div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-50 lg:hidden">
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="absolute inset-0 bg-emerald-950/40 backdrop-blur-sm"></div>
        <aside x-show="sidebarOpen"
               x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
               class="absolute inset-y-0 left-0 flex w-72 max-w-[82%] flex-col overflow-hidden p-4 shadow-2xl {{ $hasVillageSidebar ? 'bg-emerald-950' : 'bg-smart-grid bg-white' }}">
            @if ($hasVillageSidebar)
                <img src="{{ asset('images/village-sidebar-smart-bg.webp') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-emerald-950/45 via-emerald-950/58 to-emerald-950/72"></div>
            @endif

            <div class="relative z-10 flex shrink-0 items-center justify-between gap-3 border-b px-1 pb-4 {{ $hasVillageSidebar ? 'border-white/15' : 'border-stone-200/60' }}">
                <div class="flex items-center gap-3">
                    @if($appLogo)
                        <img src="{{ $appLogo['src'] }}" alt="{{ $appLogo['alt'] }}" class="h-11 w-11 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-lg ring-1 ring-white/60">
                    @else
                        <div class="relative grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/25 ring-1 ring-white/60"><x-icon name="building" class="h-5 w-5" /><span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-amber-300 ring-2 ring-white"></span><span class="absolute -right-0.5 -top-0.5 h-3 w-3 animate-ping rounded-full bg-amber-300/70"></span></div>
                    @endif
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $hasVillageSidebar ? 'text-emerald-200' : 'text-emerald-700' }}">DesaHub</p>
                        <p class="text-base font-bold leading-tight {{ $hasVillageSidebar ? 'text-white' : 'text-stone-900' }}">{{ $config['label'] }}</p>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="grid h-9 w-9 shrink-0 cursor-pointer place-items-center rounded-xl transition {{ $hasVillageSidebar ? 'text-emerald-100 hover:bg-white/15 hover:text-white' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-800' }}">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div class="relative z-10 min-h-0 flex-1 overflow-y-auto [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:w-1.5 {{ $hasVillageSidebar ? '[&::-webkit-scrollbar-thumb]:bg-white/20' : '[&::-webkit-scrollbar-thumb]:bg-stone-200' }}">
                @include('livewire.partials.dashboard-nav', ['mobile' => true])
            </div>

            @unless ($hasVillageSidebar)
                @include('livewire.partials.village-scene')
            @endunless
        </aside>
    </div>

    <div class="flex min-h-screen">
        {{-- Sidebar desktop: fixed (sticky) sepanjang layar, tidak ikut scroll --}}
        <aside class="sticky top-0 hidden h-screen w-72 shrink-0 flex-col overflow-hidden border-r p-4 shadow-xl shadow-emerald-950/10 lg:flex {{ $hasVillageSidebar ? 'border-emerald-900 bg-emerald-950' : 'bg-smart-grid border-white/70 bg-white/75 backdrop-blur-xl' }}">
            @if ($hasVillageSidebar)
                <img src="{{ asset('images/village-sidebar-smart-bg.webp') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-emerald-950/45 via-emerald-950/58 to-emerald-950/72"></div>
            @endif

            <div class="relative z-10 flex shrink-0 items-center gap-3 border-b px-1 pb-4 {{ $hasVillageSidebar ? 'border-white/15' : 'border-stone-200/60' }}">
                @if($appLogo)
                    <img src="{{ $appLogo['src'] }}" alt="{{ $appLogo['alt'] }}" class="h-12 w-12 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-lg ring-1 ring-white/60">
                @else
                    <div class="relative grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/25 ring-1 ring-white/60"><x-icon name="building" class="h-6 w-6" /><span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-amber-300 ring-2 ring-white"></span><span class="absolute -right-0.5 -top-0.5 h-3 w-3 animate-ping rounded-full bg-amber-300/70"></span></div>
                @endif
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $hasVillageSidebar ? 'text-emerald-200' : 'text-emerald-700' }}">DesaHub</p>
                    <p class="text-lg font-bold leading-tight {{ $hasVillageSidebar ? 'text-white' : 'text-stone-900' }}">{{ $config['label'] }}</p>
                </div>
            </div>

            <div class="relative z-10 min-h-0 flex-1 overflow-y-auto [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:w-1.5 {{ $hasVillageSidebar ? '[&::-webkit-scrollbar-thumb]:bg-white/20' : '[&::-webkit-scrollbar-thumb]:bg-stone-200' }}">
                @include('livewire.partials.dashboard-nav')
            </div>

            @unless ($hasVillageSidebar)
                @include('livewire.partials.village-scene')
            @endunless
        </aside>

        <main class="flex min-w-0 flex-1 flex-col">
            {{-- Header: fixed (sticky) di atas, tidak ikut scroll --}}
            <header class="sticky top-0 z-30 border-b border-white/70 bg-white/80 px-4 py-4 backdrop-blur-xl sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-2xl bg-white text-stone-700 shadow-sm transition hover:text-emerald-700 lg:hidden">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <h1 class="text-2xl font-bold text-stone-900">{{ $pageTitle }}</h1>
                            @if ($scopeLabel)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                    <x-icon name="map" class="h-3.5 w-3.5" />
                                    {{ $scopeLabel }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2.5">
                        {{-- Desktop: tombol terpisah --}}
                        @if($role !== 'citizen')
                            <button type="button" class="relative hidden h-11 w-11 cursor-pointer place-items-center rounded-2xl border border-white/60 bg-white/70 text-stone-600 shadow-sm ring-1 ring-white/40 transition hover:border-emerald-200 hover:text-emerald-700 lg:grid" title="Notifikasi"><x-icon name="bell" class="h-5 w-5" /></button>
                        @endif

                        <div class="hidden items-center gap-3 rounded-2xl border border-white/60 bg-white/70 py-1.5 pl-1.5 pr-3 shadow-sm ring-1 ring-white/40 lg:flex">
                            <div class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-sm font-bold text-white shadow-md shadow-emerald-600/25 ring-2 ring-white">{{ strtoupper(substr($userName, 0, 1)) }}</div>
                            <div class="hidden leading-tight sm:block">
                                <p class="text-sm font-bold text-stone-900">{{ $userName }}</p>
                                <p class="text-xs text-stone-500">{{ $accountRoleLabel }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">
                            @csrf
                            <button type="submit" class="group grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-2xl border border-stone-200/80 bg-white/70 text-stone-500 shadow-sm ring-1 ring-white/40 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" title="Keluar" aria-label="Keluar dari DesaHub">
                                <x-icon name="arrow-right" class="h-5 w-5 transition duration-300 group-hover:translate-x-0.5" />
                            </button>
                        </form>

                        {{-- Mobile: notifikasi & keluar dikelompokkan di tombol titik-tiga --}}
                        <div class="relative lg:hidden" x-data="{ menuOpen: false }" @click.outside="menuOpen = false" @keydown.escape.window="menuOpen = false">
                            <button type="button" @click="menuOpen = !menuOpen" x-bind:class="menuOpen ? 'border-emerald-200 text-emerald-700' : 'border-white/60 text-stone-600'" class="grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-2xl border bg-white/70 shadow-sm ring-1 ring-white/40 transition hover:border-emerald-200 hover:text-emerald-700" title="Menu lainnya" aria-label="Menu lainnya">
                                <x-icon name="dots-vertical" class="h-5 w-5" />
                            </button>

                            <div x-show="menuOpen" x-cloak x-transition.origin.top.right
                                 class="absolute right-0 z-40 mt-2 w-56 overflow-hidden rounded-2xl border border-stone-100 bg-white p-1.5 shadow-xl shadow-stone-900/10">
                                <div class="border-b border-stone-100 px-3 py-2.5 sm:hidden">
                                    <p class="truncate text-sm font-bold text-stone-900">{{ $userName }}</p>
                                    <p class="truncate text-xs text-stone-500">{{ $accountRoleLabel }}{{ $scopeLabel ? ' · '.$scopeLabel : '' }}</p>
                                </div>
                                @if($role !== 'citizen')
                                    <button type="button" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-800"><x-icon name="bell" class="h-4 w-4" /> Notifikasi</button>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-rose-600 transition hover:bg-rose-50">
                                        <x-icon name="logout" class="h-4 w-4" />
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Area konten: satu-satunya bagian yang scroll --}}
            <div class="flex-1 p-4 sm:p-6 lg:p-8">
                @php
                    $activeSetting = collect(\App\Support\SettingsNavigation::items(auth()->user()))->firstWhere('key', $activePage);
                @endphp
                @if($activeSetting)
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><p class="text-sm font-semibold text-stone-500">Pengaturan <span class="mx-2">/</span> {{ $activeSetting['label'] }}</p><x-button variant="secondary" :href="route('dashboard', ['page' => 'settings_overview'])"><x-icon name="arrow-left" class="h-4 w-4" /> Semua Pengaturan</x-button></div>
                @endif
                @if(auth()->user()?->hasPermission('pengaduan.view'))<livewire:emergency-complaint-ticker />@endif
                @if ($activePage === 'dashboard')
                @if ($role !== 'citizen' && auth()->check())
                    <livewire:executive-summary />
                @endif
                @if ($role === 'citizen')
                    @include('livewire.partials.citizen-home')
                @elseif ($role === 'village')
                    @include('livewire.partials.village-home')
                @else
                <section class="relative overflow-hidden rounded-[2rem] bg-emerald-900 shadow-2xl shadow-emerald-950/20 ring-1 ring-inset ring-white/10">
                    <img src="{{ asset('images/village-hero.png') }}" alt="Ilustrasi desa modern" class="h-72 w-full object-cover sm:h-80 lg:h-[22rem]">
                    <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/90 via-emerald-950/45 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/50 to-transparent"></div>
                    <div class="absolute inset-0 flex items-center p-6 sm:p-8 lg:p-10">
                        <div class="max-w-2xl text-white">
                            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm font-semibold backdrop-blur-md">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-300 shadow-[0_0_8px_2px] shadow-amber-300/60"></span>
                                {{ $config['eyebrow'] }}
                            </p>
                            <h2 class="text-balance text-3xl font-bold leading-tight tracking-tight sm:text-5xl">{{ $config['title'] }}</h2>
                            <p class="mt-4 max-w-xl text-base leading-7 text-emerald-50/90">{{ $config['subtitle'] }}</p>
                            <div class="mt-6 flex flex-wrap gap-2.5">
                                @foreach (array_slice($config['stats'], 0, 3) as $chip)
                                    <div class="{{ $loop->index === 2 ? 'hidden sm:inline-flex' : 'inline-flex' }} items-baseline gap-2 rounded-2xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-md">
                                        <span class="text-lg font-bold tabular-nums">{{ $chip['value'] }}</span>
                                        <span class="text-xs font-medium text-emerald-50/75">{{ $chip['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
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
                @elseif ($activePage === 'master_revenue_types')
                    <livewire:village-revenue-types />
                @elseif ($activePage === 'master_gis')
                    <livewire:master-gis />
                @elseif (in_array($activePage, ['village_profile', 'administration_profile']))
                    <livewire:village-profile />
                @elseif ($activePage === 'population_residents')
                    <livewire:population-residents />
                @elseif ($activePage === 'population_inbox')
                    <livewire:population-workflow-inbox />
                @elseif ($activePage === 'population_family_cards')
                    <livewire:family-cards />
                @elseif ($activePage === 'population_documents')
                    <livewire:resident-documents />
                @elseif ($activePage === 'population_administration_books')
                    <livewire:population-administration-books />
                @elseif ($activePage === 'population_gis')
                    <livewire:population-gis />
                @elseif ($activePage === 'population_births')
                    <livewire:birth-registrations />
                @elseif ($activePage === 'population_deaths')
                    <livewire:death-registrations />
                @elseif ($activePage === 'population_movements')
                    <livewire:movement-registrations />
                @elseif ($activePage === 'population_special')
                    <livewire:special-population-data />
                @elseif ($activePage === 'population_voters')
                    <livewire:voter-data />
                @elseif ($activePage === 'population_statistics')
                    <livewire:population-statistics />
                @elseif ($activePage === 'population_reconciliations')
                    <livewire:population-reconciliations />
                @elseif ($activePage === 'population_reports')
                    <livewire:population-reports />
                @elseif ($activePage === 'finance_assets')
                    <livewire:village-assets />
                @elseif ($activePage === 'finance_inventory')
                    <livewire:village-inventories />
                @elseif ($activePage === 'finance_village_land')
                    <livewire:village-cash-lands />
                @elseif (str_starts_with($activePage, 'bumdes_'))
                    <livewire:bumdes-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'agriculture_'))
                    <livewire:agriculture-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'fishery_'))
                    <livewire:fishery-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'umkm_'))
                    <livewire:umkm-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'tourism_'))
                    <livewire:tourism-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'bansos_'))
                    <livewire:social-assistance-workspace :section="$activePage" :key="$activePage" />
                @elseif (str_starts_with($activePage, 'stunting_'))
                    <livewire:stunting-workspace :section="$activePage" :key="$activePage" />
                @elseif ($activePage === 'complaint_settings')
                    <livewire:complaint-routing-settings />
                @elseif (str_starts_with($activePage, 'complaint_') || str_starts_with($activePage, 'citizen_complaints_'))
                    <livewire:complaint-workspace :section="$activePage" :key="$activePage" />
                @elseif (in_array($activePage, ['finance_budget', 'finance_receipts', 'finance_expenses', 'finance_cash_book', 'finance_reports']))
                    <livewire:village-finance :section="$activePage" :key="$activePage" />
                @elseif (in_array($activePage, ['administration_government', 'administration_organization', 'administration_officials']))
                    <span class="sr-only">Struktur Organisasi Aparat Pemerintah Desa</span>
                    <livewire:village-government :initial-tab="$activePage === 'administration_officials' ? 'officials' : 'structure'" :key="'village-government-'.$activePage" />
                @elseif ($activePage === 'administration_village_lands')
                    <livewire:village-lands />
                @elseif (in_array($activePage, ['administration_regions', 'administration_area_maps']))
                    <span class="sr-only">{{ 'Wilayah & Peta Desa' }}</span>
                    <livewire:administrative-regions />
                @elseif (str_starts_with($activePage, 'administration_'))
                    <livewire:administration-workspace :section="$activePage" :key="'administration-workspace'" />
                @elseif (in_array($activePage, ['public_service_dashboard', 'public_service_applications', 'public_service_verification', 'public_service_approval', 'public_service_documents']))
                    <livewire:public-services :section="$activePage" :key="$activePage" />
                @elseif ($activePage === 'public_service_sktm')
                    <livewire:outgoing-letters service-type="SKTM" key="public-service-sktm" />
                @elseif ($activePage === 'public_service_numbers')
                    <livewire:letter-number-settings />
                @elseif ($activePage === 'public_service_workflows')
                    <livewire:letter-workflow-settings />
                @elseif ($activePage === 'public_service_births')
                    <livewire:birth-registrations />
                @elseif ($activePage === 'public_service_deaths')
                    <livewire:death-registrations />
                @elseif ($activePage === 'public_service_movements')
                    <livewire:movement-registrations />
                @elseif ($activePage === 'citizen_apply')
                    <livewire:citizen-portal section="apply" />
                @elseif ($activePage === 'citizen_status')
                    <livewire:citizen-portal section="status" />
                @elseif ($activePage === 'citizen_profile')
                    <livewire:citizen-portal section="profile" />
                @elseif ($activePage === 'citizen_help')
                    <livewire:citizen-portal section="help" />
                @elseif ($activePage === 'citizen_births')
                    <livewire:birth-registrations />
                @elseif ($activePage === 'citizen_deaths')
                    <livewire:death-registrations />
                @elseif ($activePage === 'citizen_movements')
                    <livewire:movement-registrations />
                @elseif (in_array($activePage, ['settings_overview', 'settings_profile', 'settings_letters', 'settings_regional_logos']))
                    <livewire:settings-workspace :section="$activePage" :key="$activePage" />
                @elseif ($activePage === 'citizen_registrations')
                    <livewire:citizen-registration-review />
                @elseif (str_starts_with($activePage, 'user_'))
                    <livewire:user-management :section="$activePage" :key="$activePage" />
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
            </div>
        </main>
    </div>
    @include('livewire.partials.dashboard-agendas-modal')
</div>
