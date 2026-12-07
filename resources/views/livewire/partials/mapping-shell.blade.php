@php
    $mappingTabs = \App\Livewire\MappingWorkspace::tabsFor(auth()->user());
    abort_unless($mappingTabs !== [], 403);

    $requestedTab = $activePage === 'mapping'
        ? (string) request()->query('tab', '')
        : $activePage;

    $currentMappingTab = ($requestedTab !== '' && isset($mappingTabs[$requestedTab]))
        ? $requestedTab
        : (string) array_key_first($mappingTabs);

    $currentTabMeta = $mappingTabs[$currentMappingTab];
@endphp

<div class="space-y-6">
    {{-- Header & Navigasi Tab Pemetaan Terpadu (Pure Blade + wire:navigate.hover — tanpa wrapper Livewire bersarang) --}}
    <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div>
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                Pusat Pemetaan Spasial &amp; GIS
            </span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Pemetaan &amp; GIS</h2>
            <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500">{{ $currentTabMeta['description'] }}</p>
        </div>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
            @foreach ($mappingTabs as $tabKey => $tabMeta)
                @php
                    $isCurrentTab = $currentMappingTab === $tabKey;
                    $tabUrl = \App\Support\PortalPages::url($tabKey === 'map_unified' ? 'mapping' : $tabKey);
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    wire:navigate.hover
                    class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition {{ $isCurrentTab ? 'border-transparent bg-emerald-600 text-white shadow-sm shadow-emerald-700/20' : 'border-stone-200 bg-stone-50 text-stone-600 hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-800' }}"
                >
                    <x-icon :name="$tabMeta['icon']" class="h-3.5 w-3.5" />
                    <span>{{ $tabMeta['label'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Hanya 1 modul peta yang dimuat per halaman (tidak menumpuk peta Leaflet & komponen Livewire) --}}
    @if ($currentMappingTab === 'map_unified')
        <livewire:village-unified-gis :embedded="true" :key="'mapping-unified-gis'" />
    @elseif ($currentMappingTab === 'map_families')
        <livewire:population-gis :key="'mapping-population-gis'" />
    @elseif ($currentMappingTab === 'map_health')
        <livewire:health-facilities-map :key="'mapping-health-facilities'" />
    @elseif ($currentMappingTab === 'map_village_areas')
        <livewire:village-area-maps :embedded="true" :key="'mapping-village-areas'" />
    @elseif ($currentMappingTab === 'map_master')
        <livewire:master-gis :key="'mapping-master-gis'" />
    @endif
</div>
