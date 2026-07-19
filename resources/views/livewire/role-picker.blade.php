<main class="relative min-h-screen overflow-x-hidden text-stone-800 lg:h-screen lg:overflow-hidden">
    {{-- ===== Background desa full-screen ===== --}}
    <img
        src="{{ asset('images/village-hero.png') }}"
        alt="Balai desa dengan pengibaran bendera, persawahan terasering, dan pegunungan"
        class="absolute inset-0 -z-30 h-full w-full object-cover object-[72%_center] saturate-[1.08]"
    >
    {{-- Wash desktop: cerahkan area teks kiri (horizontal), hanya di layar besar --}}
    <div class="absolute inset-0 -z-20 hidden bg-gradient-to-r from-[#eef3ea]/95 from-5% via-[#eef3ea]/55 via-42% to-transparent to-80% lg:block"></div>
    {{-- Wash mobile: tipis, supaya gambar desa tetap terlihat namun teks terbaca --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/55 via-white/15 to-white/35 lg:hidden"></div>
    {{-- Wash halus umum --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/20 via-transparent to-emerald-950/10 lg:from-white/40"></div>

    <div class="relative flex min-h-screen w-full flex-col gap-6 p-4 sm:p-6 lg:h-screen lg:flex-row lg:items-stretch lg:gap-0 lg:py-6 lg:px-0">

        {{-- ============ KIRI: konten di atas gambar ============ --}}
        <div class="flex min-w-0 flex-1 flex-col justify-between gap-6 lg:gap-4 lg:py-4 lg:pl-10 lg:pr-8 xl:pl-14">
            {{-- Brand --}}
            <div class="animate-fade flex w-fit items-center gap-3 rounded-full border border-white/70 bg-white/80 py-2 pl-2 pr-5 shadow-lg shadow-emerald-950/5 backdrop-blur">
                <div class="grid h-10 w-10 place-items-center rounded-full bg-emerald-600 text-white shadow-sm">
                    <x-icon name="sprout" class="h-5 w-5" />
                </div>
                <div class="leading-tight">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Smart Village</p>
                    <p class="text-xs text-stone-500">Desa digital untuk semua warga</p>
                </div>
            </div>

            {{-- Headline --}}
            <div class="animate-fade [animation-delay:0.08s]">
                <p class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-[0.2em] text-emerald-700">
                    <x-icon name="leaf" class="h-4 w-4" />
                    Portal Digital Desa
                </p>
                <h1 class="max-w-xl text-pretty text-4xl font-bold leading-[1.08] tracking-tight text-emerald-950 sm:text-5xl lg:text-[3.3rem]">
                    Desa yang rapi, hangat, dan selalu dekat dengan warganya.
                </h1>
                <p class="mt-4 max-w-md text-base leading-7 text-stone-700">
                    Satu pintu untuk layanan warga, data desa, dan pantauan wilayah —
                    <span class="font-semibold text-emerald-900">cepat, ramah, dan selalu dalam genggaman.</span>
                </p>
            </div>

            {{-- Kartu fitur + statistik --}}
            <div class="animate-fade [animation-delay:0.16s]">
                {{-- Bar statistik desa --}}
                <div class="flex flex-col gap-5 rounded-2xl bg-emerald-900/88 p-5 text-white shadow-xl shadow-emerald-950/20 backdrop-blur-md sm:flex-row sm:items-center sm:gap-6">
                    <div class="flex items-start gap-3 sm:w-56 sm:shrink-0">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/15">
                            <x-icon name="building" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="font-semibold">Sekilas Desa</p>
                            <p class="text-xs leading-snug text-emerald-100/75">Akumulasi seluruh desa terdaftar.</p>
                            <p class="mt-2 flex items-center gap-1.5 text-[0.7rem] text-emerald-100/70">
                                <x-icon name="calendar" class="h-3.5 w-3.5" />
                                Diperbarui {{ $villageSummary['updated_at'] }}
                            </p>
                        </div>
                    </div>
                    <div class="grid flex-1 grid-cols-2 gap-x-4 gap-y-4 sm:grid-cols-4 sm:border-l sm:border-white/15 sm:pl-6">
                        @foreach ($villageSummary['items'] as $summaryItem)
                            <div>
                                <p class="text-2xl font-bold tracking-tight tabular-nums">{{ number_format($summaryItem['value'], 0, ',', '.') }}</p>
                                <p class="text-xs text-emerald-100/75">{{ $summaryItem['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ KANAN: card putih pilih peran ============ --}}
        <aside class="animate-fade relative flex max-h-[calc(100dvh-2rem)] min-w-0 flex-col overflow-hidden rounded-[2.25rem] border border-white/80 bg-white/95 p-6 shadow-[0_40px_100px_-40px_rgba(6,78,59,0.45)] backdrop-blur-md sm:max-h-[calc(100dvh-3rem)] sm:p-7 lg:max-h-none lg:w-[600px] lg:shrink-0 lg:rounded-l-[2.25rem] lg:rounded-r-none lg:border-0 lg:p-12 [animation-delay:0.1s]">
            {{-- Ornamen pohon desa di sudut kanan atas; digeser ke kanan agar tangkai mepet ke tepi --}}
            <img
                src="{{ asset('images/village-tree.png') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute right-0 top-0 h-56 w-56 max-w-none translate-x-[12%] select-none object-contain sm:h-64 sm:w-64"
            >

            <div class="relative shrink-0">
                <p class="flex items-center gap-2 text-sm font-semibold text-emerald-600">
                    <x-icon name="sun" class="h-4 w-4" />
                    Selamat datang
                </p>
                <h2 class="mt-1.5 text-[1.85rem] font-bold leading-tight tracking-tight text-stone-900 sm:text-[2rem]">Masuk sebagai</h2>
                <p class="mt-1.5 max-w-sm text-sm leading-6 text-stone-500">Pilih peran Anda — setiap peran punya menu dan data yang disesuaikan.</p>
            </div>

            {{-- Pencarian filter peran --}}
            <x-filter.search wire:model.live.debounce.250ms="search" placeholder="Cari peran…" label="Cari peran" wrapper-class="mt-6 shrink-0">
                @if ($search !== '')
                    <x-slot:after><button type="button" wire:click="$set('search', '')" aria-label="Hapus pencarian" class="absolute inset-y-0 right-3 my-auto grid h-6 w-6 cursor-pointer place-items-center rounded-full text-stone-400 transition hover:bg-stone-100 hover:text-stone-600">✕</button></x-slot:after>
                @endif
            </x-filter.search>

            {{-- Hanya grid ini yang scroll; header & pencarian tetap diam.
                 -mx-4 px-4 memberi ruang bayangan kartu supaya tidak terpotong kiri/kanan oleh clip overflow. --}}
            <div class="relative -mx-4 mt-1 min-h-0 flex-1 overflow-y-auto px-4 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-emerald-200 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar]:w-1.5">
            {{-- py-3: beri ruang atas/bawah agar kartu yang terangkat saat hover tidak terpotong oleh clip scroll --}}
            <div class="stagger grid grid-cols-2 gap-3 py-3">
                @forelse ($filteredRoles as $key => $role)
                    {{-- Tile vertikal (grid 2 kolom) --}}
                    <button
                        type="button"
                        wire:key="role-{{ $key }}"
                        wire:click="selectRole('{{ $key }}')"
                        wire:loading.attr="disabled"
                        x-data="{ open: false }"
                        class="group relative flex cursor-pointer flex-col overflow-hidden rounded-[1.4rem] border border-emerald-200 bg-gradient-to-br from-white to-emerald-50/60 p-4 text-left shadow-sm ring-1 ring-emerald-500/40 transition duration-300 hover:-translate-y-1.5 hover:ring-emerald-500 hover:shadow-[0_22px_45px_-18px_rgba(6,78,59,0.4)] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-60"
                    >
                        <div class="relative flex items-start justify-between">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/25 transition duration-300 group-hover:scale-105 group-hover:shadow-emerald-600/45">
                                <x-icon :name="$role['icon']" class="h-6 w-6" />
                            </span>
                            <span class="flex items-center gap-1.5">
                                {{-- Tombol info cakupan role (tekan untuk buka; tidak ikut memilih peran) --}}
                                <span
                                    role="button"
                                    tabindex="0"
                                    aria-label="Lihat role dalam cakupan {{ $role['label'] }}"
                                    x-on:click.stop.prevent="open = !open"
                                    x-on:keydown.enter.stop.prevent="open = !open"
                                    x-on:keydown.space.stop.prevent="open = !open"
                                    x-bind:class="open ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white/80 text-emerald-600 ring-emerald-200'"
                                    class="grid h-8 w-8 shrink-0 cursor-pointer place-items-center rounded-full ring-1 backdrop-blur transition duration-300 hover:bg-emerald-600 hover:text-white hover:ring-emerald-600"
                                >
                                    <x-icon name="info" class="h-4 w-4" />
                                </span>
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/80 text-emerald-600 ring-1 ring-emerald-200 backdrop-blur transition duration-300 group-hover:bg-emerald-600 group-hover:text-white group-hover:ring-emerald-600">
                                    <x-icon name="arrow-right" class="h-4 w-4 transition duration-300 group-hover:translate-x-0.5" />
                                </span>
                            </span>
                        </div>
                        <span class="relative mt-3.5 block text-base font-bold tracking-tight text-stone-900">{{ $role['label'] }}</span>
                        <span class="relative mt-1 block text-xs leading-5 text-stone-500">{{ $role['subtitle'] }}</span>
                        <span class="relative mt-3 inline-flex items-center gap-1.5 self-start rounded-full border border-emerald-100 bg-white/70 px-2.5 py-1 text-[0.7rem] font-semibold text-emerald-700 backdrop-blur">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                            {{ $role['stats'] }}
                        </span>

                        {{-- Panel cakupan role (mengembang di dalam kartu; span-block agar valid di dalam button) --}}
                        <span x-show="open" x-transition x-cloak class="relative mt-3 block">
                            <span class="block rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3">
                                <span class="flex items-center gap-1.5 text-[0.65rem] font-bold uppercase tracking-[0.12em] text-emerald-700">
                                    <x-icon name="users" class="h-3.5 w-3.5" />
                                    Role dalam cakupan
                                </span>
                                <span class="mt-2 grid gap-1">
                                    @foreach ($role['scope'] as $scopeItem)
                                        <span class="flex items-start gap-1.5 text-xs font-medium leading-5 text-stone-600">
                                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                                            {{ $scopeItem }}
                                        </span>
                                    @endforeach
                                </span>
                            </span>
                        </span>
                    </button>
                @empty
                    <div class="col-span-2 flex flex-col items-center gap-2 rounded-2xl border border-dashed border-stone-200 bg-stone-50/60 px-4 py-10 text-center">
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-stone-100 text-stone-400">
                            <x-icon name="search" class="h-5 w-5" />
                        </span>
                        <p class="text-sm text-stone-500">Tidak ada peran cocok dengan “<span class="font-semibold text-stone-700">{{ $search }}</span>”.</p>
                    </div>
                @endforelse
            </div>
            </div>

        </aside>
    </div>
</main>
