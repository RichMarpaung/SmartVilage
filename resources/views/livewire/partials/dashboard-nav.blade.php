@php
    $isMobile = $mobile ?? false;
    $villageSidebar = true;

    // Which group (if any) currently holds the active page — used to open it on first render.
    $openGroupKey = '';
    foreach ($config['menus'] as $m) {
        if (isset($m['children']) && collect($m['children'])->pluck('key')->contains($activePage)) {
            $openGroupKey = $m['key'] ?? str($m['label'])->slug('_')->toString();
            break;
        }
    }
@endphp

<p class="mt-2 mb-3 px-2 text-[0.65rem] font-bold uppercase tracking-[0.2em] {{ $villageSidebar ? 'text-emerald-100/65' : 'text-stone-400' }}">Menu</p>

<nav wire:key="sidebar-nav-{{ $isMobile ? 'm' : 'd' }}-{{ $activePage }}" x-data="{ openGroup: '{{ $openGroupKey }}' }" class="space-y-1">
    @foreach ($config['menus'] as $menu)
        @php
            $menuKey = $menu['key'] ?? str($menu['label'])->slug('_')->toString();
            $hasChildren = isset($menu['children']);
            $hasPage = isset($menu['key']); // item tanpa key belum punya halaman → tampilkan non-aktif
            $menuActive = $activePage === $menuKey || ($hasChildren && collect($menu['children'])->pluck('key')->contains($activePage));

            $activeClasses = $villageSidebar
                ? 'bg-white/20 text-white ring-1 ring-inset ring-white/20 shadow-sm backdrop-blur-sm'
                : 'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white';
            $inactiveClasses = $villageSidebar
                ? 'bg-emerald-950/20 text-emerald-50 hover:bg-white/15 hover:text-white'
                : 'bg-stone-500/[0.05] text-stone-600 hover:bg-stone-500/10 hover:text-stone-900';
            $chipActive = 'bg-white/20 text-white';
            $chipInactive = $villageSidebar ? 'text-emerald-100/75 group-hover:text-white' : 'text-stone-400 group-hover:text-emerald-600';
        @endphp

        @if ($hasChildren)
            <div wire:key="nav-group-{{ $isMobile ? 'm' : 'd' }}-{{ $menuKey }}">
                <button type="button"
                        @click="openGroup = (openGroup === '{{ $menuKey }}' ? '' : '{{ $menuKey }}')"
                        class="group flex w-full cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold transition duration-300 {{ $menuActive ? $activeClasses : $inactiveClasses }}"
                        @unless ($menuActive) x-bind:class="openGroup === '{{ $menuKey }}' ? '{{ $villageSidebar ? 'bg-white/15 text-white' : 'bg-stone-100/70 text-stone-900' }}' : ''" @endunless>
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition duration-300 {{ $menuActive ? $chipActive : $chipInactive }}">
                        <x-icon :name="$menu['icon']" class="h-5 w-5" />
                    </span>
                    <span class="flex-1">{{ $menu['label'] }}</span>
                    <x-icon name="chevron-right" class="h-4 w-4 shrink-0 transition-transform duration-300 {{ $menuActive || $villageSidebar ? 'text-white/80' : 'text-stone-400' }}" x-bind:class="openGroup === '{{ $menuKey }}' ? 'rotate-90' : ''" />
                </button>

                <div x-cloak x-show="openGroup === '{{ $menuKey }}'"
                     x-transition:enter="transition duration-200 ease-out"
                     x-transition:enter-start="-translate-y-1 opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition duration-150 ease-in"
                     x-transition:leave-start="translate-y-0 opacity-100"
                     x-transition:leave-end="-translate-y-1 opacity-0"
                     class="mt-1 pl-4">
                    <div class="space-y-0.5 border-l pl-3 {{ $villageSidebar ? 'border-white/20' : 'border-stone-200/70' }}">
                        @foreach ($menu['children'] as $child)
                            <button type="button" wire:key="nav-item-{{ $isMobile ? 'm' : 'd' }}-{{ $menuKey }}-{{ $child['key'] }}" wire:click="showPage('{{ $child['key'] }}')" @if ($isMobile) @click="sidebarOpen = false" @endif
                                    class="group flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-[0.8rem] font-semibold transition {{ $activePage === $child['key'] ? ($villageSidebar ? 'bg-white/20 text-white ring-1 ring-inset ring-white/20' : 'bg-emerald-100/70 text-emerald-800 ring-1 ring-inset ring-emerald-200/60') : ($villageSidebar ? 'text-emerald-100/80 hover:bg-white/10 hover:text-white' : 'text-stone-500 hover:bg-stone-100/70 hover:text-emerald-700') }}">
                                <x-icon :name="$child['icon']" class="h-4 w-4 shrink-0 {{ $activePage === $child['key'] ? ($villageSidebar ? 'text-white' : 'text-emerald-600') : ($villageSidebar ? 'text-emerald-100/60 group-hover:text-white' : 'text-stone-400 group-hover:text-emerald-600') }}" />
                                {{ $child['label'] }}
                                @if ($child['key'] === 'administration_regions' && auth()->user()?->hasPermission('gis_wilayah.view'))
                                    <span class="sr-only">{{ 'Wilayah & Peta Desa' }}</span>
                                @elseif ($child['key'] === 'administration_government' && auth()->user()?->hasPermission('aparatur_pemerintah_desa.view'))
                                    <span class="sr-only">Struktur Organisasi Aparat Pemerintah Desa</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @elseif ($hasPage)
            <button type="button" wire:key="nav-item-{{ $isMobile ? 'm' : 'd' }}-{{ $menuKey }}" wire:click="showPage('{{ $menuKey }}')"
                    @click="openGroup = ''{{ $isMobile ? '; sidebarOpen = false' : '' }}"
                    class="group flex w-full cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold transition duration-300 {{ $menuActive ? $activeClasses : $inactiveClasses }}">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition duration-300 {{ $menuActive ? $chipActive : $chipInactive }}">
                    <x-icon :name="$menu['icon']" class="h-5 w-5" />
                </span>
                <span class="flex-1">{{ $menu['label'] }}</span>
                @if ($menuActive)
                    <span class="h-2 w-2 shrink-0 rounded-full bg-white/90"></span>
                @endif
            </button>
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
