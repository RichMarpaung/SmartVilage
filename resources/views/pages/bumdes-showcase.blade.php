<x-layouts.app :title="$selectedVillage ? 'Etalase BUMDes '.$selectedVillage->name : 'Etalase BUMDes — Mata KUAAT'">
    <div
        class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#d9f5e8,_transparent_38%),linear-gradient(135deg,_#f6fbf8,_#eef6f2)]"
        x-data="{
            products: @js($productsJson),
            search: '',
            villageUid: @js($initialVillageUid),
            typeFilter: '',
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.products.filter(p => {
                    if (this.villageUid && p.village_uid !== this.villageUid) return false;
                    if (this.typeFilter && p.type !== this.typeFilter) return false;
                    if (q && !p.search_blob.includes(q)) return false;
                    return true;
                });
            },
            resetFilters() {
                this.search = '';
                this.villageUid = '';
                this.typeFilter = '';
            }
        }"
    >
        <header class="sticky top-0 z-30 border-b border-white/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ route('bumdes.showcase') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-mata-kuaat.jpeg') }}" alt="Logo Mata KUAAT" class="h-10 w-10 rounded-xl bg-white object-contain p-0.5 shadow-sm ring-1 ring-emerald-100">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700">Mata KUAAT · Ekonomi Desa</p>
                        <h1 class="text-base font-extrabold text-stone-900 sm:text-lg">Etalase Produk &amp; Jasa BUMDes</h1>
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
            <section class="relative overflow-hidden rounded-[2rem] bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 p-6 text-white shadow-xl shadow-emerald-950/15 sm:p-8">
                <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold text-emerald-200">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            Badan Usaha Milik Desa Resmi (PP No. 11/2021)
                        </span>
                        <h2 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Belanja Produk &amp; Layanan Resmi BUMDes{{ $selectedVillage ? ' Desa '.$selectedVillage->name : '' }}
                        </h2>
                        <p class="mt-2 text-sm text-emerald-100/85">
                            Dukung kemandirian ekonomi desa dan kontribusi PADes dengan bertransaksi langsung bersama unit usaha BUMDes resmi.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-emerald-200">BUMDes Aktif</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ number_format($bumdesCount, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                            <p class="text-[11px] font-semibold text-amber-200">Produk &amp; Layanan</p>
                            <p class="text-2xl font-extrabold tabular-nums text-amber-300">{{ number_format($productCount, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-4 shadow-lg shadow-emerald-950/5 sm:p-5">
                <div class="grid gap-3 sm:grid-cols-3">
                    <input type="search" x-model="search" placeholder="Cari beras, pupuk, air bersih, sewa alat, atau nama BUMDes..." class="w-full rounded-xl border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="villageUid" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua Desa</option>
                        @foreach($villages as $v)
                            <option value="{{ $v['uid'] }}">Desa {{ $v['name'] }}</option>
                        @endforeach
                    </select>
                    <select x-model="typeFilter" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua Jenis (Barang &amp; Jasa)</option>
                        <option value="GOODS">Barang Dagang</option>
                        <option value="SERVICE">Layanan / Jasa</option>
                    </select>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                    <span>Menampilkan <strong class="text-stone-900" x-text="filtered.length"></strong> produk &amp; layanan BUMDes</span>
                    <button type="button" @click="resetFilters()" class="font-bold text-emerald-700 hover:underline">Reset Filter</button>
                </div>
            </section>

            <section x-show="filtered.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="p in filtered" :key="p.uid">
                    <article class="flex flex-col rounded-[1.6rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 transition hover:-translate-y-0.5 hover:shadow-xl">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-extrabold text-emerald-700 ring-1 ring-emerald-100" x-text="p.type_label + ' · ' + p.unit_name"></span>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="p.in_stock ? 'bg-sky-50 text-sky-700' : 'bg-stone-100 text-stone-500'" x-text="p.stock_fmt"></span>
                        </div>
                        <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-stone-400" x-text="p.bumdes_name + ' · Desa ' + p.village_name"></p>
                        <h3 class="mt-1 text-base font-extrabold text-stone-900" x-text="p.name"></h3>
                        <p class="mt-2 text-xl font-extrabold text-emerald-700 tabular-nums" x-text="p.price_fmt + ' / ' + p.unit"></p>
                        <p class="mt-1 text-xs text-stone-500" x-text="p.address"></p>
                        <div class="mt-auto pt-4">
                            <template x-if="p.whatsapp_url">
                                <a :href="p.whatsapp_url" target="_blank" rel="noopener" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">
                                    Hubungi BUMDes (WhatsApp)
                                </a>
                            </template>
                        </div>
                    </article>
                </template>
            </section>

            <section x-show="filtered.length === 0" x-cloak class="rounded-[1.7rem] border border-dashed border-stone-200 bg-white/90 p-12 text-center">
                <p class="text-base font-bold text-stone-900">Produk atau layanan tidak ditemukan</p>
                <p class="mt-1 text-sm text-stone-500">Coba kata kunci lain atau reset filter.</p>
                <button type="button" @click="resetFilters()" class="mt-4 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Tampilkan Semua</button>
            </section>
        </main>
    </div>
</x-layouts.app>
