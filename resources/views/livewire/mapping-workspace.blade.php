<div
    class="space-y-6"
    x-data="{
        activeTab: @js($activeTab),
        loaded: @js($loadedTabs),
        descriptions: @js(collect($tabs)->mapWithKeys(fn ($t, $k) => [$k => $t['description']])->all()),
        selectTab(key) {
            this.activeTab = key;
            if (!this.loaded.includes(key)) {
                this.loaded.push(key);
                this.$wire.loadTab(key);
            }
            this.$nextTick(() => setTimeout(() => window.dispatchEvent(new Event('resize')), 120));
        }
    }"
>
    {{-- Header & Navigasi Tab Pemetaan Terpadu (0ms JS + CSS untuk tab yang sudah dimuat) --}}
    <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
        <div>
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">
                Pusat Pemetaan Spasial &amp; GIS
            </span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-stone-900">Pemetaan &amp; GIS</h2>
            <p class="mt-1 max-w-3xl text-sm leading-6 text-stone-500" x-text="descriptions[activeTab] || ''"></p>
        </div>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
            @foreach ($tabs as $tabKey => $tabMeta)
                <button
                    type="button"
                    @click="selectTab('{{ $tabKey }}')"
                    :class="activeTab === '{{ $tabKey }}' ? 'border-transparent bg-emerald-600 text-white shadow-sm shadow-emerald-700/20' : 'border-stone-200 bg-stone-50 text-stone-600 hover:border-emerald-200 hover:bg-emerald-50/60 hover:text-emerald-800'"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition"
                >
                    <x-icon :name="$tabMeta['icon']" class="h-3.5 w-3.5" />
                    <span>{{ $tabMeta['label'] }}</span>
                </button>
            @endforeach
        </div>
    </section>

    {{-- Konten Tab: Lazy-load sekali saja, pindah antar tab yang sudah dimuat 100% CSS x-show (0ms, tanpa request server) --}}
    @if (isset($tabs['map_unified']))
        <div x-show="activeTab === 'map_unified'" x-cloak>
            @if (in_array('map_unified', $loadedTabs, true))
                <livewire:village-unified-gis :embedded="true" :key="'mapping-unified-gis'" />
            @else
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-10 text-center text-sm text-stone-500 shadow-lg">Memuat WebGIS Tematik Desa...</div>
            @endif
        </div>
    @endif

    @if (isset($tabs['map_families']))
        <div x-show="activeTab === 'map_families'" x-cloak>
            @if (in_array('map_families', $loadedTabs, true))
                <livewire:population-gis :key="'mapping-population-gis'" />
            @else
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-10 text-center text-sm text-stone-500 shadow-lg">Memuat Pemetaan Alamat KK...</div>
            @endif
        </div>
    @endif

    @if (isset($tabs['map_health']))
        <div x-show="activeTab === 'map_health'" x-cloak>
            @if (in_array('map_health', $loadedTabs, true))
                <livewire:health-facilities-map :key="'mapping-health-facilities'" />
            @else
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-10 text-center text-sm text-stone-500 shadow-lg">Memuat Pemetaan Faskes &amp; Puskesmas...</div>
            @endif
        </div>
    @endif

    @if (isset($tabs['map_village_areas']))
        <div x-show="activeTab === 'map_village_areas'" x-cloak>
            @if (in_array('map_village_areas', $loadedTabs, true))
                <livewire:village-area-maps :embedded="true" :key="'mapping-village-areas'" />
            @else
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-10 text-center text-sm text-stone-500 shadow-lg">Memuat Peta Wilayah &amp; Dusun/RT...</div>
            @endif
        </div>
    @endif

    @if (isset($tabs['map_master']))
        <div x-show="activeTab === 'map_master'" x-cloak>
            @if (in_array('map_master', $loadedTabs, true))
                <livewire:master-gis :key="'mapping-master-gis'" />
            @else
                <div class="rounded-[1.7rem] border border-white/80 bg-white/95 p-10 text-center text-sm text-stone-500 shadow-lg">Memuat Master GIS Batas...</div>
            @endif
        </div>
    @endif
</div>
