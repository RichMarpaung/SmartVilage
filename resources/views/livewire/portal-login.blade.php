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
    class="relative min-h-screen overflow-x-hidden text-stone-800"
>
    {{-- ===== Background desa full-screen (Ken Burns: zoom pelan bolak-balik) ===== --}}
    <div class="absolute inset-0 -z-30 overflow-hidden">
        <img
            src="{{ asset('images/village-hero.png') }}"
            alt="Balai desa dengan pengibaran bendera, persawahan terasering, dan pegunungan"
            class="animate-kenburns h-full w-full object-cover object-[72%_center] origin-[60%_45%] saturate-[1.15]"
        >
    </div>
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
    {{-- Wash desktop: kuat hanya di belakang headline kiri, berhenti sebelum tengah layar --}}
    <div class="absolute inset-0 -z-20 hidden bg-gradient-to-r from-[#eef3ea]/90 from-0% via-[#eef3ea]/35 via-30% to-transparent to-55% lg:block"></div>
    {{-- Wash mobile: tipis, supaya gambar desa tetap terlihat namun teks terbaca --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/55 via-white/15 to-white/35 lg:hidden"></div>
    {{-- Wash halus umum --}}
    <div class="absolute inset-0 -z-20 bg-gradient-to-b from-white/20 via-transparent to-emerald-950/10 lg:from-white/20"></div>
    {{-- Scrim bawah: terangkan tepi bawah foto agar statistik hijau gelap tetap terbaca --}}
    <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-20 h-[26rem] bg-gradient-to-t from-[#eef3ea]/90 via-[#eef3ea]/45 to-transparent lg:h-60 lg:from-[#eef3ea]/80 lg:via-[#eef3ea]/35"></div>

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

    <div class="relative flex min-h-screen w-full flex-col gap-6 p-4 sm:p-6 lg:min-h-screen lg:flex-row lg:items-stretch lg:gap-0 lg:py-5 lg:px-0">

        {{-- ============ KIRI: konten di atas gambar ============ --}}
        <div class="flex min-w-0 flex-1 flex-col justify-between gap-6 lg:gap-4 lg:py-4 lg:pl-10 lg:pr-8 xl:pl-14">
            {{-- Brand --}}
            <div class="animate-rise flex w-fit items-center gap-3.5 rounded-3xl border border-white/80 bg-white/90 py-2 pl-2.5 pr-6 shadow-lg shadow-emerald-950/5 backdrop-blur">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white p-1 shadow-sm ring-1 ring-emerald-100 sm:h-20 sm:w-20">
                    <img
                        src="{{ asset('images/logo_mateng.png') }}"
                        alt="Logo Kabupaten Mamuju Tengah"
                        class="h-full w-full object-contain"
                    >
                </div>
                <div class="leading-tight">
                    <p class="text-base font-extrabold uppercase tracking-[0.14em] text-emerald-900 sm:text-lg">Mata KUAAT</p>
                    <p class="text-xs font-semibold text-stone-600 sm:text-sm">Mamuju Tengah</p>
                </div>
            </div>

            {{-- Headline --}}
            <div class="animate-rise [animation-delay:0.08s]">
                <p class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">
                    <x-icon name="leaf" class="h-4 w-4" />
                    Portal Digital Desa
                </p>
                <h1 class="max-w-3xl font-extrabold uppercase tracking-[-0.03em]" style="font-size: clamp(3.35rem, 5.8vw, 5.75rem); line-height: 0.96; font-weight: 800; filter: drop-shadow(0 3px 14px rgba(255, 255, 255, 0.75));">
                    <span style="display: inline-block; background: linear-gradient(180deg, #064e3b 0%, #022c22 100%); -webkit-background-clip: text; background-clip: text; color: transparent; -webkit-text-stroke: 2px #033d29; paint-order: stroke fill;">MATA</span>
                    <span style="display: inline-block; background: linear-gradient(180deg, #1b8c29 0%, #0f5f1d 100%); -webkit-background-clip: text; background-clip: text; color: transparent; -webkit-text-stroke: 2px #146e21; paint-order: stroke fill;">KUAAT</span>
                </h1>
                <p class="mt-2 font-extrabold italic tracking-tight text-emerald-950" style="font-size: clamp(2.15rem, 3.3vw, 3.25rem); line-height: 1.08; font-weight: 800; text-shadow: 0 2px 12px rgba(255, 255, 255, 0.75);">
                    Sinergi Desa Digital
                </p>
                <div class="mt-3.5 h-2 w-44 rounded-full shadow-sm sm:w-56" style="background: linear-gradient(90deg, #b87d14 0%, #f3d060 50%, #c68a18 100%);"></div>
                <p class="mt-4 max-w-2xl text-xl font-semibold italic leading-relaxed text-emerald-950 sm:text-2xl" style="text-shadow: 0 1px 10px rgba(255, 255, 255, 0.85);">
                    <strong class="font-extrabold">K</strong>olaboratif,
                    <strong class="font-extrabold">U</strong>nggul,
                    <strong class="font-extrabold">A</strong>daptif,
                    <strong class="font-extrabold">A</strong>kuntabel,
                    <strong class="font-extrabold">T</strong>erintegrasi.
                </p>
            </div>

            {{-- Statistik desa (desktop): menyatu di atas foto, tanpa kartu --}}
            <div class="animate-rise hidden lg:block [animation-delay:0.16s]">
                @include('livewire.partials.village-stats')
            </div>
        </div>

        {{-- ============ KANAN: card putih login ============ --}}
        <aside
            x-on:login-failed.window="window.matchMedia('(prefers-reduced-motion: reduce)').matches || $el.animate(
                [{ transform: 'translateX(0)' }, { transform: 'translateX(-9px)' }, { transform: 'translateX(7px)' }, { transform: 'translateX(-5px)' }, { transform: 'translateX(3px)' }, { transform: 'translateX(0)' }],
                { duration: 450, easing: 'ease-in-out' }
            )"
            class="animate-card-in relative flex min-w-0 flex-col overflow-hidden rounded-[2.25rem] border border-white/70 bg-white/85 p-6 shadow-[0_40px_100px_-40px_rgba(6,78,59,0.55)] backdrop-blur-xl sm:p-7 lg:mr-10 lg:w-[460px] lg:shrink-0 lg:self-center lg:px-9 lg:py-7 xl:mr-14 [animation-delay:0.15s]">
            {{-- Ornamen pohon desa di sudut kanan atas (identik dengan sebelumnya) --}}
            <img
                src="{{ asset('images/village-tree.png') }}"
                alt=""
                aria-hidden="true"
                class="animate-leaf-sway pointer-events-none absolute right-0 top-0 h-56 w-56 max-w-none origin-top-right translate-x-[12%] select-none object-contain sm:h-64 sm:w-64"
            >

            {{-- Lapisan hangat: gradient tipis + glow lembut (pola kartu login lama) --}}
            <span class="pointer-events-none absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-emerald-50/70"></span>
            <span class="pointer-events-none absolute -left-14 top-24 h-40 w-40 rounded-full bg-emerald-400/15 blur-3xl"></span>
            <span class="pointer-events-none absolute -bottom-14 -right-10 h-44 w-44 rounded-full bg-amber-300/20 blur-3xl"></span>

            <div class="relative mx-auto w-full max-w-sm shrink-0">
                <div class="mb-3.5 flex w-fit max-w-full items-center overflow-hidden rounded-2xl border border-emerald-100/80 bg-white px-3.5 py-2 shadow-md shadow-emerald-950/10">
                    <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo Mata KUAAT" class="h-14 w-auto max-w-full object-contain sm:h-16">
                </div>
                <h2 class="text-[1.7rem] font-bold leading-tight tracking-tight text-stone-900 sm:text-[1.85rem]">Masuk</h2>
                <p class="mt-1 text-sm leading-5 text-stone-500">Satu akun untuk semua layanan — sistem otomatis mengenali peran Anda.</p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" wire:submit="authenticate" x-data="{ login: @js($login), password: @js($password), captcha: @js($captcha), showPassword: false }" x-on:captcha-refreshed.window="captcha = ''" class="relative mx-auto mt-5 w-full max-w-sm space-y-3">
                @csrf

                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold text-stone-700">Email / Username / No. HP</span>
                    <div class="group relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 transition-colors duration-300 group-focus-within:text-emerald-600">
                            <x-icon name="user" class="h-5 w-5" />
                        </span>
                        <input wire:model="login" x-model="login" name="login" type="text" autocomplete="username" autofocus required minlength="3"
                               class="w-full rounded-2xl border border-stone-200 bg-stone-50/80 py-2.5 pl-11 pr-4 text-stone-900 outline-none transition hover:border-stone-300 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                    </div>
                    @error('login') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold text-stone-700">Password</span>
                    <div class="group relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 transition-colors duration-300 group-focus-within:text-emerald-600">
                            <x-icon name="lock" class="h-5 w-5" />
                        </span>
                        <input wire:model="password" x-model="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="current-password" required
                               class="w-full rounded-2xl border border-stone-200 bg-stone-50/80 py-2.5 pl-11 pr-12 text-stone-900 outline-none transition placeholder:text-stone-400 hover:border-stone-300 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                        <button type="button" x-on:click="showPassword = !showPassword" x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                class="absolute inset-y-0 right-3 my-auto grid h-8 w-8 cursor-pointer place-items-center rounded-full text-stone-400 transition hover:bg-stone-100 hover:text-stone-600">
                            <span x-show="!showPassword"><x-icon name="eye" class="h-5 w-5" /></span>
                            <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="h-5 w-5" /></span>
                        </button>
                    </div>
                    @error('password') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                </label>

                <div class="block">
                    <span class="mb-1.5 block text-sm font-semibold text-stone-700">Kode Keamanan (Captcha)</span>
                    <div class="flex items-center gap-2">
                        <div class="flex h-11 w-32 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-[#f5f8f4] px-1.5">
                            @if ($captchaImage !== '')
                                <img src="{{ $captchaImage }}" alt="Kode captcha login" class="h-10 w-full select-none object-contain">
                            @endif
                        </div>
                        <button type="button"
                                wire:click="refreshCaptcha"
                                wire:loading.attr="disabled"
                                wire:target="refreshCaptcha"
                                aria-label="Muat ulang captcha"
                                title="Muat ulang captcha"
                                class="grid h-11 w-10 shrink-0 cursor-pointer place-items-center rounded-2xl border border-stone-200 bg-stone-50/80 text-stone-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-100">
                            <x-icon name="refresh" class="h-4 w-4" wire:loading.class="animate-spin" wire:target="refreshCaptcha" />
                        </button>
                        <label class="group relative min-w-0 flex-1">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 transition-colors duration-300 group-focus-within:text-emerald-600">
                                <x-icon name="shield" class="h-4 w-4" />
                            </span>
                            <input wire:model="captcha" x-model="captcha" name="captcha" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" required placeholder="Kode captcha"
                                   class="h-11 w-full rounded-2xl border border-stone-200 bg-stone-50/80 py-2 pl-9 pr-3 text-sm font-semibold uppercase tracking-[0.16em] text-stone-900 outline-none transition placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-stone-400 hover:border-stone-300 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                        </label>
                    </div>
                    @error('captcha') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
                </div>

                <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-stone-600">
                    <input wire:model="remember" name="remember" type="checkbox" value="1" class="peer sr-only">
                    <span class="grid h-5 w-5 place-items-center rounded-md border border-stone-300 bg-white transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:[&_svg]:opacity-100 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-300 peer-focus-visible:ring-offset-1">
                        <x-icon name="check" class="h-3.5 w-3.5 text-white opacity-0 transition" />
                    </span>
                    Ingat saya
                </label>

                @php
                    $loginIncomplete = trim($login) === '' || mb_strlen(trim($login)) < 3 || trim($password) === '' || trim($captcha) === '';
                @endphp

                <button type="submit"
                        x-bind:disabled="login.trim().length < 3 || password.trim().length === 0 || captcha.trim().length === 0"
                        x-bind:class="login.trim().length < 3 || password.trim().length === 0 || captcha.trim().length === 0 ? 'cursor-not-allowed bg-white/55 text-stone-400 ring-1 ring-inset ring-stone-200 shadow-none' : 'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105'"
                        wire:loading.attr="disabled"
                        wire:target="authenticate"
                        @disabled($loginIncomplete)
                        @class([
                            'group mt-1 flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3 font-semibold transition duration-300 focus:outline-none focus:ring-4 focus:ring-emerald-200',
                            'cursor-not-allowed bg-white/55 text-stone-400 ring-1 ring-inset ring-stone-200 shadow-none' => $loginIncomplete,
                            'cursor-pointer bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:-translate-y-0.5 hover:shadow-emerald-600/50 hover:brightness-105' => ! $loginIncomplete,
                        ])>
                    <span wire:loading.remove wire:target="authenticate">Masuk</span>
                    <span wire:loading.flex wire:target="authenticate" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path></svg>
                        Memeriksa…
                    </span>
                    <x-icon name="arrow-right" class="h-5 w-5 transition duration-300 group-hover:translate-x-0.5" wire:loading.remove wire:target="authenticate" />
                </button>
            </form>

            <div class="relative mx-auto mt-4 w-full max-w-sm border-t border-stone-200 pt-4 text-center">
                <p class="text-sm font-medium text-stone-600">Belum punya akun?</p>
                <x-button variant="primary" wire:click="openRegistration" wire:loading.attr="disabled" wire:target="openRegistration" class="mt-2 w-full py-2.5">
                    <x-icon name="user" class="h-4 w-4" />
                    Daftar Akun Masyarakat
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </x-button>
            </div>

            <p class="relative mx-auto mt-4 flex w-full max-w-sm items-center justify-center gap-1.5 text-xs text-stone-400">
                <span class="h-px flex-1 bg-gradient-to-r from-transparent to-stone-200"></span>
                <span class="flex shrink-0 items-center gap-1.5 px-1">
                    <x-icon name="lock" class="h-3.5 w-3.5" />
                    Koneksi aman · Data warga dilindungi
                </span>
                <span class="h-px flex-1 bg-gradient-to-l from-transparent to-stone-200"></span>
            </p>
        </aside>

        {{-- Statistik desa (mobile/tablet): di bawah kartu login, di atas scrim terang --}}
        <div class="animate-rise px-2 pb-4 lg:hidden [animation-delay:0.16s]">
            @include('livewire.partials.village-stats')
        </div>
    </div>

    @if ($showRegistration)
        <x-modal maxWidth="max-w-2xl" class="flex max-h-[90vh] flex-col overflow-hidden" aria-labelledby="registration-title" x-on:keydown.escape.window="$wire.closeRegistration()">
            <form
                wire:submit="register"
                novalidate
                class="flex min-h-0 flex-col"
                x-data="{ ktpUploading: false }"
                x-on:livewire-upload-start="ktpUploading = true"
                x-on:livewire-upload-finish="ktpUploading = false"
                x-on:livewire-upload-cancel="ktpUploading = false"
                x-on:livewire-upload-error="ktpUploading = false"
            >
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 px-6 py-5">
                    <div>
                        <h2 id="registration-title" class="text-xl font-bold text-stone-800">Registrasi Masyarakat</h2>
                        <p class="mt-1 text-sm text-stone-500">Daftar menggunakan data yang tercatat di desa.</p>
                    </div>
                    <x-button variant="ghost" size="sm" wire:click="closeRegistration" aria-label="Tutup registrasi"><x-icon name="close" class="h-5 w-5" /></x-button>
                </div>

                <div class="min-h-0 space-y-5 overflow-y-auto px-6 py-5">
                    <p class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 text-sm leading-6 text-emerald-800">Unggah foto KTP untuk membaca NIK secara otomatis. Masukkan nomor KK yang sesuai data penduduk. Akun dapat digunakan setelah operator desa menyetujui pendaftaran.</p>
                    <x-ktp-upload-card wire:model="ktpPhoto" :photo="$ktpPhoto" required />
                    @if ($ocrNotice)<p role="status" class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ $ocrNotice }}</p>@endif
                    @if ($ktpPhoto && $registrationForm['nik'] !== '' && ! $errors->has('ktpPhoto'))
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">NIK terbaca dari foto KTP</p>
                            <p class="mt-1 font-mono text-lg font-bold tracking-[0.12em] text-emerald-950">{{ $registrationForm['nik'] }}</p>
                            <p class="mt-1 text-xs text-emerald-800">Jika angkanya tidak sesuai, unggah ulang foto yang lebih jelas.</p>
                            @error('registrationForm.nik')<p role="alert" class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    @elseif ($ktpPhoto && ! $errors->has('ktpPhoto'))
                        <label class="block">
                            <span class="mb-2 block text-sm font-semibold text-stone-700">NIK sesuai KTP</span>
                            <x-input wire:model="registrationForm.nik" type="text" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" autocomplete="off" placeholder="16 angka" required />
                            <span class="mt-2 block text-xs text-stone-500">Isi manual karena NIK belum terbaca. Operator akan memeriksa foto KTP.</span>
                            @error('registrationForm.nik')<span role="alert" class="mt-2 block text-sm text-rose-600">{{ $message }}</span>@enderror
                        </label>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-2 block text-sm font-semibold text-stone-700">Nomor KK</span>
                            <x-input wire:model="registrationForm.family_card_number" x-on:input.capture="$el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 16)" type="text" inputmode="numeric" pattern="[0-9]{16}" minlength="16" autocomplete="off" placeholder="16 angka" required />
                            @error('registrationForm.family_card_number')<span role="alert" class="mt-2 block text-sm text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="mb-2 block text-sm font-semibold text-stone-700">Email</span>
                            <x-input wire:model="registrationForm.email" type="email" maxlength="255" autocomplete="email" required />
                            @error('registrationForm.email')<span role="alert" class="mt-2 block text-sm text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="mb-2 block text-sm font-semibold text-stone-700">Password</span>
                            <x-input wire:model="registrationForm.password" type="password" minlength="12" autocomplete="new-password" required />
                            <span class="mt-2 block text-xs leading-5 text-stone-500">Minimal 12 karakter, mengandung huruf besar, huruf kecil, dan angka.</span>
                            @error('registrationForm.password')<span role="alert" class="mt-2 block text-sm text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="mb-2 block text-sm font-semibold text-stone-700">Konfirmasi password</span>
                            <x-input wire:model="registrationForm.password_confirmation" type="password" minlength="12" autocomplete="new-password" required />
                        </label>
                    </div>
                </div>

                <div class="shrink-0 border-t border-stone-100 bg-stone-50 px-6 py-4">
                    @if ($errors->any())
                        <p role="alert" class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</p>
                    @endif
                    <div class="flex justify-end gap-3">
                        <x-button variant="secondary" wire:click="closeRegistration" wire:loading.attr="disabled" wire:target="register,ktpPhoto">Batal</x-button>
                        <x-button type="submit" x-bind:disabled="ktpUploading" wire:loading.attr="disabled" wire:target="register,ktpPhoto">
                            <span x-show="!ktpUploading" wire:loading.remove wire:target="register,ktpPhoto">Daftar</span>
                            <span x-show="ktpUploading" x-cloak>Mengunggah foto…</span>
                            <span x-show="!ktpUploading" wire:loading wire:target="ktpPhoto">Membaca NIK…</span>
                            <span x-show="!ktpUploading" wire:loading wire:target="register">Memeriksa data…</span>
                        </x-button>
                    </div>
                </div>
            </form>
        </x-modal>
    @endif
</main>
