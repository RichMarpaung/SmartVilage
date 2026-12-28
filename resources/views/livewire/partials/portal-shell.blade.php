@php
    // Satu sistem desain sidebar dipakai konsisten oleh seluruh role.
    $hasVillageSidebar = true;
@endphp

@unless ($unwrapRoot ?? false)
<div x-data="{ sidebarOpen: false, sidebarHidden: (() => { try { return localStorage.getItem('sv_sidebar_hidden') === '1'; } catch (e) { return false; } })(), toggleSidebar() { this.sidebarHidden = !this.sidebarHidden; try { localStorage.setItem('sv_sidebar_hidden', this.sidebarHidden ? '1' : '0'); } catch (e) {} } }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#dff5e5,_transparent_36%),linear-gradient(135deg,_#f7fbf5,_#eef7f1)]">
@endunless
    {{-- Backdrop navigasi untuk mobile/tablet (<lg) --}}
    <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-emerald-950/40 backdrop-blur-sm lg:hidden"></div>

    <div class="flex min-h-screen">
        {{-- Sidebar terpadu: drawer pada mobile (<lg) dan sticky sepanjang layar pada desktop (lg+) --}}
        <aside x-bind:class="sidebarOpen ? 'fixed inset-y-0 left-0 z-50 flex max-w-[82%] shadow-2xl' : 'sticky top-0 hidden lg:flex'"
               x-bind:style="(!sidebarOpen && sidebarHidden) ? 'display: none' : ''"
               class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col overflow-hidden border-r p-4 shadow-xl shadow-emerald-950/10 lg:flex {{ $hasVillageSidebar ? 'border-emerald-900 bg-emerald-950' : 'bg-smart-grid border-white/70 bg-white/75 backdrop-blur-xl' }}">
            @if ($hasVillageSidebar)
                <img src="{{ asset('images/village-sidebar-smart-bg.webp') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-emerald-950/45 via-emerald-950/58 to-emerald-950/72"></div>
            @endif

            <div class="relative z-10 flex shrink-0 items-center justify-between gap-3 border-b px-1 pb-4 {{ $hasVillageSidebar ? 'border-white/15' : 'border-stone-200/60' }}">
                <div class="flex items-center gap-3">
                    @if($appLogo)
                        <img src="{{ $appLogo['src'] }}" alt="{{ $appLogo['alt'] }}" onerror="this.onerror=null;this.src='{{ asset('images/logo-mata-kuaat.jpeg') }}';" class="h-12 w-12 shrink-0 rounded-2xl bg-white object-contain p-1 shadow-lg ring-1 ring-white/60">
                    @else
                        <img src="{{ asset('images/logo-mata-kuaat.jpeg') }}" alt="Logo Mata KUAAT" class="h-12 w-12 shrink-0 rounded-2xl bg-white object-contain p-0.5 shadow-lg ring-1 ring-white/60">
                    @endif
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] {{ $hasVillageSidebar ? 'text-emerald-200' : 'text-emerald-700' }}">Mata KUAAT</p>
                        <p class="text-lg font-bold leading-tight {{ $hasVillageSidebar ? 'text-white' : 'text-stone-900' }}">{{ $config['label'] }}</p>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="grid h-9 w-9 shrink-0 cursor-pointer place-items-center rounded-xl transition lg:hidden {{ $hasVillageSidebar ? 'text-emerald-100 hover:bg-white/15 hover:text-white' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-800' }}" aria-label="Tutup navigasi">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <div id="portal-sidebar-scroll"
                 x-on:scroll.passive="(() => { try { sessionStorage.setItem('sv_sidebar_scroll', String($el.scrollTop)); } catch (e) {} })()"
                 class="relative z-10 min-h-0 flex-1 overflow-y-auto [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:w-1.5 {{ $hasVillageSidebar ? '[&::-webkit-scrollbar-thumb]:bg-white/20' : '[&::-webkit-scrollbar-thumb]:bg-stone-200' }}">
                @include('livewire.partials.dashboard-nav')
            </div>
            <script>
                (function () {
                    try {
                        var el = document.getElementById('portal-sidebar-scroll');
                        var saved = sessionStorage.getItem('sv_sidebar_scroll');
                        if (el && saved !== null) {
                            el.scrollTop = parseInt(saved, 10) || 0;
                        }
                    } catch (e) {}
                })();
            </script>

            @unless ($hasVillageSidebar)
                @include('livewire.partials.village-scene')
            @endunless
        </aside>

        <main class="flex min-w-0 flex-1 flex-col">
            {{-- Header: fixed (sticky) di atas, tidak ikut scroll --}}
            <header class="sticky top-0 z-30 border-b border-white/70 bg-white/80 px-4 py-4 backdrop-blur-xl sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-2xl bg-white text-stone-700 shadow-sm transition hover:text-emerald-700 lg:hidden" aria-label="Buka navigasi">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>
                    <button type="button" @click="toggleSidebar()" class="hidden h-10 w-10 shrink-0 cursor-pointer place-items-center rounded-2xl border border-white/60 bg-white/70 text-stone-600 shadow-sm ring-1 ring-white/40 transition hover:border-emerald-200 hover:text-emerald-700 lg:grid" x-bind:title="sidebarHidden ? 'Tampilkan sidebar' : 'Sembunyikan sidebar'" aria-label="Sembunyikan atau tampilkan sidebar">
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
                            @php
                                $notifList = $headerNotifications ?? [];
                                $notifCount = collect($notifList)->sum('count');
                            @endphp
                            <div class="relative hidden lg:block" x-data="{ notifOpen: false }" @click.outside="notifOpen = false" @keydown.escape.window="notifOpen = false" @open-notifications-panel.window="notifOpen = true">
                                <button type="button" @click="notifOpen = !notifOpen" class="relative grid h-11 w-11 cursor-pointer place-items-center rounded-2xl border border-white/60 bg-white/70 text-stone-600 shadow-sm ring-1 ring-white/40 transition hover:border-emerald-200 hover:text-emerald-700" title="Notifikasi" aria-label="Notifikasi" :aria-expanded="notifOpen">
                                    <x-icon name="bell" class="h-5 w-5" />
                                    @if($notifCount > 0)
                                        <span class="absolute -right-1 -top-1 grid min-w-[1.15rem] h-[1.15rem] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">{{ $notifCount > 99 ? '99+' : $notifCount }}</span>
                                    @endif
                                </button>
                                <div x-show="notifOpen" x-cloak x-transition.origin.top.right
                                     class="absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-2xl border border-stone-100 bg-white shadow-xl shadow-stone-900/10">
                                    <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
                                        <p class="text-sm font-bold text-stone-900">Notifikasi</p>
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">{{ count($notifList) }} item</span>
                                    </div>
                                    <div class="max-h-80 divide-y divide-stone-100 overflow-y-auto">
                                        @forelse($notifList as $notif)
                                            <button type="button"
                                                @click="notifOpen = false"
                                                wire:click="{{ $notif['action'] === 'agendas' ? 'openDashboardAgendas' : "showPage('".$notif['target']."')" }}"
                                                class="flex w-full cursor-pointer items-start gap-3 px-4 py-3 text-left transition hover:bg-emerald-50/60">
                                                <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ match($notif['tone']) { 'rose' => 'bg-rose-50 text-rose-600', 'amber' => 'bg-amber-50 text-amber-600', 'sky' => 'bg-sky-50 text-sky-600', default => 'bg-emerald-50 text-emerald-600' } }}">
                                                    <x-icon name="bell" class="h-4 w-4" />
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-center justify-between gap-2">
                                                        <span class="truncate text-xs font-bold text-stone-900">{{ $notif['title'] }}</span>
                                                        <span class="shrink-0 rounded-full bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-stone-700">{{ $notif['count'] }}</span>
                                                    </span>
                                                    <span class="mt-0.5 block text-xs leading-relaxed text-stone-500">{{ $notif['detail'] }}</span>
                                                </span>
                                            </button>
                                        @empty
                                            <div class="px-4 py-8 text-center">
                                                <p class="text-sm font-semibold text-stone-700">Tidak ada notifikasi baru</p>
                                                <p class="mt-1 text-xs text-stone-400">Semua antrean yang memerlukan tindak lanjut Anda sudah tertangani.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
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
                            <button type="submit" class="group grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-2xl border border-stone-200/80 bg-white/70 text-stone-500 shadow-sm ring-1 ring-white/40 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" title="Keluar" aria-label="Keluar dari Mata KUAAT">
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
                                    @php $mobileNotifList = $headerNotifications ?? []; @endphp
                                    @if(count($mobileNotifList) > 0)
                                        <div class="border-b border-stone-100 py-1">
                                            <p class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-stone-400">Notifikasi</p>
                                            @foreach($mobileNotifList as $notif)
                                                <button type="button" @click="menuOpen = false" wire:click="{{ $notif['action'] === 'agendas' ? 'openDashboardAgendas' : "showPage('".$notif['target']."')" }}" class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-800">
                                                    <span class="truncate">{{ $notif['title'] }}</span>
                                                    <span class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">{{ $notif['count'] }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="border-b border-stone-100 px-3 py-2 text-xs text-stone-400">Tidak ada notifikasi baru</div>
                                    @endif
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
            <div class="flex-1 p-4 pb-20 sm:p-6 sm:pb-24 lg:p-8 lg:pb-24">
                @php
                    $activeSetting = str_starts_with($activePage, 'settings_')
                        ? collect(\App\Support\SettingsNavigation::items(auth()->user()))->firstWhere('key', $activePage)
                        : null;
                @endphp
                @if($activeSetting)
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><p class="text-sm font-semibold text-stone-500">Pengaturan <span class="mx-2">/</span> {{ $activeSetting['label'] }}</p><x-button variant="secondary" :href="route('dashboard', ['page' => 'settings_overview'])"><x-icon name="arrow-left" class="h-4 w-4" /> Semua Pengaturan</x-button></div>
                @endif

                @if ($staticShell ?? false)
                    @if ($isStandaloneModule ?? false)
                        @include('livewire.partials.portal-module-switch')
                    @else
                        @if ($activePage === 'dashboard' && $role !== 'citizen' && auth()->check())
                            <livewire:executive-summary />
                        @endif
                        <livewire:dashboard :embedded="true" :initial-page="$activePage" />
                    @endif
                @else
                    @include('livewire.partials.dashboard-content')
                @endif
            </div>

            {{-- Floating Emergency Complaint Running Text (Pure Blade + Alpine, cached 30s — tanpa beban komponen Livewire & wire:poll di tiap halaman) --}}
            @if($role !== 'citizen' && session('smart_village_role') !== 'citizen' && ! auth()->user()?->isCitizen() && auth()->user()?->hasPermission('pengaduan.view'))
                @include('livewire.partials.emergency-ticker')
            @endif
        </main>
    </div>
@unless ($unwrapRoot ?? false)
</div>
@endunless
