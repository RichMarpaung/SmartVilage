<x-layouts.app :title="$selectedVillage ? 'Etalase UMKM Desa '.$selectedVillage->name : 'Etalase UMKM Desa — Mata KUAAT'">
    <div
        class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#dff5e5,_transparent_38%),linear-gradient(135deg,_#f7fbf5,_#eef7f1)]"
        x-data="{
            products: @js($productsJson),
            search: '',
            villageUid: @js($initialVillageUid),
            categoryId: '',
            stockFilter: '',
            featuredOnly: false,
            activeProduct: null,
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.products.filter(p => {
                    if (this.villageUid && p.village_uid !== this.villageUid) return false;
                    if (this.categoryId && p.category_id !== this.categoryId) return false;
                    if (this.stockFilter && p.stock_status !== this.stockFilter) return false;
                    if (this.featuredOnly && !p.is_featured) return false;
                    if (q && !p.search_blob.includes(q)) return false;
                    return true;
                });
            },
            resetFilters() {
                this.search = '';
                this.villageUid = '';
                this.categoryId = '';
                this.stockFilter = '';
                this.featuredOnly = false;
            }
        }"
        @keydown.escape.window="activeProduct = null"
    >
        {{-- Top Bar --}}
        <header class="sticky top-0 z-30 border-b border-white/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('umkm.storefront') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-mata-kuaat.jpeg') }}" alt="Logo Mata KUAAT" class="h-10 w-10 rounded-xl bg-white object-contain p-0.5 shadow-sm ring-1 ring-emerald-100">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700">Mata KUAAT · Ekonomi Desa</p>
                        <h1 class="text-base font-extrabold text-stone-900 sm:text-lg">Etalase Produk UMKM Desa</h1>
                    </div>
                </a>
                <div class="flex items-center gap-2">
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
            <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-amber-950 p-6 text-white shadow-xl shadow-emerald-950/15 sm:p-8">
                <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-amber-200">
                            <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                            Produk Resmi Terverifikasi Pemerintah Desa
                        </span>
                        <h2 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Belanja &amp; Dukung Produk Unggulan UMKM Desa{{ $selectedVillage ? ' '.$selectedVillage->name : '' }}
                        </h2>
                        <p class="mt-2 text-sm text-emerald-100/85">
                            Temukan olahan pangan lokal, kerajinan, hingga jasa warga desa yang telah terverifikasi desa. Hubungi pelaku UMKM langsung melalui WhatsApp tanpa perantara.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-emerald-200">UMKM Terverifikasi</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ number_format($businessCount, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-amber-200">Produk &amp; Jasa Aktif</p>
                            <p class="text-2xl font-extrabold tabular-nums text-amber-300">{{ number_format($productCount, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Filter Bar (100% Alpine JS — 0ms) --}}
            <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-4 shadow-lg shadow-emerald-950/5 sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <input type="search" x-model="search" placeholder="Cari keripik, abon, kopi, jasa, atau nama usaha..." class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="villageUid" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua Desa</option>
                        @foreach($villages as $v)
                            <option value="{{ $v['uid'] }}">Desa {{ $v['name'] }}</option>
                        @endforeach
                    </select>
                    <select x-model="categoryId" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua Kategori Produk</option>
                        @foreach($categories as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                    <select x-model="stockFilter" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua Ketersediaan</option>
                        <option value="AVAILABLE">Tersedia Sekarang</option>
                        <option value="PREORDER">Pre-Order</option>
                    </select>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 pt-3 text-xs">
                    <p class="text-stone-500">Menampilkan <strong class="text-stone-900" x-text="filtered.length"></strong> produk &amp; jasa UMKM</p>
                    <div class="flex items-center gap-3">
                        <label class="flex cursor-pointer items-center gap-1.5 font-bold text-amber-800">
                            <input type="checkbox" x-model="featuredOnly" class="h-3.5 w-3.5 rounded border-amber-300 text-amber-600">
                            <span>Hanya Produk Unggulan</span>
                        </label>
                        <button type="button" x-show="search || villageUid || categoryId || stockFilter || featuredOnly" @click="resetFilters()" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Filter</button>
                    </div>
                </div>
            </section>

            {{-- Grid Katalog Produk --}}
            <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <template x-for="item in filtered" :key="item.uid">
                    <article class="group flex flex-col overflow-hidden rounded-[1.6rem] border border-white/80 bg-white shadow-md shadow-emerald-950/5 transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="relative h-44 w-full overflow-hidden bg-gradient-to-br from-emerald-50 via-stone-50 to-amber-50">
                            <template x-if="item.photo_url">
                                <img :src="item.photo_url" :alt="item.name" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            </template>
                            <template x-if="!item.photo_url">
                                <div class="flex h-full w-full flex-col items-center justify-center p-4 text-center">
                                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white/90 text-emerald-600 shadow-xs"><x-icon name="spark" class="h-6 w-6" /></span>
                                    <span class="mt-2 text-[11px] font-bold uppercase tracking-wider text-emerald-800/70" x-text="item.category_name"></span>
                                </div>
                            </template>
                            <div class="absolute left-3 top-3 flex flex-wrap gap-1">
                                <span x-show="item.is_featured" class="rounded-full bg-amber-400 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-950 shadow-xs">Unggulan</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold shadow-xs" :class="item.stock_status === 'AVAILABLE' ? 'bg-emerald-600 text-white' : (item.stock_status === 'PREORDER' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-700')" x-text="item.stock_label"></span>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col p-4">
                            <div class="flex flex-wrap gap-1">
                                <span class="rounded-md bg-stone-100 px-2 py-0.5 text-[10px] font-bold text-stone-600" x-text="item.category_name"></span>
                                <template x-for="badge in item.legality_badges.slice(0, 3)" :key="badge">
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200/70" x-text="badge"></span>
                                </template>
                            </div>
                            <h3 class="mt-2 line-clamp-2 text-base font-bold text-stone-900" x-text="item.name"></h3>
                            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-700">
                                <span x-text="item.price_fmt"></span>
                                <span class="text-xs font-medium text-stone-400" x-text="'/ ' + item.unit"></span>
                            </p>
                            <p class="mt-1.5 line-clamp-2 text-xs text-stone-500" x-text="item.description || item.business_tagline || 'Produk lokal asli warga desa terverifikasi.'"></p>

                            <div class="mt-auto pt-4">
                                <div class="border-t border-stone-100 pt-3 text-xs">
                                    <p class="font-bold text-stone-800" x-text="item.business_name"></p>
                                    <p class="text-[11px] text-stone-400" x-text="'Desa ' + item.village_name + (item.hamlet_name ? ' · ' + item.hamlet_name : '')"></p>
                                </div>
                                <div class="mt-3 flex gap-2">
                                    <button type="button" @click="activeProduct = item" class="flex-1 cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Detail</button>
                                    <a x-show="item.whatsapp_url" :href="item.whatsapp_url" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-emerald-600 px-3 py-2 text-center text-xs font-bold text-white shadow-xs hover:bg-emerald-700">Pesan WA</a>
                                </div>
                            </div>
                        </div>
                    </article>
                </template>
            </section>

            {{-- Empty State --}}
            <section x-show="filtered.length === 0" x-cloak class="rounded-[1.8rem] border border-dashed border-stone-200 bg-white/90 p-12 text-center">
                <p class="text-base font-bold text-stone-800">Belum ada produk UMKM yang sesuai filter</p>
                <p class="mt-1 text-sm text-stone-500">Coba ubah kata kunci pencarian atau pilih desa/kategori lainnya.</p>
                <button type="button" @click="resetFilters()" class="mt-4 cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Tampilkan Semua Produk</button>
            </section>
        </main>

        {{-- Modal Detail Produk & Usaha --}}
        <div x-show="activeProduct" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/55 p-4 backdrop-blur-xs">
            <div @click.away="activeProduct = null" class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700" x-text="activeProduct?.category_name + ' · Desa ' + (activeProduct?.village_name || '')"></p>
                        <h3 class="mt-0.5 text-xl font-bold text-stone-900" x-text="activeProduct?.name"></h3>
                    </div>
                    <button type="button" @click="activeProduct = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
                </div>
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 text-sm">
                    <template x-if="activeProduct?.photo_url">
                        <img :src="activeProduct.photo_url" :alt="activeProduct.name" class="max-h-64 w-full rounded-2xl border border-stone-200 object-cover">
                    </template>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-2xl font-extrabold text-emerald-700">
                            <span x-text="activeProduct?.price_fmt"></span>
                            <span class="text-sm font-medium text-stone-400" x-text="'/ ' + (activeProduct?.unit || '')"></span>
                        </p>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200" x-text="activeProduct?.stock_label"></span>
                    </div>
                    <p class="text-stone-600" x-text="activeProduct?.description || 'Produk lokal warga desa yang telah diverifikasi oleh Pemerintah Desa.'"></p>

                    <div class="rounded-2xl border border-stone-100 bg-stone-50/80 p-4 text-xs">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Profil Pelaku UMKM</p>
                        <p class="mt-1 text-sm font-bold text-stone-900" x-text="activeProduct?.business_name"></p>
                        <p x-show="activeProduct?.business_tagline" class="mt-0.5 italic text-stone-500" x-text="activeProduct?.business_tagline"></p>
                        <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
                            <div><span class="text-stone-400">Alamat:</span> <strong class="text-stone-700" x-text="activeProduct?.business_address"></strong></div>
                            <div><span class="text-stone-400">Jam Buka:</span> <strong class="text-stone-700" x-text="activeProduct?.business_hours || 'Hubungi penjual'"></strong></div>
                        </div>
                        <div x-show="(activeProduct?.legality_badges || []).length > 0" class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span class="text-stone-400">Legalitas tercatat:</span>
                            <template x-for="b in (activeProduct?.legality_badges || [])" :key="b">
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800" x-text="b"></span>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a x-show="activeProduct?.whatsapp_url" :href="activeProduct?.whatsapp_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            Pesan via WhatsApp &rarr;
                        </a>
                        <a x-show="activeProduct?.maps_url" :href="activeProduct?.maps_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-bold text-sky-800 hover:bg-sky-100">
                            Buka Lokasi di Peta
                        </a>
                        <a x-show="activeProduct?.instagram_url" :href="activeProduct?.instagram_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl border border-pink-200 bg-pink-50 px-4 py-2.5 text-xs font-bold text-pink-800 hover:bg-pink-100" x-text="'Instagram ' + (activeProduct?.instagram_handle || '')"></a>
                        <a x-show="activeProduct?.marketplace_url" :href="activeProduct?.marketplace_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100">
                            Buka Toko Online
                        </a>
                    </div>
                </div>
                <div class="flex shrink-0 justify-end border-t border-stone-100 px-5 py-3.5">
                    <button type="button" @click="activeProduct = null" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
