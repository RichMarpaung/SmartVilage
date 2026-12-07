<x-layouts.app :title="$selectedVillage ? 'Wisata Desa '.$selectedVillage->name : 'Portal Wisata Desa — Mata KUAAT'">
    <div
        class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#d9f5ef,_transparent_38%),linear-gradient(135deg,_#f6fbfa,_#eef6f7)]"
        x-data="{
            destinations: @js($destinationsJson),
            search: '',
            villageUid: @js($initialVillageUid),
            categoryId: '',
            freeOnly: false,
            featuredOnly: false,
            activeDestination: null,
            activePhotoIndex: 0,
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.destinations.filter(d => {
                    if (this.villageUid && d.village_uid !== this.villageUid) return false;
                    if (this.categoryId && d.category_id !== this.categoryId) return false;
                    if (this.freeOnly && !d.is_free) return false;
                    if (this.featuredOnly && !d.is_featured) return false;
                    if (q && !d.search_blob.includes(q)) return false;
                    return true;
                });
            },
            openDestination(d) {
                this.activeDestination = d;
                this.activePhotoIndex = 0;
            },
            resetFilters() {
                this.search = '';
                this.villageUid = '';
                this.categoryId = '';
                this.freeOnly = false;
                this.featuredOnly = false;
            }
        }"
        @keydown.escape.window="activeDestination = null"
    >
        {{-- Top Bar --}}
        <header class="sticky top-0 z-30 border-b border-white/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('tourism.showcase') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-mata-kuaat.jpeg') }}" alt="Logo Mata KUAAT" class="h-10 w-10 rounded-xl bg-white object-contain p-0.5 shadow-sm ring-1 ring-teal-100">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-teal-700">Mata KUAAT · Pesona Desa</p>
                        <h1 class="text-base font-extrabold text-stone-900 sm:text-lg">Portal Pariwisata Desa</h1>
                    </div>
                </a>
                <div class="flex items-center gap-2">
                    <a href="{{ route('umkm.storefront') }}" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 sm:inline-flex">
                        Etalase UMKM
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            Kembali ke Portal &rarr;
                        </a>
                    @else
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                            Masuk Portal
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
            {{-- Hero Banner --}}
            <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-r from-emerald-950 via-teal-900 to-sky-950 p-6 text-white shadow-xl shadow-emerald-950/15 sm:p-8">
                <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-teal-200">
                            <span class="h-2 w-2 rounded-full bg-teal-300"></span>
                            Destinasi Resmi Terdata Pemerintah Desa
                        </span>
                        <h2 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Jelajahi Pesona Wisata &amp; Budaya Desa{{ $selectedVillage ? ' '.$selectedVillage->name : '' }}
                        </h2>
                        <p class="mt-2 text-sm text-teal-100/85">
                            Temukan destinasi alam, bahari, agrowisata, serta atraksi budaya lokal. Cek tarif tiket, fasilitas, arah Google Maps, dan hubungi Pokdarwis desa secara langsung.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-teal-200">Destinasi Buka</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ number_format($destinationCount, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-amber-200">Atraksi &amp; Wahana</p>
                            <p class="text-2xl font-extrabold tabular-nums text-amber-300">{{ number_format($attractionCount, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Filter Bar (0ms Alpine JS) --}}
            <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-4 shadow-lg shadow-emerald-950/5 sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <input type="search" x-model="search" placeholder="Cari pantai, air terjun, agrowisata, atau nama desa..." class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-stone-800 focus:border-teal-500 focus:bg-white focus:outline-none">
                    <select x-model="villageUid" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-teal-500 focus:outline-none">
                        <option value="">Semua Desa</option>
                        @foreach($villages as $v)
                            <option value="{{ $v['uid'] }}">Desa {{ $v['name'] }}</option>
                        @endforeach
                    </select>
                    <select x-model="categoryId" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-teal-500 focus:outline-none">
                        <option value="">Semua Kategori Wisata</option>
                        @foreach($categories as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50/60 px-3.5 py-2">
                        <label class="flex cursor-pointer items-center gap-1.5 text-xs font-bold text-stone-700">
                            <input type="checkbox" x-model="freeOnly" class="h-4 w-4 rounded border-stone-300 text-teal-600">
                            <span>Tiket Gratis</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-1.5 text-xs font-bold text-stone-700">
                            <input type="checkbox" x-model="featuredOnly" class="h-4 w-4 rounded border-stone-300 text-amber-500">
                            <span>Unggulan</span>
                        </label>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                    <span>Menampilkan <strong class="text-stone-900" x-text="filtered.length"></strong> destinasi wisata aktif</span>
                    <button type="button" @click="resetFilters()" class="font-bold text-teal-700 hover:underline">Reset Filter</button>
                </div>
            </section>

            {{-- Grid Destinasi --}}
            <section x-show="filtered.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="d in filtered" :key="d.uid">
                    <article class="group flex flex-col overflow-hidden rounded-[1.6rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                        <div class="relative aspect-[16/10] w-full overflow-hidden bg-gradient-to-br from-teal-50 to-sky-50">
                            <template x-if="d.cover_url">
                                <img :src="d.cover_url" :alt="d.name" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            </template>
                            <template x-if="!d.cover_url">
                                <div class="flex h-full w-full flex-col items-center justify-center text-teal-700/50">
                                    <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m3 17 6-6 4 4 8-8"/><path d="M17 7h4v4"/></svg>
                                    <span class="mt-1 text-xs font-semibold" x-text="d.category_name"></span>
                                </div>
                            </template>
                            <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                                <span class="rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-extrabold text-teal-800 shadow-sm" x-text="d.category_name"></span>
                                <template x-if="d.is_featured">
                                    <span class="rounded-full bg-amber-400 px-2.5 py-1 text-[10px] font-extrabold text-amber-950 shadow-sm">Unggulan</span>
                                </template>
                            </div>
                            <span class="absolute bottom-3 right-3 rounded-full bg-emerald-950/85 px-2.5 py-1 text-[11px] font-extrabold text-white backdrop-blur" x-text="d.ticket_label"></span>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-teal-700" x-text="'Desa ' + d.village_name"></p>
                            <h3 class="mt-1 text-base font-extrabold text-stone-900" x-text="d.name"></h3>
                            <p class="mt-1 line-clamp-2 text-xs text-stone-500" x-text="d.tagline || d.description || d.address"></p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <template x-for="f in d.facilities.slice(0, 4)" :key="f">
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-600" x-text="f"></span>
                                </template>
                            </div>

                            <div class="mt-auto flex items-center gap-2 pt-4">
                                <button type="button" @click="openDestination(d)" class="flex-1 rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-teal-800">
                                    Lihat Detail
                                </button>
                                <template x-if="d.maps_url">
                                    <a :href="d.maps_url" target="_blank" rel="noopener" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">
                                        Peta
                                    </a>
                                </template>
                            </div>
                        </div>
                    </article>
                </template>
            </section>

            {{-- Empty State --}}
            <section x-show="filtered.length === 0" x-cloak class="rounded-[1.7rem] border border-dashed border-stone-200 bg-white/90 p-12 text-center">
                <p class="text-base font-bold text-stone-900">Destinasi wisata tidak ditemukan</p>
                <p class="mt-1 text-sm text-stone-500">Coba ubah kata kunci pencarian atau reset filter wilayah/kategori.</p>
                <button type="button" @click="resetFilters()" class="mt-4 rounded-xl bg-teal-700 px-4 py-2 text-xs font-bold text-white hover:bg-teal-800">Tampilkan Semua Destinasi</button>
            </section>
        </main>

        {{-- Modal Detail Destinasi --}}
        <div x-show="activeDestination" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 p-4 backdrop-blur-sm" @click.self="activeDestination = null">
            <div x-show="activeDestination" class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-[1.75rem] bg-white shadow-2xl">
                <template x-if="activeDestination">
                    <div>
                        <div class="relative aspect-[16/9] w-full bg-stone-100">
                            <template x-if="activeDestination.photos.length > 0">
                                <img :src="activeDestination.photos[activePhotoIndex]?.url" :alt="activeDestination.name" class="h-full w-full object-cover">
                            </template>
                            <template x-if="activeDestination.photos.length === 0">
                                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-teal-50 to-sky-50 text-teal-700">
                                    <span class="text-sm font-bold" x-text="activeDestination.category_name"></span>
                                </div>
                            </template>
                            <button type="button" @click="activeDestination = null" class="absolute right-4 top-4 rounded-full bg-white/90 p-2 text-stone-700 shadow-md hover:bg-white">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>

                        <div class="space-y-5 p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-teal-700" x-text="activeDestination.category_name + ' · Desa ' + activeDestination.village_name"></p>
                                    <h3 class="mt-1 text-2xl font-extrabold text-stone-900" x-text="activeDestination.name"></h3>
                                    <p class="mt-1 text-sm text-stone-500" x-text="activeDestination.tagline"></p>
                                </div>
                                <div class="rounded-2xl bg-emerald-50 px-4 py-2 text-right">
                                    <p class="text-[11px] font-bold uppercase text-emerald-700">Tiket Masuk</p>
                                    <p class="text-lg font-extrabold text-emerald-900" x-text="activeDestination.ticket_label"></p>
                                </div>
                            </div>

                            <template x-if="activeDestination.photos.length > 1">
                                <div class="flex gap-2 overflow-x-auto pb-1">
                                    <template x-for="(ph, idx) in activeDestination.photos" :key="ph.url">
                                        <button type="button" @click="activePhotoIndex = idx" class="h-14 w-20 shrink-0 overflow-hidden rounded-xl border-2" :class="activePhotoIndex === idx ? 'border-teal-600' : 'border-transparent opacity-70'">
                                            <img :src="ph.url" :alt="ph.caption" class="h-full w-full object-cover">
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <p class="text-sm leading-relaxed text-stone-700" x-text="activeDestination.description || activeDestination.address"></p>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl bg-stone-50 p-3.5 text-xs">
                                    <p class="font-bold uppercase text-stone-400">Jam Operasional</p>
                                    <p class="mt-1 font-semibold text-stone-800" x-text="activeDestination.operating_hours"></p>
                                </div>
                                <div class="rounded-2xl bg-stone-50 p-3.5 text-xs">
                                    <p class="font-bold uppercase text-stone-400">Pengelola / Pokdarwis</p>
                                    <p class="mt-1 font-semibold text-stone-800" x-text="activeDestination.manager_name"></p>
                                </div>
                                <div class="rounded-2xl bg-stone-50 p-3.5 text-xs sm:col-span-2">
                                    <p class="font-bold uppercase text-stone-400">Alamat Lokasi</p>
                                    <p class="mt-1 font-semibold text-stone-800" x-text="activeDestination.address"></p>
                                    <template x-if="activeDestination.ticket_note">
                                        <p class="mt-1 text-stone-500" x-text="'Info tiket: ' + activeDestination.ticket_note"></p>
                                    </template>
                                </div>
                            </div>

                            <template x-if="activeDestination.attractions.length > 0">
                                <div>
                                    <p class="text-xs font-bold uppercase text-stone-400">Atraksi &amp; Daya Tarik</p>
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        <template x-for="attr in activeDestination.attractions" :key="attr.name">
                                            <div class="rounded-xl border border-stone-200 p-3 text-xs">
                                                <p class="font-bold text-stone-900" x-text="attr.name"></p>
                                                <p class="text-[11px] font-semibold text-teal-700" x-text="attr.type_label"></p>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="flex flex-wrap gap-2 pt-2">
                                <template x-if="activeDestination.whatsapp_url">
                                    <a :href="activeDestination.whatsapp_url" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">
                                        Hubungi Pengelola (WhatsApp)
                                    </a>
                                </template>
                                <template x-if="activeDestination.maps_url">
                                    <a :href="activeDestination.maps_url" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-xs font-bold text-stone-800 hover:bg-stone-50">
                                        Petunjuk Arah Google Maps
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.app>
