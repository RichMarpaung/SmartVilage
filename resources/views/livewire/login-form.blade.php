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
    class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6"
>
    <img src="{{ asset('images/village-hero.png') }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover object-center">

    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-emerald-950/60 via-emerald-950/10 to-emerald-950/30"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-emerald-900/15 via-transparent to-emerald-900/20"></div>

    <a href="{{ route('role-picker') }}"
       class="group absolute left-4 top-4 inline-flex cursor-pointer items-center gap-2 rounded-full border border-white/40 bg-white/85 px-4 py-2 text-sm font-semibold text-emerald-800 shadow-lg shadow-emerald-950/20 backdrop-blur transition hover:bg-white sm:left-6 sm:top-6">
        <x-icon name="arrow-left" class="h-4 w-4 transition duration-300 group-hover:-translate-x-0.5" />
        Ganti role
    </a>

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

    <div class="animate-fade relative w-full max-w-md overflow-hidden rounded-[2rem] border border-white/60 bg-white/90 p-7 shadow-2xl shadow-emerald-950/40 backdrop-blur-xl sm:p-9">
        <span class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-emerald-400/20 blur-3xl"></span>
        <span class="pointer-events-none absolute -bottom-12 -left-12 h-32 w-32 rounded-full bg-amber-300/15 blur-3xl"></span>

        <div class="relative mb-7">
            <div class="mb-5 grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/30">
                <x-icon :name="$roleData['icon']" class="h-7 w-7" />
            </div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Login {{ $roleData['label'] }}</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-stone-900">{{ $roleData['headline'] }}</h2>
            <p class="mt-3 text-sm leading-6 text-stone-500">Masuk dengan akun yang sudah terdaftar pada database Smart Village.</p>
        </div>

        <form data-login-form method="POST" action="{{ route('login.submit', ['role' => $role]) }}" wire:submit="login" x-data="{ login: @entangle('login').live, password: @entangle('password').live }" class="relative space-y-4">
            @csrf
            <label class="block">
                <span class="mb-2 block text-sm font-semibold text-stone-700">Email / Username / No. HP</span>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400">
                        <x-icon name="user" class="h-5 w-5" />
                    </span>
                    <input data-login-input wire:model.live="login" name="login" type="text" autocomplete="username" required minlength="3"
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
                    <input data-login-input wire:model.live="password" name="password" type="password" autocomplete="current-password" required
                           class="w-full rounded-2xl border border-stone-200 bg-white/80 py-3 pl-11 pr-4 text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100">
                </div>
                @error('password') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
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
                <span wire:loading.remove wire:target="login">Masuk Dashboard</span>
                <span wire:loading wire:target="login">Memproses...</span>
                <x-icon name="arrow-right" class="h-5 w-5 transition duration-300 group-hover:translate-x-0.5" />
            </button>

            @if ($loginIncomplete)
                <p class="text-center text-sm font-medium text-stone-500">Isi identitas dan password untuk masuk.</p>
            @endif
        </form>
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
