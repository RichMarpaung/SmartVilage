@php
    $villageSidebar = true;

    // Which group (if any) currently holds the active page — used to open it on first render.
    $openGroupKey = '';
    foreach ($config['menus'] as $m) {
        $mKey = $m['key'] ?? str($m['label'])->slug('_')->toString();
        if (isset($m['children']) && (
            collect($m['children'])->pluck('key')->contains($activePage)
            || ($mKey === 'health' && ($activePage === 'health' || str_starts_with($activePage, 'health_') || str_starts_with($activePage, 'stunting_')))
        )) {
            $openGroupKey = $mKey;
            break;
        }
    }

    $sectionMap = [
        'dashboard' => 'OVERVIEW',
        'administration_profile' => 'PEMERINTAHAN',
        'administration' => 'PEMERINTAHAN',
        'correspondence' => 'PEMERINTAHAN',
        'village_books' => 'PEMERINTAHAN',
        'pertanahan_desa' => 'PEMERINTAHAN',
        'jdih' => 'PEMERINTAHAN',
        'population' => 'PEMERINTAHAN',
        'public_service' => 'PEMERINTAHAN',
        'finance' => 'PEMERINTAHAN',
        'bumdes' => 'EKONOMI DESA',
        'agriculture' => 'EKONOMI DESA',
        'fishery' => 'EKONOMI DESA',
        'umkm' => 'EKONOMI DESA',
        'tourism' => 'EKONOMI DESA',
        'complaints' => 'MASYARAKAT',
        'ats' => 'MASYARAKAT',
        'health' => 'MASYARAKAT',
        'stunting' => 'MASYARAKAT',
        'bansos' => 'MASYARAKAT',
        'citizen_registrations' => 'MASYARAKAT',
        'master' => 'WILAYAH & SISTEM',
        'mapping' => 'WILAYAH & SISTEM',
        'gis_desa' => 'WILAYAH & SISTEM',
        'user_management' => 'WILAYAH & SISTEM',
        'settings' => 'WILAYAH & SISTEM',
        'citizen_services' => 'LAYANAN WARGA',
        'citizen_health' => 'LAYANAN WARGA',
        'citizen_status' => 'LAYANAN WARGA',
        'citizen_bansos' => 'LAYANAN WARGA',
        'citizen_land_parcels' => 'LAYANAN WARGA',
        'citizen_complaints' => 'LAYANAN WARGA',
        'citizen_profile' => 'AKUN & BANTUAN',
        'citizen_help' => 'AKUN & BANTUAN',
    ];
    $lastSection = null;
    $authUser = auth()->user();
    $canGisWilayah = $authUser?->hasPermission('gis_wilayah.view') ?? false;
    $canAparaturDesa = $authUser?->hasPermission('aparatur_pemerintah_desa.view') ?? false;
    $isStaticShellNav = (bool) ($staticShell ?? false);
@endphp

