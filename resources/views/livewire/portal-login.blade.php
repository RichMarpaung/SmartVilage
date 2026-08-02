<main
    x-data="{
        toastOpen: false,
        toastMessage: '',
        showToast(message) {
            this.toastMessage = message;
            this.toastOpen = true;
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => this.toastOpen = false, 4200);
        }
    }"
    x-on:login-failed.window="showToast($event.detail.message)"
    class="relative min-h-screen overflow-x-hidden text-stone-800 lg:h-screen lg:overflow-hidden"
>
    {{-- ===== Background desa full-screen ===== --}}
    <img
        src="{{ asset('images/village-hero.png') }}"
        alt="Balai desa dengan pengibaran bendera, persawahan terasering, dan pegunungan"
        class="absolute inset-0 -z-30 h-full w-full object-cover object-[72%_center] saturate-[1.08]"
    >
    {{-- Overlay "desa terhubung": node & garis sangat halus, hanya desktop --}}
    <svg aria-hidden="true" class="pointer-events-none absolute inset-0 -z-20 hidden h-full w-full opacity-[0.13] lg:block" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid slice" fill="none" stroke="#a7f3d0" stroke-width="1">
        <path d="M180 420 L340 300 L560 360 L700 250 L850 330" stroke-dasharray="4 6" />
        <path d="M340 300 L470 180 L700 250" stroke-dasharray="4 6" />
        @foreach ([[180, 420], [340, 300], [470, 180], [560, 360], [700, 250], [850, 330]] as [$cx, $cy])
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="4" fill="#a7f3d0" stroke="none">
                <animate attributeName="opacity" values="0.4;1;0.4" dur="3s" repeatCount="indefinite" begin="{{ $loop->index * 0.5 }}s" />
            </circle>
        @endforeach
    </svg>
    {{-- Wash desktop: cerahkan area teks kiri (horizontal), hanya di layar besar --}}
    <div class="absolute inset-0 -z-20 hidden bg-gradient-to-r from-[#eef3ea]/95 from-5% via-[#eef3ea]/55 via-42% to-transparent to-80% lg:block"></div>
    {{-- Wash mobile: tipis, supaya gambar desa tetap terlihat namun teks terbaca --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/55 via-white/15 to-white/35 lg:hidden"></div>
    {{-- Wash halus umum --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/20 via-transparent to-emerald-950/10 lg:from-white/40"></div>

    <div x-cloak x-show="toastOpen" x-transition.opacity.duration.200ms class="fixed right-4 top-4 z-50 w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-rose-200 bg-white px-4 py-3 text-rose-700 shadow-2xl shadow-rose-950/20 sm:right-6 sm:top-6">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600">
                <x-icon name="close" class="h-4 w-4" />
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-rose-800">Login gagal</p>
                <p class="mt-0.5 text-sm leading-5 text-rose-700" x-text="toastMessage"></p>
            </div>
            <button type="button" @click="toastOpen = false" class="ml-auto grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-lg text-rose-500 transition hover:bg-rose-50 hover:text-rose-700">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>
    </div>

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
                                <span class="relative flex h-2 w-2">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span>
                                </span>
                                Data tersinkron · {{ $villageSummary['updated_at'] }}
                            </p>
                        </div>
                    </div>
                    <div class="grid flex-1 grid-cols-2 gap-x-4 gap-y-4 sm:grid-cols-4 sm:border-l sm:border-white/15 sm:pl-6">
                        @foreach ($villageSummary['items'] as $summaryItem)
                            <div>
                                <p class="text-2xl font-bold tracking-tight tabular-nums"
                                   x-data="{ shown: 0, target: {{ $summaryItem['value'] }} }"
                                   x-init="const start = performance.now();
                                           const step = (t) => {
                                               const p = Math.min((t - start) / 900, 1);
                                               shown = Math.round(target * (1 - Math.pow(1 - p, 3)));
                                               if (p < 1) requestAnimationFrame(step);
                                           };
                                           requestAnimationFrame(step)"
                                   x-text="shown.toLocaleString('id-ID')">{{ number_format($summaryItem['value'], 0, ',', '.') }}</p>
                                <p class="text-xs text-emerald-100/75">{{ $summaryItem['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ KANAN: card putih login ============ --}}
        <aside class="animate-fade relative flex max-h-[calc(100dvh-2rem)] min-w-0 flex-col overflow-hidden rounded-[2.25rem] border border-white/80 bg-white/95 p-6 shadow-[0_40px_100px_-40px_rgba(6,78,59,0.45)] backdrop-blur-md sm:max-h-[calc(100dvh-3rem)] sm:p-7 lg:max-h-none lg:w-[520px] lg:shrink-0 lg:justify-center lg:rounded-l-[2.25rem] lg:rounded-r-none lg:border-0 lg:p-12 [animation-delay:0.1s]">
            {{-- Ornamen pohon desa di sudut kanan atas (identik dengan sebelumnya) --}}
            <img
                src="{{ asset('images/village-tree.png') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute right-0 top-0 h-56 w-56 max-w-none translate-x-[12%] select-none object-contain sm:h-64 sm:w-64"
            >

            <div class="relative shrink-0">
                <p class="flex items-center gap-2 text-sm font-semibold text-emerald-600">
                    <x-icon name="sun" class="h-4 w-4" />
                    {{ $greeting }} 👋
                </p>
                <h2 class="mt-1.5 text-[1.85rem] font-bold leading-tight tracking-tight text-stone-900 sm:text-[2rem]">Masuk ke Smart Village</h2>
                <p class="mt-1.5 max-w-sm text-sm leading-6 text-stone-500">Satu akun untuk semua layanan — sistem otomatis mengenali peran Anda.</p>
                <p class="mt-3 flex w-fit items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50/70 px-3 py-1 text-xs font-medium text-emerald-700"
                   x-data="{ now: '' , tick() { this.now = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }) + ' · ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); } }"
                   x-init="tick(); if (! $el._svClockTimer) $el._svClockTimer = setInterval(() => tick(), 1000)">
                    <x-icon name="clock" class="h-3.5 w-3.5" />
                    <span x-text="now"></span>
                </p>
            </div>

            <form data-login-form method="POST" action="{{ route('login.submit') }}" wire:submit="login" x-data="{ login: @entangle('login').live, password: @entangle('password').live, showPassword: false }" class="relative mt-8 space-y-4">
                @csrf

                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-stone-700">Email / Username / No. HP</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400">
                            <x-icon name="user" class="h-5 w-5" />
                        </span>
                        <input data-login-input wire:model.live="login" name="login" type="text" autocomplete="username" autofocus required minlength="3"
                               class="w-full rounded-2xl border border-stone-200 bg-white/80 py-3 pl-11 pr-4 text-stone-900 outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                    </div>
                    @error('login') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                </label>

                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-stone-700">Password</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400">
                            <x-icon name="lock" class="h-5 w-5" />
                        </span>
                        <input data-login-input wire:model.live="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="current-password" required
                               class="w-full rounded-2xl border border-stone-200 bg-white/80 py-3 pl-11 pr-12 text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                        <button type="button" x-on:click="showPassword = !showPassword" x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                class="absolute inset-y-0 right-3 my-auto grid h-8 w-8 cursor-pointer place-items-center rounded-full text-stone-400 transition hover:bg-stone-100 hover:text-stone-600">
                            <span x-show="!showPassword"><x-icon name="eye" class="h-5 w-5" /></span>
                            <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="h-5 w-5" /></span>
                        </button>
                    </div>
                    @error('password') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                </label>

                <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-stone-600">
                    <input wire:model="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 cursor-pointer rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    Ingat saya
                </label>

                @php
                    $loginIncomplete = trim($login) === '' || mb_strlen(trim($login)) < 3 || trim($password) === '';
                @endphp

                <button data-login-submit type="submit"
                        x-bind:disabled="login.trim().length < 3 || password.trim().length === 0"
                        x-bind:class="login.trim().length < 3 || password.trim().length === 0 ? 'cursor-not-allowed bg-stone-300 text-stone-500 shadow-none' : 'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105'"
                        wire:loading.attr="disabled"
                        wire:target="login"
                        @disabled($loginIncomplete)
                        @class([
                            'group mt-2 flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3.5 font-semibold transition duration-300 focus:outline-none focus:ring-4 focus:ring-emerald-200',
                            'cursor-not-allowed bg-stone-300 text-stone-500 shadow-none' => $loginIncomplete,
                            'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105' => ! $loginIncomplete,
                        ])>
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading.flex wire:target="login" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path></svg>
                        Memeriksa…
                    </span>
                    <x-icon name="arrow-right" class="h-5 w-5 transition duration-300 group-hover:translate-x-0.5" wire:loading.remove wire:target="login" />
                </button>
            </form>

            <p class="relative mt-5 flex items-center justify-center gap-1.5 text-xs text-stone-400">
                <x-icon name="lock" class="h-3.5 w-3.5" />
                Koneksi aman · Data warga dilindungi
            </p>
            <div class="relative mt-4 flex flex-wrap items-center justify-center gap-2">
                @foreach ([['icon' => 'bolt', 'label' => 'Surat online'], ['icon' => 'folder', 'label' => 'Arsip digital'], ['icon' => 'chart', 'label' => 'Data real-time']] as $capability)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50/60 px-3 py-1 text-xs font-semibold text-emerald-700">
                        <x-icon :name="$capability['icon']" class="h-3.5 w-3.5" />
                        {{ $capability['label'] }}
                    </span>
                @endforeach
            </div>
        </aside>
    </div>

    @once
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-login-form]').forEach((form) => {
                    const inputs = [...form.querySelectorAll('[data-login-input]')];
                    const submit = form.querySelector('[data-login-submit]');
                    const active = ['cursor-pointer', 'bg-gradient-to-br', 'from-emerald-500', 'to-emerald-600', 'text-white', 'shadow-lg', 'shadow-emerald-600/30', 'hover:-translate-y-0.5', 'hover:shadow-emerald-600/50', 'hover:brightness-105'];
                    const inactive = ['cursor-not-allowed', 'bg-stone-300', 'text-stone-500', 'shadow-none'];

                    const sync = () => {
                        const [login, password] = inputs;
                        const incomplete = login.value.trim().length < 3 || password.value.trim().length === 0;
                        submit.disabled = incomplete;
                        submit.classList.remove(...active, ...inactive);
                        submit.classList.add(...(incomplete ? inactive : active));
                    };

                    inputs.forEach((input) => input.addEventListener('input', sync));
                    sync();
                });
            });
        </script>
    @endonce
</main>