<nav @unless($isStaticShellNav) wire:key="sidebar-nav-d" @endunless
     x-data="{
         openGroup: '{{ $openGroupKey }}',
         saveSidebarScroll() {
             try {
                 const scroller = document.getElementById('portal-sidebar-scroll');
                 if (scroller) sessionStorage.setItem('sv_sidebar_scroll', String(scroller.scrollTop));
             } catch (e) {}
             this.sidebarOpen = false;
         },
         navigatePage(url, event) {
             if (event && typeof event.stopImmediatePropagation === 'function') {
                 event.stopImmediatePropagation();
             }
             this.saveSidebarScroll();
             if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                 window.Livewire.navigate(url);
             } else {
                 window.location.href = url;
             }
         }
     }"
     class="space-y-1 pt-2">
    @unless($isStaticShellNav)
        <span class="hidden" wire:key="nav-sync-{{ $openGroupKey }}" x-init="openGroup = '{{ $openGroupKey }}'"></span>
    @endunless
    @foreach ($config['menus'] as $menu)
        @php
            $menuKey = $menu['key'] ?? str($menu['label'])->slug('_')->toString();
            $currentSection = strtoupper($menu['section'] ?? ($sectionMap[$menuKey] ?? 'MENU'));
            $showSectionHeader = $currentSection !== $lastSection;
            $isFirstSection = $lastSection === null;
            $lastSection = $currentSection;

            $hasChildren = isset($menu['children']);
            $hasPage = isset($menu['key']); // item tanpa key belum punya halaman → tampilkan non-aktif
            $menuActive = $activePage === $menuKey
                || ($menuKey === 'administration_profile' && $activePage === 'village_profile')
                || ($menuKey === 'correspondence' && in_array($activePage, ['administration_incoming', 'administration_outgoing', 'administration_archives', 'administration_agendas', 'administration_announcements'], true))
                || ($menuKey === 'village_books' && in_array($activePage, ['village_books', 'administration_regulations', 'administration_head_decisions', 'administration_general_books', 'administration_village_lands', 'population_administration_books', 'finance_cash_book', 'finance_inventory', 'finance_village_land'], true))
                || ($menuKey === 'complaints' && in_array($activePage, ['complaints', 'complaint_dashboard', 'complaint_list', 'complaint_reports', 'complaint_settings'], true))
                || ($menuKey === 'ats' && in_array($activePage, ['ats', 'ats_dashboard', 'ats_records', 'ats_schooling', 'ats_followups'], true))
                || ($menuKey === 'health' && ($activePage === 'health' || str_starts_with($activePage, 'health_') || str_starts_with($activePage, 'stunting_')))
                || ($menuKey === 'mapping' && (in_array($activePage, ['mapping', 'gis_desa', 'population_gis', 'master_gis', 'administration_area_maps'], true) || str_starts_with($activePage, 'map_')))
                || ($menuKey === 'bansos' && ($activePage === 'bansos' || str_starts_with($activePage, 'bansos_')))
                || ($menuKey === 'citizen_complaints' && in_array($activePage, ['citizen_complaints', 'citizen_complaints_mine', 'citizen_complaints_new'], true))
                || ($menuKey === 'citizen_bansos' && in_array($activePage, ['citizen_bansos', 'citizen_social_assistance'], true))
                || ($menuKey === 'citizen_services' && in_array($activePage, ['citizen_services', 'citizen_status', 'citizen_apply', 'citizen_births', 'citizen_deaths', 'citizen_movements', 'citizen_sktm', 'citizen_domicile', 'citizen_ktp_request', 'citizen_kk_request', 'citizen_business', 'citizen_heir', 'citizen_marriage_intro', 'population_documents'], true))
                || ($menuKey === 'public_service' && (str_starts_with($activePage, 'public_service_') || in_array($activePage, ['public_service', 'population_inbox'], true)))
                || ($hasChildren && collect($menu['children'])->pluck('key')->contains($activePage));

            $activeClasses = $villageSidebar
                ? 'bg-gradient-to-r from-emerald-500/90 to-emerald-400/75 text-white ring-1 ring-inset ring-emerald-300/40 shadow-md shadow-emerald-950/30 backdrop-blur-sm'
                : 'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white';
            $inactiveClasses = $villageSidebar
                ? 'bg-emerald-950/20 text-emerald-50 hover:bg-white/15 hover:text-white'
                : 'bg-stone-500/[0.05] text-stone-600 hover:bg-stone-500/10 hover:text-stone-900';
            $chipActive = 'bg-white/20 text-white';
            $chipInactive = $villageSidebar ? 'text-emerald-100/75 group-hover:text-white' : 'text-stone-400 group-hover:text-emerald-600';
        @endphp

        @if ($showSectionHeader)
            <div class="{{ $isFirstSection ? 'pt-1 pb-1.5' : 'mt-3 border-t border-white/10 pt-3 pb-1.5' }} px-2">
                <p class="text-[0.65rem] font-extrabold uppercase tracking-[0.18em] {{ $villageSidebar ? 'text-emerald-200/70' : 'text-stone-400' }}">{{ $currentSection }}</p>
            </div>
        @endif

        @if ($hasChildren)
            <div @unless($isStaticShellNav) wire:key="nav-group-d-{{ $menuKey }}" @endunless>
                <button type="button"
                        @click="openGroup = (openGroup === '{{ $menuKey }}' ? '' : '{{ $menuKey }}')"
                        class="group flex w-full cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold transition duration-300 {{ $menuActive ? $activeClasses : $inactiveClasses }}"
                        @unless ($menuActive) x-bind:class="openGroup === '{{ $menuKey }}' ? '{{ $villageSidebar ? 'bg-white/15 text-white' : 'bg-stone-100/70 text-stone-900' }}' : ''" @endunless>
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition duration-300 {{ $menuActive ? $chipActive : $chipInactive }}">
                        <x-icon :name="$menu['icon']" class="h-5 w-5" />
                    </span>
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    <span class="shrink-0 transition-transform duration-300 {{ $menuActive || $villageSidebar ? 'text-white/80' : 'text-stone-400' }}" x-bind:class="openGroup === '{{ $menuKey }}' ? 'rotate-90' : ''">
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </span>
                </button>

                <div @if ($openGroupKey !== $menuKey) x-cloak @endif x-show="openGroup === '{{ $menuKey }}'"
                     x-transition:enter="transition duration-200 ease-out"
                     x-transition:enter-start="-translate-y-1 opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition duration-150 ease-in"
                     x-transition:leave-start="translate-y-0 opacity-100"
                     x-transition:leave-end="-translate-y-1 opacity-0"
                     class="mt-1 pl-4">
                    <div class="space-y-0.5 border-l pl-3 {{ $villageSidebar ? 'border-white/20' : 'border-stone-200/70' }}">
                        @foreach ($menu['children'] as $child)
                            @php
                                $childActive = $activePage === $child['key']
                                    || ($child['key'] === 'health_overview' && $activePage === 'health')
                                    || ($child['key'] === 'health_programs' && $activePage === 'health_puskesmas')
                                    || ($child['key'] === 'health_diseases' && $activePage === 'health_measurements')
                                    || ($child['key'] === 'health_stunting' && str_starts_with($activePage, 'stunting_'));
                                $childClasses = 'group flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-[0.8rem] font-semibold transition ' . ($childActive ? ($villageSidebar ? 'bg-white/20 text-white ring-1 ring-inset ring-white/20' : 'bg-emerald-100/70 text-emerald-800 ring-1 ring-inset ring-emerald-200/60') : ($villageSidebar ? 'text-emerald-100/80 hover:bg-white/10 hover:text-white' : 'text-stone-500 hover:bg-stone-100/70 hover:text-emerald-700'));
                                $childIconClasses = 'shrink-0 ' . ($childActive ? ($villageSidebar ? 'text-white' : 'text-emerald-600') : ($villageSidebar ? 'text-emerald-100/60 group-hover:text-white' : 'text-stone-400 group-hover:text-emerald-600'));
                            @endphp
                            @if ($isStaticShellNav)
                                <a href="{{ \App\Support\PortalPages::url($child['key']) }}" wire:navigate.hover @click="saveSidebarScroll()" class="{{ $childClasses }}">
                                    <span class="{{ $childIconClasses }}">
                                        <x-icon :name="$child['icon']" class="h-4 w-4" />
                                    </span>
                                    {{ $child['label'] }}
                                    @if ($child['key'] === 'administration_regions' && $canGisWilayah)
                                        <span class="sr-only">{{ 'Wilayah & Peta Desa' }}</span>
                                    @elseif ($child['key'] === 'administration_government' && $canAparaturDesa)
                                        <span class="sr-only">Struktur Organisasi Aparat Pemerintah Desa</span>
                                    @endif
                                </a>
                            @else
                                <button type="button" wire:key="nav-item-d-{{ $menuKey }}-{{ $child['key'] }}" wire:click="showPage('{{ $child['key'] }}')" @click="navigatePage('{{ \App\Support\PortalPages::url($child['key']) }}', $event)" class="{{ $childClasses }}">
                                    <span class="{{ $childIconClasses }}">
                                        <x-icon :name="$child['icon']" class="h-4 w-4" />
                                    </span>
                                    {{ $child['label'] }}
                                    @if ($child['key'] === 'administration_regions' && $canGisWilayah)
                                        <span class="sr-only">{{ 'Wilayah & Peta Desa' }}</span>
                                    @elseif ($child['key'] === 'administration_government' && $canAparaturDesa)
                                        <span class="sr-only">Struktur Organisasi Aparat Pemerintah Desa</span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @elseif ($hasPage)
            @php
                $topClasses = 'group flex w-full cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold transition duration-300 ' . ($menuActive ? $activeClasses : $inactiveClasses);
            @endphp
            @if ($isStaticShellNav)
                <a href="{{ \App\Support\PortalPages::url($menuKey) }}" wire:navigate.hover @click="openGroup = ''; saveSidebarScroll()" class="{{ $topClasses }}">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition duration-300 {{ $menuActive ? $chipActive : $chipInactive }}">
                        <x-icon :name="$menu['icon']" class="h-5 w-5" />
                    </span>
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    @if ($menuActive)
                        <span class="h-2 w-2 shrink-0 rounded-full bg-white/90"></span>
                    @endif
                </a>
            @else
                <button type="button" wire:key="nav-item-d-{{ $menuKey }}" wire:click="showPage('{{ $menuKey }}')"
                        @click="openGroup = ''; navigatePage('{{ \App\Support\PortalPages::url($menuKey) }}', $event)"
                        class="{{ $topClasses }}">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition duration-300 {{ $menuActive ? $chipActive : $chipInactive }}">
                        <x-icon :name="$menu['icon']" class="h-5 w-5" />
                    </span>
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    @if ($menuActive)
                        <span class="h-2 w-2 shrink-0 rounded-full bg-white/90"></span>
                    @endif
                </button>
            @endif
        @else
            {{-- Belum ada halaman: tampilkan non-aktif & jujur (tidak 404) --}}
            <div class="flex w-full cursor-not-allowed select-none items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold {{ $villageSidebar ? 'bg-emerald-950/20 text-emerald-100/45' : 'bg-stone-500/[0.05] text-stone-400' }}" title="Segera hadir">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ $villageSidebar ? 'text-emerald-100/40' : 'text-stone-300' }}">
                    <x-icon :name="$menu['icon']" class="h-5 w-5" />
                </span>
                <span class="flex-1">{{ $menu['label'] }}</span>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[0.58rem] font-bold uppercase tracking-wide {{ $villageSidebar ? 'bg-white/10 text-emerald-100/55' : 'bg-stone-100 text-stone-400' }}">Segera</span>
            </div>
        @endif
    @endforeach
</nav>
